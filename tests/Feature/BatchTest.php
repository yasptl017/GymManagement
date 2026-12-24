<?php

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\StaffAccessControl;
use App\Models\TrainerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj']);
    $this->trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Prince Yogi']);
    TrainerProfile::factory()->for($this->trainer)->create(['branch_id' => $this->branch->id]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function batchForm(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'name' => 'Sunrise Zumba',
        'capacity' => '12',
        'room_name' => 'Studio 2',
        'categories' => ['weight_training'],
        'working_days' => ['Monday', 'Thursday'],
        'start_time' => '06:30',
        'end_time' => '07:30',
        'gender' => 'women',
        'trainer_ids' => [test()->trainer->id],
        'action' => 'save_and_close',
        ...$overrides,
    ];
}

test('a batch is saved with its days, times and trainers', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.classes.batches.store'), batchForm())
        ->assertRedirect(route('gym.classes.batches.index'));

    $batch = Batch::sole();
    expect($batch)
        ->branch_id->toBe($this->branch->id)
        ->created_by->toBe($this->owner->id)
        ->capacity->toBe(12)
        ->working_days->toBe(['Monday', 'Thursday'])
        ->gender->toBe('women')
        ->and($batch->trainers->pluck('id')->all())->toBe([$this->trainer->id]);

    $this->actingAs($this->owner)
        ->get(route('gym.classes.batches.index'))
        ->assertOk()
        ->assertSeeInOrder(['Sunrise Zumba', $batch->code, '06:30 AM - 07:30 AM', '12', 'Prince Yogi', 'Mon, Thu']);
});

test('a batch needs a working day and an end time after the start', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.classes.batches.store'), batchForm(['working_days' => [], 'end_time' => '06:00']))
        ->assertSessionHasErrors(['working_days' => 'Select at least one working day.', 'end_time']);

    expect(Batch::count())->toBe(0);
});

test('a batch cannot be saved to another gym branch or with another gym trainer', function () {
    $outsideBranch = Branch::factory()->create();
    $outsideTrainer = User::factory()->role(UserRole::Trainer)->create();

    $this->actingAs($this->owner)
        ->post(route('gym.classes.batches.store'), batchForm(['branch_id' => $outsideBranch->id, 'trainer_ids' => [$outsideTrainer->id]]))
        ->assertSessionHasErrors(['branch_id', 'trainer_ids.0']);

    expect(Batch::count())->toBe(0);
});

test('editing a batch updates it and its trainers', function () {
    $batch = Batch::factory()->for($this->branch)->create(['name' => 'Old Name']);
    $batch->trainers()->attach($this->trainer);

    $this->actingAs($this->owner)
        ->get(route('gym.classes.batches.edit', $batch))
        ->assertOk()
        ->assertSee('Old Name');

    $this->actingAs($this->owner)
        ->put(route('gym.classes.batches.update', $batch), batchForm(['name' => 'New Name', 'trainer_ids' => []]))
        ->assertRedirect(route('gym.classes.batches.index'));

    expect($batch->refresh()->name)->toBe('New Name')
        ->and($batch->trainers()->count())->toBe(0);
});

test('another gym batch cannot be opened or changed', function () {
    $batch = Batch::factory()->create();

    $this->actingAs($this->owner)->get(route('gym.classes.batches.edit', $batch))->assertNotFound();
    $this->actingAs($this->owner)->put(route('gym.classes.batches.update', $batch), batchForm())->assertNotFound();
    $this->actingAs($this->owner)->post(route('gym.classes.batches.bulk'), ['action' => 'delete', 'ids' => [$batch->id]]);

    expect($batch->fresh())->not->toBeNull();
});

test('deactivated batches move to their own list and can be activated again', function () {
    $batch = Batch::factory()->for($this->branch)->create(['name' => 'Night Spin']);

    $this->actingAs($this->owner)
        ->post(route('gym.classes.batches.bulk'), ['action' => 'deactivate', 'ids' => [$batch->id]])
        ->assertSessionHas('status', '1 batch deactivated.');

    $this->actingAs($this->owner)->get(route('gym.classes.batches.index'))->assertDontSee('Night Spin');
    $this->actingAs($this->owner)->get(route('gym.classes.batches.index', ['view' => 'deactivated']))->assertSee('Night Spin');

    $this->actingAs($this->owner)->post(route('gym.classes.batches.bulk'), ['action' => 'activate', 'ids' => [$batch->id]]);

    expect($batch->refresh()->deactivated_at)->toBeNull();
});

test('deleting a batch deletes its bookings and frees its fixed members', function () {
    $batch = Batch::factory()->for($this->branch)->create();
    $member = Enquiry::factory()->for($this->branch)->create(['batch_id' => $batch->id]);
    ClassBooking::factory()->for($batch)->create(['enquiry_id' => $member->id]);

    $this->actingAs($this->owner)
        ->post(route('gym.classes.batches.bulk'), ['action' => 'delete', 'ids' => [$batch->id]])
        ->assertSessionHas('status', '1 batch deleted.');

    expect(Batch::count())->toBe(0)
        ->and(ClassBooking::count())->toBe(0)
        ->and($member->refresh()->batch_id)->toBeNull();
});

test('the batch list is filtered by search, category and day', function () {
    Batch::factory()->for($this->branch)->create(['name' => 'Weekend Yoga', 'working_days' => ['Saturday'], 'categories' => ['yoga']]);
    Batch::factory()->for($this->branch)->create(['name' => 'Weekday Lift', 'working_days' => ['Monday'], 'categories' => ['weight_training']]);

    $this->actingAs($this->owner)->get(route('gym.classes.batches.index', ['days' => ['Saturday']]))
        ->assertSee('Weekend Yoga')->assertDontSee('Weekday Lift');
    $this->actingAs($this->owner)->get(route('gym.classes.batches.index', ['category' => 'weight_training']))
        ->assertSee('Weekday Lift')->assertDontSee('Weekend Yoga');
    $this->actingAs($this->owner)->get(route('gym.classes.batches.index', ['search' => 'yoga']))
        ->assertSee('Weekend Yoga')->assertDontSee('Weekday Lift');
});

test('the client database is filtered by fixed batch', function () {
    $batch = Batch::factory()->for($this->branch)->create(['name' => 'Early Birds']);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Fixed', 'customer_last_name' => 'Client', 'batch_id' => $batch->id, 'status' => 'converted']);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Loose', 'customer_last_name' => 'Client', 'status' => 'converted']);

    $this->actingAs($this->owner)->get(route('gym.members.clients', ['batch' => $batch->id]))
        ->assertOk()->assertSee('Fixed Client')->assertDontSee('Loose Client');
    $this->actingAs($this->owner)->get(route('gym.members.clients', ['batch' => 'none']))
        ->assertOk()->assertSee('Loose Client')->assertDontSee('Fixed Client');
});

test('staff need the batch permission for each batch action', function () {
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['classes.view']]]);
    $staff = gymStaff($this->gym, [$this->branch]);
    $batch = Batch::factory()->for($this->branch)->create();

    $this->actingAs($staff)->get(route('gym.classes.batches.index'))->assertOk();
    $this->actingAs($staff)->get(route('gym.classes.batches.create'))->assertForbidden();
    $this->actingAs($staff)->post(route('gym.classes.batches.bulk'), ['action' => 'deactivate', 'ids' => [$batch->id]])->assertForbidden();
    $this->actingAs($staff)->post(route('gym.classes.batches.bulk'), ['action' => 'delete', 'ids' => [$batch->id]])->assertForbidden();

    expect($batch->refresh()->deactivated_at)->toBeNull();
});
