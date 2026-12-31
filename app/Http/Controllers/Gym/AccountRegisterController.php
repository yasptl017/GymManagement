<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\AccountFilterRequest;
use App\Http\Requests\Gym\AccountTransactionRequest;
use App\Jobs\SendSubscriptionReceipt;
use App\Models\AccountEvent;
use App\Models\AccountReceipt;
use App\Models\AccountSession;
use App\Models\Batch;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use App\Support\AccountOptions;
use App\Support\AccountRegisters;
use App\Support\AccountTransactions;
use App\Support\AutomaticMessages;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\MembershipPlanOptions;
use App\Support\MessageCenter;
use App\Support\StaffAccess;
use App\Support\SubscriptionReceipt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountRegisterController extends Controller
{
    public function index(AccountFilterRequest $request, string $register, BranchContext $context): View|StreamedResponse
    {
        abort_unless(isset(AccountOptions::REGISTERS[$register]), 404);
        if ($register === 'collection-report') {
            if ($request->filled('report')) {
                $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.Carbon::parse($request->input('from'))->addMonthsNoOverflow(3)->toDateString()]]);
            }

            return view('gym.accounts.collection', ['branches' => $context->branches(), 'selectedBranch' => $context->selected()]);
        }
        $report = new AccountRegisters($request->validated(), $context);
        $query = $report->query($register);
        $definition = AccountOptions::REGISTERS[$register];
        $columns = array_values(array_filter($definition['columns'], fn (string $c): bool => ! in_array($c, ['Action', 'Action !'], true)));
        if ($request->input('export') === 'print') {
            return view('gym.accounts.print-register', ['title' => $definition['title'], 'columns' => $columns, 'rows' => $query->get()->map(fn ($item) => $report->row($item))]);
        }
        if ($request->input('export') === 'incentives' && $register === 'recorded-session-register') {
            return $this->incentivesCsv($query);
        }
        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($query, $report, $columns): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, $columns, escape: '');
                foreach ($query->lazy(200) as $item) {
                    $row = $report->row($item)['cells'];
                    fputcsv($out, array_map(fn (string $c): string => Csv::safeCell($row[$c] ?? ''), $columns), escape: '');
                }
                fclose($out);
            }, $register.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        $items = $query->paginate(25)->withQueryString();
        $rows = $items->getCollection()->map(fn ($item) => $report->row($item));

        return view('gym.accounts.register', [
            'register' => $register, 'definition' => $definition, 'columns' => $columns, 'items' => $items, 'rows' => $rows,
            'selectedBranch' => $context->selected(), 'options' => $this->filterOptions($context),
            'balanceDue' => ($definition['balance'] ?? false) ? $report->balanceDue() : null,
        ]);
    }

    /**
     * Send WhatsApp Reminders: the balance due or expiry WhatsApp template to the picked subscriptions' members.
     */
    public function reminders(Request $request, string $register, BranchContext $context): RedirectResponse
    {
        $automation = ['balance-due-register' => 'balance_due', 'expired-membership-register' => 'after_expiry'][$register] ?? abort(404);
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer']], ['ids.required' => 'Select at least one subscription.']);
        $gym = $context->gymOrFail();
        if (! MessageCenter::whatsappConnected($gym)) {
            return back()->withErrors(['ids' => 'Link a WhatsApp number in the QR Manager to send reminders.']);
        }
        $subscriptions = (new AccountRegisters([], $context))->subscriptions()->whereKey($data['ids'])->with('member')->get();
        $sent = AutomaticMessages::remind($gym, $automation, $subscriptions);

        return back()->with('status', $sent.' WhatsApp '.Str::plural('reminder', $sent).' queued.');
    }

    /**
     * Export Incentives CSV: the recorded sessions in the filters, counted per trainer, to work out PT incentives.
     *
     * @param  Builder<Model>  $query
     */
    private function incentivesCsv(Builder $query): StreamedResponse
    {
        $totals = [];
        foreach ($query->lazy(500) as $session) {
            $name = $session->trainer?->name ?? 'No trainer';
            $totals[$name] ??= ['sessions' => 0, 'show' => 0, 'no_show' => 0, 'clients' => []];
            $totals[$name]['sessions']++;
            $totals[$name][$session->attended ? 'show' : 'no_show']++;
            $totals[$name]['clients'][$session->subscription?->enquiry_id] = true;
        }
        ksort($totals);

        return response()->streamDownload(function () use ($totals): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Trainer Name', 'Recorded Sessions', 'Client Show', 'Client No Show', 'Clients'], escape: '');
            foreach ($totals as $name => $total) {
                fputcsv($out, [Csv::safeCell($name), $total['sessions'], $total['show'], $total['no_show'], count($total['clients'])], escape: '');
            }
            fclose($out);
        }, 'session-incentives.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * The people, plans, services and coupons the register filters offer.
     *
     * @return array{people: array<int, string>, trainers: array<int, string>, plans: array<int, string>, services: array<string, string>, coupons: array<int, string>}
     */
    private function filterOptions(BranchContext $context): array
    {
        $gym = $context->gymOrFail();
        // A staff login only filters by the people of its own branches; the owner also sees former staff.
        $people = request()->user()?->hasRole(UserRole::Staff)
            ? $context->employees()->sortBy('name')->pluck('name', 'id')
            : $gym->staff()->orderBy('name')->pluck('name', 'id');
        if ($gym->owner) {
            $people->prepend($gym->owner->name, $gym->owner->id);
        }

        return [
            'people' => $people->all(),
            'trainers' => $gym->staff()->whereHas('trainerProfile', fn ($q) => $q->atBranches($context->branches()->pluck('id')))->orderBy('name')->pluck('name', 'id')->all(),
            'plans' => $context->availableIn($gym->membershipPlans())->orderBy('name')->pluck('name', 'id')->all(),
            'services' => MembershipPlanOptions::offered($gym),
            'coupons' => $context->availableIn($gym->coupons())->orderBy('name')->pluck('name', 'id')->all(),
            'batches' => Batch::query()->whereIn('branch_id', $context->inScope()->pluck('id'))->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    /**
     * A printable receipt, as Print Receipt opens on the reference panel.
     */
    public function receipt(AccountReceipt $receipt, BranchContext $context): View
    {
        $subscription = (new AccountRegisters([], $context))->subscriptions()->with(['member', 'branch'])->findOrFail($receipt->subscription_id);
        abort_unless($receipt->branch_id === $subscription->branch_id, 404);

        return view('gym.accounts.receipt', ['receipt' => $receipt->load('creator'), 'subscription' => $subscription]);
    }

    /**
     * The receipt as a web page, as See Invoice opens, with buttons to print it or download the PDF.
     */
    public function invoice(Subscription $subscription, BranchContext $context): View
    {
        $subscription = (new AccountRegisters([], $context))->subscriptions()->findOrFail($subscription->id);

        return view('pdf.subscription-receipt', [...SubscriptionReceipt::data($subscription), 'pdfUrl' => route('gym.accounts.subscriptions.receipt-pdf', $subscription)]);
    }

    /**
     * Download the receipt PDF, the same file members get on email and WhatsApp.
     */
    public function receiptPdf(Subscription $subscription, BranchContext $context): Response
    {
        $subscription = (new AccountRegisters([], $context))->subscriptions()->findOrFail($subscription->id);

        return self::pdfResponse($subscription);
    }

    public function show(Subscription $subscription, BranchContext $context): View
    {
        $s = (new AccountRegisters([], $context))->subscriptions()->with(['member', 'branch', 'membershipPlan', 'creator'])->findOrFail($subscription->id);

        $billReps = $context->employees()->pluck('name', 'id')->union($s->creator ? [$s->creator->id => $s->creator->name] : [])->all();
        $shareUrl = self::sharedInvoiceUrl($s);
        $whatsappUrl = $s->member->mobile ? 'https://wa.me/'.preg_replace('/\D+/', '', $s->member->country_code.$s->member->mobile).'?text='.rawurlencode(self::receiptMessage($s, $shareUrl)) : null;

        return view('gym.accounts.subscription', ['subscription' => $s, 'billReps' => $billReps, 'whatsappUrl' => $whatsappUrl, 'smsReady' => MessageCenter::smsConfigured($context->gymOrFail()), 'whatsappReady' => SubscriptionReceipt::whatsappReady($s), 'members' => (new AccountRegisters([], $context))->members()->where('branch_id', $s->branch_id)->orderBy('customer_first_name')->get(), 'plans' => $context->availableIn($context->gymOrFail()->membershipPlans(), collect([$s->branch_id]))->active()->orderBy('name')->get(), 'trainers' => $context->gymOrFail()->staff()->whereHas('trainerProfile', fn ($q) => $q->where('branch_id', $s->branch_id))->get(), 'sessions' => $s->accountSessions()->whereNull('deleted_at')->with('trainer')->orderByDesc('recorded_at')->get(), 'receipts' => AccountReceipt::query()->where('subscription_id', $s->id)->with('creator')->orderByDesc('paid_on')->get()]);
    }

    public function transaction(AccountTransactionRequest $request, Subscription $subscription, BranchContext $context, AccountTransactions $transactions): RedirectResponse
    {
        $permission = AccountOptions::operationPermission($request->validated('operation'));
        abort_if(app(StaffAccess::class)->isStaff() && ! app(StaffAccess::class)->has($permission), 403);
        $transactions->apply($subscription, $request->validated(), $context);
        if ($request->validated('operation') === 'payment') {
            SendSubscriptionReceipt::dispatchAfterResponse($subscription->id, $request->user()->id);
        }

        return back()->with('status', 'Account updated.');
    }

    public function details(Request $request, Subscription $subscription, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['tax_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'], 'balance_due_date' => ['nullable', 'date_format:Y-m-d'], 'sessions' => ['nullable', 'integer', 'between:0,9999'], 'is_trial' => ['sometimes', 'boolean'], 'is_course' => ['sometimes', 'boolean'], 'is_recurring' => ['sometimes', 'boolean'], 'next_payable_amount' => ['required_if:is_recurring,1', 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'], 'next_payable_date' => ['required_if:is_recurring,1', 'nullable', 'date_format:Y-m-d']]);
        DB::transaction(function () use ($data, $request, $subscription, $context): void {
            $s = (new AccountRegisters([], $context))->subscriptions()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            abort_if($s->archived_at || $s->cancelled_at, 422, 'Closed subscriptions cannot be edited.');
            if (isset($data['tax_amount']) && AccountTransactions::cents($data['tax_amount']) > AccountTransactions::cents($s->total_price)) {
                throw ValidationException::withMessages(['tax_amount' => 'Tax cannot exceed the total sale amount.']);
            }
            if (($data['sessions'] ?? 0) < $s->accountSessions()->whereNull('deleted_at')->count()) {
                throw ValidationException::withMessages(['sessions' => 'Session limit cannot be lower than the sessions already recorded.']);
            }
            $meta = $s->account_data ?? [];
            foreach (['tax_amount', 'balance_due_date', 'sessions', 'next_payable_amount', 'next_payable_date'] as $key) {
                $meta[$key] = $data[$key] ?? null;
            }
            foreach (['is_trial', 'is_course', 'is_recurring'] as $key) {
                $meta[$key] = $request->boolean($key);
            }
            $s->account_data = $meta;
            $s->save();
        });

        return back()->with('status', 'Billing details saved.');
    }

    public function deleteSession(AccountSession $session, BranchContext $context): RedirectResponse
    {
        DB::transaction(function () use ($session, $context): void {
            (new AccountRegisters([], $context))->subscriptions()->whereKey($session->subscription_id)->lockForUpdate()->firstOrFail();
            $record = AccountSession::query()->whereIn('branch_id', $context->branches()->pluck('id'))->lockForUpdate()->findOrFail($session->id);
            abort_if($record->deleted_at, 422, 'This session has already been deleted.');
            $record->deleted_at = now();
            $record->save();
        });

        return back()->with('status', 'Session moved to Deleted Session Register.');
    }

    public function editReceipt(Request $request, AccountReceipt $receipt, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'payment_mode' => ['required', Rule::in(array_keys(AccountOptions::PAYMENT_MODES))], 'note' => ['nullable', 'string', 'max:3000'], 'receipt_no' => ['nullable', 'string', 'max:40'], 'status' => ['sometimes', Rule::in(['paid', 'cancel'])]]);
        DB::transaction(function () use ($receipt, $context, $data): void {
            $s = (new AccountRegisters([], $context))->subscriptions()->whereKey($receipt->subscription_id)->lockForUpdate()->firstOrFail();
            abort_if($s->archived_at || $s->cancelled_at, 422, 'Closed subscriptions cannot be edited.');
            $r = AccountReceipt::query()->where('branch_id', $s->branch_id)->where('kind', 'payment')->whereNull('voided_at')->lockForUpdate()->findOrFail($receipt->id);
            $access = app(StaffAccess::class);
            abort_if($access->isStaff() && $r->paid_on->toDateString() !== $data['date'] && ! $access->has('subscriptions.receipt_date'), 403);
            abort_if($access->isStaff() && AccountTransactions::cents($r->amount) !== AccountTransactions::cents($data['amount']) && ! $access->has('subscriptions.receipt_price'), 403);
            $cancelled = ($data['status'] ?? 'paid') === 'cancel';
            $new = AccountTransactions::cents($s->paid_amount) - AccountTransactions::cents($r->amount) + ($cancelled ? 0 : AccountTransactions::cents($data['amount']));
            if ($new + AccountTransactions::cents($s->written_off) > AccountTransactions::cents($s->total_price)) {
                throw ValidationException::withMessages(['amount' => 'Receipt would exceed the bill amount.']);
            }
            $snapshot = (new AccountRegisters([], $context))->row($r)['cells'];
            $event = new AccountEvent(['occurred_on' => today(), 'data' => $snapshot]);
            $event->kind = 'receipt-register-log';
            $event->branch_id = $s->branch_id;
            $event->subscription_id = $s->id;
            $event->created_by = request()->user()->id;
            $event->save();
            $r->fill(['amount' => $data['amount'], 'paid_on' => $data['date'], 'payment_mode' => $data['payment_mode'], 'note' => $data['note'] ?? null]);
            $r->data = array_replace($r->data ?? [], ['receipt_no' => $data['receipt_no'] ?? null]);
            $r->voided_at = $cancelled ? now() : null;
            $r->save();
            $s->paid_amount = $new / 100;
            $s->payment_status = $new + AccountTransactions::cents($s->written_off) >= AccountTransactions::cents($s->total_price) ? 'paid' : 'pending';
            $s->save();
        });

        return back()->with('status', 'Receipt updated; the previous values are retained in Receipt Register Log.');
    }

    /**
     * Save the client and bill details panel of the billing page: contact details, note, IGST, Bill Rep and invoice date.
     */
    public function customer(Request $request, Subscription $subscription, BranchContext $context): RedirectResponse
    {
        $access = app(StaffAccess::class);
        abort_if($access->isStaff() && ! $access->has('subscriptions.edit'), 403);
        $billReps = $context->employees()->pluck('id')->push($subscription->created_by)->all();
        $data = $request->validate([
            'customer_email' => ['nullable', 'email', 'max:255'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:300'],
            'igst' => ['required', 'boolean'],
            'bill_rep_id' => ['required', 'integer', Rule::in($billReps)],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        DB::transaction(function () use ($data, $subscription, $context, $access): void {
            $s = (new AccountRegisters([], $context))->subscriptions()->with('member')->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            abort_if($s->archived_at || $s->cancelled_at, 422, 'Closed subscriptions cannot be edited.');
            abort_if($access->isStaff() && $s->created_by !== (int) $data['bill_rep_id'] && ! $access->has('subscriptions.bill_rep'), 403);
            abort_if($access->isStaff() && $s->invoice_date?->toDateString() !== $data['invoice_date'] && ! $access->has('subscriptions.edit_date'), 403);
            $s->member->fill(['customer_email' => $data['customer_email'] ?? null, 'date_of_birth' => $data['date_of_birth'] ?? null, 'address_line_1' => $data['address_line_1'] ?? null])->save();
            $meta = $s->account_data ?? [];
            $meta['note'] = $data['note'] ?? null;
            $meta['igst'] = (bool) $data['igst'];
            $s->account_data = $meta;
            $s->invoice_date = $data['invoice_date'];
            $s->created_by = (int) $data['bill_rep_id'];
            $s->save();
        });

        return back()->with('status', 'Bill details saved.');
    }

    /**
     * The Edit Subscription dialog of the member profile: dates, trainers, sessions and invoice details.
     */
    public function update(Request $request, Subscription $subscription, BranchContext $context): RedirectResponse
    {
        $access = app(StaffAccess::class);
        abort_if($access->isStaff() && ! $access->has('subscriptions.edit'), 403);
        $branchTrainerIds = TrainerProfile::query()->atBranches([$subscription->branch_id])->pluck('user_id');
        $current = $subscription->account_data ?? [];
        $trainerIds = $context->trainers()->pluck('id')->intersect($branchTrainerIds)
            ->merge(array_filter([$current['trainer_id'] ?? null, ...($current['secondary_trainer_ids'] ?? [])]))->map(fn ($id): int => (int) $id)->unique()->values()->all();
        $data = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'trainer_id' => ['nullable', 'integer', Rule::in($trainerIds)],
            'secondary_trainer_ids' => ['nullable', 'array', 'max:20'],
            'secondary_trainer_ids.*' => ['integer', Rule::in($trainerIds)],
            'sessions' => ['nullable', 'integer', 'between:0,9999'],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'invoice_no' => ['nullable', 'string', 'max:40'],
        ]);

        DB::transaction(function () use ($data, $subscription, $context, $access): void {
            $s = (new AccountRegisters([], $context))->subscriptions()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            abort_if($s->archived_at || $s->cancelled_at, 422, 'Closed subscriptions cannot be edited.');
            $datesChanged = $s->start_date->toDateString() !== $data['start_date'] || $s->end_date->toDateString() !== $data['end_date'] || $s->invoice_date?->toDateString() !== $data['invoice_date'];
            abort_if($access->isStaff() && $datesChanged && ! $access->has('subscriptions.edit_date'), 403);
            if (($data['sessions'] ?? 0) > 0 && $data['sessions'] < $s->accountSessions()->whereNull('deleted_at')->count()) {
                throw ValidationException::withMessages(['sessions' => 'Session limit cannot be lower than the sessions already recorded.']);
            }
            $s->fill(['start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'invoice_date' => $data['invoice_date']]);
            $s->account_data = array_replace($s->account_data ?? [], [
                'trainer_id' => $data['trainer_id'] ?? null,
                'secondary_trainer_ids' => array_values(array_unique(array_map('intval', $data['secondary_trainer_ids'] ?? []))),
                'sessions' => $data['sessions'] ?? null,
                'invoice_no' => $data['invoice_no'] ?? null,
            ]);
            $s->save();
        });

        return back()->with('status', 'Subscription updated.');
    }

    /**
     * Send the receipt to the member: the PDF by email or WhatsApp, or a link to it by SMS.
     */
    public function share(Request $request, Subscription $subscription, BranchContext $context): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(['email', 'whatsapp', 'sms'])],
            'template_id' => ['required_if:channel,sms', 'nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
        ], ['template_id.regex' => 'MSG91 template IDs have only letters and digits.']);
        $s = (new AccountRegisters([], $context))->subscriptions()->with(['member', 'branch'])->findOrFail($subscription->id);
        $gym = $context->gymOrFail();
        $url = self::sharedInvoiceUrl($s);

        if ($data['channel'] === 'email') {
            $problem = SubscriptionReceipt::email($s);

            return $problem === null
                ? back()->with('status', 'Receipt PDF emailed to '.$s->member->customer_email.'.')
                : back()->withErrors(['channel' => $problem]);
        }
        if ($data['channel'] === 'whatsapp') {
            $problem = SubscriptionReceipt::whatsapp($s, $request->user(), 'MANUAL');

            return $problem === null
                ? back()->with('status', 'WhatsApp receipt PDF queued.')
                : back()->withErrors(['channel' => $problem]);
        }

        $recipients = MessageCenter::clientRecipients(collect([$s->member]));
        if ($recipients->isEmpty()) {
            return back()->withErrors(['channel' => 'This client has no valid mobile number.']);
        }
        if (! MessageCenter::smsConfigured($gym)) {
            return back()->withErrors(['channel' => 'Save your MSG91 settings before sending SMS.']);
        }
        $message = self::receiptMessage($s, $url);
        MessageCenter::queue($gym, 'sms', 'MANUAL', $recipients, $message, ['template_id' => $data['template_id'], 'variables' => ['name' => $s->member->customer_name, 'plan' => $s->plan_name, 'amount' => $s->total_price, 'link' => $url]], $request->user());

        return back()->with('status', 'SMS receipt queued.');
    }

    /**
     * The invoice behind a shared receipt link; the signature is the only access check.
     */
    public function sharedInvoice(Subscription $subscription): View
    {
        abort_if($subscription->archived_at !== null, 404);

        return view('pdf.subscription-receipt', [...SubscriptionReceipt::data($subscription), 'pdfUrl' => URL::signedRoute('invoices.shared-pdf', $subscription)]);
    }

    /**
     * The receipt PDF behind a shared receipt link; the signature is the only access check.
     */
    public function sharedReceiptPdf(Subscription $subscription): Response
    {
        abort_if($subscription->archived_at !== null, 404);

        return self::pdfResponse($subscription);
    }

    private static function pdfResponse(Subscription $subscription): Response
    {
        return response(SubscriptionReceipt::pdf($subscription), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.SubscriptionReceipt::filename($subscription).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * A link to the invoice that works without signing in, as the receipt link sent to members.
     */
    public static function sharedInvoiceUrl(Subscription $subscription): string
    {
        return URL::signedRoute('invoices.shared', $subscription);
    }

    /**
     * The receipt message sent on WhatsApp or SMS, as the reference panel words it.
     */
    public static function receiptMessage(Subscription $subscription, string $url): string
    {
        return 'Dear '.$subscription->member->customer_name.",\n\nThanks for subscribing '".$subscription->plan_name."', Your Total Billing Amount is Rs. ".number_format((float) $subscription->total_price, 2, '.', '')
            .". You can find your receipt by clicking on the link :\n".$url."\nFeel free to contact us in case of any queries.";
    }
}
