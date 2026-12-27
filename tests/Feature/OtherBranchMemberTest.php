<?php

use App\Models\AccountSession;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->home = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj']);
    $this->visited = Branch::factory()->for($this->gym)->create(['name' => 'Ambaji Nagar']);
    $this->owner = $this->gym->owner;
});

test('members of the other branches are listed with their session balance', function () {
    $visitor = Enquiry::factory()->for($this->home)->create(['customer_first_name' => 'Visiting', 'customer_last_name' => 'Member', 'mobile' => '9876511111']);
    $plan = MembershipPlan::factory()->for($this->gym)->personalTraining(12)->create();
    $subscription = Subscription::factory()->for($this->home)->for($visitor, 'member')->create(['membership_plan_id' => $plan->id]);
    AccountSession::factory()->count(3)->for($subscription)->create();
    AccountSession::factory()->for($subscription)->create(['attended' => false]);
    Enquiry::factory()->for($this->visited)->create(['customer_first_name' => 'Local', 'customer_last_name' => 'Member', 'status' => 'converted']);

    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $this->visited->id])
        ->get(route('gym.members.other-branch'))
        ->assertOk()
        ->assertSeeInOrder(['Customer Name', 'Phone Number', 'Customer ID', 'Home Fitness Center', 'Total Sessions', 'Pending Session Count', 'Consumed Session Count'])
        ->assertSeeInOrder(['Visiting Member', '+91 9876511111', $visitor->code, 'Sardar Ganj', '12', '9', '3'])
        ->assertDontSee('Local Member');
});

test('other branch members are found by phone number', function () {
    Enquiry::factory()->for($this->home)->create(['customer_first_name' => 'Wanted', 'mobile' => '9876522222', 'status' => 'converted']);
    Enquiry::factory()->for($this->home)->create(['customer_first_name' => 'Unwanted', 'mobile' => '9876533333', 'status' => 'converted']);

    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $this->visited->id])
        ->get(route('gym.members.other-branch', ['search' => '98765 22222']))
        ->assertOk()
        ->assertSee('Wanted')
        ->assertDontSee('Unwanted');
});

test('without a chosen branch every branch is home, so nobody is from another branch', function () {
    Enquiry::factory()->for($this->home)->create(['customer_first_name' => 'Anyone', 'status' => 'converted']);

    $this->actingAs($this->owner)
        ->get(route('gym.members.other-branch'))
        ->assertOk()
        ->assertSee('Choose a branch in the branch switcher')
        ->assertDontSee('Anyone');
});

test('other branch members are filtered by subscription and payment status', function () {
    $active = Enquiry::factory()->for($this->home)->create(['customer_first_name' => 'Activeone']);
    Subscription::factory()->for($this->home)->for($active, 'member')->between('2026-12-01', '2027-01-31')->create(['payment_status' => 'pending']);
    $expired = Enquiry::factory()->for($this->home)->create(['customer_first_name' => 'Expiredone']);
    Subscription::factory()->for($this->home)->for($expired, 'member')->between('2026-10-01', '2026-10-31')->create(['payment_status' => 'paid']);

    $this->actingAs($this->owner)->withSession([BranchContext::SESSION_KEY => $this->visited->id]);
    $ids = fn (array $query): array => $this->get(route('gym.members.other-branch', $query))->assertOk()->viewData('members')->pluck('id')->all();

    expect($ids(['status' => 'active']))->toBe([$active->id])
        ->and($ids(['status' => 'expired']))->toBe([$expired->id])
        ->and($ids(['payment_status' => 'paid']))->toBe([$expired->id]);
});
