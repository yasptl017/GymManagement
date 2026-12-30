<?php

namespace App\Console\Commands;

use App\Models\MessageLog;
use App\Models\WhatsappDevice;
use App\Support\WhatsappHostingWorker;
use App\Support\WhatsappServer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('whatsapp:worker {action : tasks, next, sent, failed, release, code, connected, pair-failed, logged-out or done} {--device=} {--log=} {--code=} {--phone=} {--message-id=} {--error=}')]
#[Description('Used by the WhatsApp worker on this hosting (whatsapp-worker/worker.mjs): answers with one line of JSON')]
class WhatsappWorkerCommand extends Command
{
    public function handle(): int
    {
        $action = (string) $this->argument('action');
        if (WhatsappServer::mode() !== WhatsappServer::MODE_HOSTING) {
            return $this->reply(['error' => 'Sending from this hosting is switched off in super admin › WhatsApp Server.', 'devices' => []], self::SUCCESS);
        }
        if ($action === 'tasks') {
            return $this->reply(WhatsappHostingWorker::tasks());
        }

        $device = WhatsappDevice::query()->where('driver', WhatsappServer::MODE_HOSTING)->with('account')->find((int) $this->option('device'));
        if ($device === null) {
            return $this->reply(['error' => 'Unknown phone.'], self::FAILURE);
        }
        $log = in_array($action, ['sent', 'failed', 'release'], true)
            ? MessageLog::query()->whereKey((int) $this->option('log'))->where('whatsapp_device_id', $device->id)->where('status', 'QUEUED')->first()
            : null;
        if (in_array($action, ['sent', 'failed', 'release'], true) && $log === null) {
            return $this->reply(['error' => 'This message is not waiting on this phone.'], self::FAILURE);
        }

        match ($action) {
            'next' => null,
            'sent' => WhatsappHostingWorker::sent($device, $log, $this->text('message-id', 100)),
            'failed' => WhatsappHostingWorker::failed($device, $log, $this->text('error', 500) ?? 'Sending failed.'),
            'release' => WhatsappHostingWorker::release($log),
            'code' => WhatsappHostingWorker::pairingCode($device, strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $this->option('code')))),
            'connected' => WhatsappHostingWorker::connected($device, preg_replace('/\D+/', '', (string) $this->option('phone')) ?: null),
            'pair-failed' => WhatsappHostingWorker::pairingFailed($device, $this->text('error', 300) ?? 'Linking failed.'),
            'logged-out' => WhatsappHostingWorker::loggedOut($device),
            'done' => WhatsappHostingWorker::done($device),
            default => null,
        };

        return match ($action) {
            'next' => $this->reply(['message' => WhatsappHostingWorker::next($device)]),
            'sent', 'failed', 'release', 'code', 'connected', 'pair-failed', 'logged-out', 'done' => $this->reply(['ok' => true]),
            default => $this->reply(['error' => 'Unknown action.'], self::FAILURE),
        };
    }

    private function text(string $option, int $length): ?string
    {
        $value = trim((string) $this->option($option));

        return $value === '' ? null : mb_substr($value, 0, $length);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function reply(array $data, int $exitCode = self::SUCCESS): int
    {
        $this->line((string) json_encode($data, JSON_UNESCAPED_UNICODE));

        return $exitCode;
    }
}
