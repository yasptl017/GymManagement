<?php

use App\Enums\UserRole;
use App\Models\AccountSession;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\StaffAccessControl;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->batch = Batch::factory()->for($this->branch)->create(['name' => 'Morning Cardio', 'capacity' => 1, 'working_days' => ['Thursday'], 'gender' => 'unisex']);
    $this->member = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Asha', 'customer_last_name' => 'Patel', 'gender' => 'female']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function bookingForm(array $overrides = []): array
{
    return [
        'batch_id' => test()->batch->id,
        'class_date' => '2026-12-24',
        'member_code' => test()->member->code,
        ...$overrides,
    ];
}

test('a member is booked into a class that has a place', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.classes.bookings.store'), bookingForm())
        ->assertSessionHas('status', 'Asha Patel booked into Morning Cardio.');

    expect(ClassBooking::sole())
        ->status->toBe('booked')
        ->enquiry_id->toBe($this->member->id)
        ->booked_by->toBe($this->owner->id);

    $this->actingAs($this->owner)
        ->get(route('gym.classes.bookings.index', ['date' => '2026-12-24']))
        ->assertOk()
        ->assertSee('Asha Patel');
});

test('a booking past the capacity waits in the class waiting list', function () {
    ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24']);

    $this->actingAs($this->owner)
        ->post(route('gym.classes.bookings.store'), bookingForm())
        ->assertSessionHas('status', 'The class is full: Asha Patel is on the Class Waiting List.');

    expect(ClassBooking::where('enquiry_id', $this->member->id)->sole()->status)->toBe('pending');

    $this->actingAs($this->owner)
        ->get(route('gym.classes.waiting-list', ['from' => '2026-12-01', 'to' => '2026-12-31']))
        ->assertOk()
        ->assertSee('Asha Patel');
});

test('a class is not booked on a day the batch does not run', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.classes.bookings.store'), bookingForm(['class_date' => '2026-12-25']))
        ->assertSessionHasErrors(['class_date' => 'Morning Cardio does not run on Friday, Dec 25.']);

    expect(ClassBooking::count())->toBe(0);
});

test('a men only batch does not take a woman', function () {
    $this->batch->update(['gender' => 'men']);

    $this->actingAs($this->owner)
        ->post(route('gym.classes.bookings.store'), bookingForm())
        ->assertSessionHasErrors(['member_code' => 'Morning Cardio is for men only.']);
});

test('a member is not booked twice into the same class', function () {
    ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24', 'enquiry_id' => $this->member->id]);

    $this->actingAs($this->owner)
        ->post(route('gym.classes.bookings.store'), bookingForm())
        ->assertSessionHasErrors(['member_code' => 'Asha Patel is already booked into this class.']);

    expect(ClassBooking::count())->toBe(1);
});

test('a member of another gym cannot be booked', function () {
    $outsider = Enquiry::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.classes.bookings.store'), bookingForm(['member_code' => $outsider->code]))
        ->assertSessionHasErrors('member_code');

    expect(ClassBooking::count())->toBe(0);
});

test('a waiting booking is approved only once a place is free', function () {
    $taken = ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24']);
    $waiting = ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24', 'status' => 'pending']);

    $this->actingAs($this->owner)
        ->post(route('gym.classes.bookings.bulk'), ['action' => 'approve', 'ids' => [$waiting->id]])
        ->assertSessionHas('status', '0 bookings approved. 1 still waiting: their class is full.');
    expect($waiting->refresh()->status)->toBe('pending');

    $this->actingAs($this->owner)->post(route('gym.classes.bookings.bulk'), ['action' => 'cancel', 'ids' => [$taken->id]]);
    $this->actingAs($this->owner)
        ->post(route('gym.classes.bookings.bulk'), ['action' => 'approve', 'ids' => [$waiting->id]])
        ->assertSessionHas('status', '1 booking approved.');

    expect($waiting->refresh()->status)->toBe('approved')
        ->and($taken->refresh())->status->toBe('cancelled')->cancel_source->toBe('Gym panel');
});

test('checked in, cancelled and deleted bookings appear in their registers', function () {
    $checkedIn = ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24', 'enquiry_id' => $this->member->id]);
    $cancelled = ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24']);
    $deleted = ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24']);

    $this->actingAs($this->owner)->post(route('gym.classes.bookings.bulk'), ['action' => 'check_in', 'ids' => [$checkedIn->id]]);
    $this->actingAs($this->owner)->post(route('gym.classes.bookings.bulk'), ['action' => 'cancel', 'ids' => [$cancelled->id]]);
    $this->actingAs($this->owner)->post(route('gym.classes.bookings.bulk'), ['action' => 'delete', 'ids' => [$deleted->id]]);

    $this->actingAs($this->owner)->get(route('gym.classes.batch-attendance'))
        ->assertOk()->assertSee('Asha Patel')->assertDontSee($cancelled->member->customer_name);
    $this->actingAs($this->owner)->get(route('gym.classes.registers', 'cancelled'))
        ->assertOk()->assertSee('Cancel Class History')->assertSee($cancelled->member->customer_name)->assertDontSee($deleted->member->customer_name);
    $this->actingAs($this->owner)->get(route('gym.classes.registers', 'deleted'))
        ->assertOk()->assertSee($deleted->member->customer_name)->assertDontSee($cancelled->member->customer_name);

    $this->actingAs($this->owner)->get(route('gym.classes.registers', ['attendance', 'export' => 1]))
        ->assertOk()
        ->assertDownload();
});

test('capacity, calendar and feedback pages show the day classes', function () {
    ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24', 'rating' => 4, 'feedback' => 'Loved the music', 'feedback_at' => now()]);

    $this->actingAs($this->owner)->get(route('gym.classes.capacity'))
        ->assertOk()->assertSeeInOrder(['Morning Cardio', '1']);
    $this->actingAs($this->owner)->get(route('gym.classes.calendar'))
        ->assertOk()->assertSee('Morning Cardio');
    $this->actingAs($this->owner)->get(route('gym.classes.feedback'))
        ->assertOk()->assertSeeInOrder(['Morning Cardio', 'Loved the music']);
    $this->actingAs($this->owner)->get(route('gym.classes.feedback', ['rating' => [5]]))
        ->assertOk()->assertDontSee('Loved the music');
});

test('session feedback lists rated sessions and the top trainers', function () {
    $trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Prince Yogi']);
    AccountSession::factory()->create(['branch_id' => $this->branch->id, 'trainer_id' => $trainer->id, 'recorded_at' => now(), 'attended' => true, 'rating' => 5, 'feedback' => 'Great form tips']);
    AccountSession::factory()->create(['branch_id' => $this->branch->id, 'recorded_at' => now(), 'attended' => true, 'rating' => 2, 'feedback' => 'Started late']);

    $this->actingAs($this->owner)->get(route('gym.classes.session-feedback'))
        ->assertOk()
        ->assertSeeInOrder(['Top Trainers', 'Prince Yogi', '5★', 'Great form tips']);
    $this->actingAs($this->owner)->get(route('gym.classes.session-feedback', ['rating' => [5]]))
        ->assertSee('Great form tips')->assertDontSee('Started late');
});

test('another gym bookings cannot be changed', function () {
    $outside = ClassBooking::factory()->create();

    $this->actingAs($this->owner)->post(route('gym.classes.bookings.bulk'), ['action' => 'cancel', 'ids' => [$outside->id]]);

    expect($outside->refresh()->status)->toBe('booked');
});

test('staff need the class permissions for each class page', function () {
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['class_capacity.view', 'batch_attendance.view']]]);
    $staff = gymStaff($this->gym, [$this->branch]);

    $this->actingAs($staff)->get(route('gym.classes.capacity'))->assertOk();
    $this->actingAs($staff)->get(route('gym.classes.batch-attendance'))->assertOk();
    $this->actingAs($staff)->get(route('gym.classes.batch-attendance', ['export' => 1]))->assertForbidden();
    $this->actingAs($staff)->get(route('gym.classes.calendar'))->assertForbidden();
    $this->actingAs($staff)->get(route('gym.classes.registers', 'cancelled'))->assertForbidden();
});

test('the class calendar shows class details and adds and removes customers', function () {
    $booking = ClassBooking::factory()->for($this->batch)->create(['class_date' => '2026-12-24', 'enquiry_id' => $this->member->id]);

    $this->actingAs($this->owner)->get(route('gym.classes.calendar'))
        ->assertOk()
        ->assertSee('Class Details')
        ->assertSee('Asha Patel')
        ->assertSee('Remove Members');

    $ravi = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Ravi', 'customer_last_name' => 'Shah', 'gender' => 'male']);
    $this->from(route('gym.classes.calendar'))
        ->post(route('gym.classes.bookings.store'), ['from_calendar' => 1, 'batch_id' => $this->batch->id, 'class_date' => '2026-12-24', 'member_code' => $ravi->code])
        ->assertRedirect(route('gym.classes.calendar'));
    expect(ClassBooking::query()->where('enquiry_id', $ravi->id)->sole()->status)->toBe('pending');

    $this->from(route('gym.classes.calendar'))
        ->post(route('gym.classes.bookings.bulk'), ['action' => 'delete', 'ids' => [$booking->id]])
        ->assertRedirect(route('gym.classes.calendar'));
    expect($booking->fresh()->deleted_at)->not->toBeNull();
});
