<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Gym;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-24 10:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj']);
    $this->otherBranch = Branch::factory()->for($this->gym)->create(['name' => 'Ambaji Nagar']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function staffForm(array $overrides = []): array
{
    return [
        'first_name' => 'Himani',
        'last_name' => 'Makwana',
        'email' => ' Himani@Example.com ',
        'password' => 'secret-pass',
        'country_code' => '+91',
        'mobile' => '9328529238',
        'date_of_birth' => '1998-04-02',
        'gender' => 'female',
        'employee_type' => 'receptionist',
        'designation' => 'sales_executive',
        'allow_discounting' => '1',
        'only_his_clients' => '0',
        'auto_allocate_leads' => '1',
        'branch_ids' => [test()->branch->id, test()->otherBranch->id],
        'shifts' => ['monday' => [['from' => '09:00', 'to' => '13:00'], ['from' => '', 'to' => '']]],
        'basic_pay' => '15000',
        'pay_period' => 'month',
        'deduct_absent' => '1',
        'city' => 'Patan',
        ...$overrides,
    ];
}

test('the staff pages are linked in the sidebar and render for the owner', function (string $route) {
    $this->actingAs($this->owner)->get(route($route))->assertOk()
        ->assertSee('Add Staff Account')->assertSee('Staff Access Control')->assertSee('Staff/Trainer Target');
})->with(['gym.staff.index', 'gym.staff.create', 'gym.staff.access.edit', 'gym.staff.targets.index']);

test('guests are sent to the login page', function () {
    $this->get(route('gym.staff.index'))->assertRedirect(route('login'));
    $this->post(route('gym.staff.store'), staffForm())->assertRedirect(route('login'));
});

test('the owner adds a staff account who can sign in', function () {
    $this->actingAs($this->owner)->post(route('gym.staff.store'), [...staffForm(), 'action' => 'save_and_close'])
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.staff.index'));

    $member = User::where('email', 'himani@example.com')->sole();
    expect($member)->role->toBe(UserRole::Staff)->gym_id->toBe($this->gym->id)->name->toBe('Himani Makwana');
    expect(Hash::check('secret-pass', $member->password))->toBeTrue();
    expect($member->staffProfile)
        ->employee_type->toBe('receptionist')->auto_allocate_leads->toBeTrue()->deduct_absent->toBeTrue()
        ->working_hours->toBe(['monday' => [['from' => '09:00', 'to' => '13:00']]]);
    expect($member->staffProfile->branches->modelKeys())->toEqualCanonicalizing([$this->branch->id, $this->otherBranch->id]);

    auth()->logout();
    $this->post(route('login'), ['email' => 'himani@example.com', 'password' => 'secret-pass'])->assertRedirect();
    $this->assertAuthenticatedAs($member);
});

test('the add staff form has a single Save button', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.staff.create'))
        ->assertOk()
        ->assertSee('>Save</button>', false)
        ->assertDontSee(['Save &amp; Close', 'name="action"'], false);
});

test('a staff account needs its required details', function () {
    $this->actingAs($this->owner)->post(route('gym.staff.store'), [])->assertSessionHasErrors([
        'first_name', 'last_name', 'email', 'password', 'mobile', 'date_of_birth', 'gender', 'employee_type', 'branch_ids',
    ]);
    expect(User::where('role', UserRole::Staff)->count())->toBe(0);
});

test('a staff account cannot be given another gyms fitness center or overlapping shifts', function () {
    $foreignBranch = Branch::factory()->create();

    $this->actingAs($this->owner)->post(route('gym.staff.store'), staffForm([
        'branch_ids' => [$foreignBranch->id],
    ]))->assertSessionHasErrors('branch_ids.0');

    $this->post(route('gym.staff.store'), staffForm([
        'shifts' => ['monday' => [['from' => '09:00', 'to' => '13:00'], ['from' => '12:00', 'to' => '15:00']]],
    ]))->assertSessionHasErrors(['shifts.monday.1.to' => 'Enter both times, with the end after the start and no overlapping shifts.']);
});

test('the list shows active or inactive staff of the selected branch and searches by email', function () {
    $front = gymStaff($this->gym, [$this->branch], ['first_name' => 'Priya', 'last_name' => 'Shah']);
    gymStaff($this->gym, [$this->otherBranch], ['first_name' => 'Elsewhere', 'last_name' => 'Worker']);
    gymStaff($this->gym, [$this->branch], ['first_name' => 'Gone', 'last_name' => 'Away', 'deactivated_at' => now()]);
    gymStaff(Gym::factory()->create(), [Branch::factory()->create()], ['first_name' => 'Foreign', 'last_name' => 'Staff']);

    $this->actingAs($this->owner)->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->get(route('gym.staff.index'))->assertOk()
        ->assertSee('Priya Shah')->assertSee('ST-'.$front->id)->assertSee('Not present at the moment')
        ->assertDontSee('Elsewhere Worker')->assertDontSee('Gone Away')->assertDontSee('Foreign Staff');

    $this->get(route('gym.staff.index', ['status' => 'inactive']))->assertSee('Gone Away')->assertDontSee('Priya Shah');
    $this->get(route('gym.staff.index', ['search' => $front->email]))->assertSee('Priya Shah');
    $this->get(route('gym.staff.index', ['search' => 'nobody@example.com']))->assertDontSee('Priya Shah');
});

test('staff names are escaped on the list and profile', function () {
    $member = gymStaff($this->gym, [$this->branch], ['first_name' => '<script>alert(1)</script>']);
    $member->update(['name' => '<script>alert(1)</script> Desk']);

    foreach ([route('gym.staff.index'), route('gym.staff.show', $member)] as $url) {
        $this->actingAs($this->owner)->get($url)->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }
});

test('the owner edits a staff account and keeps the password when it is left blank', function () {
    $member = gymStaff($this->gym, [$this->branch]);
    $password = $member->password;

    $this->actingAs($this->owner)->get(route('gym.staff.edit', $member))->assertOk();
    $this->put(route('gym.staff.update', $member), staffForm(['password' => '', 'employee_type' => 'manager', 'branch_ids' => [$this->otherBranch->id]]))
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.staff.show', $member));

    $member->refresh();
    expect($member->password)->toBe($password);
    expect($member->staffProfile->employee_type)->toBe('manager');
    expect($member->staffProfile->branches->modelKeys())->toBe([$this->otherBranch->id]);
    $this->get(route('gym.staff.show', $member))->assertOk()->assertSee('Manager/General Manager')->assertSee('Ambaji Nagar');
});

test('another gyms staff and trainers cannot be opened as staff accounts', function () {
    $foreign = gymStaff(Gym::factory()->create(), [Branch::factory()->create()]);
    $trainer = User::factory()->role(UserRole::Trainer)->create(['gym_id' => $this->gym->id]);

    foreach ([$foreign, $trainer] as $user) {
        $this->actingAs($this->owner)->get(route('gym.staff.show', $user))->assertNotFound();
        $this->get(route('gym.staff.edit', $user))->assertNotFound();
        $this->put(route('gym.staff.update', $user), staffForm())->assertNotFound();
    }
});

test('ticked staff can be checked in, checked out, deactivated and activated', function () {
    $member = gymStaff($this->gym, [$this->otherBranch]);
    $foreign = gymStaff(Gym::factory()->create(), [Branch::factory()->create()]);
    $this->actingAs($this->owner);

    $this->post(route('gym.staff.bulk'), ['action' => 'check_in', 'ids' => [$member->id, $foreign->id]])
        ->assertSessionHas('status', '1 staff account checked in.');
    expect(StaffAttendance::sole())->user_id->toBe($member->id)->branch_id->toBe($this->otherBranch->id)->recorded_by->toBe($this->owner->id);
    $this->get(route('gym.staff.index'))->assertSee('In the gym since');

    $this->post(route('gym.staff.bulk'), ['action' => 'check_out', 'ids' => [$member->id]]);
    expect(StaffAttendance::sole()->checked_out_at)->not->toBeNull();

    $this->post(route('gym.staff.bulk'), ['action' => 'deactivate', 'ids' => [$member->id, $foreign->id]])
        ->assertSessionHas('status', '1 staff account deactivated.');
    expect($member->staffProfile->fresh()->isActive())->toBeFalse();
    expect($foreign->staffProfile->fresh()->isActive())->toBeTrue();

    $this->post(route('gym.staff.bulk'), ['action' => 'activate', 'ids' => [$member->id]]);
    expect($member->staffProfile->fresh()->isActive())->toBeTrue();
});

test('adding a past visit needs a check out after the check in', function () {
    $member = gymStaff($this->gym, [$this->branch]);

    $this->actingAs($this->owner)->post(route('gym.staff.bulk'), [
        'action' => 'add_time', 'ids' => [$member->id], 'checked_in_at' => '2026-12-23T18:00', 'checked_out_at' => '2026-12-23T09:00',
    ])->assertSessionHasErrors(['checked_out_at' => 'The check out time must be after the check in time.']);

    $this->post(route('gym.staff.bulk'), [
        'action' => 'add_time', 'ids' => [$member->id], 'checked_in_at' => '2026-12-23T09:00', 'checked_out_at' => '2026-12-23T18:00',
    ])->assertSessionHasNoErrors();
    expect(StaffAttendance::sole()->checked_out_at->toDateTimeString())->toBe('2026-12-23 18:00:00');
});

test('the profile lists missed check outs and deletes only that staff members attendance', function () {
    $member = gymStaff($this->gym, [$this->branch]);
    $other = gymStaff($this->gym, [$this->branch]);
    $missed = StaffAttendance::factory()->for($member)->for($this->branch)->create(['checked_in_at' => '2026-12-20 09:00', 'checked_out_at' => null]);
    $finished = StaffAttendance::factory()->for($member)->for($this->branch)->create();
    $othersVisit = StaffAttendance::factory()->for($other)->for($this->branch)->create();

    $this->actingAs($this->owner)->get(route('gym.staff.show', ['staff' => $member, 'attendance' => 'missed']))
        ->assertOk()->assertSee('Missed CheckOut: 1')->assertSee('Dec 20, 2026');

    $this->delete(route('gym.staff.attendance.destroy', $member), ['ids' => [$missed->id, $othersVisit->id]])
        ->assertSessionHas('status', '1 attendance record deleted.');
    $this->assertModelMissing($missed);
    $this->assertModelExists($finished);
    $this->assertModelExists($othersVisit);
});
