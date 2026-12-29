<?php

namespace App\Support;

use App\Models\AccountReceipt;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\MemberImportError;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Import Members: a CSV of customers, each optionally with a subscription. Good rows are imported;
 * the others are kept as Incorrect Entries with the reasons, to be fixed and uploaded again.
 */
class MemberImporter
{
    /** Columns of the CSV format, in order. */
    public const array COLUMNS = [
        'first_name', 'last_name', 'email', 'country_code', 'mobile', 'gender', 'date_of_birth', 'joining_date',
        'plan_code', 'start_date', 'end_date', 'total_price', 'paid_amount', 'payment_mode',
    ];

    /** Columns the header must contain. */
    public const array REQUIRED_COLUMNS = ['first_name', 'mobile', 'gender'];

    /** Rows read from one file at most. */
    public const int MAX_ROWS = 2000;

    /** An example row for the downloadable format. */
    public const array EXAMPLE = ['Rahul', 'Shah', 'rahul@example.com', '+91', '9876543210', 'male', '1995-06-18', '2026-12-01', 'MP-000001', '2026-12-01', '', '2000', '2000', 'CH'];

    /**
     * Read the header of a CSV file; returns the missing required columns, if any.
     *
     * @param  resource  $handle
     * @return array{header: list<string>, missing: list<string>}
     */
    public static function header($handle): array
    {
        $header = array_map(fn (?string $cell): string => Str::snake(strtolower(trim((string) $cell, " \u{FEFF}"))), fgetcsv($handle, escape: '') ?: []);

        return ['header' => $header, 'missing' => array_values(array_diff(self::REQUIRED_COLUMNS, $header))];
    }

    /**
     * Import the rows of an open CSV file into the branch.
     *
     * @param  resource  $handle
     * @param  list<string>  $header
     * @return array{imported: int, subscriptions: int, rejected: int, batch: string}
     */
    public static function import($handle, array $header, Branch $branch, User $by): array
    {
        $batch = (string) Str::uuid();
        $plans = MembershipPlan::query()->where('gym_id', $branch->gym_id)->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $branch->id))->get()->keyBy('code');
        $existing = Enquiry::query()->where('branch_id', $branch->id)->whereNotNull('mobile')->pluck('mobile')->flip();
        $result = ['imported' => 0, 'subscriptions' => 0, 'rejected' => 0, 'batch' => $batch];
        $line = 1;

        while (($cells = fgetcsv($handle, escape: '')) !== false && $line <= self::MAX_ROWS) {
            $line++;
            if ($cells === [null] || implode('', array_map('trim', array_map('strval', $cells))) === '') {
                continue;
            }

            $row = array_intersect_key(
                array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), null)),
                array_flip(self::COLUMNS),
            );
            $row = array_map(fn (?string $value): ?string => ($value = trim((string) $value)) === '' ? null : $value, $row);
            $row['mobile'] = isset($row['mobile']) ? substr((string) preg_replace('/\D+/', '', $row['mobile']), -10) : null;
            $row['gender'] = isset($row['gender']) ? strtolower($row['gender']) : null;

            $errors = self::errors($row, $plans, $existing);
            if ($errors !== []) {
                $error = new MemberImportError;
                $error->branch_id = $branch->id;
                $error->uploaded_by = $by->id;
                $error->batch = $batch;
                $error->line = $line;
                $error->row = $row;
                $error->errors = $errors;
                $error->save();
                $result['rejected']++;

                continue;
            }

            $added = self::store($row, $plans[$row['plan_code'] ?? ''] ?? null, $branch, $by);
            $existing[$row['mobile']] = true;
            $result['imported']++;
            $result['subscriptions'] += $added ? 1 : 0;
        }

        return $result;
    }

    /**
     * What is wrong with a row, as sentences.
     *
     * @param  array<string, ?string>  $row
     * @param  Collection<string, MembershipPlan>  $plans
     * @param  Collection<string, int>  $existing
     * @return list<string>
     */
    private static function errors(array $row, $plans, $existing): array
    {
        $dates = ['date_of_birth', 'joining_date', 'start_date', 'end_date'];
        foreach ($dates as $field) {
            $row[$field] = self::date($row[$field] ?? null) ?? $row[$field] ?? null;
        }

        $validator = validator($row, [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'country_code' => ['nullable', 'regex:/^\+?\d{1,4}$/'],
            'mobile' => ['required', 'digits:10'],
            'gender' => ['required', Rule::in(array_keys(EnquiryOptions::for('gender')))],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'joining_date' => ['nullable', 'date_format:Y-m-d'],
            'plan_code' => ['nullable', Rule::in($plans->keys()->all())],
            'start_date' => ['required_with:plan_code', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'total_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'payment_mode' => ['nullable', Rule::in(array_keys(AccountOptions::PAYMENT_MODES))],
        ], [
            'plan_code.in' => 'The plan code does not match any of your membership plans.',
            'date_format' => 'The :attribute must be a date like 2026-12-31 or 31-12-2026.',
        ]);

        $errors = $validator->errors()->all();
        if (isset($row['mobile']) && $existing->has($row['mobile'])) {
            $errors[] = 'A client with this mobile number already exists in the branch.';
        }
        if (isset($row['plan_code'], $row['paid_amount']) && (float) $row['paid_amount'] > (float) ($row['total_price'] ?? $plans[$row['plan_code']]?->total_price ?? 0)) {
            $errors[] = 'The paid amount is more than the total price.';
        }

        return array_values(array_unique($errors));
    }

    /**
     * Save one good row: the member and, with a plan code, their subscription and payment.
     *
     * @param  array<string, ?string>  $row
     */
    private static function store(array $row, ?MembershipPlan $plan, Branch $branch, User $by): bool
    {
        return DB::transaction(function () use ($row, $plan, $branch, $by): bool {
            $joined = self::date($row['joining_date'] ?? null) ?? self::date($row['start_date'] ?? null) ?? today()->toDateString();
            $member = new Enquiry;
            $member->forceFill([
                'branch_id' => $branch->id, 'created_by' => $by->id, 'client_rep_id' => $by->id,
                'customer_first_name' => $row['first_name'], 'customer_last_name' => $row['last_name'] ?? null,
                'customer_email' => $row['email'] ?? null, 'country_code' => isset($row['country_code']) ? '+'.ltrim($row['country_code'], '+') : '+91',
                'mobile' => $row['mobile'], 'mobile_withheld' => false, 'gender' => $row['gender'],
                'date_of_birth' => self::date($row['date_of_birth'] ?? null), 'enquiry_date' => $joined,
                'source_promotion' => 'unknown', 'source_enquiry' => 'unknown', 'status' => 'converted',
            ])->save();

            if ($plan === null) {
                return false;
            }

            $start = Carbon::parse(self::date($row['start_date']));
            $total = isset($row['total_price']) ? round((float) $row['total_price'], 2) : (float) $plan->total_price;
            $paid = round((float) ($row['paid_amount'] ?? 0), 2);
            $subscription = new Subscription([
                'plan_name' => $plan->name, 'invoice_date' => $start->toDateString(), 'start_date' => $start->toDateString(),
                'end_date' => self::date($row['end_date'] ?? null) ?? $plan->endsOn($start)->toDateString(),
                'total_price' => $total, 'paid_amount' => $paid, 'payment_status' => $paid >= $total ? 'paid' : 'pending', 'is_renewal' => false,
            ]);
            $subscription->branch_id = $branch->id;
            $subscription->enquiry_id = $member->id;
            $subscription->membership_plan_id = $plan->id;
            $subscription->created_by = $by->id;
            $subscription->account_data = ['imported' => true];
            $subscription->save();

            if ($paid > 0) {
                $subscription->load(['member.clientRep', 'member.assignedTrainer', 'membershipPlan']);
                $receipt = new AccountReceipt(['paid_on' => $start->toDateString(), 'amount' => $paid, 'payment_mode' => $row['payment_mode'] ?? 'CH', 'note' => 'Imported']);
                $receipt->branch_id = $branch->id;
                $receipt->subscription_id = $subscription->id;
                $receipt->created_by = $by->id;
                $receipt->kind = 'payment';
                $receipt->data = AccountRegisters::subscriptionValues($subscription);
                $receipt->save();
            }

            return true;
        });
    }

    /**
     * A date written as YYYY-MM-DD, DD-MM-YYYY or DD/MM/YYYY, as YYYY-MM-DD.
     */
    public static function date(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            $date = \DateTime::createFromFormat('!'.$format, $value);
            if ($date !== false && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }
}
