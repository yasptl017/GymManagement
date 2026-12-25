<?php

use App\Enums\UserRole;
use App\Models\AccountExpense;
use App\Models\AccountReceipt;
use App\Models\Branch;
use App\Models\ClientMeasurement;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\MembershipPlan;
use App\Models\StaffAccessControl;
use App\Models\StaffTarget;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\AdminPanel;
use App\Support\AnalysisOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->gymPlan = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Gold 1 Month', 'price' => 2500]);
    $this->ptPlan = MembershipPlan::factory()->for($this->gym)->personalTraining()->create(['name' => 'PT 12 Sessions', 'price' => 6000]);
    $this->rep = gymStaff($this->gym, [$this->branch]);
});

/**
 * A client of the test branch.
 *
 * @param  array<string, mixed>  $attributes
 */
function analysisClient(Branch $branch, array $attributes = []): Enquiry
{
    return Enquiry::factory()->for($branch)->create([
        'gender' => 'male',
        'source_promotion' => 'exterior_sign',
        'enquiry_date' => '2026-12-01',
        ...$attributes,
    ]);
}

/**
 * A subscription of a client on a plan.
 *
 * @param  array<string, mixed>  $attributes
 */
function analysisSubscription(Enquiry $client, MembershipPlan $plan, string $start, string $end, array $attributes = []): Subscription
{
    return Subscription::factory()->for($client->branch)->between($start, $end)->create([
        'enquiry_id' => $client->id,
        'membership_plan_id' => $plan->id,
        'plan_name' => $plan->name,
        'total_price' => 2000,
        'paid_amount' => 2000,
        ...$attributes,
    ]);
}

test('every analysis page opens and is in the sidebar', function (string $page, string $title) {
    $this->actingAs($this->owner)
        ->get(route('gym.analysis.'.$page))
        ->assertOk()
        ->assertSee($title);

    $this->get(route('gym.dashboard'))->assertSee(route('gym.analysis.'.$page), false);
})->with(collect(AnalysisOptions::PAGES)->map(fn (string $title, string $page): array => [$page, $title])->values()->all());

test('the sidebar analysis group keeps the old menu order', function () {
    $this->actingAs($this->owner);
    $group = collect(AdminPanel::config(AdminPanel::Gym)['navigation'])->firstWhere('label', 'Analysis');

    expect(array_column($group['children'], 'label'))->toBe([
        'Traffic Analysis', 'Members Analysis', 'Enquiry FollowUp Stage Analysis', 'Collection Analysis', 'Subscriptions Analysis',
        'Follow up Analysis', 'Conversion Analysis', 'Enquiry Analysis', 'Enquiry Conversion Report', 'Expense Analysis',
        'Profit & Loss Analysis', 'Billing Analysis', 'Sales Leaderboard', 'Daily Collection Analysis', 'PT Analysis', 'Leaderboard',
        'Revenue Forecast', 'Weight Loss Analysis',
        'Lead Source Analysis', 'Branch Analysis', 'Collection Report',
    ]);
});

test('collection analysis splits receipts by service, renewal, payment mode and source', function () {
    $alice = analysisClient($this->branch, ['client_rep_id' => $this->rep->id]);
    $bob = analysisClient($this->branch, ['source_promotion' => 'media_article']);
    $gym = analysisSubscription($alice, $this->gymPlan, '2026-12-01', '2026-12-31');
    $pt = analysisSubscription($bob, $this->ptPlan, '2026-12-01', '2026-12-31', ['is_renewal' => true]);
    AccountReceipt::factory()->for($gym)->create(['paid_on' => '2026-12-20', 'amount' => 1000, 'payment_mode' => 'CH']);
    AccountReceipt::factory()->for($gym)->create(['paid_on' => '2026-12-21', 'amount' => -200, 'payment_mode' => 'CH', 'kind' => 'refund']);
    AccountReceipt::factory()->for($gym)->create(['paid_on' => '2026-12-21', 'amount' => 500, 'payment_mode' => 'CH', 'voided_at' => now()]);
    AccountReceipt::factory()->for($pt)->create(['paid_on' => '2026-12-22', 'amount' => 3000, 'payment_mode' => 'OL']);
    AccountReceipt::factory()->for($pt)->create(['paid_on' => '2026-08-01', 'amount' => 999, 'payment_mode' => 'OL']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.collection', ['this_rep' => $this->rep->id]))
        ->assertOk()
        ->assertViewHas('sides', function (array $sides): bool {
            expect($sides['this']['services']['Gym'])->toBe(['new' => 800.0, 'renewal' => 0.0, 'total' => 800.0])
                ->and($sides['this']['services']['PT']['total'])->toBe(0.0)
                ->and($sides['that']['services']['Total']['total'])->toBe(999.0);

            return true;
        });

    $this->get(route('gym.analysis.collection'))
        ->assertViewHas('sides', function (array $sides): bool {
            expect($sides['this']['services']['PT'])->toBe(['new' => 0.0, 'renewal' => 3000.0, 'total' => 3000.0])
                ->and($sides['this']['modes'])->toMatchArray(['CASH' => 800.0, 'ONLINE' => 3000.0])
                ->and($sides['this']['sources'])->toMatchArray(['Exterior Sign' => 800.0, 'Media Article' => 3000.0]);

            return true;
        });
});

test('subscriptions analysis counts the year by month and groups plans', function () {
    $client = analysisClient($this->branch);
    analysisSubscription($client, $this->gymPlan, '2026-12-01', '2026-12-31', ['total_price' => 2000, 'paid_amount' => 1500]);
    analysisSubscription($client, $this->ptPlan, '2027-01-01', '2027-01-31', ['invoice_date' => '2026-12-20', 'total_price' => 6000, 'paid_amount' => 6000]);
    analysisSubscription($client, $this->gymPlan, '2026-11-01', '2026-11-30');
    analysisSubscription($client, $this->gymPlan, '2026-10-01', '2026-10-31', ['cancelled_at' => '2026-10-02']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.subscriptions'))
        ->assertOk()
        ->assertViewHas('monthly', fn (array $monthly): bool => $monthly[12] === ['count' => 2, 'amount' => 8000.0, 'gym_count' => 1, 'gym_amount' => 2000.0, 'pt_count' => 1, 'pt_amount' => 6000.0]
            && $monthly[10]['count'] === 0)
        ->assertViewHas('plans', function (array $plans): bool {
            expect($plans['Gym Membership']['summary'])->toMatchArray(['subscriptions' => 3, 'active' => 1, 'inactive' => 2, 'balance' => 500.0])
                ->and($plans['PT Membership']['summary'])->toMatchArray(['subscriptions' => 1, 'pending' => 1, 'billing' => 6000.0])
                ->and($plans['Total']['summary']['subscriptions'])->toBe(4);

            return true;
        });
});

test('expense and profit & loss analysis split salary from vendor spending', function () {
    $client = analysisClient($this->branch);
    $subscription = analysisSubscription($client, $this->gymPlan, '2026-12-01', '2026-12-31');
    AccountReceipt::factory()->for($subscription)->create(['paid_on' => '2026-12-05', 'amount' => 5000]);
    AccountExpense::factory()->for($this->branch)->create(['category' => '1', 'expense_date' => '2026-12-03', 'total' => 1000]);
    AccountExpense::factory()->for($this->branch)->create(['category' => '2', 'expense_date' => '2026-12-15', 'total' => 300]);
    AccountExpense::factory()->for($this->branch)->create(['category' => '2', 'expense_date' => '2026-12-25', 'total' => 200]);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.expenses'))
        ->assertOk()
        ->assertViewHas('monthly', fn (array $monthly): bool => $monthly[12]['salary'] === 1000.0 && $monthly[12]['vendor'] === 500.0 && $monthly[12]['parts'] === [1000.0, 300.0, 200.0])
        ->assertViewHas('sides', fn (array $sides): bool => $sides['this']['totals'] === ['Salary Expenses' => 1000.0, 'Vendor Expenses' => 300.0, 'Total Expenses' => 1300.0]
            && $sides['this']['vendors'] === ['Non Register Vendor' => 300.0]);

    $this->get(route('gym.analysis.profit-loss'))
        ->assertOk()
        ->assertViewHas('totals', ['collection' => 5000.0, 'expense' => 1500.0, 'profit' => 3500.0]);
});

test('billing analysis totals bills, cancellations and staff targets', function () {
    $client = analysisClient($this->branch, ['client_rep_id' => $this->rep->id]);
    analysisSubscription($client, $this->gymPlan, '2026-12-02', '2027-01-01', ['created_by' => $this->rep->id, 'total_price' => 4000, 'paid_amount' => 1000]);
    analysisSubscription($client, $this->gymPlan, '2026-12-03', '2027-01-02', ['total_price' => 1500, 'cancelled_at' => now()]);
    $receipted = Subscription::query()->where('total_price', 4000)->first();
    AccountReceipt::factory()->for($receipted)->create(['paid_on' => '2026-12-02', 'amount' => 1000]);
    StaffTarget::factory()->create([
        'branch_id' => $this->branch->id, 'user_id' => $this->rep->id, 'year' => 2026, 'month' => 12, 'target_type' => 'BT',
        'commission_type' => 'PC', 'levels' => [['target' => '3000', 'commission' => '10'], ['target' => '8000', 'commission' => '20']],
    ]);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.billing'))
        ->assertOk()
        ->assertViewHas('totals', ['Total Bill' => 4000.0, 'Total Paid' => 1000.0, 'Total Cancel' => 1500.0, 'Total Balance' => 3000.0])
        ->assertViewHas('billReps', fn (array $rows): bool => $rows[$this->rep->name]['gym_new'] === 4000.0)
        ->assertViewHas('targets', fn (array $targets): bool => $targets[0]['target'] === 8000.0 && $targets[0]['achieved'] === 4000.0
            && $targets[0]['percent'] === 50.0 && $targets[0]['commission'] === 400.0);

    $this->get(route('gym.analysis.billing', ['bill_status' => 'cancel']))
        ->assertViewHas('totals', fn (array $totals): bool => $totals['Total Bill'] === 0.0 && $totals['Total Cancel'] === 1500.0);
});

test('the sales leaderboard ranks bill reps by collection against their highest target', function () {
    $client = analysisClient($this->branch, ['client_rep_id' => $this->rep->id]);
    $bill = analysisSubscription($client, $this->ptPlan, '2026-12-02', '2027-01-01', ['created_by' => $this->rep->id, 'total_price' => 6000, 'paid_amount' => 3000]);
    AccountReceipt::factory()->for($bill)->create(['paid_on' => '2026-12-02', 'amount' => 3000]);
    StaffTarget::factory()->create(['branch_id' => $this->branch->id, 'user_id' => $this->rep->id, 'year' => 2026, 'month' => 12, 'target_type' => 'BT', 'levels' => [['target' => '10000', 'commission' => '0']]]);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.sales-leaderboard'))
        ->assertOk()
        ->assertViewHas('leaders', fn (array $leaders): bool => $leaders[$this->rep->name] === [
            'pt_renewal' => 0.0, 'pt_new' => 3000.0, 'gym_renewal' => 0.0, 'gym_new' => 0.0, 'target' => 10000.0, 'collected' => 3000.0, 'percent' => '30%',
        ])
        ->assertViewHas('clientReps', fn (array $rows): bool => $rows[$this->rep->name]['pt_new'] === 6000.0);
});

test('the leaderboard splits trainers from staff for the chosen month', function () {
    $trainer = User::factory()->role(UserRole::Trainer)->create(['gym_id' => $this->gym->id, 'name' => 'Coach Ravi']);
    TrainerProfile::factory()->for($trainer)->create(['branch_id' => $this->branch->id]);
    $client = analysisClient($this->branch);
    $byTrainer = analysisSubscription($client, $this->gymPlan, '2026-11-05', '2026-12-04', ['created_by' => $trainer->id]);
    $byStaff = analysisSubscription($client, $this->gymPlan, '2026-11-06', '2026-12-05', ['created_by' => $this->rep->id]);
    AccountReceipt::factory()->for($byTrainer)->create(['paid_on' => '2026-11-05', 'amount' => 1200]);
    AccountReceipt::factory()->for($byStaff)->create(['paid_on' => '2026-11-06', 'amount' => 800]);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.leaderboard', ['month' => 11, 'year' => 2026]))
        ->assertOk()
        ->assertViewHas('leaders', fn (array $leaders): bool => array_keys($leaders) === ['Coach Ravi'] && $leaders['Coach Ravi']['total'] === 1200.0)
        ->assertSee(route('gym.analysis.billing', ['bill_rep' => $trainer->id, 'from' => '2026-11-01', 'to' => '2026-11-30']));

    $this->get(route('gym.analysis.leaderboard', ['type' => 'staff', 'month' => 11, 'year' => 2026]))
        ->assertViewHas('leaders', fn (array $leaders): bool => array_keys($leaders) === [$this->rep->name]);
    $this->get(route('gym.analysis.leaderboard'))->assertViewHas('leaders', []);
});

test('the revenue forecast expects renewals and balances by month', function () {
    $client = analysisClient($this->branch, ['client_rep_id' => $this->rep->id]);
    analysisSubscription($client, $this->gymPlan, '2026-12-01', '2027-01-15', ['total_price' => 3000, 'paid_amount' => 1000, 'account_data' => ['balance_due_date' => '2027-02-10']]);
    analysisSubscription($client, $this->ptPlan, '2026-11-01', '2026-12-28', ['total_price' => 6000, 'paid_amount' => 5500]);
    analysisSubscription($client, $this->gymPlan, '2026-10-01', '2026-12-20', ['renewed_at' => '2026-12-01']);
    analysisSubscription($client, $this->gymPlan, '2026-10-01', '2027-03-20', ['cancelled_at' => '2026-10-02']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.revenue-forecast'))
        ->assertOk()
        ->assertViewHas('forecast', function (array $forecast): bool {
            expect($forecast['balance'])->toBe(2500.0)
                ->and($forecast['months'])->toHaveCount(13)
                ->and($forecast['months']['Dec 2026'])->toMatchArray(['renewal' => 6000.0, 'renewal_count' => 1, 'balance' => 500.0, 'balance_count' => 1, 'expected' => 6500.0])
                ->and($forecast['months']['Jan 2027'])->toMatchArray(['renewal' => 3000.0, 'balance' => 0.0])
                ->and($forecast['months']['Feb 2027'])->toMatchArray(['renewal' => 0.0, 'balance' => 2000.0])
                ->and($forecast['months']['Dec 2026']['categories']['Personal Training / Nutrition'] ?? $forecast['months']['Dec 2026']['categories'])->not->toBeEmpty();

            return true;
        });

    $this->get(route('gym.analysis.revenue-forecast', ['category' => 'personal_training']))
        ->assertViewHas('forecast', fn (array $forecast): bool => $forecast['months']['Jan 2027']['renewal'] === 0.0 && $forecast['months']['Dec 2026']['renewal'] === 6000.0);
    $this->get(route('gym.analysis.revenue-forecast', ['client_rep' => 'none']))
        ->assertViewHas('forecast', fn (array $forecast): bool => $forecast['balance'] === 0.0);
});

test('daily collection analysis shows each day of the month and exports it', function () {
    $client = analysisClient($this->branch, ['enquiry_date' => '2026-12-10']);
    $subscription = analysisSubscription($client, $this->gymPlan, '2026-12-10', '2027-01-09', ['total_price' => 3000, 'paid_amount' => 2000]);
    AccountReceipt::factory()->for($subscription)->create(['paid_on' => '2026-12-10', 'amount' => 2000]);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.daily-collection', ['year' => 2026, 'month' => 12]))
        ->assertOk()
        ->assertViewHas('totals', ['Amount Received' => 2000.0, 'Billing' => 3000.0, 'Balance' => 1000.0])
        ->assertViewHas('days', fn ($days): bool => $days->count() === 31 && $days['2026-12-10']['spot'] === 3000.0
            && $days['2026-12-10']['converted'] === 1 && $days['2026-12-10']['new_gym'] === [2000.0, 1]);

    $csv = $this->get(route('gym.analysis.daily-collection', ['year' => 2026, 'month' => 12, 'export' => 1]))->assertDownload()->streamedContent();
    expect($csv)->toContain('2026-12-10,1,3000,2000,3000,1,1,2000,0,0,0');

    $this->get(route('gym.analysis.daily-collection', ['year' => 2026, 'month' => 12, 'print' => 1]))->assertOk()->assertSee('Print / Save PDF');
});

test('traffic analysis counts check-ins by gender and part of the day', function () {
    $man = analysisClient($this->branch, ['gender' => 'male', 'fitness_level' => 1]);
    $woman = analysisClient($this->branch, ['gender' => 'female', 'fitness_level' => 3]);
    MemberAttendance::factory()->open()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $man->id, 'checked_in_at' => '2026-12-24 08:00:00']);
    MemberAttendance::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $man->id, 'checked_in_at' => '2026-12-14 18:00:00', 'checked_out_at' => '2026-12-14 19:00:00']);
    MemberAttendance::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $woman->id, 'checked_in_at' => '2026-12-23 13:00:00', 'checked_out_at' => '2026-12-23 14:00:00']);
    MemberAttendance::factory()->create(['checked_in_at' => '2026-12-24 08:00:00']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.traffic'))
        ->assertOk()
        ->assertViewHas('traffic', function (array $traffic): bool {
            expect($traffic['present'])->toBe(['total' => 1, 'male' => 1, 'female' => 0, 'other' => 0])
                ->and($traffic)->toMatchArray(['total' => 3, 'unique' => 2, 'average' => 1.5])
                ->and($traffic['dayparts'])->toBe(['Morning' => 1, 'Afternoon' => 1, 'Evening' => 1, 'Late Night' => 0])
                ->and($traffic['levels']['Beginner']['total'])->toBe(2)
                ->and($traffic['week']['Wednesday'])->toMatchArray(['total' => 1, 'female' => 1]);

            return true;
        });

    $this->get(route('gym.analysis.traffic', ['gender' => 'female']))
        ->assertViewHas('traffic', fn (array $traffic): bool => $traffic['total'] === 1 && $traffic['present']['total'] === 0);
});

test('members analysis finds live, bounced and never checked in members', function () {
    $regular = analysisClient($this->branch, ['status' => 'converted']);
    analysisSubscription($regular, $this->gymPlan, '2026-12-01', '2026-12-31');
    MemberAttendance::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $regular->id, 'checked_in_at' => '2026-12-22 08:00:00']);
    $absent = analysisClient($this->branch, ['gender' => 'female']);
    analysisSubscription($absent, $this->gymPlan, '2026-12-20', '2027-01-19');
    $bounced = analysisClient($this->branch);
    analysisSubscription($bounced, $this->gymPlan, '2026-11-01', '2026-12-20');
    analysisClient($this->branch);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.members'))
        ->assertOk()
        ->assertViewHas('figures', function (array $figures): bool {
            expect($figures['members'])->toBe(['total' => 3, 'male' => 2, 'female' => 1, 'other' => 0])
                ->and($figures['live']['total'])->toBe(2)
                ->and($figures['bounced'])->toBe(['0-7 Days' => 1, '0-15 Days' => 1, '0-30 Days' => 1, '> 30 Days' => 0])
                ->and($figures['status']['Active Members']['total'])->toBe(1)
                ->and($figures['status']['Never Checked In'])->toMatchArray(['total' => 1, 'female' => 1])
                ->and($figures['monthly'][12])->toBe(['new' => 2, 'active' => 3])
                ->and($figures['monthly'][11])->toBe(['new' => 1, 'active' => 1]);

            return true;
        });
});

test('enquiry stage analysis groups open enquiries by follow-up stage', function () {
    analysisClient($this->branch, ['followup_stage' => 'untapped']);
    analysisClient($this->branch, ['followup_stage' => 'demo_scheduled', 'gender' => 'female']);
    analysisClient($this->branch, ['followup_stage' => 'waiting_confirmation']);
    analysisClient($this->branch, ['followup_stage' => 'tapped', 'status' => 'lost']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.stages'))
        ->assertOk()
        ->assertViewHas('figures', function (array $figures): bool {
            expect($figures['stages']['Enquiry']['total'])->toBe(3)
                ->and($figures['stages']['Under Followup Stage']['total'])->toBe(1)
                ->and($figures['stages']['Under Trial Stage'])->toMatchArray(['total' => 1, 'female' => 1])
                ->and($figures['stages']['Under Expected Stage']['total'])->toBe(1);

            return true;
        });
});

test('conversion and lead source analysis tell spot from follow-up conversions', function () {
    $spot = analysisClient($this->branch, ['enquiry_date' => '2026-12-10', 'status' => 'converted']);
    analysisSubscription($spot, $this->gymPlan, '2026-12-10', '2027-01-09');
    $later = analysisClient($this->branch, ['enquiry_date' => '2026-12-05', 'status' => 'converted']);
    analysisSubscription($later, $this->ptPlan, '2026-12-15', '2027-01-14', ['total_price' => 5000]);
    analysisSubscription($later, $this->ptPlan, '2027-01-15', '2027-02-14', ['invoice_date' => '2026-12-20', 'is_renewal' => true]);
    EnquiryFollowUp::factory()->count(3)->create(['enquiry_id' => $later->id]);
    analysisClient($this->branch, ['enquiry_date' => '2026-12-06']);
    analysisClient($this->branch, ['enquiry_date' => '2026-12-07', 'status' => 'lost']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.conversion'))
        ->assertOk()
        ->assertViewHas('ratio', 50.0)
        ->assertViewHas('monthly', fn (array $monthly): bool => $monthly[12] === [
            'enquiries' => 4, 'same_month' => 2, 'same_month_amount' => 7000.0, 'overall' => 2, 'overall_amount' => 7000.0, 'gym' => 1, 'gym_rate' => 25.0, 'pt' => 1,
        ])
        ->assertViewHas('sides', fn (array $sides): bool => $sides['this']['total'] === 2 && $sides['this']['follow_ups'] === ['0-1' => 1, '2-5' => 1, '6-10' => 0, '> 10' => 0]);

    $this->get(route('gym.analysis.lead-sources'))
        ->assertOk()
        ->assertViewHas('rows', fn (array $rows): bool => $rows['Exterior Sign'] === [
            'enquiries' => 4, 'open' => 1, 'lost' => 1, 'spot' => 1, 'follow_up' => 1, 'conversions' => 2, 'rate' => 50.0, 'base' => 8500.0, 'sale' => 7000.0,
        ] && $rows['Total']['conversions'] === 2.0);

    $csv = $this->get(route('gym.analysis.lead-sources', ['export' => 1]))->assertDownload()->streamedContent();
    expect($csv)->toContain('"Exterior Sign",4,1,1,1,1,2,50,8500,7000');
});

test('lead source analysis needs both dates for a custom period', function () {
    $this->actingAs($this->owner)
        ->getJson(route('gym.analysis.lead-sources', ['period' => 'Custom']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['from', 'to']);
});

test('enquiry conversion report totals each client rep and the unassigned clients', function () {
    $mine = analysisClient($this->branch, ['client_rep_id' => $this->rep->id, 'enquiry_date' => '2026-12-02']);
    analysisSubscription($mine, $this->ptPlan, '2026-12-03', '2027-01-02', ['total_price' => 6000, 'paid_amount' => 4000]);
    analysisClient($this->branch, ['client_rep_id' => $this->rep->id, 'enquiry_date' => '2026-12-04']);
    analysisClient($this->branch, ['enquiry_date' => '2026-12-05']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.staff-conversion'))
        ->assertOk()
        ->assertViewHas('rows', fn (array $rows): bool => $rows[$this->rep->name] === [
            'enquiries' => 2, 'conversions' => 1, 'units' => 1, 'units_pt' => 1, 'units_gym' => 0, 'sale' => 6000.0, 'received' => 4000.0, 'balance' => 2000.0,
        ] && $rows['Not Assigned']['enquiries'] === 1 && $rows['Total']['enquiries'] === 3.0);
});

test('follow up analysis sorts calls into open, done, successful and not interested', function () {
    $client = analysisClient($this->branch);
    EnquiryFollowUp::factory()->create(['enquiry_id' => $client->id, 'assigned_to_id' => $this->rep->id, 'created_at' => '2026-12-24 08:00:00']);
    EnquiryFollowUp::factory()->create(['enquiry_id' => $client->id, 'assigned_to_id' => $this->rep->id, 'created_at' => '2026-12-24 09:00:00', 'type' => 'feedback']);
    EnquiryFollowUp::factory()->create(['enquiry_id' => analysisClient($this->branch)->id, 'response' => 'successful', 'created_at' => '2026-12-24 09:00:00']);
    EnquiryFollowUp::factory()->create(['enquiry_id' => analysisClient($this->branch)->id, 'response' => 'not_interested_other', 'created_at' => '2026-12-24 09:00:00']);
    EnquiryFollowUp::factory()->create(['enquiry_id' => analysisClient($this->branch)->id, 'created_at' => '2026-12-20 09:00:00']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.follow-ups'))
        ->assertOk()
        ->assertViewHas('figures', function (array $figures): bool {
            expect($figures['outcomes'])->toBe(['Open' => 1, 'Successful' => 1, 'Not Interested' => 1, 'Done' => 1, 'Total' => 4])
                ->and($figures['types'])->toMatchArray(['Enquiry' => 3, 'Feedback' => 1])
                ->and($figures['staff'][$this->rep->name])->toMatchArray(['Open' => 1, 'Done' => 1, 'Total' => 2])
                ->and($figures)->toMatchArray(['average' => 4.0, 'highest' => 4, 'lowest' => 4]);

            return true;
        });

    $this->get(route('gym.analysis.follow-ups', ['from' => '2026-12-20', 'to' => '2026-12-24', 'staff' => $this->rep->id]))
        ->assertViewHas('figures', fn (array $figures): bool => $figures['outcomes']['Total'] === 2 && $figures['lowest'] === 0);
});

test('pt analysis counts active, inactive and bounced personal training by trainer', function () {
    $trainer = User::factory()->role(UserRole::Trainer)->create(['gym_id' => $this->gym->id, 'name' => 'Coach Ravi']);
    TrainerProfile::factory()->for($trainer)->create(['branch_id' => $this->branch->id]);
    $active = analysisClient($this->branch, ['assigned_trainer_id' => $trainer->id]);
    analysisSubscription($active, $this->ptPlan, '2026-12-01', '2026-12-31');
    $bounced = analysisClient($this->branch, ['gender' => 'female']);
    analysisSubscription($bounced, $this->ptPlan, '2026-11-01', '2026-12-04');
    analysisSubscription(analysisClient($this->branch), $this->gymPlan, '2026-12-01', '2026-12-31');

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.pt'))
        ->assertOk()
        ->assertViewHas('figures', function (array $figures): bool {
            expect($figures)->toMatchArray(['total' => 2, 'active' => 1, 'inactive' => 1, 'unassigned' => 1])
                ->and($figures['bounced']['15-30 Days'])->toBe(1)
                ->and($figures['genders']['Inactive']['Female'])->toBe(1)
                ->and($figures['trainers'])->toBe(['Coach Ravi' => ['total' => 1, 'active' => 1, 'inactive' => 0]]);

            return true;
        });

    $this->get(route('gym.analysis.pt', ['trainer' => $trainer->id]))
        ->assertViewHas('figures', fn (array $figures): bool => $figures['total'] === 1);
});

test('weight loss analysis lists first and latest weights in the range and exports them', function () {
    $client = analysisClient($this->branch, ['customer_first_name' => 'Slimmer']);
    ClientMeasurement::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $client->id, 'measured_on' => '2026-12-01', 'weight_kg' => 82, 'body_fat' => 25]);
    ClientMeasurement::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $client->id, 'measured_on' => '2026-12-20', 'weight_kg' => 78.5, 'body_fat' => 23]);
    ClientMeasurement::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $client->id, 'measured_on' => '2026-10-01', 'weight_kg' => 90]);
    $unmeasured = analysisClient($this->branch, ['customer_first_name' => 'Unmeasured']);
    ClientMeasurement::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $unmeasured->id, 'measured_on' => '2026-09-01']);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.weight-loss'))
        ->assertOk()
        ->assertSee('Slimmer')
        ->assertDontSee('Unmeasured')
        ->assertViewHas('clients', fn ($clients): bool => $clients->total() === 1
            && $clients->first()['first_weight'] === '82.00' && $clients->first()['weight_change'] === -3.5 && $clients->first()['fat_change'] === -2.0);

    $csv = $this->get(route('gym.analysis.weight-loss', ['export' => 1]))->assertDownload()->streamedContent();
    expect($csv)->toContain($client->code)->toContain('2026-12-01,82.00,2026-12-20,78.50,-3.5')->not->toContain('Unmeasured');
});

test('a measurement is recorded for a client of the branch only', function () {
    $client = analysisClient($this->branch);
    $foreign = Enquiry::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.analysis.weight-loss.store'), ['client_code' => $client->code, 'measured_on' => '2026-12-24', 'weight_kg' => 80.4, 'note' => 'Morning'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($client->measurements()->sole())->toMatchArray(['weight_kg' => '80.40', 'recorded_by' => $this->owner->id, 'branch_id' => $this->branch->id]);

    $this->post(route('gym.analysis.weight-loss.store'), ['client_code' => $foreign->code, 'measured_on' => '2026-12-24', 'weight_kg' => 70])
        ->assertSessionHasErrors('client_code');
    $this->post(route('gym.analysis.weight-loss.store'), ['client_code' => $client->code, 'measured_on' => '2026-12-25'])
        ->assertSessionHasErrors(['measured_on', 'weight_kg']);
    expect(ClientMeasurement::query()->count())->toBe(1);
});

test('another gym\'s money and clients are left out', function () {
    $foreignBranch = Branch::factory()->create();
    $foreign = Subscription::factory()->for($foreignBranch)->create(['invoice_date' => '2026-12-10', 'total_price' => 9999]);
    AccountReceipt::factory()->for($foreign)->create(['paid_on' => '2026-12-10', 'amount' => 9999]);
    AccountExpense::factory()->for($foreignBranch)->create(['expense_date' => '2026-12-10', 'total' => 9999]);

    $this->actingAs($this->owner)
        ->get(route('gym.analysis.profit-loss'))
        ->assertViewHas('totals', ['collection' => 0.0, 'expense' => 0.0, 'profit' => 0.0]);
    $this->get(route('gym.analysis.billing'))
        ->assertViewHas('totals', fn (array $totals): bool => $totals['Total Bill'] === 0.0);
});

test('staff see only the analysis pages their role was given, and need CSV access to export', function () {
    StaffAccessControl::factory()->for($this->gym)->create([
        'permissions' => ['receptionist' => ['members.view']],
        'menu_access' => ['receptionist' => ['Traffic Analysis', 'Lead Source Analysis', 'Weight Loss Analysis']],
    ]);

    $this->actingAs($this->rep)->get(route('gym.analysis.traffic'))->assertOk();
    $this->get(route('gym.analysis.lead-sources'))->assertOk();
    $this->get(route('gym.analysis.billing'))->assertForbidden();
    $this->get(route('gym.analysis.lead-sources', ['export' => 1]))->assertForbidden();
    $this->get(route('gym.analysis.weight-loss', ['export' => 1]))->assertForbidden();
    $this->post(route('gym.analysis.weight-loss.store'), ['client_code' => analysisClient($this->branch)->code, 'measured_on' => '2026-12-24', 'weight_kg' => 70])->assertForbidden();

    $this->get(route('gym.dashboard'))
        ->assertSee(route('gym.analysis.traffic'), false)
        ->assertDontSee(route('gym.analysis.billing'), false);
});

test('staff with CSV access can export and with edit access can record measurements', function () {
    StaffAccessControl::factory()->for($this->gym)->create([
        'permissions' => ['receptionist' => ['members.edit', 'csv.lead_source_analysis']],
        'menu_access' => ['receptionist' => ['Lead Source Analysis', 'Weight Loss Analysis']],
    ]);

    $this->actingAs($this->rep)->get(route('gym.analysis.lead-sources', ['export' => 1]))->assertDownload();
    $this->post(route('gym.analysis.weight-loss.store'), ['client_code' => analysisClient($this->branch)->code, 'measured_on' => '2026-12-24', 'weight_kg' => 70])
        ->assertSessionHasNoErrors();
});
