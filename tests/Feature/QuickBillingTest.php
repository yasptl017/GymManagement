<?php

use App\Jobs\SendSubscriptionReceipt;
use App\Models\AccountReceipt;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\StaffAccessControl;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
    $this->plan = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Gold 3 Months', 'tenure' => 3, 'tenure_unit' => 'month', 'price' => 4000]);
    $this->member = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Riya', 'customer_last_name' => 'Patel', 'status' => 'open']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function quickBillingForm(array $overrides = []): array
{
    return [
        'client_type' => 'existing',
        'member_code' => test()->member->code,
        'membership_plan_id' => test()->plan->id,
        'start_date' => '2026-12-24',
        'received_amount' => 1500,
        'payment_mode' => 'CH',
        'invoice_date' => '2026-12-24',
        'bill_rep_id' => test()->owner->id,
        ...$overrides,
    ];
}

test('a new or renewed bill sends the member their receipt once the page is answered', function () {
    Bus::fake([SendSubscriptionReceipt::class]);

    $this->actingAs($this->owner)->post(route('gym.billing.store'), quickBillingForm())->assertSessionHasNoErrors();

    Bus::assertDispatchedAfterResponse(SendSubscriptionReceipt::class, fn (SendSubscriptionReceipt $job): bool => $job->subscriptionId === Subscription::sole()->id && $job->senderId === $this->owner->id);
});

test('the quick billing form preselects the client passed in the link', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.billing.create', ['member' => $this->member->code]))
        ->assertOk()
        ->assertSee(['Quick Billing', 'Gold 3 Months'])
        ->assertSee('value="'.$this->member->code.'"', false);
});

test('an existing client is billed with the plan price, an end date from the tenure and a receipt', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.billing.store'), quickBillingForm(['balance_due_date' => '2027-01-10']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.accounts.subscriptions.show', Subscription::sole()));

    expect(Subscription::sole())
        ->enquiry_id->toBe($this->member->id)
        ->branch_id->toBe($this->branch->id)
        ->plan_name->toBe('Gold 3 Months')
        ->end_date->toDateString()->toBe('2027-03-23')
        ->total_price->toEqual(4000)
        ->paid_amount->toEqual(1500)
        ->payment_status->toBe('pending')
        ->is_renewal->toBeFalse()
        ->and(Subscription::sole()->account_data['balance_due_date'])->toBe('2027-01-10');

    expect(AccountReceipt::sole())
        ->amount->toEqual(1500)
        ->payment_mode->toBe('CH')
        ->kind->toBe('payment');

    expect($this->member->fresh()->status)->toBe('converted');
});

test('a second membership is a renewal and marks the finished one renewed', function () {
    $old = Subscription::factory()->for($this->branch)->for($this->member, 'member')->between('2026-09-01', '2026-11-30')->create();

    $this->actingAs($this->owner)
        ->post(route('gym.billing.store'), quickBillingForm(['selling_price' => 3500, 'received_amount' => 3500]))
        ->assertSessionHasNoErrors();

    expect(Subscription::query()->latest('id')->first())
        ->is_renewal->toBeTrue()
        ->total_price->toEqual(3500)
        ->payment_status->toBe('paid')
        ->and($old->fresh()->renewed_at)->not->toBeNull();
});

test('a new member is added and billed in one step', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.billing.store'), quickBillingForm([
            'client_type' => 'new',
            'member_code' => null,
            'branch_id' => $this->branch->id,
            'member_name' => 'Karan Shah',
            'country_code' => '+91',
            'mobile' => '9123456780',
            'alternate_country_code' => '+91',
            'client_rep_id' => $this->owner->id,
            'gender' => 'male',
            'source_promotion' => 'walk_in',
            'received_amount' => 0,
            'payment_mode' => null,
        ]))
        ->assertSessionHasNoErrors();

    $member = Enquiry::query()->where('customer_first_name', 'Karan')->sole();

    expect($member)->status->toBe('converted')->branch_id->toBe($this->branch->id)
        ->and(Subscription::sole()->enquiry_id)->toBe($member->id)
        ->and(AccountReceipt::count())->toBe(0);
});

test('billing is rejected when the amounts or the payment mode do not add up', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('gym.billing.store'), quickBillingForm($overrides))
        ->assertSessionHasErrors($field);

    expect(Subscription::count())->toBe(0);
})->with([
    'received above the price' => [['received_amount' => 4500], 'received_amount'],
    'received without a payment mode' => [['payment_mode' => null], 'payment_mode'],
    'a new member without a name' => [['client_type' => 'new', 'branch_id' => null], 'member_name'],
]);

test('another gym\'s client, plan or batch cannot be billed', function (Closure $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('gym.billing.store'), quickBillingForm($overrides()))
        ->assertSessionHasErrors($field);

    expect(Subscription::count())->toBe(0);
})->with([
    'client' => [fn (): array => ['member_code' => Enquiry::factory()->create()->code], 'member_code'],
    'plan' => [fn (): array => ['membership_plan_id' => MembershipPlan::factory()->create()->id], 'membership_plan_id'],
    'batch' => [fn (): array => ['batch_id' => Batch::factory()->create()->id], 'batch_id'],
]);

test('staff need the billing permission to bill', function () {
    $staff = gymStaff($this->gym, [$this->branch]);

    $this->actingAs($staff)->get(route('gym.billing.create'))->assertForbidden();
    $this->post(route('gym.billing.store'), quickBillingForm(['bill_rep_id' => $staff->id]))->assertForbidden();

    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['subscriptions.billing']]]);

    $this->get(route('gym.billing.create'))->assertOk();
    $this->post(route('gym.billing.store'), quickBillingForm(['bill_rep_id' => $staff->id]))->assertSessionHasNoErrors();

    expect(Subscription::sole()->created_by)->toBe($staff->id);
});
