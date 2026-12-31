<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\FitnessCenterSetting;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Email that goes out from a branch: through the SMTP server saved in its Email Manager settings when there is one,
 * otherwise through the app's own mail settings.
 */
class BranchMailer
{
    /**
     * The branch's own SMTP settings, or null when its Email Manager is not filled in.
     *
     * @return array{hostname: string, port: int, security: string, username: string, sender_name: ?string, password: string}|null
     */
    public static function smtp(Branch $branch): ?array
    {
        $record = FitnessCenterSetting::query()->where('branch_id', $branch->id)->first();
        $settings = $record?->settings['email-manager'] ?? [];
        if (empty($settings['hostname']) || empty($settings['username']) || ! $record?->smtp_password) {
            return null;
        }

        return [
            'hostname' => (string) $settings['hostname'], 'port' => (int) ($settings['port'] ?? 587), 'security' => (string) ($settings['security'] ?? 'tls'),
            'username' => (string) $settings['username'], 'sender_name' => $settings['sender_name'] ?? null, 'password' => (string) $record->smtp_password,
        ];
    }

    /**
     * Build a mailer for the given SMTP settings.
     *
     * @param  array{hostname: string, port: int, security: string, username: string, sender_name: ?string, password: string}  $smtp
     */
    public static function build(array $smtp): Mailer
    {
        return Mail::build([
            'transport' => 'smtp',
            'scheme' => $smtp['security'] === 'ssl' ? 'smtps' : 'smtp',
            'host' => $smtp['hostname'],
            'port' => $smtp['port'],
            'username' => $smtp['username'],
            'password' => $smtp['password'],
            'timeout' => 10,
            'require_tls' => true,
        ]);
    }

    /**
     * Send a mailable to one address from the branch.
     */
    public static function send(Branch $branch, string $to, Mailable $mailable): void
    {
        $smtp = self::smtp($branch);
        if ($smtp === null) {
            Mail::to($to)->send($mailable);

            return;
        }

        self::build($smtp)->to($to)->send($mailable->from($smtp['username'], $smtp['sender_name']));
    }
}
