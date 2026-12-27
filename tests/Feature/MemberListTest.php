<?php

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\MembershipPlan;
use App\Models\StaffAccessControl;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
});

test('my members lists closed and subscribed clients but not open enquiries', function () {
    $closed = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Closed', 'customer_last_name' => 'Client', 'status' => 'converted', 'created_by' => $this->owner->id]);
    $subscribed = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Paying', 'customer_last_name' => 'Client']);
    Subscription::factory()->for($this->branch)->for($subscribed, 'member')->create(['plan_name' => 'GOLD 3 MONTHS']);
    MemberAttendance::factory()->open()->create(['enquiry_id' => $subscribed->id, 'branch_id' => $this->branch->id, 'checked_in_at' => now()->subHour()]);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Open', 'customer_last_name' => 'Lead']);
    Enquiry::factory()->for(Branch::factory())->create(['customer_first_name' => 'Other', 'customer_last_name' => 'Gym', 'status' => 'converted']);

    $this->actingAs($this->owner)
        ->get(route('gym.members.index'))
        ->assertOk()
        ->assertSeeInOrder(['My Members Listing', 'Member Name &amp; Number', 'Member Code', 'Gender', 'Added By', 'Checkin Status', 'App Access', 'Action'], false)
        ->assertSee(['Closed Client', $closed->code, $this->owner->name, 'Paying Client', 'GOLD 3 MONTHS'])
        ->assertDontSee(['Open Lead', 'Other Gym'])
        ->assertViewHas('totalMembers', 2)
        ->assertViewHas('members', fn ($members): bool => $members->firstWhere('id', $subscribed->id)->is_training
            && ! $members->firstWhere('id', $closed->id)->is_training);
});

test('members are filtered by members status and service', function () {
    $pending = Enquiry::factory()->for($this->branch)->create();
    Subscription::factory()->for($this->branch)->for($pending, 'member')->between('2027-01-01', '2027-01-31')->create();
    $inactive = Enquiry::factory()->for($this->branch)->create();
    Subscription::factory()->for($this->branch)->for($inactive, 'member')->between('2026-10-01', '2026-10-31')->create();
    $without = Enquiry::factory()->for($this->branch)->create(['status' => 'converted']);
    $personalTraining = Enquiry::factory()->for($this->branch)->create();
    Subscription::factory()->for($this->branch)->for($personalTraining, 'member')
        ->create(['membership_plan_id' => MembershipPlan::factory()->for($this->gym)->personalTraining()->create()->id]);

    $this->actingAs($this->owner);
    $ids = fn (array $query): array => $this->get(route('gym.members.index', $query))->assertOk()->viewData('members')->pluck('id')->all();

    expect($ids(['member_status' => 'pending']))->toBe([$pending->id])
        ->and($ids(['member_status' => 'inactive']))->toBe([$inactive->id])
        ->and($ids(['member_status' => 'without']))->toBe([$without->id])
        ->and($ids(['service' => 'personal_training']))->toBe([$personalTraining->id]);
});

test('members are filtered by plan, age, level and the reference member segments', function () {
    $plan = MembershipPlan::factory()->for($this->gym)->create();
    $renewed = Enquiry::factory()->for($this->branch)->create(['date_of_birth' => '2000-01-10', 'fitness_level' => 2, 'enquiry_date' => '2025-06-01']);
    Subscription::factory()->for($this->branch)->for($renewed, 'member')->create(['membership_plan_id' => $plan->id, 'is_renewal' => true, 'invoice_date' => '2026-11-02']);
    MemberAttendance::factory()->create(['enquiry_id' => $renewed->id, 'branch_id' => $this->branch->id, 'checked_in_at' => '2026-12-20 07:00']);
    $joined = Enquiry::factory()->for($this->branch)->create(['date_of_birth' => '1980-03-01', 'fitness_level' => 1, 'enquiry_date' => '2026-12-05']);
    Subscription::factory()->for($this->branch)->for($joined, 'member')->create(['is_renewal' => false, 'invoice_date' => '2026-12-05', 'is_bounced' => true]);

    $this->actingAs($this->owner);
    $ids = fn (array $query): array => $this->get(route('gym.members.index', $query))->assertOk()->viewData('members')->pluck('id')->all();

    expect($ids(['plan' => $plan->id]))->toBe([$renewed->id])
        ->and($ids(['age_band' => '25-34']))->toBe([$renewed->id])
        ->and($ids(['age_band' => '45-54']))->toBe([$joined->id])
        ->and($ids(['level' => '1']))->toBe([$joined->id])
        ->and($ids(['segment' => 'new_members']))->toBe([$joined->id])
        ->and($ids(['segment' => 'new_enquiries']))->toBe([$joined->id])
        ->and($ids(['segment' => 'never_checked_in']))->toBe([$joined->id])
        ->and($ids(['segment' => 'retained']))->toBe([$renewed->id])
        ->and($ids(['segment' => 'bounced']))->toBe([$joined->id]);
});

test('a plan from another gym is not accepted as a members filter', function () {
    $foreignPlan = MembershipPlan::factory()->create();

    $this->actingAs($this->owner)->get(route('gym.members.index', ['plan' => $foreignPlan->id]))->assertSessionHasErrors('plan');
});

test('the members csv holds the filtered members and needs the my members csv permission', function () {
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Exported', 'mobile' => '9876500011', 'status' => 'converted']);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Skipped', 'mobile' => '9876500022', 'status' => 'converted']);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Prospect', 'mobile' => '9876500011']);

    $csv = $this->actingAs($this->owner)->get(route('gym.members.export', ['search' => '9876500011']))->assertOk()->streamedContent();

    expect($csv)->toContain('Member Code', 'Exported')->not->toContain('Skipped')->not->toContain('Prospect');

    $staff = gymStaff($this->gym, [$this->branch]);
    $access = StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['members.view', 'csv.members_birthday_page']]]);

    $this->actingAs($staff)->get(route('gym.members.index'))->assertOk();
    $this->get(route('gym.members.export'))->assertForbidden();

    $access->update(['permissions' => ['receptionist' => ['members.view', 'csv.my_members_page']]]);
    $this->get(route('gym.members.export'))->assertOk();
});

test('deactivated members are listed apart', function () {
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Gone', 'status' => 'converted', 'deactivated_at' => now()]);

    $this->actingAs($this->owner)->get(route('gym.members.index'))->assertDontSee('Gone');
    $this->get(route('gym.members.index', ['view' => 'deactivated']))->assertSee(['Deactivated Members', 'Gone']);
});

test('the member code lookup searches real members only', function () {
    $member = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Lookup', 'customer_last_name' => 'Member', 'status' => 'converted']);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Lookup', 'customer_last_name' => 'Lead']);

    $this->actingAs($this->owner)
        ->get(route('gym.lookups.members', ['search' => 'Lookup']))
        ->assertOk()
        ->assertSee(['Lookup Member', $member->code])
        ->assertDontSee('Lookup Lead');
});

test('the sidebar lists the member pages of the old panel', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSeeInOrder(['Members', 'Add Member', 'Add Quick Member', 'My Members', 'Client DataBase', 'Client Referrals', 'Members Birthday Listing', 'Other Branch Members']);
});
