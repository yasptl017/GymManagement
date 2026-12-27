<?php

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\TrainerAttendance;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 09:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj']);
    $this->otherBranch = Branch::factory()->for($this->gym)->create(['name' => 'Ambaji Nagar']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function trainerForm(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'first_name' => ' Shubh ',
        'last_name' => 'Raval',
        'email' => 'Shubh.Raval@Example.com',
        'password' => 'secret-pass',
        'country_code' => '+91',
        'mobile' => '9328529238',
        'emergency_phone' => '919876543210',
        'date_of_birth' => '2002-07-27',
        'gender' => 'male',
        'experience_years' => '4',
        'client_limit' => '10',
        'show_in_app' => '1',
        'service_type' => 'offline',
        'employee_type' => 'general_trainer',
        'shifts' => [
            'monday' => [['from' => '06:00', 'to' => '10:00'], ['from' => '17:00', 'to' => '21:00'], ['from' => '', 'to' => '']],
            'tuesday' => [['from' => '', 'to' => '']],
        ],
        'categories' => ['weight_training', 'personal_training'],
        'permissions' => [
            'allow_workout' => '1',
            'allow_diet' => '0',
            'allow_followups' => '1',
            'allow_appointments' => '1',
            'create_programs' => '1',
            'view_programs' => '0',
        ],
        'street1' => 'Flat 4, Shiv Complex',
        'city' => 'Patan',
        'state' => 'Gujarat',
        'country' => 'India',
        'pincode' => '384265',
        'action' => 'save',
        ...$overrides,
    ];
}

/**
 * A trainer of the test gym.
 *
 * @param  array<string, mixed>  $profile
 * @param  array<string, mixed>  $user
 */
function gymTrainer(array $profile = [], array $user = [], ?Gym $gym = null): User
{
    $gym ??= test()->gym;
    $trainer = User::factory()->role(UserRole::Trainer)->for($gym, 'employer')->create($user);

    TrainerProfile::factory()->for($trainer)->create([
        'branch_id' => $gym->is(test()->gym) ? test()->branch->id : Branch::factory()->for($gym)->create()->id,
        ...$profile,
    ]);

    return $trainer;
}

test('the sidebar has a trainers menu with the trainer pages', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSeeInOrder(['Trainers', 'Add Trainer', 'My Trainers'])
        ->assertSee(route('gym.trainers.create'))
        ->assertSee(route('gym.trainers.index'))
        ->assertDontSee('Trainers &amp; Staff', false);
});

test('the add trainer form shows the trainer fields', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.trainers.create'))
        ->assertOk()
        ->assertSeeInOrder(['Basic Information', 'Branch', 'Ambaji Nagar', 'Sardar Ganj', 'Trainer First Name', 'Trainer Last Name', 'Trainer Email', 'Trainer Password', 'Mobile Number', 'Emergency Contact Number', 'Date of Birth', 'Gender', 'Trainer Experience', 'Trainer Client Limit', 'Trainer Service Type', 'Show Trainer in App'])
        ->assertSeeInOrder(['Employee Type', 'Head Trainer / Nutritionist', 'Personal Trainer', 'Doctor', 'S &amp; C Coach', 'Pilates Teacher', 'Freelancer'], false)
        ->assertSeeInOrder(['Working Days', 'Shift 1', 'Shift 2', 'Shift 3', 'Monday', 'Sunday'])
        ->assertSeeInOrder(['Trainer Services', 'Weight Training', 'Personal Training / Nutrition'])
        ->assertSeeInOrder(['Trainer Profile Picture', 'Trainer Coach App Settings', 'Allow Workout in Coach App', 'Assign Subscription', 'Create All Batches'])
        ->assertSeeInOrder(['Trainer Address', 'Address Line 1', 'City', 'State', 'Country', 'Pincode', 'Save', 'Save &amp; Close'], false)
        ->assertSee('value="+91"', false)
        ->assertSee('value="India"', false)
        ->assertSee('data-implies="permissions[view_programs]"', false);
});

test('a trainer is saved with a login, their details and a private photo', function () {
    Storage::fake('local');

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.store'), trainerForm(['photo' => UploadedFile::fake()->image('shubh.png')]))
        ->assertRedirect(route('gym.trainers.create'))
        ->assertSessionHas('status', 'Shubh Raval added as a trainer. You can add the next trainer.');

    $trainer = User::query()->where('email', 'shubh.raval@example.com')->sole();

    expect($trainer->role)->toBe(UserRole::Trainer)
        ->and($trainer->gym_id)->toBe($this->gym->id)
        ->and($trainer->name)->toBe('Shubh Raval')
        ->and(Hash::check('secret-pass', $trainer->password))->toBeTrue();

    $profile = $trainer->trainerProfile;

    expect($profile->branch_id)->toBe($this->branch->id)
        ->and($profile->first_name)->toBe('Shubh')
        ->and($profile->phone)->toBe('+91 9328529238')
        ->and($profile->date_of_birth->toDateString())->toBe('2002-07-27')
        ->and($profile->experience_years)->toBe(4.0)
        ->and($profile->client_limit)->toBe(10)
        ->and($profile->show_in_app)->toBeTrue()
        ->and($profile->employee_type)->toBe('general_trainer')
        ->and($profile->categories)->toBe(['weight_training', 'personal_training'])
        ->and($profile->working_hours)->toBe(['monday' => [['from' => '06:00', 'to' => '10:00'], ['from' => '17:00', 'to' => '21:00']]])
        ->and($profile->allows('allow_workout'))->toBeTrue()
        ->and($profile->allows('allow_diet'))->toBeFalse()
        ->and($profile->allows('create_programs'))->toBeTrue()
        ->and($profile->allows('view_programs'))->toBeTrue()
        ->and($profile->allows('assign_subscription'))->toBeFalse()
        ->and($profile->isActive())->toBeTrue()
        ->and($profile->photo_path)->toStartWith('trainer-photos/');

    Storage::disk('local')->assertExists($profile->photo_path);
});

test('save and close goes to the trainer list', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.trainers.store'), trainerForm(['action' => 'save_and_close']))
        ->assertRedirect(route('gym.trainers.index'))
        ->assertSessionHas('status', 'Shubh Raval added as a trainer.');
});

test('a gym with one branch does not need to pick it', function () {
    $this->otherBranch->delete();

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.create'))
        ->assertDontSee('id="branch_id"', false);

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.store'), trainerForm(['branch_id' => '']))
        ->assertSessionHasNoErrors();

    expect(TrainerProfile::query()->sole()->branch_id)->toBe($this->branch->id);
});

test('the trainer form is validated', function (array $overrides, string $field) {
    gymTrainer(user: ['email' => 'taken@example.com']);

    $data = trainerForm($overrides);

    $this->actingAs($this->owner)
        ->from(route('gym.trainers.create'))
        ->post(route('gym.trainers.store'), $data)
        ->assertRedirect(route('gym.trainers.create'))
        ->assertSessionHasErrors($field)
        ->assertSessionMissing('_old_input.password');

    expect(TrainerProfile::query()->count())->toBe(1);
})->with([
    'missing first name' => [['first_name' => ' '], 'first_name'],
    'invalid email' => [['email' => 'not-an-email'], 'email'],
    'email already used' => [['email' => 'TAKEN@example.com'], 'email'],
    'short password' => [['password' => 'short'], 'password'],
    'missing password' => [['password' => ''], 'password'],
    'nine digit mobile' => [['mobile' => '932852923'], 'mobile'],
    'bad country code' => [['country_code' => 'abc'], 'country_code'],
    'future date of birth' => [['date_of_birth' => '2027-01-01'], 'date_of_birth'],
    'unknown gender' => [['gender' => 'robot'], 'gender'],
    'unknown employee type' => [['employee_type' => 'astronaut'], 'employee_type'],
    'unknown service type' => [['service_type' => 'hybrid'], 'service_type'],
    'no categories' => [['categories' => []], 'categories'],
    'unknown category' => [['categories' => ['skydiving']], 'categories.0'],
    'shift without an end' => [['shifts' => ['monday' => [['from' => '06:00', 'to' => '']]]], 'shifts.monday.0.to'],
    'shift ending before it starts' => [['shifts' => ['friday' => [1 => ['from' => '10:00', 'to' => '09:00']]]], 'shifts.friday.1.to'],
    'unknown day' => [['shifts' => ['funday' => [['from' => '06:00', 'to' => '07:00']]]], 'shifts'],
    'too many shifts' => [['shifts' => ['monday' => array_fill(0, 4, ['from' => '06:00', 'to' => '07:00'])]], 'shifts.monday'],
    'letters in pincode' => [['pincode' => '38AB65'], 'pincode'],
    'negative experience' => [['experience_years' => '-1'], 'experience_years'],
    'another gym\'s branch' => [fn () => ['branch_id' => Branch::factory()->create()->id], 'branch_id'],
    'photo that is not an image' => [fn () => ['photo' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')], 'photo'],
]);

test('mobile numbers typed with spaces are accepted', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.trainers.store'), trainerForm(['mobile' => '93285 29238', 'country_code' => '91']))
        ->assertSessionHasNoErrors();

    expect(TrainerProfile::query()->sole()->phone)->toBe('+91 9328529238');
});

test('my trainers lists the gym\'s trainers with their status', function () {
    $shubh = gymTrainer(['first_name' => 'Shubh', 'last_name' => 'Raval', 'mobile' => '9328529238', 'employee_type' => 'general_trainer'], ['name' => 'Shubh Raval', 'email' => 'shubh@example.com']);
    $prince = gymTrainer(['first_name' => 'Prince', 'last_name' => 'Yogi', 'employee_type' => 'head_trainer'], ['name' => 'Prince Yogi']);
    gymTrainer(['first_name' => 'Old', 'last_name' => 'Coach'], ['name' => 'Old Coach'])->trainerProfile->forceFill(['deactivated_at' => now()])->save();
    gymTrainer(['first_name' => 'Other', 'last_name' => 'Gym'], ['name' => 'Other Gym Trainer'], Gym::factory()->create());
    TrainerAttendance::factory()->open()->for($shubh, 'trainer')->create(['checked_in_at' => '2026-12-15 07:30']);

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.index'))
        ->assertOk()
        ->assertSeeInOrder(['Trainer Name', 'Trainer Type', 'Check-in Status', 'Email', 'Phone No.', 'Status', 'Action'])
        ->assertSeeInOrder(['Old Coach', 'Prince Yogi', 'Shubh Raval'])
        ->assertSee('Head Trainer / Nutritionist')
        ->assertSee('TT-'.$prince->id)
        ->assertSee('In the gym since 15 Dec, 7:30 AM')
        ->assertSee('Not present at the moment')
        ->assertSee('shubh@example.com')
        ->assertSee('+91 9328529238')
        ->assertSee('Inactive')
        ->assertSee('Total Trainers: 3 · Active: 2 · Inactive: 1')
        ->assertSee(route('gym.trainers.edit', $shubh))
        ->assertSee(route('gym.trainers.show', $shubh))
        ->assertDontSee('Other Gym Trainer');
});

test('my trainers can be filtered by status and searched', function (array $query, array $seen, array $hidden) {
    gymTrainer(['first_name' => 'Shubh', 'last_name' => 'Raval', 'mobile' => '9328529238'], ['name' => 'Shubh Raval', 'email' => 'shubh@example.com']);
    gymTrainer(['first_name' => 'Prince', 'last_name' => 'Yogi', 'mobile' => '8401307762', 'deactivated_at' => now()], ['name' => 'Prince Yogi', 'email' => 'prince@example.com']);

    $response = $this->actingAs($this->owner)->get(route('gym.trainers.index', $query))->assertOk();

    foreach ($seen as $name) {
        $response->assertSee($name);
    }

    foreach ($hidden as $name) {
        $response->assertDontSee($name);
    }
})->with([
    'active' => [['status' => 'active'], ['Shubh Raval'], ['Prince Yogi']],
    'inactive' => [['status' => 'inactive'], ['Prince Yogi'], ['Shubh Raval']],
    'full name' => [['search' => 'shubh raval'], ['Shubh Raval'], ['Prince Yogi']],
    'mobile' => [['search' => '84013'], ['Prince Yogi'], ['Shubh Raval']],
    'email' => [['search' => 'shubh@'], ['Shubh Raval'], ['Prince Yogi']],
    'no match' => [['search' => 'nobody'], ['No trainers found'], ['Shubh Raval', 'Prince Yogi']],
]);

test('my trainers only shows the selected branch', function () {
    gymTrainer(['first_name' => 'Shubh', 'last_name' => 'Raval'], ['name' => 'Shubh Raval']);
    gymTrainer(['first_name' => 'Prince', 'last_name' => 'Yogi', 'branch_id' => $this->otherBranch->id], ['name' => 'Prince Yogi']);

    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $this->otherBranch->id])
        ->get(route('gym.trainers.index'))
        ->assertSee('Prince Yogi')
        ->assertDontSee('Shubh Raval')
        ->assertSee('Total Trainers: 1');
});

test('trainers can be checked in and out from the list', function () {
    $shubh = gymTrainer();
    $prince = gymTrainer();
    $inactive = gymTrainer(['deactivated_at' => now()]);
    TrainerAttendance::factory()->open()->for($prince, 'trainer')->create(['checked_in_at' => '2026-12-15 07:00']);

    $this->actingAs($this->owner)
        ->from(route('gym.trainers.index'))
        ->post(route('gym.trainers.bulk'), ['action' => 'check_in', 'ids' => [$shubh->id, $prince->id, $inactive->id]])
        ->assertRedirect(route('gym.trainers.index'))
        ->assertSessionHas('status', '1 trainer checked in. Trainers already in the gym or deactivated were skipped.');

    $attendance = $shubh->attendances()->sole();

    expect($attendance->checked_in_at->toDateTimeString())->toBe('2026-12-15 09:00:00')
        ->and($attendance->checked_out_at)->toBeNull()
        ->and($attendance->branch_id)->toBe($this->branch->id)
        ->and($attendance->recorded_by)->toBe($this->owner->id)
        ->and($prince->attendances()->count())->toBe(1)
        ->and($inactive->attendances()->count())->toBe(0);

    Carbon::setTestNow('2026-12-15 13:00');

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.bulk'), ['action' => 'check_out', 'ids' => [$shubh->id, $prince->id, $inactive->id]])
        ->assertSessionHas('status', '2 trainers checked out. Trainers who were not checked in were skipped.');

    expect($attendance->fresh()->checked_out_at->toDateTimeString())->toBe('2026-12-15 13:00:00')
        ->and(TrainerAttendance::query()->open()->count())->toBe(0);
});

test('a past visit can be added for the selected trainers', function () {
    $shubh = gymTrainer();
    $prince = gymTrainer();

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.bulk'), [
            'action' => 'add_time',
            'ids' => [$shubh->id, $prince->id],
            'checked_in_at' => '2026-12-14T06:00',
            'checked_out_at' => '2026-12-14T10:30',
        ])
        ->assertSessionHas('status', '2 trainers given the added time.');

    $visit = $shubh->attendances()->sole();

    expect($visit->checked_in_at->toDateTimeString())->toBe('2026-12-14 06:00:00')
        ->and($visit->checked_out_at->toDateTimeString())->toBe('2026-12-14 10:30:00')
        ->and($prince->attendances()->count())->toBe(1);
});

test('added time must make sense', function (array $times, string $field) {
    $trainer = gymTrainer();

    $this->actingAs($this->owner)
        ->from(route('gym.trainers.index'))
        ->post(route('gym.trainers.bulk'), ['action' => 'add_time', 'ids' => [$trainer->id], ...$times])
        ->assertSessionHasErrors($field);

    expect(TrainerAttendance::query()->count())->toBe(0);

    $html = $this->actingAs($this->owner)
        ->from(route('gym.trainers.index'))
        ->followingRedirects()
        ->post(route('gym.trainers.bulk'), ['action' => 'add_time', 'ids' => [$trainer->id], ...$times])
        ->getContent();

    expect($html)->toMatch('/<dialog id="add-time-dialog"\s+data-open-on-load/');
})->with([
    'missing check in' => [['checked_out_at' => '2026-12-14T10:00'], 'checked_in_at'],
    'check out before check in' => [['checked_in_at' => '2026-12-14T10:00', 'checked_out_at' => '2026-12-14T09:00'], 'checked_out_at'],
    'in the future' => [['checked_in_at' => '2026-12-15T10:00', 'checked_out_at' => '2026-12-15T11:00'], 'checked_in_at'],
    'bad format' => [['checked_in_at' => 'yesterday', 'checked_out_at' => '2026-12-14T11:00'], 'checked_in_at'],
]);

test('trainers can be deactivated and activated again', function () {
    $trainer = gymTrainer();

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.bulk'), ['action' => 'deactivate', 'ids' => [$trainer->id]])
        ->assertSessionHas('status', '1 trainer deactivated.');

    expect($trainer->trainerProfile->fresh()->isActive())->toBeFalse();

    // Deactivated trainers can no longer be assigned to plans or appointments.
    $this->actingAs($this->owner)->get(route('gym.membership-plans.create'))->assertDontSee($trainer->name);

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.bulk'), ['action' => 'activate', 'ids' => [$trainer->id]])
        ->assertSessionHas('status', '1 trainer activated.');

    expect($trainer->trainerProfile->fresh()->isActive())->toBeTrue();
});

test('bulk actions need a selection and never touch another gym\'s trainers', function () {
    $foreign = gymTrainer(gym: Gym::factory()->create());

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.bulk'), ['action' => 'check_in'])
        ->assertSessionHasErrors(['ids' => 'Select at least one trainer first.']);

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.bulk'), ['action' => 'deactivate', 'ids' => [$foreign->id]])
        ->assertSessionHas('status', '0 trainers deactivated.');

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.bulk'), ['action' => 'check_in', 'ids' => [$foreign->id]]);

    expect($foreign->trainerProfile->fresh()->isActive())->toBeTrue()
        ->and(TrainerAttendance::query()->count())->toBe(0);
});

test('the trainer profile shows their details, schedule and attendance', function () {
    $trainer = gymTrainer([
        'first_name' => 'Shubh',
        'last_name' => 'Raval',
        'mobile' => '9328529238',
        'emergency_phone' => '919876543210',
        'date_of_birth' => '2002-07-27',
        'experience_years' => 4,
        'employee_type' => 'general_trainer',
        'working_hours' => ['monday' => [['from' => '06:00', 'to' => '10:00'], ['from' => '17:00', 'to' => '21:00']]],
        'categories' => ['weight_training'],
        'app_permissions' => ['allow_workout' => true, 'allow_diet' => false],
        'city' => 'Patan',
    ], ['name' => 'Shubh Raval', 'email' => 'shubh@example.com']);
    TrainerAttendance::factory()->for($trainer, 'trainer')->create(['branch_id' => $this->branch->id, 'checked_in_at' => '2026-12-14 06:05', 'checked_out_at' => '2026-12-14 10:00']);
    TrainerAttendance::factory()->open()->for($trainer, 'trainer')->create(['checked_in_at' => '2026-12-13 06:00']);

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.show', $trainer))
        ->assertOk()
        ->assertSeeInOrder(['Trainer: Shubh Raval', 'General Trainer', 'TT-'.$trainer->id])
        ->assertSee('Not in the gym')
        ->assertSee('+91 9328529238')
        ->assertSee('shubh@example.com')
        ->assertSee('Patan')
        ->assertSeeInOrder(['Trainer Details', 'Date of Birth', 'July 27, 2002', 'Age', '24', 'Gender', 'Male', 'Experience', '4 Years', 'Branch', 'Sardar Ganj'])
        ->assertSeeInOrder(['Emergency Contact Details', '919876543210'])
        ->assertSeeInOrder(['Trainer Services', 'Weight Training'])
        ->assertSeeInOrder(['Working Days', 'Monday', '6:00 AM – 10:00 AM, 5:00 PM – 9:00 PM', 'Tuesday', 'Off'])
        ->assertSeeInOrder(['Coach App Settings', 'Allow Workout in Coach App', 'Yes', 'Allow Diet in Coach App', 'No'])
        ->assertSeeInOrder(['Daily Trainer Attendance', 'Total: 2', 'Missed CheckOut: 1', 'Delete Attendance'])
        ->assertSeeInOrder(['Dec 14, 2026, 6:05 AM', 'Dec 14, 2026, 10:00 AM', '3h 55m', 'Sardar Ganj'])
        ->assertSee('Missed check out')
        ->assertSee('value="check_in"', false)
        ->assertSee(route('gym.trainers.edit', $trainer));
});

test('the trainer profile lists clients on plans the trainer is assigned to', function () {
    $trainer = gymTrainer();
    $plan = MembershipPlan::factory()->for($this->gym)->create();
    $plan->trainers()->attach($trainer);

    $client = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Asha', 'customer_last_name' => 'Patel']);
    Subscription::factory()->for($this->branch)->create(['enquiry_id' => $client->id, 'membership_plan_id' => $plan->id]);
    $expired = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Bina', 'customer_last_name' => 'Shah']);
    Subscription::factory()->for($this->branch)->expired()->create(['enquiry_id' => $expired->id, 'membership_plan_id' => $plan->id]);
    $otherPlan = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Chetan', 'customer_last_name' => 'Mehta']);
    Subscription::factory()->for($this->branch)->create(['enquiry_id' => $otherPlan->id]);

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.show', $trainer))
        ->assertSee('Clients List (1)')
        ->assertSee('Asha Patel')
        ->assertDontSee('Bina Shah')
        ->assertDontSee('Chetan Mehta');
});

test('a checked in trainer shows a check out button on their profile', function () {
    $trainer = gymTrainer();
    TrainerAttendance::factory()->open()->for($trainer, 'trainer')->create(['checked_in_at' => '2026-12-15 07:30']);

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.show', $trainer))
        ->assertSee('In the gym since 15 Dec, 7:30 AM')
        ->assertSee('value="check_out"', false)
        ->assertDontSee('value="check_in"', false);
});

test('selected attendance records can be deleted', function () {
    $trainer = gymTrainer();
    $keep = TrainerAttendance::factory()->for($trainer, 'trainer')->create();
    $delete = TrainerAttendance::factory()->for($trainer, 'trainer')->create();
    $foreign = TrainerAttendance::factory()->create();

    $this->actingAs($this->owner)
        ->from(route('gym.trainers.show', $trainer))
        ->delete(route('gym.trainers.attendances.destroy', $trainer), ['ids' => [$delete->id, $foreign->id]])
        ->assertRedirect(route('gym.trainers.show', $trainer))
        ->assertSessionHas('status', '1 attendance record deleted.');

    expect(TrainerAttendance::query()->pluck('id')->all())->toEqualCanonicalizing([$keep->id, $foreign->id]);
});

test('the edit form is filled in with the trainer\'s details', function () {
    $trainer = gymTrainer([
        'first_name' => 'Shubh',
        'experience_years' => 10,
        'working_hours' => ['wednesday' => [['from' => '06:00', 'to' => '10:00']]],
        'app_permissions' => ['allow_diet' => false],
    ], ['email' => 'shubh@example.com']);

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.edit', $trainer))
        ->assertOk()
        ->assertSee('Edit Trainer')
        ->assertSee('value="Shubh"', false)
        ->assertSee('value="shubh@example.com"', false)
        ->assertSee('value="10"', false)
        ->assertSee('name="shifts[wednesday][0][from]"'."\n".'                                                value="06:00"', false)
        ->assertSee('Leave blank to keep the current password.')
        ->assertSee('Save changes')
        ->assertDontSee('Save &amp; Close', false);
});

test('a trainer can be updated without changing their password', function () {
    $trainer = gymTrainer(user: ['email' => 'shubh@example.com', 'password' => 'old-password']);

    $this->actingAs($this->owner)
        ->put(route('gym.trainers.update', $trainer), trainerForm([
            'email' => 'shubh@example.com',
            'password' => '',
            'last_name' => 'Patel',
            'branch_id' => $this->otherBranch->id,
            'employee_type' => 'yoga_instructor',
        ]))
        ->assertRedirect(route('gym.trainers.show', $trainer))
        ->assertSessionHas('status', 'Trainer details updated.');

    $trainer->refresh();

    expect($trainer->name)->toBe('Shubh Patel')
        ->and(Hash::check('old-password', $trainer->password))->toBeTrue()
        ->and($trainer->trainerProfile->employee_type)->toBe('yoga_instructor')
        ->and($trainer->trainerProfile->branch_id)->toBe($this->otherBranch->id);

    $this->actingAs($this->owner)
        ->put(route('gym.trainers.update', $trainer), trainerForm(['email' => 'shubh@example.com', 'password' => 'new-password']))
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-password', $trainer->fresh()->password))->toBeTrue();
});

test('a new photo replaces the old one', function () {
    Storage::fake('local');
    $old = UploadedFile::fake()->image('old.png')->store('trainer-photos', 'local');
    $trainer = gymTrainer(['photo_path' => $old], ['email' => 'shubh@example.com']);

    $this->actingAs($this->owner)
        ->put(route('gym.trainers.update', $trainer), trainerForm(['email' => 'shubh@example.com', 'password' => '', 'photo' => UploadedFile::fake()->image('new.png')]))
        ->assertSessionHasNoErrors();

    $path = $trainer->trainerProfile->fresh()->photo_path;

    expect($path)->not->toBe($old);
    Storage::disk('local')->assertExists($path);
    Storage::disk('local')->assertMissing($old);

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.photo', $trainer))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

test('a trainer without a photo shows their initials', function () {
    $trainer = gymTrainer(['first_name' => 'Prince', 'last_name' => 'Yogi']);

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.show', $trainer))
        ->assertSee('>PY</span>', false)
        ->assertDontSee(route('gym.trainers.photo', $trainer));

    $this->actingAs($this->owner)
        ->get(route('gym.trainers.photo', $trainer))
        ->assertNotFound();
});

test('another gym\'s trainers and non-trainers cannot be opened', function () {
    $foreign = gymTrainer(gym: Gym::factory()->create());
    $staff = User::factory()->role(UserRole::Staff)->for($this->gym, 'employer')->create();
    $withoutProfile = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();

    foreach ([$foreign, $staff, $withoutProfile] as $user) {
        $this->actingAs($this->owner)->get(route('gym.trainers.show', $user))->assertNotFound();
        $this->actingAs($this->owner)->get(route('gym.trainers.edit', $user))->assertNotFound();
        $this->actingAs($this->owner)->get(route('gym.trainers.photo', $user))->assertNotFound();
        $this->actingAs($this->owner)->put(route('gym.trainers.update', $user), trainerForm())->assertNotFound();
    }

    $this->actingAs($this->owner)
        ->delete(route('gym.trainers.attendances.destroy', $foreign), ['ids' => [1]])
        ->assertNotFound();
});

test('members cannot manage trainers', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('gym.trainers.index'))->assertForbidden();
    $this->actingAs($member)->get(route('gym.trainers.create'))->assertForbidden();
    $this->actingAs($member)->post(route('gym.trainers.store'), trainerForm())->assertForbidden();
});

test('trainers can be starred and unstarred from the list', function () {
    $trainer = gymTrainer();

    $this->actingAs($this->owner)->post(route('gym.trainers.bulk'), ['action' => 'star', 'ids' => [$trainer->id]])->assertSessionHasNoErrors();
    expect($trainer->trainerProfile->fresh()->is_star)->toBeTrue();
    $this->get(route('gym.trainers.index'))->assertSee('★ Star');

    $this->post(route('gym.trainers.bulk'), ['action' => 'unstar', 'ids' => [$trainer->id]]);
    expect($trainer->trainerProfile->fresh()->is_star)->toBeFalse();
});

test('delete and migrate hands members and batches to the chosen trainer', function () {
    $leaving = gymTrainer();
    $taking = gymTrainer();
    $member = Enquiry::factory()->for($this->branch)->create(['assigned_trainer_id' => $leaving->id]);
    $batch = Batch::factory()->create(['branch_id' => $this->branch->id]);
    $batch->trainers()->attach([$leaving->id, $taking->id]);

    $this->actingAs($this->owner)->post(route('gym.trainers.bulk'), ['action' => 'delete_migrate', 'ids' => [$leaving->id], 'migrate_to' => $taking->id])->assertSessionHasNoErrors();

    expect($member->fresh()->assigned_trainer_id)->toBe($taking->id)
        ->and($batch->trainers()->pluck('users.id')->all())->toBe([$taking->id])
        ->and($leaving->trainerProfile->fresh()->isActive())->toBeFalse();
});

test('delete and migrate needs a trainer of this gym to take over', function () {
    $leaving = gymTrainer();
    $outsider = gymTrainer(gym: Gym::factory()->create());

    $this->actingAs($this->owner)->post(route('gym.trainers.bulk'), ['action' => 'delete_migrate', 'ids' => [$leaving->id], 'migrate_to' => $outsider->id])->assertSessionHasErrors('migrate_to');

    expect($leaving->trainerProfile->fresh()->isActive())->toBeTrue();
});

test('trainers copied to another branch are listed there too and keep their own branch', function () {
    $trainer = gymTrainer(['first_name' => 'Himani', 'last_name' => 'Makwana'], ['name' => 'Himani Makwana']);
    $foreignBranch = Branch::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.trainers.bulk'), ['action' => 'copy', 'ids' => [$trainer->id], 'copy_branches' => [$foreignBranch->id]])
        ->assertSessionHasErrors('copy_branches.0');

    $this->post(route('gym.trainers.bulk'), ['action' => 'copy', 'ids' => [$trainer->id], 'copy_branches' => [$this->otherBranch->id, $this->branch->id]])
        ->assertSessionHas('status', '1 trainer copied to the chosen branches.');

    expect($trainer->trainerProfile->fresh())->branch_id->toBe($this->branch->id)
        ->and($trainer->trainerProfile->sharedBranches()->pluck('branches.id')->all())->toBe([$this->otherBranch->id]);

    $this->withSession([BranchContext::SESSION_KEY => $this->otherBranch->id])
        ->get(route('gym.trainers.index'))
        ->assertOk()
        ->assertSee('Himani Makwana');
});

test('import adds trainers of other branches to the selected branch', function () {
    $trainer = gymTrainer(['first_name' => 'Raj', 'last_name' => 'Yogi'], ['name' => 'Raj Yogi']);
    $foreign = gymTrainer(['first_name' => 'Other', 'last_name' => 'Gym'], ['name' => 'Other Gym'], gym: Gym::factory()->create());

    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $this->otherBranch->id])
        ->get(route('gym.trainers.index'))
        ->assertSee(route('gym.trainers.import'));

    $this->get(route('gym.trainers.import'))
        ->assertOk()
        ->assertSee('Raj Yogi')
        ->assertDontSee('Other Gym');

    $this->post(route('gym.trainers.bulk'), ['action' => 'import', 'ids' => [$trainer->id, $foreign->id]])
        ->assertSessionHas('status', '1 trainer imported to Ambaji Nagar.');

    expect($trainer->trainerProfile->worksAt($this->otherBranch->id))->toBeTrue()
        ->and($foreign->trainerProfile->sharedBranches()->count())->toBe(0);
});
