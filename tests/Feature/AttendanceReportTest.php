<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\MembershipPlan;
use App\Models\StaffAccessControl;
use App\Models\StaffAttendance;
use App\Models\Subscription;
use App\Models\TrainerAttendance;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(now()->setDate(2026, 12, 24)->setTime(15, 0));
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->otherBranch = Branch::factory()->for($this->gym)->create();
    $this->member = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'AttendanceAlice', 'customer_last_name' => 'Example', 'gender' => 'female', 'date_of_birth' => '2001-06-01', 'fitness_level' => 2]);
    Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $this->member->id]);
    $this->actingAs($this->gym->owner);
});

test('attendance pages render the reference headings and menu', function (string $page, string $heading): void {
    $this->get(route('gym.attendance-reports.'.$page))->assertOk()->assertSee($heading)->assertSee('Attendance Reports');
})->with(['team' => ['team', 'Report Insights'], 'clients' => ['clients', 'Traffic Customer Listing'], 'leaderboard' => ['leaderboard', 'Client Check-ins Leaderboard']]);

test('client reports count visits in range and use the checkout from the latest visit', function (): void {
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->setTime(8, 0), 'checked_out_at' => today()->setTime(9, 0)]);
    MemberAttendance::factory()->open()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->setTime(14, 0)]);
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->subMonth(), 'checked_out_at' => today()->subMonth()->addHour()]);
    MemberAttendance::factory()->create();

    $this->get(route('gym.attendance-reports.leaderboard'))->assertOk()->assertViewHas('members', function ($members): bool {
        return $members->total() === 1 && $members[0]->checkin_count === 2
            && $members[0]->attendances->first()->checked_out_at === null;
    });
    $this->get(route('gym.attendance-reports.clients', ['search' => 'AttendanceAlice Example']))->assertOk()->assertSee('AttendanceAlice Example');
    $this->get(route('gym.attendance-reports.leaderboard', ['gender' => ['']]))->assertOk();
});

test('branch and date filters apply to pages and csv exports', function (): void {
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id]);
    $other = MemberAttendance::factory()->create(['branch_id' => $this->otherBranch->id]);
    $foreign = MemberAttendance::factory()->create();
    $query = ['from' => today()->toDateString(), 'to' => today()->toDateString()];

    $this->withSession([BranchContext::SESSION_KEY => $this->branch->id])->get(route('gym.attendance-reports.clients', $query))->assertOk()
        ->assertSee('AttendanceAlice')->assertDontSee($other->member->customer_name)->assertDontSee($foreign->member->customer_name);
    $response = $this->get(route('gym.attendance-reports.clients-export', $query))->assertOk();
    expect($response->streamedContent())->toContain('AttendanceAlice')->not->toContain($other->member->customer_name, $foreign->member->customer_name);
    $this->get(route('gym.attendance-reports.clients', ['from' => today()->subDays(2)->toDateString(), 'to' => today()->subDay()->toDateString()]))->assertOk()->assertDontSee('AttendanceAlice');
});

test('traffic filters distinguish present traffic daypart age gender level and absent active members', function (): void {
    MemberAttendance::factory()->open()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->setTime(14, 0)]);
    $filters = ['current_traffic' => 1, 'daypart' => ['afternoon'], 'age' => ['25-34'], 'gender' => ['female'], 'level' => [2], 'subscription_status' => ['active']];
    $this->get(route('gym.attendance-reports.clients', $filters))->assertOk()->assertSee('AttendanceAlice');
    $this->get(route('gym.attendance-reports.clients', [...$filters, 'daypart' => ['morning']]))->assertOk()->assertDontSee('AttendanceAlice');
    $absent = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'AbsentBob']);
    Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $absent->id]);
    $this->get(route('gym.attendance-reports.clients', ['irregular_member' => 1]))->assertOk()->assertSee('AbsentBob')->assertDontSee('AttendanceAlice');
});

test('staff and trainer reports respect the selected employee and missed checkouts', function (): void {
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAttendance::factory()->create(['user_id' => $staff->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->subDay()->setTime(8, 0), 'checked_out_at' => null]);
    StaffAttendance::factory()->create();
    $query = ['report' => 'staff_attendance', 'entity' => $staff->id, 'period' => '7'];
    $this->get(route('gym.attendance-reports.team', $query))->assertOk()->assertSee($staff->name)->assertViewHas('total', 1)->assertViewHas('missed', 1);
    $this->get(route('gym.attendance-reports.team-export', $query))->assertOk()->assertDownload();
    $trainer = User::factory()->role(UserRole::Trainer)->create(['gym_id' => $this->gym->id]);
    TrainerProfile::factory()->create(['user_id' => $trainer->id, 'branch_id' => $this->branch->id]);
    TrainerAttendance::factory()->create(['user_id' => $trainer->id, 'branch_id' => $this->branch->id]);
    $this->get(route('gym.attendance-reports.team', ['report' => 'trainer_attendance']))->assertOk()->assertSee($trainer->name)->assertViewHas('total', 1);
});

test('other branch attendance includes only visits away from the home branch', function (): void {
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id]);
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->otherBranch->id]);
    $this->withSession([BranchContext::SESSION_KEY => $this->otherBranch->id])
        ->get(route('gym.attendance-reports.team', ['report' => 'multi_gym_attendance']))->assertOk()->assertViewHas('total', 1)->assertSee('AttendanceAlice');
});

test('report validation rejects reversed dates malformed filters and foreign plans', function (): void {
    $this->getJson(route('gym.attendance-reports.clients', ['from' => '2026-12-25', 'to' => '2026-12-24', 'gender' => ['invalid'], 'membership_plan' => 99999]))
        ->assertUnprocessable()->assertJsonValidationErrors(['to', 'gender.0', 'membership_plan']);
});

test('staff permissions restrict report types exports deletion and unassigned branches', function (): void {
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['members.view']]]);
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id]);
    $other = MemberAttendance::factory()->create(['branch_id' => $this->otherBranch->id]);
    $this->actingAs($staff)->get(route('gym.attendance-reports.clients'))->assertOk()->assertSee('AttendanceAlice')->assertDontSee($other->member->customer_name);
    $this->get(route('gym.attendance-reports.team', ['report' => 'staff_attendance']))->assertForbidden();
    $this->get(route('gym.attendance-reports.clients-export'))->assertForbidden();
    $this->delete(route('gym.attendance-reports.destroy', $other))->assertForbidden();
});

test('attendance deletion cannot cross gyms and removes only the selected visit', function (): void {
    $visit = MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id]);
    $foreign = MemberAttendance::factory()->create();
    $this->delete(route('gym.attendance-reports.destroy', $foreign))->assertNotFound();
    $this->delete(route('gym.attendance-reports.destroy', $visit))->assertRedirect();
    $this->assertModelMissing($visit);
    $this->assertModelExists($foreign);
});

test('csv exports neutralize spreadsheet formulas', function (): void {
    $this->member->update(['customer_first_name' => '=danger']);
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id]);
    $response = $this->get(route('gym.attendance-reports.clients-export'))->assertOk();
    expect($response->streamedContent())->toContain("'=danger");
});

test('unauthenticated attendance reports require login', function (): void {
    auth()->logout();
    $this->get(route('gym.attendance-reports.clients'))->assertRedirect(route('login'));
});

test('membership category balance and present subscription filters use actual subscriptions', function (): void {
    $plan = MembershipPlan::factory()->for($this->gym)->create(['categories' => ['weight_training']]);
    $this->member->subscriptions()->update(['membership_plan_id' => $plan->id, 'paid_amount' => 500, 'end_date' => today()->addDays(3)]);
    MemberAttendance::factory()->open()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id]);
    $query = ['category' => 'weight_training', 'membership_plan' => $plan->id, 'balance_payment' => 1, 'present_checkin' => ['about_to_expire']];
    $this->get(route('gym.attendance-reports.clients', $query))->assertOk()->assertSee('AttendanceAlice');
    $this->get(route('gym.attendance-reports.clients', [...$query, 'category' => 'yoga']))->assertOk()->assertDontSee('AttendanceAlice');
    $this->get(route('gym.attendance-reports.clients', ['subscription_status' => ['inactive']]))->assertOk()->assertDontSee('AttendanceAlice');
    $this->member->subscriptions()->update(['end_date' => today()->subDay()]);
    $this->get(route('gym.attendance-reports.clients', ['present_checkin' => ['expired'], 'subscription_status' => ['inactive']]))->assertOk()->assertSee('AttendanceAlice');
});

test('date presets rank clients by checkins and exclude stale open visits from present traffic', function (): void {
    MemberAttendance::factory()->open()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->subDays(5)]);
    $this->get(route('gym.attendance-reports.clients', ['period' => '3']))->assertOk()->assertDontSee('AttendanceAlice');
    $this->get(route('gym.attendance-reports.clients', ['period' => '7']))->assertOk()->assertSee('AttendanceAlice');
    $this->get(route('gym.attendance-reports.clients', ['current_traffic' => 1]))->assertOk()->assertDontSee('AttendanceAlice');
    $leader = Enquiry::factory()->create(['branch_id' => $this->branch->id]);
    MemberAttendance::factory()->count(2)->create(['enquiry_id' => $leader->id, 'branch_id' => $this->branch->id]);
    $this->get(route('gym.attendance-reports.leaderboard', ['from' => today()->subDays(7)->toDateString()]))->assertOk()
        ->assertViewHas('members', fn ($members): bool => $members->pluck('id')->all() === [$leader->id, $this->member->id]);
});

test('own client restrictions also apply to export and deletion', function (): void {
    $staff = gymStaff($this->gym, [$this->branch], ['only_his_clients' => true]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['members.view', 'csv.customer_attendance_listing_page', 'customer_attendance.delete']]]);
    $visit = MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id]);
    $this->actingAs($staff)->get(route('gym.attendance-reports.clients'))->assertOk()->assertDontSee('AttendanceAlice');
    $response = $this->get(route('gym.attendance-reports.clients-export'))->assertOk();
    expect($response->streamedContent())->not->toContain('AttendanceAlice');
    $this->delete(route('gym.attendance-reports.destroy', $visit))->assertNotFound();
    $this->member->update(['client_rep_id' => $staff->id]);
    $this->get(route('gym.attendance-reports.clients'))->assertOk()->assertSee('AttendanceAlice');
});

test('reports open on today like the reference panel', function (): void {
    MemberAttendance::factory()->create(['enquiry_id' => $this->member->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->subDay()->setTime(8, 0), 'checked_out_at' => today()->subDay()->setTime(9, 0)]);

    $this->get(route('gym.attendance-reports.clients'))->assertOk()->assertDontSee('AttendanceAlice')
        ->assertViewHas('filter', fn ($filter): bool => $filter->get('from') === '2026-12-24' && $filter->get('to') === '2026-12-24');
    $this->get(route('gym.attendance-reports.clients', ['period' => '3']))->assertSee('AttendanceAlice');
});

test('report insights always show trainer and staff totals for the range or for all data', function (): void {
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAttendance::factory()->create(['user_id' => $staff->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->setTime(9, 0), 'checked_out_at' => today()->setTime(12, 0)]);
    StaffAttendance::factory()->create(['user_id' => $staff->id, 'branch_id' => $this->branch->id, 'checked_in_at' => today()->subWeeks(3), 'checked_out_at' => null]);
    StaffAttendance::factory()->create(['branch_id' => Branch::factory()->create()->id]);

    $this->get(route('gym.attendance-reports.team'))->assertOk()->assertSee('Total Trainer Attendance')
        ->assertViewHas('insights', ['Total Trainer Attendance' => 0, 'Missed Trainer Attendance' => 0, 'Total Staff Attendance' => 1, 'Missed Staff Attendance' => 0]);
    $this->get(route('gym.attendance-reports.team', ['all_data' => 1]))
        ->assertViewHas('insights', fn (array $insights): bool => $insights['Total Staff Attendance'] === 2 && $insights['Missed Staff Attendance'] === 1);
});

test('staff only see the insights for report types their role allows', function (): void {
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['trainers.view']]]);
    $staff = gymStaff($this->gym, [$this->branch]);

    $this->actingAs($staff)->get(route('gym.attendance-reports.team'))->assertOk()
        ->assertViewHas('insights', fn (array $insights): bool => array_keys($insights) === ['Total Trainer Attendance', 'Missed Trainer Attendance']);
});
