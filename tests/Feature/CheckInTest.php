<?php

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\FitnessCenterSetting;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\StaffAccessControl;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->code = $this->branch->publicCode();
    $this->member = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Riya', 'customer_last_name' => 'Patel', 'mobile' => '9123456780', 'status' => 'converted']);
    Subscription::factory()->for($this->branch)->for($this->member, 'member')->between('2026-12-01', '2027-02-28')->create();
});

test('a member finds themselves by mobile number and checks in and out', function () {
    $this->post(route('site.check-in.store', $this->code), ['search_query' => '+91 91234 56780'])
        ->assertOk()
        ->assertSee(['Hi', 'Riya', 'You are not checked in yet.'])
        ->assertDontSee(['Patel', '9123456780']);

    $this->post(route('site.check-in.store', $this->code), ['search_query' => '9123456780', 'action' => 'in'])
        ->assertRedirect(route('site.check-in.show', $this->code))
        ->assertSessionHas('status', 'Riya checked in at 10:00 AM.');

    $this->travel(90)->minutes();

    $this->post(route('site.check-in.store', $this->code), ['search_query' => '9123456780', 'action' => 'out'])
        ->assertSessionHas('status', 'Riya checked out at 11:30 AM.');

    expect(MemberAttendance::sole())
        ->branch_id->toBe($this->branch->id)
        ->recorded_by->toBeNull()
        ->checked_out_at->format('H:i')->toBe('11:30');
});

test('a member cannot check in twice or check out without checking in', function () {
    $this->post(route('site.check-in.store', $this->code), ['search_query' => '9123456780', 'action' => 'out'])
        ->assertSessionHas('warning', 'Riya has not checked in today.');

    $this->post(route('site.check-in.store', $this->code), ['search_query' => '9123456780', 'action' => 'in']);
    $this->post(route('site.check-in.store', $this->code), ['search_query' => '9123456780', 'action' => 'in'])
        ->assertSessionHas('warning');

    expect(MemberAttendance::count())->toBe(1);
});

test('the kiosk finds members by the detail chosen in fitness center settings', function () {
    FitnessCenterSetting::factory()->for($this->branch)->create(['settings' => ['settings' => ['checkin_search' => 'member_code']]]);

    $this->get(route('site.check-in.show', $this->code))->assertOk()->assertSee('Enter your member code');
    $this->post(route('site.check-in.store', $this->code), ['search_query' => '9123456780'])->assertSessionHasErrors('search_query');
    $this->post(route('site.check-in.store', $this->code), ['search_query' => $this->member->code])->assertOk()->assertSee('Riya');
});

test('the kiosk does not find enquiries, other branches\' members or other gyms\' members', function (Closure $member) {
    $member();

    $this->post(route('site.check-in.store', $this->code), ['search_query' => '9000000009'])
        ->assertSessionHasErrors(['search_query' => 'No membership was found with this mobile number. Please contact the front desk.']);
})->with([
    'enquiry' => [fn () => Enquiry::factory()->for(test()->branch)->create(['mobile' => '9000000009', 'status' => 'open'])],
    'other branch' => [fn () => Enquiry::factory()->for(Branch::factory()->for(test()->gym))->create(['mobile' => '9000000009', 'status' => 'converted'])],
    'other gym' => [fn () => Enquiry::factory()->create(['mobile' => '9000000009', 'status' => 'converted'])],
]);

test('members of other branches can check in when multi centre sessions are allowed', function () {
    FitnessCenterSetting::factory()->for($this->branch)->create(['settings' => ['settings' => ['multi_center_sessions' => true]]]);
    Enquiry::factory()->for(Branch::factory()->for($this->gym))->create(['mobile' => '9000000009', 'status' => 'converted']);

    $this->post(route('site.check-in.store', $this->code), ['search_query' => '9000000009', 'action' => 'in'])->assertSessionHas('status');

    expect(MemberAttendance::sole()->branch_id)->toBe($this->branch->id);
});

test('the front desk searches members and marks attendance', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.check-ins.index', ['search_by' => 'mobile', 'search_query' => '9123456780']))
        ->assertOk()
        ->assertSee(['Riya Patel', $this->member->code, 'Active until']);

    $this->post(route('gym.check-ins.store', $this->member), ['action' => 'in'])->assertSessionHas('status');

    expect(MemberAttendance::sole()->recorded_by)->toBe($this->owner->id);
});

test('the front desk cannot mark attendance for another gym\'s member', function () {
    $foreign = Enquiry::factory()->create(['status' => 'converted']);

    $this->actingAs($this->owner)
        ->post(route('gym.check-ins.store', $foreign), ['action' => 'in'])
        ->assertNotFound();

    expect(MemberAttendance::count())->toBe(0);
});

test('staff need members access for the front desk check in', function () {
    $this->actingAs(gymStaff($this->gym, [$this->branch]))
        ->get(route('gym.check-ins.index'))
        ->assertForbidden();
});

test('staff with members access can check members in', function () {
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['members.view']]]);

    $this->actingAs(gymStaff($this->gym, [$this->branch]))
        ->post(route('gym.check-ins.store', $this->member), ['action' => 'in'])
        ->assertSessionHas('status');
});
