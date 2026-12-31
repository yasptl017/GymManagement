<?php

use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function couponForm(array $overrides = []): array
{
    return [
        'name' => '30% Off for first 100 memberships',
        'code' => '30first100',
        'type' => 'percentage',
        'discount' => '30',
        'member_type' => 'new',
        'installment_count' => '1',
        'installment_interval' => '1',
        'installment_period' => 'month',
        'interest_rate' => '0',
        ...$overrides,
    ];
}

test('the memberships dropdown links to the coupon pages', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSee('Create Coupon')
        ->assertSee(route('gym.coupons.create'))
        ->assertSee('My Coupons')
        ->assertSee(route('gym.coupons.index'));
});

test('the add coupon form shows the coupon fields', function () {
    MembershipPlan::factory()->for($this->gym)->create(['name' => '3 MONTH']);

    $this->actingAs($this->owner)
        ->get(route('gym.coupons.create'))
        ->assertOk()
        ->assertSeeInOrder(['Coupon Name', 'Coupon Code', 'Coupon Type', 'Flat Value', 'Percentage Discount &amp; Payment Installments', 'Coupon Discount'], false)
        ->assertSeeInOrder(['Terms &amp; Validations', 'Select Fitness Service', 'Weight Training', 'Select Membership', '3 MONTH', 'Member Id', 'Lookup member code', 'Who can use this coupon?', 'New Members', 'Existing Members', 'Both'], false)
        ->assertSeeInOrder(['Coupon Start Date', 'Coupon Expiry', 'Max Redemptions', 'Max Redemptions Per Customer', 'Min Order', 'Max Order', 'Max Discount Upto', 'Terms &amp; Conditions'], false)
        ->assertSeeInOrder(['Payment Installments', 'No. of Installments', 'Intervals', 'Duration', 'Interest Rate'])
        ->assertDontSee('Lookup enquiry code');
});

test('a coupon is saved for the gym with its code in capitals', function () {
    $plan = MembershipPlan::factory()->for($this->gym)->create();
    $member = Enquiry::factory()->for(Branch::factory()->for($this->gym))->create();

    $this->actingAs($this->owner)
        ->post(route('gym.coupons.store'), couponForm([
            'code' => ' 30 first100 ',
            'membership_plan_id' => $plan->id,
            'member_code' => (string) $member->id,
            'starts_on' => '2026-12-15',
            'expires_on' => '2027-01-31',
            'max_redemptions' => '100',
            'max_redemptions_per_member' => '1',
            'min_order' => '1000',
            'max_order' => '20000',
            'max_discount' => '3000',
            'terms_and_conditions' => 'Valid for new members only.',
            'action' => 'save_and_close',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.coupons.index'))
        ->assertSessionHas('status', 'Coupon 30FIRST100 saved.');

    $coupon = Coupon::sole();

    expect($coupon)
        ->gym_id->toBe($this->gym->id)
        ->created_by->toBe($this->owner->id)
        ->code->toBe('30FIRST100')
        ->type->toBe('percentage')
        ->discount->toBe('30.00')
        ->membership_plan_id->toBe($plan->id)
        ->member_code->toBe(Enquiry::codeFor($member->id))
        ->member_type->toBe('new')
        ->max_redemptions->toBe(100)
        ->max_redemptions_per_member->toBe(1)
        ->max_order->toBe('20000.00')
        ->terms_and_conditions->toBe('Valid for new members only.')
        ->installment_count->toBeNull()
        ->interest_rate->toBeNull();
    expect($coupon->expires_on->toDateString())->toBe('2027-01-31');
});

test('the add coupon form has a single Save button', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.coupons.create'))
        ->assertOk()
        ->assertSee('>Save</button>', false)
        ->assertDontSee(['Save &amp; Close', 'name="action"'], false);
});

test('an installment coupon saves its installment plan without a discount', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.coupons.store'), couponForm([
            'type' => 'installments',
            'discount' => '',
            'installment_count' => '3',
            'installment_interval' => '1',
            'installment_period' => 'month',
            'interest_rate' => '12.5',
        ]))
        ->assertSessionHasNoErrors();

    expect(Coupon::sole())
        ->discount->toBe('0.00')
        ->installment_count->toBe(3)
        ->installment_period->toBe('month')
        ->interest_rate->toBe('12.50')
        ->installment_label->toBe('3 payments, every 1 Month');
});

test('a flat discount with installments keeps both', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.coupons.store'), couponForm(['type' => 'flat_installments', 'discount' => '500', 'installment_count' => '2']))
        ->assertSessionHasNoErrors();

    expect(Coupon::sole())
        ->discount_label->toBe('₹500.00')
        ->installment_count->toBe(2);
});

test('invalid coupons are rejected', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('gym.coupons.store'), couponForm($overrides))
        ->assertSessionHasErrors($field);

    expect(Coupon::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'missing code' => [['code' => ''], 'code'],
    'code with symbols' => [['code' => '30%OFF'], 'code'],
    'unknown type' => [['type' => 'free'], 'type'],
    'missing discount' => [['discount' => ''], 'discount'],
    'percentage over 100' => [['discount' => '120'], 'discount'],
    'service and membership together' => [['fitness_service' => 'weight_training', 'membership_plan_id' => 1], 'fitness_service'],
    'missing member type' => [['member_type' => ''], 'member_type'],
    'expiry before start' => [['starts_on' => '2027-01-10', 'expires_on' => '2027-01-01'], 'expires_on'],
    'per customer over total' => [['max_redemptions' => '5', 'max_redemptions_per_member' => '6'], 'max_redemptions_per_member'],
    'max order below min order' => [['min_order' => '5000', 'max_order' => '1000'], 'max_order'],
    'too many installments' => [['type' => 'installments', 'installment_count' => '11'], 'installment_count'],
    'unknown installment period' => [['type' => 'installments', 'installment_period' => 'day'], 'installment_period'],
]);

test('a flat discount above 100 is allowed', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.coupons.store'), couponForm(['type' => 'flat', 'discount' => '1500']))
        ->assertSessionHasNoErrors();
});

test('coupon codes are unique within a gym but not across gyms', function () {
    Coupon::factory()->for($this->gym)->create(['code' => 'WELCOME']);
    Coupon::factory()->create(['code' => 'SUMMER']);

    $this->actingAs($this->owner)
        ->post(route('gym.coupons.store'), couponForm(['code' => 'welcome']))
        ->assertSessionHasErrors(['code' => 'You already have a coupon with this code.']);

    $this->actingAs($this->owner)
        ->post(route('gym.coupons.store'), couponForm(['code' => 'summer']))
        ->assertSessionHasNoErrors();
});

test('a membership from another gym cannot be chosen', function () {
    $otherPlan = MembershipPlan::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.coupons.store'), couponForm(['membership_plan_id' => $otherPlan->id]))
        ->assertSessionHasErrors('membership_plan_id');
});

test('my coupons lists only the gym coupons with their status', function () {
    Carbon::setTestNow('2026-12-15');

    Coupon::factory()->for($this->gym)->between('2026-12-01', '2026-12-31')->create(['code' => 'ACTIVENOW', 'type' => 'percentage', 'discount' => 30]);
    Coupon::factory()->for($this->gym)->between('2027-01-01', null)->create(['code' => 'NEXTYEAR']);
    Coupon::factory()->for($this->gym)->between(null, '2026-12-14')->create(['code' => 'OLDDEAL']);
    Coupon::factory()->for($this->gym)->installments(3)->create(['code' => 'PAYLATER']);
    Coupon::factory()->create(['code' => 'OTHERGYM']);

    $response = $this->actingAs($this->owner)->get(route('gym.coupons.index'))->assertOk();

    $response->assertSee('ACTIVENOW')->assertSee('30%')->assertSee('01 Dec 2026 – 31 Dec 2026');
    $response->assertSee('NEXTYEAR')->assertSee('Scheduled')->assertSee('From 01 Jan 2027');
    $response->assertSee('OLDDEAL')->assertSee('Expired')->assertSee('Until 14 Dec 2026');
    $response->assertSee('PAYLATER')->assertSee('3 payments, every 1 Month');
    $response->assertDontSee('OTHERGYM');
    $response->assertSee('4 coupons');
});

test('members cannot manage coupons', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('gym.coupons.index'))->assertForbidden();
    $this->actingAs($member)->get(route('gym.coupons.create'))->assertForbidden();
    $this->actingAs($member)->post(route('gym.coupons.store'), couponForm())->assertForbidden();
});

test('a coupon is edited and may keep its own code', function () {
    $coupon = Coupon::factory()->for($this->gym)->create(['code' => '30FIRST100', 'starts_on' => '2026-12-01']);
    Coupon::factory()->for($this->gym)->create(['code' => 'TAKEN']);

    $this->actingAs($this->owner)
        ->get(route('gym.coupons.edit', $coupon))
        ->assertOk()
        ->assertSee('value="2026-12-01"', false);

    $this->actingAs($this->owner)
        ->put(route('gym.coupons.update', $coupon), couponForm(['code' => 'taken']))
        ->assertSessionHasErrors(['code' => 'You already have a coupon with this code.']);

    $this->actingAs($this->owner)
        ->put(route('gym.coupons.update', $coupon), couponForm(['name' => 'Renamed', 'discount' => '25']))
        ->assertRedirect(route('gym.coupons.index'));

    expect($coupon->refresh())->name->toBe('Renamed')->code->toBe('30FIRST100')->discount->toBe('25.00');
});

test('another gym coupon cannot be edited or deactivated', function () {
    $coupon = Coupon::factory()->create();

    $this->actingAs($this->owner)->get(route('gym.coupons.edit', $coupon))->assertNotFound();
    $this->actingAs($this->owner)->post(route('gym.coupons.bulk'), ['action' => 'deactivate', 'ids' => [$coupon->id]]);

    expect($coupon->refresh()->deactivated_at)->toBeNull();
});

test('a deactivated coupon shows as deactivated and is found by its status', function () {
    $coupon = Coupon::factory()->for($this->gym)->create(['name' => 'Diwali Offer', 'code' => 'DIWALI']);
    Coupon::factory()->for($this->gym)->create(['name' => 'Summer Offer', 'code' => 'SUMMER']);

    $this->actingAs($this->owner)
        ->post(route('gym.coupons.bulk'), ['action' => 'deactivate', 'ids' => [$coupon->id]])
        ->assertSessionHas('status', '1 coupon deactivated.');

    expect($coupon->refresh()->status)->toBe('deactivated');

    $this->actingAs($this->owner)->get(route('gym.coupons.index', ['status' => 'deactivated']))
        ->assertSeeInOrder(['Diwali Offer', 'DIWALI', 'Deactivated'])->assertDontSee('Summer Offer');
    $this->actingAs($this->owner)->get(route('gym.coupons.index', ['search' => 'summ']))
        ->assertSee('Summer Offer')->assertDontSee('Diwali Offer');
});

test('a coupon can only be limited to a member of the gym', function (string $code) {
    $this->actingAs($this->owner)->post(route('gym.coupons.store'), couponForm(['member_code' => $code]))->assertSessionHasErrors('member_code');
})->with([
    'not a member code' => 'MEM-104',
    'another gym member' => fn (): string => Enquiry::factory()->create()->code,
]);
