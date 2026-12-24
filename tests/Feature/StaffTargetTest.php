<?php

use App\Models\Branch;
use App\Models\Gym;
use App\Models\StaffTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-24 10:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->employee = gymStaff($this->gym, [$this->branch], ['first_name' => 'Raj', 'last_name' => 'Yogi']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function targetForm(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'user_id' => test()->employee->id,
        'year' => 2026,
        'months' => [11, 12],
        'target_type' => 'PT',
        'commission_type' => 'PC',
        'levels' => [
            ['target' => '50000', 'commission' => '2'],
            ['target' => '80000', 'commission' => '3.5'],
            ['target' => '', 'commission' => ''],
        ],
        ...$overrides,
    ];
}

test('the owner assigns the same target for each ticked month', function () {
    $this->actingAs($this->owner)->post(route('gym.staff.targets.store'), targetForm())
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.staff.targets.index'))->assertSessionHas('status', '2 targets assigned.');

    expect(StaffTarget::orderBy('month')->pluck('month')->all())->toBe([11, 12]);
    expect(StaffTarget::first())
        ->user_id->toBe($this->employee->id)->assigned_by->toBe($this->owner->id)
        ->levels->toBe([['target' => '50000.00', 'commission' => '2.00'], ['target' => '80000.00', 'commission' => '3.50']]);

    $this->get(route('gym.staff.targets.index', ['month' => 12]))->assertOk()
        ->assertSee('Raj Yogi')->assertSee('80,000.00')->assertSee('3.5%')->assertSee('December 2026')->assertDontSee('November 2026');
});

test('targets must rise level by level and percentages cannot pass 100', function () {
    $this->actingAs($this->owner)->post(route('gym.staff.targets.store'), targetForm([
        'levels' => [['target' => '50000', 'commission' => '120'], ['target' => '40000', 'commission' => '']],
    ]))->assertSessionHasErrors(['levels.0.commission']);

    $this->post(route('gym.staff.targets.store'), targetForm([
        'levels' => [['target' => '50000', 'commission' => '2'], ['target' => '40000', 'commission' => '']],
    ]))->assertSessionHasErrors(['levels.1.target' => 'Targets must increase without skipping a level.']);

    expect(StaffTarget::count())->toBe(0);
});

test('an employee cannot get the same target type twice in a month', function () {
    StaffTarget::factory()->for($this->branch)->for($this->employee, 'user')->create(['year' => 2026, 'month' => 12, 'target_type' => 'PT']);

    $this->actingAs($this->owner)->post(route('gym.staff.targets.store'), targetForm())
        ->assertSessionHasErrors(['months' => 'This employee already has this target type for a selected month. Edit the existing target.']);
    expect(StaffTarget::count())->toBe(1);
});

test('targets can only go to active employees of the chosen fitness center', function () {
    $otherBranch = Branch::factory()->for($this->gym)->create();
    $elsewhere = gymStaff($this->gym, [$otherBranch]);
    $inactive = gymStaff($this->gym, [$this->branch], ['deactivated_at' => now()]);
    $foreign = gymStaff(Gym::factory()->create(), [Branch::factory()->create()]);

    foreach ([$elsewhere, $inactive, $foreign] as $user) {
        $this->actingAs($this->owner)->post(route('gym.staff.targets.store'), targetForm(['user_id' => $user->id]))
            ->assertSessionHasErrors(['user_id' => 'Choose an active staff member or trainer assigned to this fitness center.']);
    }
    expect(StaffTarget::count())->toBe(0);
});

test('a target can be edited for one month and deleted singly or in bulk', function () {
    [$first, $second, $third] = StaffTarget::factory()->count(3)->for($this->branch)->for($this->employee, 'user')
        ->sequence(['month' => 1], ['month' => 2], ['month' => 3])->create(['year' => 2026]);

    $this->actingAs($this->owner)->get(route('gym.staff.targets.index', ['edit' => $first->id]))->assertOk()->assertSee('Edit Target');
    $this->put(route('gym.staff.targets.update', $first), targetForm(['months' => [4, 5]]))->assertSessionHasErrors('months');
    $this->put(route('gym.staff.targets.update', $first), targetForm(['months' => [4], 'target_type' => 'GT']))->assertSessionHasNoErrors();
    expect($first->fresh())->month->toBe(4)->target_type->toBe('GT');

    $this->delete(route('gym.staff.targets.destroy', $second))->assertRedirect();
    $this->assertModelMissing($second);

    $this->post(route('gym.staff.targets.bulk'), ['action' => 'delete', 'ids' => [$first->id, $third->id]])->assertSessionHas('status', '2 targets deleted.');
    expect(StaffTarget::count())->toBe(0);
});

test('another gyms targets cannot be seen edited or deleted', function () {
    $foreign = StaffTarget::factory()->create();

    $this->actingAs($this->owner)->get(route('gym.staff.targets.index', ['edit' => $foreign->id]))->assertNotFound();
    $this->put(route('gym.staff.targets.update', $foreign), targetForm(['months' => [1]]))->assertNotFound();
    $this->delete(route('gym.staff.targets.destroy', $foreign))->assertNotFound();
    $this->post(route('gym.staff.targets.bulk'), ['action' => 'delete', 'ids' => [$foreign->id]]);
    $this->assertModelExists($foreign);
});
