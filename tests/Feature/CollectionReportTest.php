<?php

use App\Models\AccountReceipt;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\StaffAccessControl;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
    $plan = MembershipPlan::factory()->for($this->gym)->personalTraining()->create(['name' => 'PT 12 Sessions']);
    $this->client = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Reena', 'customer_last_name' => 'Shah']);
    $this->subscription = Subscription::factory()->for($this->branch)->between('2026-12-05', '2027-01-04')->create([
        'enquiry_id' => $this->client->id, 'membership_plan_id' => $plan->id, 'plan_name' => $plan->name, 'total_price' => 6000, 'paid_amount' => 4000,
    ]);
    AccountReceipt::factory()->for($this->subscription)->create(['paid_on' => '2026-12-05', 'amount' => 4500, 'payment_mode' => 'OL']);
    AccountReceipt::factory()->for($this->subscription)->create(['paid_on' => '2026-12-06', 'amount' => -500, 'payment_mode' => 'OL', 'kind' => 'refund']);
    AccountReceipt::factory()->for($this->subscription)->create(['paid_on' => '2026-12-07', 'amount' => 700, 'voided_at' => now()]);

    $foreign = Subscription::factory()->create(['invoice_date' => '2026-12-05']);
    AccountReceipt::factory()->for($foreign)->create(['paid_on' => '2026-12-05', 'amount' => 999]);
});

/**
 * @param  array<string, mixed>  $query
 */
function collectionReportCsv(array $query): string
{
    return test()->get(route('gym.analysis.collection-report', [...$query, 'export' => 1]))->assertOk()->assertDownload()->streamedContent();
}

test('the report page offers each report', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.analysis.collection-report'))
        ->assertOk()
        ->assertSeeInOrder(['Excel Collection report', 'Excel Sales report', 'Updated receipts data', 'Download CSV', 'Open PDF']);
});

test('the collection report lists payments and refunds, not voided receipts', function () {
    $this->actingAs($this->owner);
    $csv = collectionReportCsv(['report' => 'collection', 'from' => '2026-12-01', 'to' => '2026-12-24']);

    expect($csv)->toContain('"Receipt No","Paid On","Client ID"')
        ->toContain('2026-12-05,'.$this->client->code.',"Reena Shah"')
        ->toContain('PT,New,ONLINE,4500.00')
        ->toContain('ONLINE,-500.00')
        ->not->toContain('700.00')
        ->not->toContain('999');
});

test('the sales report lists subscriptions invoiced in the range', function () {
    $this->actingAs($this->owner);

    expect(collectionReportCsv(['report' => 'sales', 'from' => '2026-12-01', 'to' => '2026-12-24']))
        ->toContain($this->subscription->invoice_number.',2026-12-05,'.$this->client->code)
        ->toContain('6000.00,4000.00,2000.00,Active');
    expect(collectionReportCsv(['report' => 'sales', 'from' => '2026-11-01', 'to' => '2026-11-30']))
        ->not->toContain($this->subscription->invoice_number);
});

test('the updated receipts report includes voided receipts', function () {
    $this->actingAs($this->owner);

    expect(collectionReportCsv(['report' => 'receipts', 'from' => '2026-12-24', 'to' => '2026-12-24']))
        ->toContain('700.00,"2026-12-24 10:00:00"')
        ->toContain('Refund');
});

test('a report covers at most three months', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.analysis.collection-report', ['report' => 'collection', 'from' => '2026-08-01', 'to' => '2026-12-24', 'export' => 1]))
        ->assertSessionHasErrors('to');
});

test('the collection report prints for saving as PDF', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.analysis.collection-report', ['report' => 'collection', 'from' => '2026-12-01', 'to' => '2026-12-24', 'print' => 1]))
        ->assertOk()
        ->assertSee('Collection report')
        ->assertSee('01 Dec 2026 to 24 Dec 2026')
        ->assertSee('Reena Shah');
});

test('staff need the collection register CSV access to download', function () {
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => []], 'menu_access' => ['receptionist' => ['Collection Report']]]);

    $this->actingAs($staff)->get(route('gym.analysis.collection-report'))->assertOk();
    $this->get(route('gym.analysis.collection-report', ['report' => 'collection', 'from' => '2026-12-01', 'to' => '2026-12-24', 'export' => 1]))->assertForbidden();
});
