<?php

namespace App\Support;

use App\Http\Controllers\Gym\AccountRegisterController;
use App\Mail\SubscriptionReceiptMail;
use App\Models\AccountReceipt;
use App\Models\Branch;
use App\Models\FitnessCenterSetting;
use App\Models\MessagingAccount;
use App\Models\Subscription;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * The membership receipt: its PDF (gym logo, fitness center photo, plan, payments and balance) and sending it to the
 * member on email and WhatsApp, automatically on a new membership, a renewal or a payment, or by hand.
 */
class SubscriptionReceipt
{
    /** The private disk that keeps the gym logo and the fitness center photos. */
    public const string DISK = 'local';

    /** The profile key of a branch's "send the receipt automatically" switch, on unless turned off. */
    public const string AUTO_SEND = 'auto_send_receipt';

    /**
     * Everything the receipt shows.
     *
     * @return array<string, mixed>
     */
    public static function data(Subscription $subscription): array
    {
        $subscription->loadMissing(['member', 'branch.gym', 'creator', 'membershipPlan']);
        $branch = $subscription->branch;
        $profile = $branch->profile ?? [];
        $tax = (float) ($subscription->account_data['tax_amount'] ?? 0);
        $total = (float) $subscription->total_price;
        $mrp = (float) ($subscription->account_data['plan_price'] ?? $subscription->membershipPlan?->price ?? $total);
        $paid = (float) $subscription->paid_amount;
        $balance = max(0, $total - $paid - (float) $subscription->written_off);
        $payments = self::payments($subscription);
        $terms = trim((string) (FitnessCenterSetting::query()->where('branch_id', $branch->id)->first()?->settings['settings']['enrollment_terms'] ?? ''));

        return [
            'subscription' => $subscription,
            'member' => $subscription->member,
            'gymName' => $branch->gym->name,
            'branchName' => $branch->name,
            'logo' => self::image($branch->logo_path ?? $branch->gym->logo_path),
            'photo' => self::image($branch->photo_path),
            'address' => self::address($branch),
            'phone' => $branch->phone,
            'email' => $profile['email'] ?? null,
            'gstNumber' => ! empty($profile['gst_registered']) ? ($profile['gst_number'] ?? null) : null,
            'memberCode' => $subscription->member->legacy_code ?: $subscription->member->code,
            'memberPhone' => trim(($subscription->member->country_code ? $subscription->member->country_code.' ' : '').$subscription->member->mobile),
            'receiptNumber' => $subscription->account_data['invoice_no'] ?? $subscription->invoice_number,
            'transactionNumber' => $payments->last()['number'] ?? null,
            'receiptDate' => ($subscription->invoice_date ?? $subscription->created_at)?->format('d-m-Y'),
            'receiptTime' => $subscription->created_at?->timezone(AutomaticMessages::TIMEZONE)->format('h:i a'),
            'status' => match (true) {
                $balance <= 0 => 'Paid',
                $paid > 0 => 'Partially Paid',
                default => 'Unpaid',
            },
            'mrp' => $mrp,
            'discount' => max(0, $mrp - $total),
            'netPrice' => $total - $tax,
            'tax' => $tax,
            'total' => $total,
            'paid' => $paid,
            'writtenOff' => (float) $subscription->written_off,
            'balance' => $balance,
            'payments' => $payments,
            'amountInWords' => AmountInWords::rupees($total),
            'collectedBy' => $subscription->creator?->name ?? $branch->gym->name,
            'terms' => $terms === '' ? [] : array_values(array_filter(array_map(fn (string $line): string => trim(preg_replace('/^\s*\d+[.)]\s*/', '', $line)), preg_split('/\R/', $terms)))),
        ];
    }

    /**
     * The receipt as a PDF file.
     */
    public static function pdf(Subscription $subscription): string
    {
        return Pdf::loadView('pdf.subscription-receipt', self::data($subscription))->setPaper('a4')->output();
    }

    public static function filename(Subscription $subscription): string
    {
        return 'Receipt-'.preg_replace('/[^A-Za-z0-9-]+/', '-', (string) ($subscription->account_data['invoice_no'] ?? $subscription->invoice_number)).'.pdf';
    }

    /**
     * Whether the branch sends receipts on its own after a membership is added, renewed or paid.
     */
    public static function sendsAutomatically(Branch $branch): bool
    {
        return (bool) (($branch->profile ?? [])[self::AUTO_SEND] ?? true);
    }

    /**
     * Whether the branch can send third-party WhatsApp: its own linked phones or an UltraMsg instance.
     */
    public static function whatsappReady(Subscription $subscription): bool
    {
        $account = MessagingAccount::sendingFor($subscription->branch->gym_id, 'ultramsg', $subscription->branch_id);

        return $account !== null && (($account->credential('token') !== null && filled($account->setting('instance_id'))) || $account->usesOwnPhones());
    }

    /**
     * Email the receipt PDF to the member.
     *
     * @return string|null why it could not be sent, or null when it was
     */
    public static function email(Subscription $subscription): ?string
    {
        $subscription->loadMissing(['member', 'branch.gym']);
        $address = (string) $subscription->member->customer_email;
        if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            return 'Add the client\'s email address before emailing the receipt.';
        }

        try {
            BranchMailer::send($subscription->branch, $address, new SubscriptionReceiptMail($subscription, AccountRegisterController::sharedInvoiceUrl($subscription)));
        } catch (TransportExceptionInterface) {
            return 'The email server could not send the receipt. Check the Email Manager settings and try again.';
        }

        return null;
    }

    /**
     * Queue the receipt PDF to the member's WhatsApp, with the receipt message as its caption.
     *
     * @return string|null why it could not be queued, or null when it was
     */
    public static function whatsapp(Subscription $subscription, User $sender, string $source): ?string
    {
        $subscription->loadMissing(['member', 'branch.gym']);
        if (! self::whatsappReady($subscription)) {
            return 'Link a WhatsApp number in the QR Manager, or use Send Whatsapp to open the chat yourself.';
        }
        $recipients = MessageCenter::clientRecipients(collect([$subscription->member]));
        if ($recipients->isEmpty()) {
            return 'This client has no valid mobile number.';
        }
        $message = AccountRegisterController::receiptMessage($subscription, AccountRegisterController::sharedInvoiceUrl($subscription));
        MessageCenter::queue($subscription->branch->gym, 'whatsapp', $source, $recipients, $message, ['document' => ['type' => 'subscription-receipt', 'subscription_id' => $subscription->id]], $sender);

        return null;
    }

    /**
     * Send the receipt on every channel the member and the branch have, as done after a membership is added,
     * renewed or paid. Problems are reported, never thrown, so the bill itself is never affected.
     */
    public static function sendAutomatically(Subscription $subscription, User $sender): void
    {
        $subscription->loadMissing(['member', 'branch.gym']);
        if (! self::sendsAutomatically($subscription->branch)) {
            return;
        }

        try {
            if (filled($subscription->member->customer_email)) {
                self::email($subscription);
            }
            if (self::whatsappReady($subscription)) {
                self::whatsapp($subscription, $sender, 'AUTOMATION');
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * The PDF for a logged WhatsApp message that carries a receipt.
     *
     * @param  array<string, mixed>|null  $payload
     * @return array{filename: string, contents: string}|null
     */
    public static function documentFor(?array $payload): ?array
    {
        if (($payload['document']['type'] ?? null) !== 'subscription-receipt') {
            return null;
        }
        $subscription = Subscription::query()->find($payload['document']['subscription_id'] ?? 0);

        return $subscription === null ? null : ['filename' => self::filename($subscription), 'contents' => self::pdf($subscription)];
    }

    /**
     * The payments (and refunds) recorded against the subscription, oldest first.
     *
     * @return Collection<int, array{date: string, number: string, mode: string, net: float, amount: float}>
     */
    private static function payments(Subscription $subscription): Collection
    {
        return AccountReceipt::query()->where('subscription_id', $subscription->id)->whereNull('voided_at')
            ->where(fn ($query) => $query->whereNull('kind')->orWhereIn('kind', ['payment', 'refund']))
            ->orderBy('paid_on')->orderBy('id')->get()
            ->map(fn (AccountReceipt $receipt): array => [
                'date' => $receipt->paid_on->format('d-m-Y'),
                'number' => (string) ($receipt->data['receipt_no'] ?? 'REC-'.str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT)),
                'mode' => AccountOptions::PAYMENT_MODES[$receipt->payment_mode] ?? (string) $receipt->payment_mode,
                'net' => (float) $receipt->amount - (float) ($receipt->data['receipt_tax'] ?? 0),
                'amount' => (float) $receipt->amount,
            ]);
    }

    private static function address(Branch $branch): string
    {
        $profile = $branch->profile ?? [];
        $lines = filled($profile['billing_address_one'] ?? null)
            ? [$profile['billing_address_one'], $profile['billing_address_two'] ?? null, $profile['billing_city'] ?? null, $profile['billing_pincode'] ?? null, $profile['billing_state'] ?? null, $profile['billing_country'] ?? null]
            : [$profile['address_line1'] ?? null, $profile['address_line2'] ?? null, $profile['locality'] ?? null, $branch->city, $profile['pincode'] ?? null, $profile['state'] ?? null, $profile['country'] ?? null];

        return collect($lines)->filter(fn (mixed $line): bool => filled($line))->implode(', ') ?: (string) $branch->address;
    }

    /**
     * A stored picture as a data URI the PDF can show.
     */
    private static function image(?string $path): ?string
    {
        if ($path === null || ! Storage::disk(self::DISK)->exists($path)) {
            return null;
        }

        return 'data:'.(Storage::disk(self::DISK)->mimeType($path) ?: 'image/png').';base64,'.base64_encode((string) Storage::disk(self::DISK)->get($path));
    }
}
