<?php

use App\Enums\UserRole;
use App\Http\Controllers\Gym\AccountRegisterController;
use App\Mail\SubscriptionReceiptMail;
use App\Models\AccountReceipt;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\StaffAccessControl;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(now()->setDate(2026, 12, 24)->setTime(15, 0));
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->member = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'BillingBen', 'customer_email' => 'ben@example.com']);
    $this->subscription = Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $this->member->id, 'created_by' => $this->gym->owner->id, 'paid_amount' => 0, 'total_price' => 2000, 'payment_status' => 'pending']);
    $this->actingAs($this->gym->owner);
});

/**
 * Record a payment on the test subscription and return its receipt.
 */
function billingPayment(Subscription $subscription, int|string $amount): AccountReceipt
{
    test()->post(route('gym.accounts.subscriptions.transaction', $subscription), ['operation' => 'payment', 'operation_token' => (string) Str::uuid(), 'date' => today()->toDateString(), 'amount' => $amount, 'payment_mode' => 'CH'])->assertSessionHasNoErrors();

    return AccountReceipt::query()->latest('id')->firstOrFail();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function billDetailsForm(array $overrides = []): array
{
    return array_replace(['customer_email' => 'new@example.com', 'date_of_birth' => '1990-05-04', 'address_line_1' => 'Station Road', 'note' => 'Paid at desk', 'igst' => '1', 'bill_rep_id' => test()->gym->owner->id, 'invoice_date' => '2026-12-20'], $overrides);
}

test('the billing page shows the price summary and receipt sharing actions', function () {
    $this->get(route('gym.accounts.subscriptions.show', $this->subscription))
        ->assertOk()
        ->assertSee('Total Balance Amount')
        ->assertSee('Email Receipt')
        ->assertSee('Send Whatsapp')
        ->assertSee('Edit Bill Amount')
        ->assertSee('Save Bill Details');
});

test('bill details save the client contact, note, IGST, bill rep and invoice date', function () {
    $trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();
    TrainerProfile::factory()->for($trainer)->create(['branch_id' => $this->branch->id]);

    $this->put(route('gym.accounts.subscriptions.customer', $this->subscription), billDetailsForm(['bill_rep_id' => $trainer->id]))->assertSessionHasNoErrors();

    $subscription = $this->subscription->fresh();
    expect($subscription->created_by)->toBe($trainer->id)
        ->and($subscription->invoice_date->toDateString())->toBe('2026-12-20')
        ->and($subscription->account_data)->toMatchArray(['note' => 'Paid at desk', 'igst' => true])
        ->and($this->member->fresh()->only(['customer_email', 'address_line_1']))->toBe(['customer_email' => 'new@example.com', 'address_line_1' => 'Station Road']);
});

test('bill details reject a bill rep from another gym', function () {
    $outsider = User::factory()->create();

    $this->put(route('gym.accounts.subscriptions.customer', $this->subscription), billDetailsForm(['bill_rep_id' => $outsider->id]))->assertSessionHasErrors('bill_rep_id');

    expect($this->subscription->fresh()->created_by)->toBe($this->gym->owner->id);
});

test('editing the bill amount cannot go below what is already paid', function () {
    billingPayment($this->subscription, 1500);
    $url = route('gym.accounts.subscriptions.transaction', $this->subscription);

    $this->post($url, ['operation' => 'bill-amount', 'operation_token' => (string) Str::uuid(), 'date' => today()->toDateString(), 'new_price' => 1400])->assertSessionHasErrors('new_price');
    $this->post($url, ['operation' => 'bill-amount', 'operation_token' => (string) Str::uuid(), 'date' => today()->toDateString(), 'new_price' => 1500])->assertSessionHasNoErrors();

    expect($this->subscription->fresh()->only(['total_price', 'payment_status']))->toBe(['total_price' => '1500.00', 'payment_status' => 'paid']);
});

test('cancelling a subscription cancels only the ticked receipts', function () {
    $cancelled = billingPayment($this->subscription, 500);
    $kept = billingPayment($this->subscription, 700);

    $this->post(route('gym.accounts.subscriptions.transaction', $this->subscription), ['operation' => 'cancel', 'operation_token' => (string) Str::uuid(), 'date' => today()->toDateString(), 'note' => 'Moved away', 'receipt_ids' => [$cancelled->id]])->assertSessionHasNoErrors();

    expect($cancelled->fresh()->voided_at)->not->toBeNull()
        ->and($kept->fresh()->voided_at)->toBeNull()
        ->and($this->subscription->fresh()->paid_amount)->toBe('700.00');
});

test('a receipt keeps its own number and can be cancelled from the edit dialog', function () {
    $receipt = billingPayment($this->subscription, 900);
    $url = route('gym.accounts.receipts.update', $receipt);

    $this->put($url, ['receipt_no' => 'RC-42', 'amount' => 900, 'date' => '2026-12-24', 'payment_mode' => 'UPI', 'status' => 'paid'])->assertSessionHasNoErrors();
    expect($receipt->fresh()->data['receipt_no'])->toBe('RC-42');
    $this->get(route('gym.accounts.subscriptions.show', $this->subscription))->assertSee('RC-42');

    $this->put($url, ['receipt_no' => 'RC-42', 'amount' => 900, 'date' => '2026-12-24', 'payment_mode' => 'UPI', 'status' => 'cancel'])->assertSessionHasNoErrors();
    expect($receipt->fresh()->voided_at)->not->toBeNull()
        ->and($this->subscription->fresh()->paid_amount)->toBe('0.00');
});

test('staff need the receipt price permission to change a receipt amount', function () {
    $receipt = billingPayment($this->subscription, 900);
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['subscriptions.payments', 'subscriptions.billing']], 'menu_access' => ['receptionist' => ['Subscriptions Register']]]);

    $this->actingAs($staff)->put(route('gym.accounts.receipts.update', $receipt), ['amount' => 800, 'date' => '2026-12-24', 'payment_mode' => 'CH'])->assertForbidden();

    expect($receipt->fresh()->amount)->toBe('900.00');
});

test('email receipt sends the member a link that opens without signing in', function () {
    Mail::fake();

    $this->post(route('gym.accounts.subscriptions.share', $this->subscription), ['channel' => 'email'])->assertSessionHasNoErrors();

    Mail::assertSent(SubscriptionReceiptMail::class, fn (SubscriptionReceiptMail $mail): bool => $mail->hasTo('ben@example.com'));
    $url = AccountRegisterController::sharedInvoiceUrl($this->subscription);
    auth()->logout();
    $this->get($url)->assertOk()->assertSee($this->subscription->invoice_number);
    $this->get(route('invoices.shared', $this->subscription))->assertForbidden();
});

test('email receipt asks for an email address when the member has none', function () {
    Mail::fake();
    $this->member->update(['customer_email' => null]);

    $this->post(route('gym.accounts.subscriptions.share', $this->subscription), ['channel' => 'email'])->assertSessionHasErrors('channel');

    Mail::assertNothingSent();
});

test('another gym cannot share or edit this subscription', function () {
    $this->actingAs(Gym::factory()->create()->owner);

    $this->post(route('gym.accounts.subscriptions.share', $this->subscription), ['channel' => 'email'])->assertNotFound();
    $this->put(route('gym.accounts.subscriptions.customer', $this->subscription), billDetailsForm())->assertNotFound();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function editSubscriptionForm(Subscription $subscription, array $overrides = []): array
{
    return array_replace(['start_date' => $subscription->start_date->toDateString(), 'end_date' => $subscription->end_date->toDateString(), 'invoice_date' => $subscription->invoice_date->toDateString(), 'sessions' => 12, 'invoice_no' => 'RC/2026/7'], $overrides);
}

test('edit subscription saves the dates, trainers, sessions and invoice number', function () {
    $trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();
    TrainerProfile::factory()->for($trainer)->create(['branch_id' => $this->branch->id]);

    $this->put(route('gym.accounts.subscriptions.update', $this->subscription), editSubscriptionForm($this->subscription, ['start_date' => '2026-12-01', 'end_date' => '2027-02-28', 'trainer_id' => $trainer->id, 'secondary_trainer_ids' => [$trainer->id]]))->assertSessionHasNoErrors();

    $subscription = $this->subscription->fresh();
    expect($subscription->end_date->toDateString())->toBe('2027-02-28')
        ->and($subscription->account_data)->toMatchArray(['trainer_id' => $trainer->id, 'secondary_trainer_ids' => [$trainer->id], 'sessions' => 12, 'invoice_no' => 'RC/2026/7']);
});

test('edit subscription rejects an end date before the start and a trainer from another gym', function () {
    $outsider = User::factory()->role(UserRole::Trainer)->create();

    $this->put(route('gym.accounts.subscriptions.update', $this->subscription), editSubscriptionForm($this->subscription, ['start_date' => '2026-12-10', 'end_date' => '2026-12-01', 'trainer_id' => $outsider->id]))
        ->assertSessionHasErrors(['end_date', 'trainer_id']);
});

test('staff without the edit date permission cannot move the subscription dates', function () {
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['subscriptions.edit']], 'menu_access' => ['receptionist' => []]]);
    $original = $this->subscription->end_date->toDateString();

    $this->actingAs($staff)->put(route('gym.accounts.subscriptions.update', $this->subscription), editSubscriptionForm($this->subscription, ['end_date' => '2027-06-30']))->assertForbidden();
    $this->put(route('gym.accounts.subscriptions.update', $this->subscription), editSubscriptionForm($this->subscription))->assertSessionHasNoErrors();

    expect($this->subscription->fresh()->end_date->toDateString())->toBe($original);
});
