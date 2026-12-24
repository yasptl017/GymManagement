<?php

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Subscription;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-15 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
});

/**
 * Save a subscription for a new member of the test branch.
 *
 * @param  array<string, mixed>  $member
 * @param  array<string, mixed>  $attributes
 */
function subscription(array $member = [], array $attributes = [], ?Closure $state = null): Subscription
{
    $factory = Subscription::factory()
        ->for(test()->branch)
        ->for(Enquiry::factory()->for(test()->branch)->create($member), 'member');

    return ($state ? $state($factory) : $factory)->create($attributes);
}

test('the memberships dropdown links to subscriptions', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSee(route('gym.subscriptions.index'));
});

test('the page lists subscriptions invoiced in the last month, newest first', function () {
    $older = subscription(['customer_first_name' => 'Milav', 'customer_last_name' => 'Patel', 'mobile' => '6355473616'], [
        'plan_name' => '3 MONTH', 'invoice_date' => '2026-12-12', 'start_date' => '2026-12-12', 'end_date' => '2027-03-11', 'total_price' => 5000, 'paid_amount' => 5000,
    ]);
    $newest = subscription(['customer_first_name' => 'Yatharth', 'customer_last_name' => 'Thakkar'], ['invoice_date' => '2026-12-14']);
    subscription(['customer_first_name' => 'Outside'], ['invoice_date' => '2026-10-01']);

    $this->actingAs($this->owner)
        ->get(route('gym.subscriptions.index'))
        ->assertOk()
        ->assertSee('November 15, 2026 - December 15, 2026')
        ->assertSeeInOrder(['Invoice No.', 'Invoice Date', 'Customer Name', 'Plan Name', 'Start Date', 'End Date', 'Plan Status', 'Total Price', 'Paid Price', 'Balance Price', 'Payment Status', 'Action'])
        ->assertSeeInOrder(['Yatharth Thakkar', 'Milav Patel'])
        ->assertSee([$older->invoice_number, '6355473616', '3 MONTH', '12-12-26', '11-03-27', '₹5,000.00', 'Follow Up History'])
        ->assertDontSee('Outside')
        ->assertViewHas('subscriptions', fn ($subscriptions): bool => $subscriptions->total() === 2 && $subscriptions->first()->is($newest));
});

test('statuses come from the dates, and renewed subscriptions are used', function () {
    $active = subscription();
    $pending = subscription(state: fn ($factory) => $factory->between('2026-12-20', '2027-01-19'));
    $expired = subscription(state: fn ($factory) => $factory->expired());
    $used = subscription(state: fn ($factory) => $factory->used());
    $aboutToExpire = subscription(state: fn ($factory) => $factory->between('2026-11-20', '2026-12-19'));

    expect([$active->status, $pending->status, $expired->status, $used->status, $aboutToExpire->status])
        ->toBe(['active', 'pending', 'expired', 'used', 'active'])
        ->and($aboutToExpire->is_about_to_expire)->toBeTrue()
        ->and($active->is_about_to_expire)->toBeFalse();
});

test('the summary counts subscriptions in the date range', function () {
    subscription();
    subscription(state: fn ($factory) => $factory->partlyPaid(500));
    subscription(attributes: ['invoice_date' => '2026-12-15'], state: fn ($factory) => $factory->between('2026-12-20', '2027-01-19'));
    subscription(state: fn ($factory) => $factory->expired());

    $this->actingAs($this->owner)
        ->get(route('gym.subscriptions.index'))
        ->assertViewHas('summary', ['total' => 4, 'active' => 2, 'pending' => 1, 'expired' => 1, 'pending_payment' => 1])
        ->assertSee(['Total Subscriptions', 'Active Subscriptions', 'Pending Subscriptions', 'Expired Subscriptions', 'Pending Payment']);
});

test('a partly paid subscription shows its balance', function () {
    subscription(attributes: ['total_price' => 4000], state: fn ($factory) => $factory->partlyPaid(1500));

    $this->actingAs($this->owner)
        ->get(route('gym.subscriptions.index'))
        ->assertSeeInOrder(['₹4,000.00', '₹1,500.00', '₹2,500.00', 'Pending']);
});

test('subscriptions can be filtered', function (array $query, string $expected) {
    subscription(['customer_first_name' => 'Activeman', 'gender' => 'male']);
    subscription(['customer_first_name' => 'Expiredwoman', 'gender' => 'female'], state: fn ($factory) => $factory->expired());
    subscription(['customer_first_name' => 'Owesmoney', 'gender' => 'male', 'mobile' => '9000000001'], ['is_bounced' => true], fn ($factory) => $factory->partlyPaid(100));
    subscription(['customer_first_name' => 'Renewer', 'gender' => 'male'], ['is_renewal' => true]);
    subscription(['customer_first_name' => 'Oldplan', 'gender' => 'male'], state: fn ($factory) => $factory->used());

    $response = $this->actingAs($this->owner)->get(route('gym.subscriptions.index', $query))->assertOk();

    expect($response->viewData('subscriptions')->pluck('member.customer_first_name')->sort()->values()->all())
        ->toBe(explode(',', $expected));
})->with([
    'female' => [['gender' => ['female']], 'Expiredwoman'],
    'expired' => [['status' => ['expired']], 'Expiredwoman'],
    'expired or used' => [['status' => ['expired', 'used']], 'Expiredwoman,Oldplan'],
    'retained' => [['status' => ['retained']], 'Renewer'],
    'pending payment' => [['payment_status' => ['pending']], 'Owesmoney'],
    'bounced' => [['bounced' => '1'], 'Owesmoney'],
    'search by mobile' => [['search' => '9000000001'], 'Owesmoney'],
    'search by name' => [['search' => 'renew'], 'Renewer'],
]);

test('subscriptions can be searched by invoice number', function () {
    $subscription = subscription(['customer_first_name' => 'Findme']);
    subscription(['customer_first_name' => 'Unmatched']);

    $this->actingAs($this->owner)
        ->get(route('gym.subscriptions.index', ['search' => $subscription->invoice_number]))
        ->assertSee('Findme')
        ->assertDontSee('Unmatched');
});

test('only the selected branch is listed', function () {
    $otherBranch = Branch::factory()->for($this->gym)->create();
    subscription(['customer_first_name' => 'Here']);
    Subscription::factory()->for($otherBranch)->for(Enquiry::factory()->for($otherBranch)->create(['customer_first_name' => 'There']), 'member')->create();
    Subscription::factory()->for(Enquiry::factory()->create(['customer_first_name' => 'Othergym']), 'member')->create();

    $this->actingAs($this->owner)
        ->get(route('gym.subscriptions.index'))
        ->assertSee(['Here', 'There'])
        ->assertDontSee('Othergym');

    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->get(route('gym.subscriptions.index'))
        ->assertSee('Here')
        ->assertDontSee('There');
});

test('the filtered list exports to csv', function () {
    $subscription = subscription(['customer_first_name' => 'Kunj', 'customer_last_name' => 'Thakkar'], ['plan_name' => '=HYPERLINK()'], fn ($factory) => $factory->partlyPaid(500));
    subscription(['customer_first_name' => 'Skipped'], state: fn ($factory) => $factory->expired());

    $csv = $this->actingAs($this->owner)
        ->get(route('gym.subscriptions.export', ['status' => ['active']]))
        ->assertOk()
        ->assertDownload()
        ->streamedContent();

    expect($csv)
        ->toContain('"Invoice No.","Invoice Date","Customer Name"')
        ->toContain($subscription->invoice_number.',2026-12-15,"Kunj Thakkar"')
        ->toContain("'=HYPERLINK()")
        ->toContain('2000.00,500.00,1500.00,Pending')
        ->not->toContain('Skipped');
});

test('invalid filters are rejected', function (array $query, string $error) {
    $this->actingAs($this->owner)
        ->get(route('gym.subscriptions.index', $query))
        ->assertSessionHasErrors($error);
})->with([
    'unknown status' => [['status' => ['frozen']], 'status.0'],
    'unknown payment status' => [['payment_status' => ['refunded']], 'payment_status.0'],
    'range ends before it starts' => [['from' => '2026-12-10', 'to' => '2026-12-01'], 'to'],
]);

test('members cannot open subscriptions', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('gym.subscriptions.index'))
        ->assertForbidden();
});
