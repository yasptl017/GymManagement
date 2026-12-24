<?php

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Program;
use App\Models\ProgramAttendance;
use App\Models\StaffAccessControl;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function programForm(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'name' => 'Live Yoga',
        'meeting_link' => 'https://meet.example.com/yoga',
        'working_days' => ['Monday', 'Friday'],
        'gender' => 'unisex',
        'start_time' => '07:00',
        'end_time' => '08:00',
        'program_type' => 'paid',
        'categories' => ['weight_training'],
        'action' => 'save_and_close',
        ...$overrides,
    ];
}

test('a program is saved and listed with its days, type and link', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.classes.programs.store'), programForm())
        ->assertRedirect(route('gym.classes.programs.index'));

    expect(Program::sole())->branch_id->toBe($this->branch->id)->program_type->toBe('paid');

    $this->actingAs($this->owner)
        ->get(route('gym.classes.programs.index'))
        ->assertOk()
        ->assertSeeInOrder(['Live Yoga', 'Mon, Fri', 'Paid', 'https://meet.example.com/yoga', 'Active']);
});

test('a program needs a web meeting link', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.classes.programs.store'), programForm(['meeting_link' => 'javascript:alert(1)']))
        ->assertSessionHasErrors('meeting_link');

    expect(Program::count())->toBe(0);
});

test('a program is edited and deactivated', function () {
    $program = Program::factory()->for($this->branch)->create();

    $this->actingAs($this->owner)->get(route('gym.classes.programs.edit', $program))->assertOk();
    $this->actingAs($this->owner)->put(route('gym.classes.programs.update', $program), programForm(['name' => 'Renamed']));
    $this->actingAs($this->owner)
        ->post(route('gym.classes.programs.bulk'), ['action' => 'deactivate', 'ids' => [$program->id]])
        ->assertSessionHas('status', '1 program deactivated.');

    expect($program->refresh())->name->toBe('Renamed')->deactivated_at->not->toBeNull();
});

test('another gym program cannot be opened or changed', function () {
    $program = Program::factory()->create();

    $this->actingAs($this->owner)->get(route('gym.classes.programs.edit', $program))->assertNotFound();
    $this->actingAs($this->owner)->post(route('gym.classes.programs.bulk'), ['action' => 'delete', 'ids' => [$program->id]]);

    expect($program->fresh())->not->toBeNull();
});

test('a client is marked present for an active program and listed', function () {
    $program = Program::factory()->for($this->branch)->create(['name' => 'Live Yoga']);
    $member = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Asha', 'customer_last_name' => 'Patel']);

    $this->actingAs($this->owner)
        ->post(route('gym.classes.programs.attendance.store'), ['program_id' => $program->id, 'member_code' => $member->code, 'attended_at' => '2026-12-24 07:05'])
        ->assertSessionHas('status', 'Asha Patel marked present for Live Yoga.');

    expect(ProgramAttendance::sole())->enquiry_id->toBe($member->id)->recorded_by->toBe($this->owner->id);

    $this->actingAs($this->owner)
        ->get(route('gym.classes.programs.attendance.index'))
        ->assertOk()
        ->assertSeeInOrder(['Total :', '1', 'Asha Patel', 'Live Yoga']);
});

test('attendance is not marked for a deactivated program or an outside client', function () {
    $closed = Program::factory()->for($this->branch)->create(['deactivated_at' => now()]);
    $open = Program::factory()->for($this->branch)->create();
    $outsider = Enquiry::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.classes.programs.attendance.store'), ['program_id' => $closed->id, 'member_code' => $outsider->code, 'attended_at' => '2026-12-24 07:05'])
        ->assertSessionHasErrors(['program_id' => 'Choose one of your active programs.']);
    $this->actingAs($this->owner)
        ->post(route('gym.classes.programs.attendance.store'), ['program_id' => $open->id, 'member_code' => $outsider->code, 'attended_at' => '2026-12-24 07:05'])
        ->assertSessionHasErrors('member_code');

    expect(ProgramAttendance::count())->toBe(0);
});

test('staff need the program permissions', function () {
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['programs.view']]]);
    $staff = gymStaff($this->gym, [$this->branch]);

    $this->actingAs($staff)->get(route('gym.classes.programs.index'))->assertOk();
    $this->actingAs($staff)->get(route('gym.classes.programs.create'))->assertForbidden();
    $this->actingAs($staff)->get(route('gym.classes.programs.attendance.index'))->assertForbidden();
});
