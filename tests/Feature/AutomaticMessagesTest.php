<?php

use App\Models\Batch;
use App\Models\Branch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\Subscription;
use App\Support\MessagingOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
    // 08:00 AM in India: the 07:30 AM automations are due, the 11:00 AM ones are not yet.
    $this->travelTo('2026-12-24 02:30:00');
    $this->gym = Gym::factory()->create(['name' => 'Red Cross']);
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->client = fn (array $attributes = []): Enquiry => Enquiry::factory()->for($this->branch)->create([
        'customer_first_name' => 'Asha', 'customer_last_name' => 'Patel', 'status' => 'converted', 'country_code' => '+91', 'mobile' => '9'.fake()->unique()->numerify('#########'), ...$attributes,
    ]);
    $this->whatsapp = fn (array $automations): MessagingAccount => MessagingAccount::factory()->for($this->gym)->ultraMsg()
        ->create(['settings' => ['instance_id' => 'instance12345', 'automations' => $automations]]);
});

test('expiry messages go to the members whose membership ends on the right day, once', function () {
    ($this->whatsapp)(['on_expiry', 'before_expiry', 'after_expiry']);
    $endsToday = Subscription::factory()->for($this->branch)->for(($this->client)(), 'member')->create(['plan_name' => 'GOLD', 'start_date' => '2026-11-25', 'end_date' => '2026-12-24']);
    $endsInAWeek = Subscription::factory()->for($this->branch)->for(($this->client)(), 'member')->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
    $endedThreeDaysAgo = Subscription::factory()->for($this->branch)->for(($this->client)(), 'member')->create(['start_date' => '2026-11-21', 'end_date' => '2026-12-21']);
    $renewedMember = ($this->client)();
    Subscription::factory()->for($this->branch)->for($renewedMember, 'member')->create(['start_date' => '2026-11-21', 'end_date' => '2026-12-21']);
    Subscription::factory()->for($this->branch)->for($renewedMember, 'member')->create(['start_date' => '2026-12-22', 'end_date' => '2027-01-21']);
    Subscription::factory()->for($this->branch)->for(($this->client)(['deactivated_at' => now()]), 'member')->create(['end_date' => '2026-12-24']);

    $this->artisan('app:send-automatic-messages')->expectsOutput('Queued 0 SMS and 3 WhatsApp messages.')->assertSuccessful();

    $logs = MessageLog::query()->orderBy('id')->get();
    expect($logs->pluck('enquiry_id')->all())->toBe([$endsToday->enquiry_id, $endsInAWeek->enquiry_id, $endedThreeDaysAgo->enquiry_id])
        ->and($logs->pluck('source')->unique()->all())->toBe(['AUTOMATION'])
        ->and($logs[0]->body)->toBe('Hi Asha, your GOLD membership expires on 24 Dec 2026. Renew to keep training! – Red Cross');

    $this->artisan('app:send-automatic-messages')->expectsOutput('Queued 0 SMS and 0 WhatsApp messages.');
});

test('an automation waits for its time of day and must be switched on', function () {
    ($this->whatsapp)(['birthday']);
    ($this->client)(['date_of_birth' => '1995-12-24']);
    ($this->client)(['date_of_birth' => '1995-12-25']);

    $this->artisan('app:send-automatic-messages')->expectsOutput('Queued 0 SMS and 0 WhatsApp messages.');

    $this->travelTo('2026-12-24 05:30:00'); // 11:00 AM in India
    $this->artisan('app:send-automatic-messages')->expectsOutput('Queued 0 SMS and 1 WhatsApp messages.');
    expect(MessageLog::query()->sole()->body)->toBe(str_replace(['{name}', '{gym}'], ['Asha', 'Red Cross'], MessagingOptions::WHATSAPP_TEXTS['birthday']));
});

test('sms automations use the saved msg91 template with the client values', function () {
    MessagingAccount::factory()->for($this->gym)->create(['settings' => ['automations' => ['balance_due', 'on_expiry'], 'templates' => ['balance_due' => 'tmplDue']]]);
    $subscription = Subscription::factory()->for($this->branch)->for(($this->client)(), 'member')->partlyPaid(500)
        ->create(['plan_name' => 'GOLD', 'total_price' => 2000, 'start_date' => '2026-12-01', 'end_date' => '2026-12-24']);

    $this->artisan('app:send-automatic-messages')->expectsOutput('Queued 1 SMS and 0 WhatsApp messages.');

    $log = MessageLog::query()->sole();
    expect($log->channel)->toBe('sms')
        ->and($log->enquiry_id)->toBe($subscription->enquiry_id)
        ->and($log->payload)->toBe(['template_id' => 'tmplDue', 'variables' => ['name' => 'Asha', 'plan' => 'GOLD', 'end_date' => '24 Dec 2026', 'balance' => '₹1500.00', 'gym' => 'Red Cross']]);
});

test('irregular members, class reminders and new enquiries and bills', function () {
    ($this->whatsapp)(['irregular_member', 'class_reminder', 'enquiry', 'subscription']);
    $this->travelTo('2026-12-24 14:30:00'); // 08:00 PM in India
    $away = ($this->client)();
    Subscription::factory()->for($this->branch)->for($away, 'member')->create(['start_date' => '2026-12-01', 'end_date' => '2027-02-28', 'invoice_date' => '2026-12-01', 'created_at' => '2026-12-01']);
    MemberAttendance::factory()->for($this->branch)->create(['enquiry_id' => $away->id, 'checked_in_at' => '2026-12-10 08:00:00', 'checked_out_at' => '2026-12-10 09:00:00']);
    $regular = ($this->client)();
    Subscription::factory()->for($this->branch)->for($regular, 'member')->create(['start_date' => '2026-12-01', 'end_date' => '2027-02-28', 'invoice_date' => '2026-12-01', 'created_at' => '2026-12-01']);
    MemberAttendance::factory()->for($this->branch)->create(['enquiry_id' => $regular->id, 'checked_in_at' => '2026-12-22 08:00:00', 'checked_out_at' => '2026-12-22 09:00:00']);
    $booking = ClassBooking::factory()->for(Batch::factory()->for($this->branch))->create(['branch_id' => $this->branch->id, 'enquiry_id' => ($this->client)()->id, 'class_date' => '2026-12-25']);
    $enquiry = ($this->client)(['status' => 'open', 'enquiry_date' => '2026-12-24']);
    $oldEnquiry = ($this->client)(['status' => 'open', 'enquiry_date' => '2026-10-01', 'created_at' => '2026-10-01']);
    $newBill = Subscription::factory()->for($this->branch)->for(($this->client)(), 'member')->create(['start_date' => '2026-12-24', 'invoice_date' => '2026-12-24']);

    $this->artisan('app:send-automatic-messages')->assertSuccessful();

    $keys = MessageLog::query()->pluck('automation_key')->all();
    expect($keys)->toEqualCanonicalizing([
        "{$this->gym->id}:whatsapp:irregular_member:{$away->id}:2026-12-10",
        "{$this->gym->id}:whatsapp:class_reminder:{$booking->id}",
        "{$this->gym->id}:whatsapp:enquiry:{$enquiry->id}",
        "{$this->gym->id}:whatsapp:subscription:{$newBill->id}",
    ]);
});

test('nothing is sent while the messaging account is not set up', function () {
    MessagingAccount::factory()->for($this->gym)->ultraMsg()->create(['credentials' => [], 'settings' => ['automations' => ['on_expiry']]]);
    Subscription::factory()->for($this->branch)->for(($this->client)(), 'member')->create(['end_date' => '2026-12-24']);

    $this->artisan('app:send-automatic-messages')->expectsOutput('Queued 0 SMS and 0 WhatsApp messages.');
});
