<?php

use App\Http\Controllers\Gym\AccountRegisterController;
use App\Jobs\SendLoggedMessage;
use App\Jobs\SendSubscriptionReceipt;
use App\Mail\SubscriptionReceiptMail;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\FitnessCenterSetting;
use App\Models\Gym;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\StaffAccessControl;
use App\Models\Subscription;
use App\Support\SubscriptionReceipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 24)->setTime(15, 0));
    Storage::fake('local');
    $this->gym = Gym::factory()->create(['name' => 'Red Cross Gym']);
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj', 'phone' => '8469342890', 'profile' => ['email' => 'desk@example.com', 'address_line1' => '2nd Floor, Kohinoor Avenue']]);
    $this->member = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'Siddharth', 'customer_last_name' => 'Thakor', 'customer_email' => 'sid@example.com', 'country_code' => '+91', 'mobile' => '9106566521']);
    $this->subscription = Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $this->member->id, 'created_by' => $this->gym->owner->id, 'plan_name' => '3 MONTH', 'total_price' => 4500, 'paid_amount' => 0, 'payment_status' => 'pending', 'account_data' => ['plan_price' => 5000]]);
    $this->actingAs($this->gym->owner);
});

/**
 * Record a payment on a subscription.
 */
function receiptPayment(Subscription $subscription, int $amount, string $mode = 'CH'): void
{
    test()->post(route('gym.accounts.subscriptions.transaction', $subscription), ['operation' => 'payment', 'operation_token' => (string) Str::uuid(), 'date' => today()->toDateString(), 'amount' => $amount, 'payment_mode' => $mode])->assertSessionHasNoErrors();
}

test('the receipt shows the gym, member, plan, every payment, the balance and the terms', function () {
    receiptPayment($this->subscription, 3000, 'UPI');
    receiptPayment($this->subscription, 1500);
    FitnessCenterSetting::factory()->create(['branch_id' => $this->branch->id, 'settings' => ['settings' => ['enrollment_terms' => "1. Membership rates can be revised by the management.\n2. No membership is refundable."]]]);

    $this->get(route('gym.accounts.subscriptions.invoice', $this->subscription))
        ->assertOk()
        ->assertSeeInOrder(['Red Cross Gym', 'Sardar Ganj', '2nd Floor, Kohinoor Avenue', '8469342890', 'desk@example.com'])
        ->assertSeeInOrder(['Billed To (Member):', 'Siddharth Thakor', '+91 9106566521', $this->member->code, 'sid@example.com'])
        ->assertSeeInOrder(['Receipt Number :', $this->subscription->invoice_number, 'Payment Status :', 'Paid'])
        ->assertSeeInOrder(['3 MONTH', '5000.00', 'Rs. 4500.00', 'Rs. 500.00', 'Rs. 4500.00'])
        ->assertSeeInOrder(['Payment Details', 'Rs. 3000.00', 'Rs. 1500.00', 'Total', 'Rs. 4500.00'])
        ->assertSeeInOrder(['Balance', 'Rs. 0.00'])
        ->assertSee('Total Amount In Words : Rupees Four Thousand Five Hundred Only')
        ->assertSeeInOrder(['Collected by &amp; Signature', $this->gym->owner->name], false)
        ->assertSeeInOrder(['Terms &amp; Conditions:', '1. Membership rates can be revised by the management.', '2. No membership is refundable.'], false);
});

test('a partly paid receipt shows what is still due', function () {
    receiptPayment($this->subscription, 1000);

    $this->get(route('gym.accounts.subscriptions.invoice', $this->subscription))
        ->assertSeeInOrder(['Payment Status :', 'Partially Paid'])
        ->assertSeeInOrder(['Paid', 'Rs. 1000.00', 'Balance', 'Rs. 3500.00'])
        ->assertDontSee('Terms &amp; Conditions:', false);
});

test('the receipt pdf downloads for the gym and through the signed member link only', function () {
    $this->get(route('gym.accounts.subscriptions.receipt-pdf', $this->subscription))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="Receipt-'.$this->subscription->invoice_number.'.pdf"')
        ->assertSee('%PDF', false);

    $signed = URL::signedRoute('invoices.shared-pdf', $this->subscription);
    auth()->logout();
    $this->get($signed)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('invoices.shared-pdf', $this->subscription))->assertForbidden();

    $foreign = Subscription::factory()->create();
    $this->actingAs($this->gym->owner)->get(route('gym.accounts.subscriptions.receipt-pdf', $foreign))->assertNotFound();
});

test('the member link shows the receipt with a button to download the pdf', function () {
    $url = AccountRegisterController::sharedInvoiceUrl($this->subscription);
    auth()->logout();

    $this->get($url)->assertOk()->assertSee('Siddharth Thakor')->assertSee('Download PDF')->assertSee('/invoices/'.$this->subscription->id.'/pdf?', false);
});

test('the emailed receipt has the pdf attached', function () {
    Mail::fake();

    $this->post(route('gym.accounts.subscriptions.share', $this->subscription), ['channel' => 'email'])
        ->assertSessionHas('status', 'Receipt PDF emailed to sid@example.com.');

    Mail::assertSent(SubscriptionReceiptMail::class, function (SubscriptionReceiptMail $mail): bool {
        $attachment = $mail->attachments()[0];

        return $mail->hasTo('sid@example.com') && $attachment->as === 'Receipt-'.$this->subscription->invoice_number.'.pdf' && $attachment->mime === 'application/pdf';
    });
});

test('sending the receipt on whatsapp queues the pdf with the receipt message', function () {
    Queue::fake();
    MessagingAccount::factory()->ultraMsg()->for($this->gym)->create();

    $this->post(route('gym.accounts.subscriptions.share', $this->subscription), ['channel' => 'whatsapp'])
        ->assertSessionHas('status', 'WhatsApp receipt PDF queued.');

    $log = MessageLog::sole();
    expect($log->recipient)->toBe('919106566521')
        ->and($log->payload['document'])->toBe(['type' => 'subscription-receipt', 'subscription_id' => $this->subscription->id])
        ->and($log->body)->toContain('Thanks for subscribing \'3 MONTH\'');
});

test('whatsapp receipts ask for a linked number first', function () {
    $this->post(route('gym.accounts.subscriptions.share', $this->subscription), ['channel' => 'whatsapp'])->assertSessionHasErrors('channel');

    expect(MessageLog::count())->toBe(0);
});

test('a recorded payment sends the receipt once the page is answered, other operations do not', function () {
    Bus::fake([SendSubscriptionReceipt::class]);

    receiptPayment($this->subscription, 1000);
    Bus::assertDispatchedAfterResponse(SendSubscriptionReceipt::class, fn (SendSubscriptionReceipt $job): bool => $job->subscriptionId === $this->subscription->id && $job->senderId === $this->gym->owner->id);

    Bus::fake([SendSubscriptionReceipt::class]);
    $this->post(route('gym.accounts.subscriptions.transaction', $this->subscription), ['operation' => 'refund', 'operation_token' => (string) Str::uuid(), 'date' => today()->toDateString(), 'amount' => 200, 'payment_mode' => 'CH', 'note' => 'Paid twice'])->assertSessionHasNoErrors();
    Bus::assertNotDispatchedAfterResponse(SendSubscriptionReceipt::class);
});

test('the automatic receipt goes to the member email and whatsapp', function () {
    Mail::fake();
    Queue::fake();
    MessagingAccount::factory()->ultraMsg()->for($this->gym)->create();

    (new SendSubscriptionReceipt($this->subscription->id, $this->gym->owner->id))->handle();

    Mail::assertSent(SubscriptionReceiptMail::class, fn (SubscriptionReceiptMail $mail): bool => $mail->hasTo('sid@example.com'));
    expect(MessageLog::sole())->source->toBe('AUTOMATION')->payload->toHaveKey('document');
});

test('the automatic receipt skips what the member or branch does not have, and can be turned off', function () {
    Mail::fake();
    Queue::fake();
    $this->member->update(['customer_email' => null]);

    (new SendSubscriptionReceipt($this->subscription->id, $this->gym->owner->id))->handle();
    Mail::assertNothingSent();
    expect(MessageLog::count())->toBe(0);

    $this->member->update(['customer_email' => 'sid@example.com']);
    MessagingAccount::factory()->ultraMsg()->for($this->gym)->create();
    $this->branch->update(['profile' => [...$this->branch->profile, SubscriptionReceipt::AUTO_SEND => false]]);

    (new SendSubscriptionReceipt($this->subscription->id, $this->gym->owner->id))->handle();
    Mail::assertNothingSent();
    expect(MessageLog::count())->toBe(0);
});

test('ultramsg sends a receipt message as a pdf document with the message as caption', function () {
    Http::fake(['api.ultramsg.com/*' => Http::response(['sent' => 'true', 'id' => 77])]);
    $account = MessagingAccount::factory()->ultraMsg()->for($this->gym)->create();
    $log = MessageLog::factory()->for($this->gym)->create(['channel' => 'whatsapp', 'provider' => 'ultramsg', 'status' => 'QUEUED', 'credits' => 0, 'recipient' => '919106566521', 'body' => 'Your receipt', 'payload' => ['document' => ['type' => 'subscription-receipt', 'subscription_id' => $this->subscription->id]]]);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh()->status)->toBe('SENT');
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/messages/document')
        && $request['token'] === $account->credential('token')
        && $request['filename'] === 'Receipt-'.$this->subscription->invoice_number.'.pdf'
        && $request['caption'] === 'Your receipt'
        && str_starts_with(base64_decode($request['document']), '%PDF'));
});

test('the owner uploads the gym logo, a branch logo and a fitness center photo for the receipt', function () {
    $this->put(route('gym.fitness-center.centers.receipt.update', $this->branch), [
        'gym_logo' => UploadedFile::fake()->image('logo.png', 900, 300),
        'photo' => UploadedFile::fake()->image('gym.jpg', 1200, 1200),
        'auto_send_receipt' => '1',
    ])->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.show', $this->branch).'#receipt');

    $gymLogo = $this->gym->fresh()->logo_path;
    $photo = $this->branch->fresh()->photo_path;
    Storage::disk('local')->assertExists([$gymLogo, $photo]);
    expect(getimagesizefromstring(Storage::disk('local')->get($gymLogo)))->toMatchArray([600, 200])
        ->and(getimagesizefromstring(Storage::disk('local')->get($photo)))->toMatchArray([1600, 400]);

    $data = SubscriptionReceipt::data($this->subscription->fresh());
    expect($data['logo'])->toStartWith('data:image/png;base64,')->and($data['photo'])->toStartWith('data:image/jpeg;base64,');

    $this->put(route('gym.fitness-center.centers.receipt.update', $this->branch), ['logo' => UploadedFile::fake()->image('branch.png', 200, 100)])->assertSessionHasNoErrors();
    expect(SubscriptionReceipt::data($this->subscription->fresh())['logo'])->toBe('data:image/png;base64,'.base64_encode(Storage::disk('local')->get($this->branch->fresh()->logo_path)));

    $this->get(route('gym.fitness-center.centers.show', $this->branch))->assertOk()->assertSee('Receipt Logo &amp; Photo', false)->assertSee(route('gym.fitness-center.centers.receipt.image', [$this->branch, 'photo']));
    $this->get(route('gym.fitness-center.centers.receipt.image', [$this->branch, 'gym-logo']))->assertOk();
});

test('removing a picture deletes it and leaves the others', function () {
    $this->put(route('gym.fitness-center.centers.receipt.update', $this->branch), ['logo' => UploadedFile::fake()->image('branch.png', 200, 100), 'photo' => UploadedFile::fake()->image('gym.jpg', 900, 300)])->assertSessionHasNoErrors();
    $logo = $this->branch->fresh()->logo_path;
    $photo = $this->branch->fresh()->photo_path;

    $this->put(route('gym.fitness-center.centers.receipt.update', $this->branch), ['remove_photo' => '1'])->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($photo);
    Storage::disk('local')->assertExists($logo);
    expect($this->branch->fresh())->photo_path->toBeNull()->logo_path->toBe($logo);
    $this->get(route('gym.fitness-center.centers.receipt.image', [$this->branch, 'photo']))->assertNotFound();
});

test('receipt pictures must be images, only the owner changes the gym logo and other gyms cannot reach them', function () {
    $this->put(route('gym.fitness-center.centers.receipt.update', $this->branch), ['photo' => UploadedFile::fake()->create('menu.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo');

    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['fitness_center.view', 'fitness_center.edit']]]);
    $this->actingAs($staff)->put(route('gym.fitness-center.centers.receipt.update', $this->branch), ['gym_logo' => UploadedFile::fake()->image('logo.png')])
        ->assertSessionHasErrors(['gym_logo' => 'Only the gym owner can change the gym logo.']);

    $foreign = Branch::factory()->for(Gym::factory())->create();
    $this->actingAs($this->gym->owner);
    $this->put(route('gym.fitness-center.centers.receipt.update', $foreign), ['photo' => UploadedFile::fake()->image('gym.jpg')])->assertNotFound();
    $this->get(route('gym.fitness-center.centers.receipt.image', [$foreign, 'photo']))->assertNotFound();
});
