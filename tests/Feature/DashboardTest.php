<?php

use App\Enums\UserRole;
use App\Models\AccountReceipt;
use App\Models\Appointment;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\TrainerAttendance;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create(['name' => 'Iron Pulse Fitness']);
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj', 'profile' => ['capacity' => 10]]);
});

test('the cards add up collections, balances, subscriptions, enquiries and check-ins', function () {
    $member = Enquiry::factory()->for($this->branch)->create();
    $running = Subscription::factory()->for($this->branch)->for($member, 'member')->between('2026-12-01', '2026-12-31')->create(['total_price' => 3000, 'paid_amount' => 1000]);
    Subscription::factory()->for($this->branch)->expired()->create();
    $pt = MembershipPlan::factory()->for($this->gym)->personalTraining()->create();
    Subscription::factory()->for($this->branch)->between('2026-12-01', '2026-12-31')->create(['membership_plan_id' => $pt->id]);
    AccountReceipt::factory()->for($running)->create(['paid_on' => '2026-12-24', 'amount' => 500]);
    AccountReceipt::factory()->for($running)->create(['paid_on' => '2026-12-02', 'amount' => 300]);
    AccountReceipt::factory()->for($running)->create(['paid_on' => '2026-03-02', 'amount' => 200]);
    AccountReceipt::factory()->for($running)->create(['paid_on' => '2026-12-24', 'amount' => 900, 'voided_at' => now()]);
    Enquiry::factory()->for($this->branch)->count(2)->create(['status' => 'open']);
    MemberAttendance::factory()->for($this->branch)->open()->create(['enquiry_id' => $member->id]);

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertOk()
        ->assertViewHas('cards', fn (array $cards): bool => $cards['today_collection'] === 500.0
            && $cards['month_collection'] === 800.0
            && $cards['year_collection'] === 1000.0
            && $cards['balance'] === 2000.0
            && $cards['active_subscriptions'] === 1
            && $cards['expired_subscriptions'] === 1
            && $cards['active_pt_subscriptions'] === 1
            && $cards['open_enquiries'] === 2
            && $cards['active_members'] === 2
            && $cards['present_check_ins'] === 1)
        ->assertSeeInOrder(["Today's Collection", '₹500.00', "Current Month's Collection", '₹800.00']);
});

test('the dashboard only counts the selected branch', function () {
    $other = Branch::factory()->for($this->gym)->create();
    AccountReceipt::factory()->for(Subscription::factory()->for($other))->create(['amount' => 700]);

    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->get(route('gym.dashboard'))
        ->assertViewHas('cards', fn (array $cards): bool => $cards['today_collection'] === 0.0);
});

test('present clients are analysed by membership, and traffic against capacity and gender', function () {
    $expired = Enquiry::factory()->for($this->branch)->create(['gender' => 'female']);
    Subscription::factory()->for($this->branch)->for($expired, 'member')->expired()->create();
    $owing = Enquiry::factory()->for($this->branch)->create(['gender' => 'male']);
    Subscription::factory()->for($this->branch)->for($owing, 'member')->between('2026-12-01', '2026-12-26')->create(['total_price' => 2000, 'paid_amount' => 500]);
    MemberAttendance::factory()->for($this->branch)->open()->create(['enquiry_id' => $expired->id]);
    MemberAttendance::factory()->for($this->branch)->open()->create(['enquiry_id' => $owing->id]);
    MemberAttendance::factory()->for($this->branch)->create();

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertViewHas('present', ['expired' => 1, 'about_to_expire' => 1, 'balance_due' => 1])
        ->assertViewHas('traffic', fn (array $traffic): bool => $traffic['present'] === 2 && $traffic['rate'] === 20.0 && $traffic['men'] === 1 && $traffic['women'] === 1);
});

test('expected payments total the follow ups expecting money in the range by kind', function () {
    $renewal = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Renewing', 'customer_last_name' => 'Member', 'status' => 'converted']);
    EnquiryFollowUp::factory()->for($renewal)->create(['type' => 'membership_renewal', 'expected_amount' => 1500, 'expected_date' => '2026-12-24', 'next_followup_date' => '2026-12-24']);
    $owing = Enquiry::factory()->for($this->branch)->create(['status' => 'open']);
    EnquiryFollowUp::factory()->for($owing)->create(['type' => 'balance_due', 'expected_amount' => 500, 'expected_date' => '2026-12-24', 'next_followup_date' => '2026-12-24']);
    $later = Enquiry::factory()->for($this->branch)->create(['status' => 'open']);
    EnquiryFollowUp::factory()->for($later)->create(['type' => 'enquiry', 'expected_amount' => 4000, 'expected_date' => '2026-12-28', 'next_followup_date' => '2026-12-28']);

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertViewHas('expected', fn (array $expected): bool => $expected['count'] === 2 && $expected['total'] === 2000.0 && $expected['renewals'] === 1500.0 && $expected['balance'] === 500.0 && $expected['new'] === 0.0)
        ->assertSee('Renewing Member');

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard', ['range' => 'next_7']))
        ->assertViewHas('expected', fn (array $expected): bool => $expected['count'] === 3 && $expected['new'] === 4000.0);
});

test('staff only see their own follow ups and appointments while the owner can pick anyone', function () {
    $staff = gymStaff($this->gym, [$this->branch]);
    $colleague = gymStaff($this->gym, [$this->branch]);
    $mine = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Mine', 'customer_last_name' => 'Client', 'status' => 'open']);
    $theirs = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Theirs', 'customer_last_name' => 'Client', 'status' => 'open']);
    EnquiryFollowUp::factory()->for($mine)->create(['assigned_to_id' => $staff->id, 'next_followup_date' => '2026-12-24']);
    EnquiryFollowUp::factory()->for($theirs)->create(['assigned_to_id' => $colleague->id, 'next_followup_date' => '2026-12-24']);
    Appointment::factory()->for($this->branch)->create(['handled_by_id' => $colleague->id, 'comments' => 'Colleague tour']);

    $this->actingAs($staff)
        ->get(route('gym.dashboard', ['staff' => $colleague->id]))
        ->assertOk()
        ->assertSee('Mine Client')
        ->assertDontSee('Theirs Client')
        ->assertDontSee('Colleague tour');

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard', ['staff' => $colleague->id]))
        ->assertSee('Theirs Client')
        ->assertDontSee('Mine Client')
        ->assertSee('Colleague tour');
});

test('staff without the receipt register do not see the money cards', function () {
    $staff = gymStaff($this->gym, [$this->branch]);

    $this->actingAs($staff)
        ->get(route('gym.dashboard'))
        ->assertOk()
        ->assertDontSee("Today's Collection")
        ->assertSee('Total Open Enquiries');
});

test('follow ups are filtered by type and convertibility', function () {
    $hot = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Hot', 'customer_last_name' => 'Lead', 'status' => 'open']);
    $cold = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Cold', 'customer_last_name' => 'Lead', 'status' => 'open']);
    EnquiryFollowUp::factory()->for($hot)->create(['convertibility' => 'hot', 'next_followup_date' => '2026-12-24']);
    EnquiryFollowUp::factory()->for($cold)->create(['convertibility' => 'cold', 'next_followup_date' => '2026-12-24']);

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard', ['convertibility' => 'hot']))
        ->assertViewHas('followUps', fn (array $followUps): bool => $followUps['count'] === 1)
        ->assertSee('Hot Lead')
        ->assertDontSee('Cold Lead');
});

test('todays batches split class check-ins by membership', function () {
    $batch = Batch::factory()->for($this->branch)->create(['name' => 'Morning Cardio', 'working_days' => ['Thursday']]);
    $active = Enquiry::factory()->for($this->branch)->create();
    Subscription::factory()->for($this->branch)->for($active, 'member')->between('2026-12-01', '2026-12-31')->create();
    $lapsed = Enquiry::factory()->for($this->branch)->create();
    Subscription::factory()->for($this->branch)->for($lapsed, 'member')->expired()->create();
    foreach ([$active, $lapsed, Enquiry::factory()->for($this->branch)->create()] as $member) {
        ClassBooking::factory()->for($batch)->create(['enquiry_id' => $member->id, 'class_date' => '2026-12-24', 'checked_in_at' => now()]);
    }
    Batch::factory()->for($this->branch)->create(['name' => 'Sunday Yoga', 'working_days' => ['Sunday']]);

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertViewHas('batches', fn ($batches): bool => $batches->count() === 1
            && $batches->first()['check_ins'] === 3
            && $batches->first()['active'] === 1
            && $batches->first()['expired'] === 1
            && $batches->first()['not_assigned'] === 1)
        ->assertSee('Morning Cardio')
        ->assertDontSee('Sunday Yoga');
});

test('the dashboard lists live trainers, expired memberships, renewals, birthdays and anniversaries', function () {
    $trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Prince Yogi']);
    TrainerAttendance::factory()->open()->create(['user_id' => $trainer->id, 'branch_id' => $this->branch->id]);
    $lapsed = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Lapsed', 'customer_last_name' => 'Member']);
    Subscription::factory()->for($this->branch)->for($lapsed, 'member')->expired()->create();
    $ending = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Ending', 'customer_last_name' => 'Soon']);
    Subscription::factory()->for($this->branch)->for($ending, 'member')->between('2026-12-01', '2026-12-27')->create();
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Birthday', 'customer_last_name' => 'Star', 'status' => 'converted', 'date_of_birth' => '1995-12-24']);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Loyal', 'customer_last_name' => 'Member', 'status' => 'converted', 'created_at' => '2025-12-24 09:00:00']);

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSeeInOrder(['Trainers in the Gym', 'Prince Yogi'])
        ->assertSeeInOrder(['Expired Subscriptions', 'Lapsed Member', 'Upcoming Renewals', 'Ending Soon'])
        ->assertSeeInOrder(["Today's Birthdays", 'Birthday Star', "Today's Members Anniversaries", 'Loyal Member'])
        ->assertSee(route('gym.billing.create', ['member' => $lapsed->code]), false);
});

test('the dashboard filters are validated', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard', ['range' => 'custom', 'from' => '2026-12-24', 'to' => '2026-12-01']))
        ->assertSessionHasErrors('to');

    $this->actingAs($this->owner)
        ->get(route('gym.dashboard', ['staff' => User::factory()->create()->id]))
        ->assertSessionHasErrors('staff');
});
