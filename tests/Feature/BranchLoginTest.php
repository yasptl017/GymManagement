<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create(['name' => 'Red Cross']);
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj']);
});

/**
 * Drop the request-scoped branch context, as a new request in the app would, after the signed-in
 * user or their branches change.
 */
function freshBranchContext(): void
{
    app()->forgetScopedInstances();
}

/**
 * The basic information of a new center with the given branch login options.
 *
 * @param  array<string, mixed>  $access
 * @return array<string, mixed>
 */
function newCenterWithLogin(array $access = []): array
{
    return [
        'name' => 'Ambaji Nagar', 'categories' => ['Yoga'], 'facilities' => ['Wifi'], 'capacity' => 50,
        'email' => 'ambaji@example.test', 'phone' => '98765 43210', 'action' => 'save',
        'separate_login' => '1', 'login_name' => 'Ravi Shah', 'login_email' => ' Ambaji@Example.test ',
        'login_password' => 'branch-secret-1', 'login_password_confirmation' => 'branch-secret-1',
        ...$access,
    ];
}

test('a branch with its own login gets an owner level staff account that only sees that branch', function () {
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), newCenterWithLogin())
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.index'))
        ->assertSessionHas('status', 'Ambaji Nagar added with its own login (ambaji@example.test).');

    $center = $this->gym->branches()->where('name', 'Ambaji Nagar')->sole();
    $login = User::query()->where('email', 'ambaji@example.test')->sole();
    expect($login)->role->toBe(UserRole::Staff)->gym_id->toBe($this->gym->id)->name->toBe('Ravi Shah')
        ->and($login->staffProfile)->employee_type->toBe('gym_owner')->mobile->toBe('9876543210')
        ->and($login->staffProfile->branches->pluck('id')->all())->toBe([$center->id])
        ->and($center)->login_user_id->toBe($login->id)->login_on_switch->toBeFalse();

    freshBranchContext();
    $this->get(route('gym.fitness-center.centers.index'))->assertSee('Own login: ambaji@example.test');
    $this->put(route('gym.current-branch.update'), ['branch_id' => $center->id])->assertSessionHas(BranchContext::SESSION_KEY, $center->id);

    freshBranchContext();
    $this->actingAs($login)->get(route('gym.fitness-center.centers.index'))->assertOk()->assertSee('Ambaji Nagar')->assertDontSee('Sardar Ganj');
});

test('a branch that asks for its login signs the owner out when switching to it', function () {
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), newCenterWithLogin(['login_on_switch' => '1']))->assertSessionHasNoErrors();
    $center = $this->gym->branches()->where('name', 'Ambaji Nagar')->sole();
    freshBranchContext();

    $this->get(route('gym.dashboard'))->assertSeeInOrder(['Separate login', 'Ambaji Nagar', 'Sign in to switch']);
    $this->put(route('gym.current-branch.update'), ['branch_id' => $center->id])
        ->assertRedirect(route('login'))->assertSessionHas('_old_input.email', 'ambaji@example.test')
        ->assertSessionHas('status', 'Sign in with the Ambaji Nagar login to open this branch.');
    $this->assertGuest();

    $login = User::query()->where('email', 'ambaji@example.test')->sole();
    $this->post(route('login'), ['email' => 'ambaji@example.test', 'password' => 'branch-secret-1'])->assertRedirect();
    $this->assertAuthenticatedAs($login);
    freshBranchContext();

    $this->put(route('gym.current-branch.update'), ['branch_id' => $this->branch->id])
        ->assertRedirect(route('login'))->assertSessionMissing('_old_input.email');
    $this->assertGuest();
});

test('a private branch runs as its own gym so neither side sees the other\'s data', function () {
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Parentclient']);

    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), newCenterWithLogin(['private_data' => '1']))
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.index'))
        ->assertSessionHas('status', 'Ambaji Nagar added as a private branch. Sign in with ambaji@example.test to set it up.');

    $login = User::query()->where('email', 'ambaji@example.test')->sole();
    $childGym = Gym::query()->where('parent_gym_id', $this->gym->id)->sole();
    $center = Branch::query()->where('name', 'Ambaji Nagar')->sole();
    expect($login->role)->toBe(UserRole::GymOwner)
        ->and($childGym)->owner_id->toBe($login->id)->name->toBe('Ambaji Nagar')
        ->and($center)->gym_id->toBe($childGym->id)->login_on_switch->toBeTrue()
        ->and($this->gym->branches()->pluck('name')->all())->toBe(['Sardar Ganj']);
    Enquiry::factory()->for($center)->create(['customer_first_name' => 'Childclient']);
    freshBranchContext();

    $this->get(route('gym.enquiries.index'))->assertSee('Parentclient')->assertDontSee('Childclient');
    $this->get(route('gym.fitness-center.centers.index'))->assertSeeInOrder(['Private Branches', 'Ambaji Nagar', 'ambaji@example.test']);
    $this->get(route('gym.fitness-center.centers.show', $center))->assertNotFound();
    $this->put(route('gym.current-branch.update'), ['branch_id' => $center->id])->assertRedirect(route('login'));
    $this->assertGuest();

    freshBranchContext();
    $this->actingAs($login)->get(route('gym.enquiries.index'))->assertSee('Childclient')->assertDontSee('Parentclient');
    $this->get(route('gym.fitness-center.centers.show', $this->branch))->assertNotFound();
    $this->put(route('gym.current-branch.update'), ['branch_id' => $this->branch->id])->assertRedirect(route('login'));
    $this->assertGuest();
});

test('branch login options are validated and the password is never flashed back', function (array $access, array $errors) {
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), newCenterWithLogin($access))
        ->assertSessionHasErrors($errors)->assertSessionMissing('_old_input.login_password');

    expect(Branch::query()->count())->toBe(1)->and(User::query()->where('email', 'like', 'ambaji%')->exists())->toBeFalse();
})->with([
    'private without a separate login' => [['separate_login' => null, 'private_data' => '1'], ['separate_login']],
    'login on switch without a separate login' => [['separate_login' => null, 'login_on_switch' => '1'], ['separate_login']],
    'missing login details' => [['login_name' => '', 'login_email' => '', 'login_password' => ''], ['login_name', 'login_email', 'login_password']],
    'unconfirmed password' => [['login_password_confirmation' => 'different-1'], ['login_password']],
]);

test('a branch login email must not belong to another account', function () {
    User::factory()->create(['email' => 'ambaji@example.test']);

    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), newCenterWithLogin())->assertSessionHasErrors('login_email');
});

test('a branch without login options shares the gym logins as before', function () {
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), newCenterWithLogin(['separate_login' => null]))->assertSessionHasNoErrors();

    expect($this->gym->branches()->where('name', 'Ambaji Nagar')->sole()->login_user_id)->toBeNull()
        ->and(User::query()->where('email', 'ambaji@example.test')->exists())->toBeFalse();
});

/**
 * Give the test gym's two branches their own logins through the branch page, as the owner would.
 *
 * @return array{0: User, 1: User, 2: Branch}
 */
function splitIntoBranchLogins(object $test, bool $loginOnSwitch): array
{
    $second = Branch::factory()->for($test->gym)->create(['name' => 'Ambaji Nagar']);
    foreach ([[$test->branch, 'sardar@example.test'], [$second, 'ambaji@example.test']] as [$branch, $email]) {
        $test->actingAs($test->owner)->post(route('gym.fitness-center.centers.login.store', $branch), [
            'login_name' => 'Manager', 'login_email' => $email, 'login_password' => 'branch-secret-1', 'login_password_confirmation' => 'branch-secret-1',
            'login_on_switch' => $loginOnSwitch ? '1' : null,
        ])->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.show', $branch));
    }
    freshBranchContext();

    return [User::query()->where('email', 'sardar@example.test')->sole(), User::query()->where('email', 'ambaji@example.test')->sole(), $second];
}

test('existing branches can each be given a login that only sees its own members', function () {
    [$sardarLogin, $ambajiLogin, $ambaji] = splitIntoBranchLogins($this, loginOnSwitch: false);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Sardarclient']);
    Enquiry::factory()->for($ambaji)->create(['customer_first_name' => 'Ambajiclient']);

    expect($this->branch->fresh()->login_user_id)->toBe($sardarLogin->id)->and($ambaji->fresh()->login_on_switch)->toBeFalse();
    $this->actingAs($this->owner)->get(route('gym.enquiries.index'))->assertSee('Sardarclient')->assertSee('Ambajiclient');

    freshBranchContext();
    $this->actingAs($sardarLogin)->get(route('gym.enquiries.index'))->assertSee('Sardarclient')->assertDontSee('Ambajiclient');
    $this->put(route('gym.current-branch.update'), ['branch_id' => $ambaji->id])->assertSessionHasErrors('branch_id')->assertSessionMissing(BranchContext::SESSION_KEY);
    $this->assertAuthenticatedAs($sardarLogin);

    freshBranchContext();
    $this->actingAs($ambajiLogin)->get(route('gym.enquiries.index'))->assertSee('Ambajiclient')->assertDontSee('Sardarclient');
});

test('with login on switch every move between the two branch logins goes through the login page', function () {
    [$sardarLogin, $ambajiLogin, $ambaji] = splitIntoBranchLogins($this, loginOnSwitch: true);

    $this->actingAs($this->owner)->get(route('gym.dashboard'))->assertSeeInOrder(['All branches', 'Separate login', 'Ambaji Nagar', 'Sardar Ganj']);
    $this->put(route('gym.current-branch.update'), ['branch_id' => ''])->assertSessionHas('status', 'Showing all branches.');
    $this->put(route('gym.current-branch.update'), ['branch_id' => $this->branch->id])
        ->assertRedirect(route('login'))->assertSessionHas('_old_input.email', 'sardar@example.test');
    $this->assertGuest();

    $this->post(route('login'), ['email' => 'sardar@example.test', 'password' => 'branch-secret-1']);
    $this->assertAuthenticatedAs($sardarLogin);
    freshBranchContext();
    $this->get(route('gym.dashboard'))->assertOk()->assertSeeInOrder(['Separate login', 'Ambaji Nagar', 'Sign in to switch']);
    $this->put(route('gym.current-branch.update'), ['branch_id' => $ambaji->id])
        ->assertRedirect(route('login'))->assertSessionHas('_old_input.email', 'ambaji@example.test');
    $this->assertGuest();

    $this->post(route('login'), ['email' => 'ambaji@example.test', 'password' => 'branch-secret-1']);
    $this->assertAuthenticatedAs($ambajiLogin);
});

test('the owner can turn the switch prompt off and reset a branch login password', function () {
    [$sardarLogin] = splitIntoBranchLogins($this, loginOnSwitch: true);

    $this->actingAs($this->owner)->get(route('gym.fitness-center.centers.show', $this->branch))->assertSeeInOrder(['Branch Login', 'sardar@example.test', 'Save Branch Login']);
    $this->put(route('gym.fitness-center.centers.login.update', $this->branch), ['login_password' => 'short'])->assertSessionHasErrors('login_password');
    $this->put(route('gym.fitness-center.centers.login.update', $this->branch), ['login_password' => 'new-secret-22', 'login_password_confirmation' => 'new-secret-22'])
        ->assertSessionHasNoErrors()->assertSessionHas('status', 'Branch login for Sardar Ganj saved.');
    expect($this->branch->fresh()->login_on_switch)->toBeFalse();

    freshBranchContext();
    $this->put(route('gym.current-branch.update'), ['branch_id' => $this->branch->id])->assertSessionHas(BranchContext::SESSION_KEY, $this->branch->id);
    $this->post(route('logout'));
    $this->post(route('login'), ['email' => 'sardar@example.test', 'password' => 'new-secret-22']);
    $this->assertAuthenticatedAs($sardarLogin);
});

test('only the gym owner manages branch logins and never for another gym', function () {
    [$sardarLogin] = splitIntoBranchLogins($this, loginOnSwitch: false);
    $login = ['login_name' => 'X', 'login_email' => 'x@example.test', 'login_password' => 'branch-secret-1', 'login_password_confirmation' => 'branch-secret-1'];

    $this->actingAs($sardarLogin)->put(route('gym.fitness-center.centers.login.update', $this->branch), ['login_on_switch' => '1'])->assertForbidden();
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.login.store', $this->branch), $login)->assertStatus(422);
    $this->post(route('gym.fitness-center.centers.login.store', Branch::factory()->create()), $login)->assertNotFound();
    expect($this->branch->fresh()->login_on_switch)->toBeFalse()->and(User::query()->where('email', 'x@example.test')->exists())->toBeFalse();
});

test('the create form explains which box creates a login and which hides the data', function () {
    $this->actingAs($this->owner)->get(route('gym.fitness-center.centers.create'))->assertOk()
        ->assertSeeInOrder(['Branch Login (Optional)', 'How this works', 'new login (email + password) is created', 'hide the data', 'ask for the branch email and password',
            '1. Create a separate login for this branch', '2. Keep this branch', '3. Ask for the branch login when switching', 'Login Email', 'Confirm Password'], false);
    $this->get(route('gym.fitness-center.centers.edit', $this->branch))->assertOk()->assertDontSee('How this works');
});
