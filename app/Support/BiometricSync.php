<?php

namespace App\Support;

use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use App\Models\Enquiry;
use App\Models\FitnessCenterSetting;
use App\Models\MemberAttendance;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keeps members in step with biometric devices that speak the push (ADMS / iclock) protocol:
 * devices poll the server for queued user commands and upload their punch logs.
 *
 * A member's device user id (PIN) is their enquiry id, so a punch maps straight back to the member.
 */
class BiometricSync
{
    /** Commands handed to a device in one poll. */
    public const int COMMANDS_PER_POLL = 20;

    /** A second punch within this many minutes of the first is ignored, as devices often read twice. */
    public const int DUPLICATE_PUNCH_MINUTES = 2;

    /**
     * Queue a user operation for the member on every device of their branch.
     *
     * @return int The number of devices the operation was queued for.
     */
    public static function queue(Enquiry $member, string $action, ?User $by = null, ?string $status = null): int
    {
        $devices = BiometricDevice::query()->where('branch_id', $member->branch_id)->get();
        if ($devices->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($devices, $member, $action, $by, $status): void {
            foreach ($devices as $device) {
                $command = new BiometricCommand;
                $command->biometric_device_id = $device->id;
                $command->enquiry_id = $member->id;
                $command->created_by = $by?->id;
                $command->action = $action;
                $command->command = self::commandFor($member, $action);
                $command->save();
            }

            $member->forceFill(['biometric_status' => $status ?? MemberProfileOptions::BIOMETRIC_ACTIONS[$action]['status']])->save();
        });

        return $devices->count();
    }

    /**
     * Device operations the gym can run from the Biometric Devices page.
     *
     * @var array<string, string>
     */
    public const array DEVICE_OPERATIONS = [
        'clear_logs' => 'Clear Logs From Device',
        'restart' => 'Restart Biometric Device',
        'reset_op_stamp' => 'Reset OP Stamp',
        'unblock_active' => 'Unblock Active Members',
    ];

    /**
     * Run a device operation: queue a device command, reset the log stamp so the device uploads its logs again,
     * or add back every member of the branch who has a running subscription.
     *
     * @return int The number of commands queued (or 1 for the stamp reset).
     */
    public static function operate(BiometricDevice $device, string $operation, User $by): int
    {
        if ($operation === 'reset_op_stamp') {
            $device->forceFill(['last_log_stamp' => 0])->save();

            return 1;
        }

        $commands = match ($operation) {
            'clear_logs' => collect([[null, 'CLEAR LOG']]),
            'restart' => collect([[null, 'REBOOT']]),
            'unblock_active' => Enquiry::query()->where('branch_id', $device->branch_id)->active()
                ->whereHas('subscriptions', fn ($query) => $query->active())->get()
                ->map(fn (Enquiry $member): array => [$member, self::commandFor($member, 'unblock')]),
        };

        DB::transaction(function () use ($commands, $device, $operation, $by): void {
            foreach ($commands as [$member, $line]) {
                $command = new BiometricCommand;
                $command->biometric_device_id = $device->id;
                $command->enquiry_id = $member?->id;
                $command->created_by = $by->id;
                $command->action = $operation === 'unblock_active' ? 'unblock' : $operation;
                $command->command = $line;
                $command->save();
                $member?->forceFill(['biometric_status' => MemberProfileOptions::BIOMETRIC_ACTIONS['unblock']['status']])->save();
            }
        });

        return $commands->count();
    }

    /**
     * The iclock command line for an operation; blocking removes the user so the device stops opening for them.
     */
    public static function commandFor(Enquiry $member, string $action): string
    {
        if ($action === 'block') {
            return 'DATA DELETE USERINFO PIN='.$member->id;
        }

        $name = mb_substr(preg_replace('/[\t\r\n]+/', ' ', $member->customer_name) ?? '', 0, 24);

        return "DATA UPDATE USERINFO PIN={$member->id}\tName={$name}\tPri=0\tPasswd=\tCard=\tGrp=1\tTZ=0000000000000000\tVerify=0";
    }

    /**
     * The options a device asks for when it first connects.
     */
    public static function handshake(BiometricDevice $device): string
    {
        $offsetHours = now()->utcOffset() / 60;

        return implode("\n", [
            "GET OPTION FROM: {$device->serial_number}",
            "ATTLOGStamp={$device->last_log_stamp}",
            'OPERLOGStamp=9999',
            'ATTPHOTOStamp=None',
            'ErrorDelay=30',
            'Delay=10',
            'TransTimes=00:00;14:05',
            'TransInterval=1',
            "TransFlag=TransData AttLog\tOpLog",
            'TimeZone='.rtrim(rtrim(number_format($offsetHours, 2, '.', ''), '0'), '.'),
            'Realtime=1',
            'Encrypt=None',
        ])."\n";
    }

    /**
     * Hand the device its pending commands and mark them sent.
     */
    public static function pendingCommands(BiometricDevice $device): string
    {
        $commands = BiometricCommand::query()->where('biometric_device_id', $device->id)->where('status', 'pending')
            ->orderBy('id')->limit(self::COMMANDS_PER_POLL)->get();

        if ($commands->isEmpty()) {
            return 'OK';
        }

        BiometricCommand::query()->whereKey($commands->modelKeys())->update(['status' => 'sent', 'sent_at' => now()]);

        return $commands->map(fn (BiometricCommand $command): string => "C:{$command->id}:{$command->command}")->implode("\n")."\n";
    }

    /**
     * Record the device's replies to commands, e.g. "ID=12&Return=0&CMD=DATA", one per line.
     */
    public static function acknowledge(BiometricDevice $device, string $body): int
    {
        $count = 0;

        foreach (preg_split('/\r?\n/', trim($body)) ?: [] as $line) {
            parse_str(trim($line), $reply);
            $id = filter_var($reply['ID'] ?? null, FILTER_VALIDATE_INT);

            if ($id === false || $id === null) {
                continue;
            }

            $returnCode = (string) ($reply['Return'] ?? '');
            $count += BiometricCommand::query()->where('biometric_device_id', $device->id)->whereKey($id)->update([
                'status' => $returnCode === '0' ? 'done' : 'failed',
                'completed_at' => now(),
                'result' => mb_substr('Return '.$returnCode, 0, 100),
            ]);
        }

        return $count;
    }

    /**
     * Turn uploaded punch logs into member check-ins and check-outs.
     *
     * Each line is "PIN<TAB>YYYY-MM-DD HH:MM:SS<TAB>status<TAB>verify...". A punch opens a visit,
     * and the next punch the same day closes it.
     *
     * @return int The number of log lines read.
     */
    public static function recordPunches(BiometricDevice $device, string $body, ?int $stamp): int
    {
        $lines = array_values(array_filter(preg_split('/\r?\n/', trim($body)) ?: [], fn (string $line): bool => trim($line) !== ''));
        $gymBranchIds = $device->branch()->firstOrFail()->gym->branches()->pluck('id');

        foreach ($lines as $line) {
            $fields = explode("\t", trim($line));
            $pin = filter_var($fields[0] ?? null, FILTER_VALIDATE_INT);
            if ($pin === false || ! isset($fields[1])) {
                continue;
            }

            try {
                $at = Carbon::createFromFormat('Y-m-d H:i:s', trim($fields[1]));
            } catch (\Throwable) {
                continue;
            }

            $member = Enquiry::query()->whereIn('branch_id', $gymBranchIds)->active()->find($pin);
            if ($member === null || $at->isFuture()) {
                continue;
            }

            self::punch($member, $device, $at);
        }

        if ($stamp !== null && $stamp > $device->last_log_stamp) {
            $device->forceFill(['last_log_stamp' => $stamp])->save();
        }

        return count($lines);
    }

    /**
     * Apply one punch: close today's open visit, or open a new one.
     */
    private static function punch(Enquiry $member, BiometricDevice $device, Carbon $at): void
    {
        DB::transaction(function () use ($member, $device, $at): void {
            $visits = MemberAttendance::query()->where('enquiry_id', $member->id)
                ->whereDate('checked_in_at', $at->toDateString())->lockForUpdate()->orderByDesc('checked_in_at')->get();

            $isDuplicate = $visits->contains(fn (MemberAttendance $visit): bool => abs($visit->checked_in_at->diffInMinutes($at)) < self::DUPLICATE_PUNCH_MINUTES
                || ($visit->checked_out_at !== null && abs($visit->checked_out_at->diffInMinutes($at)) < self::DUPLICATE_PUNCH_MINUTES));
            if ($isDuplicate) {
                return;
            }

            $open = $visits->first(fn (MemberAttendance $visit): bool => $visit->checked_out_at === null && $visit->checked_in_at->lt($at));
            if ($open !== null) {
                $open->update(['checked_out_at' => $at]);

                return;
            }

            $visit = new MemberAttendance(['checked_in_at' => $at]);
            $visit->enquiry_id = $member->id;
            $visit->branch_id = $device->branch_id;
            $visit->source = 'biometric';
            $visit->save();
        });
    }

    /**
     * Block members on devices that enforce access, and let them back in once they may train again.
     *
     * A branch enforces access when one of its devices has the expiry rule or its Extended Biometric
     * settings block expired memberships. Those settings can also block a balance due or a frozen
     * subscription, and decide whether a personal training plan alone opens the door.
     *
     * @return array{blocked: int, unblocked: int}
     */
    public static function enforceExpiry(): array
    {
        $result = ['blocked' => 0, 'unblocked' => 0];
        $settings = FitnessCenterSetting::query()->get(['branch_id', 'settings'])
            ->mapWithKeys(fn (FitnessCenterSetting $record): array => [$record->branch_id => $record->settings['extended-biometric-manager'] ?? []]);
        $branchIds = BiometricDevice::query()->where('expiry_rule', true)->distinct()->pluck('branch_id')
            ->merge($settings->filter(fn (array $page): bool => (bool) ($page['block_expired'] ?? false))->keys())
            ->unique()->values();

        Enquiry::query()->whereIn('branch_id', $branchIds)->whereIn('biometric_status', ['added', 'expired'])
            ->with(['subscriptions' => fn ($query) => $query->whereNull('cancelled_at')->whereNull('archived_at')->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->with('membershipPlan')])
            ->each(function (Enquiry $member) use (&$result, $settings): void {
                $blocked = ! self::mayEnter($member, $settings->get($member->branch_id, []));
                if ($blocked && $member->biometric_status === 'added') {
                    self::queue($member, 'block', null, 'expired');
                    $result['blocked']++;
                } elseif (! $blocked && $member->biometric_status === 'expired') {
                    self::queue($member, 'unblock');
                    $result['unblocked']++;
                }
            });

        return $result;
    }

    /**
     * Whether one of the member's running subscriptions lets them in under the branch's settings.
     *
     * @param  array<string, mixed>  $settings
     */
    private static function mayEnter(Enquiry $member, array $settings): bool
    {
        return $member->subscriptions->contains(function (Subscription $subscription) use ($settings): bool {
            $isPersonalTraining = in_array(MembershipPlanOptions::PersonalTrainingCategory, $subscription->membershipPlan?->categories ?? [], true);
            if ($isPersonalTraining && array_key_exists('allow_pt', $settings) && ! $settings['allow_pt']) {
                return false;
            }
            if (($settings['block_balance'] ?? false) && (float) $subscription->balance > 0) {
                return false;
            }
            if ($settings['block_frozen'] ?? false) {
                foreach ($subscription->account_data['freezes'] ?? [] as $freeze) {
                    $from = Carbon::parse($freeze['from']);
                    if (today()->betweenIncluded($from, $from->copy()->addDays(max(1, (int) $freeze['days']) - 1))) {
                        return false;
                    }
                }
            }

            return true;
        });
    }
}
