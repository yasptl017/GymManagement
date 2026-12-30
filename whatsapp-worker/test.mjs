// Checks that WhatsApp can run from cron on this hosting: link a phone with a pairing code, then send a message
// from a fresh run that reuses the saved login.
//
//   node test.mjs pair 919876543210            link the phone with this number (prints an 8 character code)
//   node test.mjs send 919876543210 "Hello"    send a message to this number from the linked phone
//   node test.mjs status                        show whether a phone is linked
import { Browsers, DisconnectReason, makeWASocket, useMultiFileAuthState } from '@whiskeysockets/baileys';
import { mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import pino from 'pino';

const SESSION_DIR = fileURLToPath(new URL('./sessions/test/', import.meta.url));
const TIME_LIMITS = { pair: 180, send: 60, status: 30 };

const [mode, phoneArgument, ...messageWords] = process.argv.slice(2);
const log = (text) => console.log(`[${new Date().toISOString()}] ${text}`);
const digits = (value) => String(value ?? '').replace(/\D/g, '');

if (!TIME_LIMITS[mode] || (mode !== 'status' && digits(phoneArgument).length < 10) || (mode === 'send' && messageWords.length === 0)) {
    console.log('Usage:\n  node test.mjs pair 919876543210\n  node test.mjs send 919876543210 "Hello"\n  node test.mjs status');
    process.exit(1);
}

mkdirSync(SESSION_DIR, { recursive: true });
const { state, saveCreds } = await useMultiFileAuthState(SESSION_DIR);

if (mode !== 'pair' && !state.creds.registered) {
    log('No phone is linked yet. Run: node test.mjs pair <your WhatsApp number with country code>');
    process.exit(1);
}

setTimeout(() => {
    log(`Stopped after ${TIME_LIMITS[mode]} seconds without finishing.`);
    process.exit(1);
}, TIME_LIMITS[mode] * 1000).unref();

let pairingRequested = false;

function connect() {
    const socket = makeWASocket({
        auth: state,
        logger: pino({ level: 'silent' }),
        browser: Browsers.ubuntu('Chrome'),
        markOnlineOnConnect: false,
        syncFullHistory: false,
        shouldSyncHistoryMessage: () => false,
    });

    socket.ev.on('creds.update', saveCreds);

    socket.ev.on('connection.update', async ({ connection, lastDisconnect, qr }) => {
        if (qr && mode === 'pair' && !pairingRequested) {
            pairingRequested = true;
            try {
                const code = await socket.requestPairingCode(digits(phoneArgument));
                log(`Pairing code: ${code.slice(0, 4)}-${code.slice(4)}`);
                log('On the phone: WhatsApp > Linked Devices > Link a Device > Link with phone number instead, then type this code.');
            } catch (error) {
                log(`WhatsApp refused the pairing code: ${error.message}`);
                process.exit(1);
            }
        }

        if (connection === 'open') {
            log(`Connected as ${socket.user?.id ?? 'unknown'}.`);
            await onOpen(socket);
        }

        if (connection === 'close') {
            const code = lastDisconnect?.error?.output?.statusCode;
            if (code === DisconnectReason.loggedOut) {
                log('WhatsApp logged this phone out. Delete the sessions/test folder and pair again.');
                process.exit(1);
            }
            log(`Connection closed (${code ?? lastDisconnect?.error?.message ?? 'no reason'}), reconnecting...`);
            setTimeout(connect, code === DisconnectReason.restartRequired ? 0 : 2000);
        }
    });
}

async function onOpen(socket) {
    if (mode === 'send') {
        const sent = await socket.sendMessage(`${digits(phoneArgument)}@s.whatsapp.net`, { text: messageWords.join(' ') });
        log(`Message sent, id ${sent?.key?.id}.`);
    }
    if (mode === 'pair') {
        log('Phone linked. Waiting a few seconds so the login is saved...');
    }
    // Let WhatsApp acknowledge and the login keys reach the disk, then close without logging out.
    await new Promise((resolve) => setTimeout(resolve, mode === 'pair' ? 20000 : 5000));
    await saveCreds();
    socket.end(undefined);
    log('Done.');
    process.exit(0);
}

connect();
