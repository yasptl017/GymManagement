<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Gym;
use App\Models\TrainerLeaveRequest;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create([
        'name' => 'Jordan Trainer', 'email' => 'jordan@example.test',
    ]);
    TrainerProfile::factory()->for($this->trainer)->for($this->branch)->create(['mobile' => '9876543210']);
});

/** @param array<string, mixed> $attributes */
function trainerLeave(array $attributes = []): TrainerLeaveRequest
{
    return TrainerLeaveRequest::factory()->create([
        'gym_id' => test()->gym->id,
        'branch_id' => test()->branch->id,
        'trainer_id' => test()->trainer->id,
        ...$attributes,
    ]);
}

test('leave requests appear under trainers and the empty page has the requested filters and actions', function () {
    $this->actingAs($this->gym->owner)->get(route('gym.leave-requests.index'))
        ->assertOk()
        ->assertSeeInOrder(['Trainers', 'Add Trainer', 'My Trainers', 'Client Transformations', 'Leave Requests'])
        ->assertSee('Trainer Leave Requests')
        ->assertSeeInOrder(['Created Date', 'Select Trainer', 'Leave Status', 'Leave Type', 'Leave Mode'])
        ->assertSee('Approve as Paid')->assertSee('Approve as Unpaid')->assertSee('Reject')
        ->assertSee('No leave requests found');
});

test('the listing includes the leave details and escapes free text', function () {
    $leave = trainerLeave([
        'reason' => '<script>alert("leave")</script>',
        'start_date' => '2026-12-24', 'end_date' => '2026-12-26',
    ]);

    $this->actingAs($this->gym->owner)->get(route('gym.leave-requests.index'))
        ->assertOk()->assertSee($this->trainer->name)->assertSee($this->trainer->email)->assertSee('9876543210')
        ->assertSeeInOrder(['Leave Start Date', 'Leave End Date', 'Leave Days', 'Requested Date', 'Leave Mode', 'Leave Type', 'Leave Status', 'Reason', 'Cancelled'])
        ->assertSee('24 Dec 2026')->assertSee('26 Dec 2026')
        ->assertSee($leave->reason)->assertDontSee($leave->reason, false);
});

test('only the current gyms and selected branchs requests are listed', function () {
    trainerLeave(['reason' => 'Selected branch reason']);
    $otherBranch = Branch::factory()->for($this->gym)->create();
    trainerLeave(['branch_id' => $otherBranch->id, 'reason' => 'Other branch reason']);
    TrainerLeaveRequest::factory()->create(['reason' => 'Other gym reason']);

    $this->actingAs($this->gym->owner)->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->get(route('gym.leave-requests.index'))->assertOk()
        ->assertSee('Selected branch reason')->assertDontSee('Other branch reason')->assertDontSee('Other gym reason');
});

test('all branches shows both branches of the same gym', function () {
    trainerLeave(['reason' => 'First branch request']);
    trainerLeave(['branch_id' => Branch::factory()->for($this->gym)->create()->id, 'reason' => 'Second branch request']);

    $this->actingAs($this->gym->owner)->get(route('gym.leave-requests.index'))->assertOk()
        ->assertSee('First branch request')->assertSee('Second branch request');
});

test('requests can be searched by trainer name email or mobile', function (string $search) {
    trainerLeave(['reason' => 'Matching trainer request']);
    $other = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create([
        'name' => 'Other Coach', 'email' => 'different@example.test',
    ]);
    TrainerProfile::factory()->for($other)->for($this->branch)->create(['mobile' => '9123456780']);
    trainerLeave(['trainer_id' => $other->id, 'reason' => 'Unmatched trainer request']);

    $this->actingAs($this->gym->owner)->get(route('gym.leave-requests.index', ['search' => $search]))
        ->assertOk()->assertSee('Matching trainer request')->assertDontSee('Unmatched trainer request');
})->with(['Jordan', 'jordan@example.test', '9876543210']);

test('trainer status type and mode filters apply together', function () {
    trainerLeave(['status' => 'approved', 'leave_type' => 'unpaid', 'mode' => 'morning_half', 'reason' => 'Matching filtered request']);
    trainerLeave(['status' => 'pending', 'leave_type' => 'unpaid', 'mode' => 'morning_half', 'reason' => 'Wrong status request']);
    trainerLeave(['status' => 'approved', 'leave_type' => 'paid', 'mode' => 'morning_half', 'reason' => 'Wrong type request']);
    trainerLeave(['status' => 'approved', 'leave_type' => 'unpaid', 'mode' => 'evening_half', 'reason' => 'Wrong mode request']);
    $other = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();
    TrainerProfile::factory()->for($other)->for($this->branch)->create();
    trainerLeave(['trainer_id' => $other->id, 'status' => 'approved', 'leave_type' => 'unpaid', 'mode' => 'morning_half', 'reason' => 'Wrong trainer request']);

    $this->actingAs($this->gym->owner)->get(route('gym.leave-requests.index', [
        'trainer' => $this->trainer->id, 'status' => 'approved', 'type' => 'unpaid', 'mode' => 'morning_half',
    ]))->assertOk()->assertSee('Matching filtered request')
        ->assertDontSee('Wrong status request')->assertDontSee('Wrong type request')
        ->assertDontSee('Wrong mode request')->assertDontSee('Wrong trainer request');
});

test('created date range is inclusive and filters requested dates rather than leave dates', function () {
    trainerLeave(['created_at' => '2026-12-01 00:00:00', 'start_date' => '2027-01-01', 'end_date' => '2027-01-01', 'reason' => 'First boundary']);
    trainerLeave(['created_at' => '2026-12-22 23:59:59', 'reason' => 'Last boundary']);
    trainerLeave(['created_at' => '2026-11-30 23:59:59', 'reason' => 'Before range']);
    trainerLeave(['created_at' => '2026-12-23 00:00:00', 'reason' => 'After range']);

    $this->actingAs($this->gym->owner)->get(route('gym.leave-requests.index', ['from' => '2026-12-01', 'to' => '2026-12-22']))
        ->assertOk()->assertSee('First boundary')->assertSee('Last boundary')->assertDontSee('Before range')->assertDontSee('After range');
});

test('leave days count both endpoints and half day modes', function (string $start, string $end, string $mode, float $days) {
    $leave = trainerLeave(['start_date' => $start, 'end_date' => $end, 'mode' => $mode]);

    $this->actingAs($this->gym->owner)->get(route('gym.leave-requests.index'))->assertOk()
        ->assertViewHas('leaves', fn ($leaves): bool => $leaves->first()->leave_days === $days);
})->with([
    ['2026-12-24', '2026-12-24', 'full', 1.0],
    ['2026-12-24', '2026-12-26', 'full', 3.0],
    ['2026-12-24', '2026-12-24', 'morning_half', 0.5],
    ['2026-12-24', '2026-12-24', 'evening_half', 0.5],
    ['2026-12-24', '2026-12-26', 'morning_half', 1.5],
]);

test('bulk reviews persist the decision type reviewer and time for only selected requests', function (string $action, string $status, ?string $type) {
    $this->freezeTime();
    $first = trainerLeave();
    $second = trainerLeave();
    $unselected = trainerLeave();
    $listUrl = route('gym.leave-requests.index', ['status' => 'pending']);

    $this->actingAs($this->gym->owner)->from($listUrl)->patch(route('gym.leave-requests.update'), [
        'ids' => [$first->id, $second->id], 'action' => $action, 'reviewed_by' => $this->trainer->id,
    ])->assertRedirect($listUrl)->assertSessionHasNoErrors()->assertSessionHas('status');

    foreach ([$first, $second] as $leave) {
        $this->assertDatabaseHas('trainer_leave_requests', [
            'id' => $leave->id, 'status' => $status, 'leave_type' => $type,
            'reviewed_by' => $this->gym->owner->id, 'reviewed_at' => now()->toDateTimeString(),
        ]);
    }
    $this->assertDatabaseHas('trainer_leave_requests', ['id' => $unselected->id, 'status' => 'pending', 'reviewed_by' => null]);
})->with([
    ['approve_paid', 'approved', 'paid'],
    ['approve_unpaid', 'approved', 'unpaid'],
    ['reject', 'rejected', null],
]);

test('cancelled or previously reviewed requests cannot be reviewed and prevent partial bulk changes', function (string $state) {
    $pending = trainerLeave();
    $locked = trainerLeave($state === 'cancelled' ? ['cancelled_at' => now()] : ['status' => $state]);

    $this->actingAs($this->gym->owner)->patch(route('gym.leave-requests.update'), [
        'ids' => [$pending->id, $locked->id], 'action' => 'approve_paid',
    ])->assertSessionHasErrors(['ids' => 'Only pending requests that have not been cancelled can be reviewed. Refresh the list and select them again.']);

    $this->assertDatabaseHas('trainer_leave_requests', ['id' => $pending->id, 'status' => 'pending', 'reviewed_by' => null]);
    expect($locked->fresh()->status)->toBe($locked->status);
})->with(['approved', 'rejected', 'cancelled']);

test('foreign gym and out of scope branch requests cannot be reviewed', function (string $scope) {
    $pending = trainerLeave();
    $outside = $scope === 'gym'
        ? TrainerLeaveRequest::factory()->create()
        : trainerLeave(['branch_id' => Branch::factory()->for($this->gym)->create()->id]);

    $this->actingAs($this->gym->owner)->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->patch(route('gym.leave-requests.update'), ['ids' => [$pending->id, $outside->id], 'action' => 'reject'])
        ->assertSessionHasErrors('ids.1');

    $this->assertDatabaseHas('trainer_leave_requests', ['id' => $pending->id, 'status' => 'pending']);
    $this->assertDatabaseHas('trainer_leave_requests', ['id' => $outside->id, 'status' => 'pending']);
})->with(['gym', 'branch']);

test('bulk actions validate the selection and action', function (string $kind, string $error) {
    $leave = trainerLeave();
    $data = match ($kind) {
        'missing selection' => ['action' => 'reject'],
        'invalid action' => ['ids' => [$leave->id], 'action' => 'delete'],
        'duplicates' => ['ids' => [$leave->id, $leave->id], 'action' => 'reject'],
        'unknown record' => ['ids' => [999999], 'action' => 'reject'],
    };

    $this->actingAs($this->gym->owner)->patch(route('gym.leave-requests.update'), $data)->assertSessionHasErrors($error);
    $this->assertDatabaseHas('trainer_leave_requests', ['id' => $leave->id, 'status' => 'pending']);
})->with([
    ['missing selection', 'ids'], ['invalid action', 'action'], ['duplicates', 'ids.0'], ['unknown record', 'ids.0'],
]);

test('invalid list filters are rejected', function (array $filters, string $error) {
    $this->actingAs($this->gym->owner)->from(route('gym.leave-requests.index'))
        ->get(route('gym.leave-requests.index', $filters))->assertSessionHasErrors($error);
})->with([
    [['from' => '2026-12-22', 'to' => '2026-12-01'], 'to'],
    [['from' => 'not-a-date'], 'from'],
    [['status' => 'unknown'], 'status'],
    [['mode' => 'unknown'], 'mode'],
    [['type' => 'unknown'], 'type'],
    [['trainer' => 'invalid'], 'trainer'],
]);

test('pagination retains active filters', function () {
    TrainerLeaveRequest::factory()->count(21)->create([
        'gym_id' => $this->gym->id, 'branch_id' => $this->branch->id, 'trainer_id' => $this->trainer->id,
    ]);

    $this->actingAs($this->gym->owner)->get(route('gym.leave-requests.index', ['status' => 'pending']))
        ->assertOk()->assertSee('status=pending&amp;page=2', false)
        ->assertViewHas('leaves', fn ($leaves): bool => $leaves->count() === 20 && $leaves->total() === 21);
});

test('guests are redirected to login', function () {
    $this->get(route('gym.leave-requests.index'))->assertRedirect(route('login'));
    $this->patch(route('gym.leave-requests.update'), [])->assertRedirect(route('login'));
});

test('non-owner roles cannot list or review leave requests', function (UserRole $role) {
    $user = User::factory()->role($role)->create();
    $this->actingAs($user)->get(route('gym.leave-requests.index'))->assertForbidden();
    $this->patch(route('gym.leave-requests.update'), [])->assertForbidden();
})->with([UserRole::SuperAdmin, UserRole::Trainer, UserRole::Staff, UserRole::Member]);
