// The gym app's WhatsApp sender for shared hosting, started by cron every minute:
//
//   /path/to/node /path/to/whatsapp-worker/worker.mjs --php=/usr/bin/php
//
// Each run asks Laravel (php artisan whatsapp:worker) what to do, then for every linked phone that has work it
// links the phone with a pairing code, sends its waiting messages one at a time, or logs it out. Only one run
// works at a time (sessions/.lock); a run that finds another still working exits straight away. The phones'
// logins are saved in sessions/, which must never be served to a browser or committed.
//
// Options: --php=<php binary> (default: php), --artisan=<path to artisan>, --seconds=<longest run, default 280>.
import { Browsers, DisconnectReason, makeWASocket, useMultiFileAuthState } from '@whiskeysockets/baileys';
import { execFile } from 'node:child_process';
import { closeSync, mkdirSync, openSync, rmSync, statSync, writeSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import pino from 'pino';

const HERE = dirname(fileURLToPath(import.meta.url));
const options = Object.fromEntries(process.argv.slice(2).filter((argument) => argument.startsWith('--')).map((argument) => {
    const [key, ...value] = argument.slice(2).split('=');

    return [key, value.join('=')];
}));
const PHP = options.php || process.env.PHP_BINARY || 'php';
const ARTISAN = options.artisan || join(HERE, '..', 'artisan');
const RUN_SECONDS = Number(options.seconds) || 280;
const SESSIONS = join(HERE, 'sessions');
const LOCK = join(SESSIONS, '.lock');
const deadline = Date.now() + RUN_SECONDS * 1000;

const timeLeft = () => deadline - Date.now();
const sleep = (milliseconds) => new Promise((resolve) => setTimeout(resolve, Math.max(0, milliseconds)));
const log = (text) => console.log(`[${new Date().toISOString()}] ${text}`);

/**
 * Run `php artisan whatsapp:worker <action> ...` and return the JSON line it answers with.
 */
function artisan(action, values = {}) {
    const argumentsList = [ARTISAN, 'whatsapp:worker', action, ...Object.entries(values).map(([key, value]) => `--${key}=${value ?? ''}`)];

    return new Promise((resolve, reject) => {
        execFile(PHP, argumentsList, { timeout: 60000, maxBuffer: 1024 * 1024, cwd: dirname(ARTISAN) }, (error, stdout, stderr) => {
            const line = String(stdout).split('\n').reverse().find((text) => text.trim().startsWith('{'));
            if (!line) {
                reject(new Error(`artisan ${action} failed: ${String(stderr).trim() || error?.message || 'no answer'}`));

                return;
            }
            resolve(JSON.parse(line));
        });
    });
}

function acquireLock(retry = true) {
    mkdirSync(SESSIONS, { recursive: true });
    try {
        const handle = openSync(LOCK, 'wx');
        writeSync(handle, String(process.pid));
        closeSync(handle);

        return true;
    } catch {
        // A lock older than the longest run is left over from a run that was killed.
        try {
            if (retry && Date.now() - statSync(LOCK).mtimeMs > (RUN_SECONDS + 120) * 1000) {
                rmSync(LOCK, { force: true });

                return acquireLock(false);
            }
        } catch {
            return retry ? acquireLock(false) : false;
        }

        return false;
    }
}

/**
 * One linked phone's WhatsApp connection, reconnecting by itself when WhatsApp asks it to.
 */
class Phone {
    constructor(id) {
        this.id = id;
        this.directory = join(SESSIONS, `device-${id}`);
        this.socket = null;
        this.open = false;
        this.loggedOut = false;
        this.stopped = false;
        this.error = null;
        this.waiting = [];
    }

    /**
     * Connect with the saved login, or (with pairPhone) start linking a new one and hand the pairing code to onCode.
     */
    async start({ pairPhone = null, onCode = null } = {}) {
        mkdirSync(this.directory, { recursive: true });
        const { state, saveCreds } = await useMultiFileAuthState(this.directory);
        this.state = state;
        this.saveCreds = saveCreds;
        this.pairPhone = pairPhone;
        this.onCode = onCode;
        this.codeRequested = false;
        if (!pairPhone && !state.creds.registered) {
            this.loggedOut = true;

            return;
        }
        this.connect();
    }

    connect() {
        const socket = makeWASocket({
            auth: this.state,
            logger: pino({ level: 'silent' }),
            browser: Browsers.ubuntu('Chrome'),
            markOnlineOnConnect: false,
            syncFullHistory: false,
            shouldSyncHistoryMessage: () => false,
        });
        this.socket = socket;
        socket.ev.on('creds.update', this.saveCreds);
        socket.ev.on('connection.update', async ({ connection, lastDisconnect, qr }) => {
            if (socket !== this.socket) {
                return;
            }
            if (qr && this.pairPhone && !this.codeRequested) {
                this.codeRequested = true;
                try {
                    await this.onCode(await socket.requestPairingCode(this.pairPhone));
                } catch (error) {
                    this.error = `WhatsApp refused to link this number: ${error.message}`;
                    this.stop();
                }
            }
            if (connection === 'open') {
                this.open = true;
                this.wake();
            }
            if (connection === 'close') {
                this.open = false;
                const status = lastDisconnect?.error?.output?.statusCode;
                if (status === DisconnectReason.loggedOut) {
                    this.loggedOut = true;
                    this.wake();

                    return;
                }
                if (!this.stopped && timeLeft() > 15000) {
                    setTimeout(() => this.stopped || this.connect(), status === DisconnectReason.restartRequired ? 0 : 3000);
                } else {
                    this.wake();
                }
            }
        });
    }

    wake() {
        this.waiting.splice(0).forEach((resolve) => resolve());
    }

    /**
     * Wait until connected, logged out, stopped or the time is up; true when connected.
     */
    async waitOpen(milliseconds) {
        const until = Date.now() + milliseconds;
        while (!this.open && !this.loggedOut && !this.stopped && Date.now() < until && timeLeft() > 0) {
            await new Promise((resolve) => {
                this.waiting.push(resolve);
                setTimeout(resolve, 1000);
            });
        }

        return this.open;
    }

    linkedNumber() {
        return String(this.socket?.user?.id ?? '').split(/[:@]/)[0].replace(/\D/g, '');
    }

    stop() {
        this.stopped = true;
        this.open = false;
        try {
            this.socket?.end(undefined);
        } catch {
            // Already closed.
        }
        this.wake();
    }

    wipe() {
        rmSync(this.directory, { recursive: true, force: true });
    }
}

/**
 * Link a phone: show the pairing code in the app and wait for it to be typed on the phone.
 */
async function pair(task, settings) {
    const phone = new Phone(task.id);
    phone.wipe();
    let codeShownAt = null;
    await phone.start({
        pairPhone: task.phone,
        onCode: async (code) => {
            codeShownAt = Date.now();
            await artisan('code', { device: task.id, code });
            log(`Phone ${task.id}: pairing code is shown in the app.`);
        },
    });
    const startedAt = Date.now();
    while (!phone.open && !phone.stopped && !phone.loggedOut && timeLeft() > 5000) {
        const waitingTooLong = codeShownAt === null ? Date.now() - startedAt > 60000 : Date.now() - codeShownAt > settings.code_valid_seconds * 1000;
        if (waitingTooLong) {
            break;
        }
        await phone.waitOpen(2000);
    }
    if (phone.open) {
        await artisan('connected', { device: task.id, phone: phone.linkedNumber() });
        log(`Phone ${task.id}: linked as ${phone.linkedNumber()}.`);
        // Give WhatsApp a moment to finish setting up the new linked device before closing.
        await sleep(Math.min(15000, timeLeft() - 2000));
        await phone.saveCreds();
        phone.stop();

        return;
    }
    const reason = phone.error ?? (codeShownAt === null ? 'WhatsApp did not give a pairing code. Check the number and try again.' : 'The code was not entered in time. Ask for a new code.');
    phone.stop();
    phone.wipe();
    await artisan('pair-failed', { device: task.id, error: reason });
    log(`Phone ${task.id}: linking stopped. ${reason}`);
}

/**
 * Send the phone's share of the waiting messages, one at a time and spaced apart.
 */
async function send(task, settings) {
    const phone = new Phone(task.id);
    await phone.start();
    if (!phone.loggedOut && !(await phone.waitOpen(45000))) {
        phone.stop();
        log(`Phone ${task.id}: could not connect this run.`);

        return;
    }
    let sent = 0;
    while (phone.open && timeLeft() > settings.gap_seconds * 1000 + 20000) {
        const { message } = await artisan('next', { device: task.id });
        if (!message) {
            break;
        }
        try {
            const [found] = (await phone.socket.onWhatsApp(`${message.phone}@s.whatsapp.net`)) ?? [];
            if (!found?.exists) {
                await artisan('failed', { device: task.id, log: message.log_id, error: 'This number is not on WhatsApp.' });
                continue;
            }
            const content = message.document
                ? { document: { url: message.document.path }, mimetype: message.document.mimetype, fileName: message.document.filename, caption: message.body }
                : { text: message.body };
            const result = await phone.socket.sendMessage(found.jid, content);
            await artisan('sent', { device: task.id, log: message.log_id, 'message-id': result?.key?.id ?? '' });
            sent += 1;
        } catch (error) {
            if (phone.open) {
                await artisan('failed', { device: task.id, log: message.log_id, error: error.message });
            } else {
                await artisan('release', { device: task.id, log: message.log_id });
                break;
            }
        }
        await sleep(settings.gap_seconds * 1000);
    }
    if (phone.loggedOut) {
        await artisan('logged-out', { device: task.id });
        log(`Phone ${task.id}: WhatsApp logged this phone out. Link it again in the app.`);
    }
    if (sent > 0) {
        log(`Phone ${task.id}: sent ${sent} message${sent === 1 ? '' : 's'}.`);
    }
    await sleep(Math.min(3000, timeLeft()));
    phone.stop();
}

/**
 * Log a phone out of WhatsApp and forget its login, when the gym logs it out or removes it.
 */
async function logout(task) {
    const phone = new Phone(task.id);
    await phone.start();
    if (!phone.loggedOut && (await phone.waitOpen(30000))) {
        try {
            await phone.socket.logout();
        } catch {
            // The login is forgotten below either way.
        }
    }
    phone.stop();
    phone.wipe();
    await artisan('done', { device: task.id });
    log(`Phone ${task.id}: logged out.`);
}

process.on('unhandledRejection', (error) => log(`Error: ${error?.message ?? error}`));
setTimeout(() => process.exit(0), (RUN_SECONDS + 60) * 1000).unref();

if (!acquireLock()) {
    process.exit(0);
}
process.on('exit', () => rmSync(LOCK, { force: true }));

try {
    const settings = await artisan('tasks');
    if (settings.error) {
        log(settings.error);
    }
    const handlers = { pair, send, logout };
    await Promise.allSettled((settings.devices ?? []).map((task) => handlers[task.action]?.(task, settings).catch((error) => log(`Phone ${task.id}: ${error.message}`))));
} catch (error) {
    log(error.message);
}
process.exit(0);
