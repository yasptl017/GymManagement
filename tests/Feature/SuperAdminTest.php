<?php

use App\Enums\UserRole;
use App\Http\Controllers\ImpersonationController;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\PlatformPlan;
use App\Models\PlatformSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->superAdmin()->create(['name' => 'Platform Owner']);
    $this->gym = Gym::factory()->create(['name' => 'Red Cross']);
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj', 'city' => 'Anand']);
});

/**
 * The registration form of a new gym, with any fields changed.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function newGymRegistration(array $changes = []): array
{
    return [
        'gym_name' => 'Pulse Fitness', 'gym_phone' => '9876543210',
        'owner_name' => 'Ravi Shah', 'owner_email' => ' Ravi@Example.test ',
        'owner_password' => 'owner-secret-1', 'owner_password_confirmation' => 'owner-secret-1',
        'branch_name' => 'Main Branch', 'branch_city' => 'Vadodara',
        ...$changes,
    ];
}

test('only super admins can open the super admin panel', function (string $route) {
    $this->actingAs($this->gym->owner)->get(route($route))->assertForbidden();
})->with(['admin.dashboard', 'admin.gyms.index', 'admin.branches.index', 'admin.platform-plans.index', 'admin.platform-subscriptions.index', 'admin.statistics.index', 'admin.users.index']);

test('every super admin page opens', function (string $route) {
    PlatformSubscription::factory()->for($this->gym)->create();

    $this->actingAs($this->admin)->get(route($route))->assertOk()->assertSee('Red Cross');
})->with(['admin.dashboard', 'admin.gyms.index', 'admin.branches.index', 'admin.platform-subscriptions.index', 'admin.statistics.index', 'admin.users.index']);

test('registering a gym creates its owner login, the gym, its first branch and the chosen plan', function () {
    $plan = PlatformPlan::factory()->create(['name' => 'Growth', 'price' => 12000, 'duration_months' => 12, 'max_branches' => 3]);

    $this->actingAs($this->admin)->post(route('admin.gyms.store'), newGymRegistration(['platform_plan_id' => $plan->id, 'starts_on' => '2027-01-01']))
        ->assertSessionHasNoErrors();

    $owner = User::query()->where('email', 'ravi@example.test')->sole();
    $gym = Gym::query()->where('name', 'Pulse Fitness')->sole();
    $subscription = $gym->platformSubscriptions()->sole();
    expect($owner->role)->toBe(UserRole::GymOwner)
        ->and(Hash::check('owner-secret-1', $owner->password))->toBeTrue()
        ->and($gym)->owner_id->toBe($owner->id)->email->toBe('ravi@example.test')->status->toBe('active')
        ->and($gym->branches()->sole())->name->toBe('Main Branch')->city->toBe('Vadodara')
        ->and($subscription)->plan_name->toBe('Growth')->max_branches->toBe(3)->created_by->toBe($this->admin->id)
        ->and($subscription->starts_on->toDateString())->toBe('2027-01-01')
        ->and($subscription->ends_on->toDateString())->toBe('2027-12-31')
        ->and((float) $subscription->amount)->toBe(12000.0);
});

test('a gym can be registered without a plan but not with a taken owner email', function () {
    $this->actingAs($this->admin)->post(route('admin.gyms.store'), newGymRegistration())->assertSessionHasNoErrors();
    expect(Gym::query()->where('name', 'Pulse Fitness')->sole()->platformSubscriptions()->exists())->toBeFalse();

    $this->post(route('admin.gyms.store'), newGymRegistration(['gym_name' => 'Second']))
        ->assertSessionHasErrors('owner_email')
        ->assertSessionMissing('_old_input.owner_password');
    expect(Gym::query()->where('name', 'Second')->exists())->toBeFalse();
});

test('the gyms list filters by status, plan, type and search, and exports', function () {
    $suspended = Gym::factory()->create(['name' => 'Closed Gym', 'status' => 'suspended']);
    $expired = Gym::factory()->create(['name' => 'Lapsed Gym']);
    PlatformSubscription::factory()->for($expired)->create(['starts_on' => today()->subYear(), 'ends_on' => today()->subDay()]);
    PlatformSubscription::factory()->for($this->gym)->create();
    $private = Gym::factory()->create(['name' => 'Ambaji Private', 'parent_gym_id' => $this->gym->id]);
    $this->actingAs($this->admin);

    $this->get(route('admin.gyms.index', ['status' => 'suspended']))->assertSee('Closed Gym')->assertDontSee('Lapsed Gym');
    $this->get(route('admin.gyms.index', ['plan' => 'expired']))->assertSee('Lapsed Gym')->assertDontSee('Closed Gym')->assertDontSee('Red Cross');
    $this->get(route('admin.gyms.index', ['plan' => 'active']))->assertSee('Red Cross')->assertDontSee('Lapsed Gym');
    $this->get(route('admin.gyms.index', ['plan' => 'none']))->assertSee('Closed Gym')->assertDontSee('Lapsed Gym');
    $this->get(route('admin.gyms.index', ['type' => 'private']))->assertSee($private->name)->assertDontSee('Closed Gym');
    $this->get(route('admin.gyms.index', ['search' => 'Anand']))->assertSee('Red Cross')->assertDontSee('Closed Gym');

    $csv = $this->get(route('admin.gyms.index', ['status' => 'suspended', 'export' => 1]))->assertOk()->streamedContent();
    expect($csv)->toContain('Closed Gym')->not->toContain('Lapsed Gym')->and($suspended->fresh()->status)->toBe('suspended');
});

test('a gym page shows its branches, members and plans', function () {
    Enquiry::factory()->for($this->branch)->create(['status' => 'converted']);
    PlatformSubscription::factory()->for($this->gym)->create(['plan_name' => 'Growth']);

    $this->actingAs($this->admin)->get(route('admin.gyms.show', $this->gym))
        ->assertOk()
        ->assertSee(['Red Cross', 'Sardar Ganj', 'Growth', $this->gym->owner->email]);
});

test('the gym details and the owner login can be changed', function () {
    $owner = $this->gym->owner;

    $this->actingAs($this->admin)->put(route('admin.gyms.update', $this->gym), [
        'gym_name' => 'Red Cross Fitness', 'owner_name' => 'New Owner', 'owner_email' => 'owner@example.test',
        'owner_password' => 'changed-secret', 'owner_password_confirmation' => 'changed-secret', 'admin_notes' => 'Pays by UPI',
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.gyms.show', $this->gym));

    expect($this->gym->fresh())->name->toBe('Red Cross Fitness')->admin_notes->toBe('Pays by UPI')
        ->and($owner->fresh())->email->toBe('owner@example.test')->name->toBe('New Owner')
        ->and(Hash::check('changed-secret', $owner->fresh()->password))->toBeTrue();
});

test('a suspended gym signs its owner, staff and private branches out until it is activated', function () {
    $private = Gym::factory()->create(['parent_gym_id' => $this->gym->id]);
    $this->actingAs($this->admin)->put(route('admin.gyms.status', $this->gym), ['action' => 'suspend'])->assertSessionHasErrors('reason');
    $this->put(route('admin.gyms.status', $this->gym), ['action' => 'suspend', 'reason' => 'Unpaid'])->assertSessionHasNoErrors();
    expect($this->gym->fresh())->status->toBe('suspended')->suspension_reason->toBe('Unpaid');

    foreach ([$this->gym->owner, $private->owner] as $login) {
        app()->forgetScopedInstances();
        $this->actingAs($login)->get(route('gym.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'This gym account is suspended. Please contact support.']);
        $this->assertGuest();
    }

    $this->actingAs($this->admin)->put(route('admin.gyms.status', $this->gym), ['action' => 'activate']);
    app()->forgetScopedInstances();
    expect($this->gym->fresh())->status->toBe('active')->suspension_reason->toBeNull();
    $this->actingAs($this->gym->owner->fresh())->get(route('gym.dashboard'))->assertOk();
});

test('a gym is deleted only when it has no clients and its name is typed', function () {
    $ownerId = $this->gym->owner_id;
    $this->actingAs($this->admin)->delete(route('admin.gyms.destroy', $this->gym), ['confirm_name' => 'Red'])->assertSessionHasErrors('confirm_name');

    Enquiry::factory()->for($this->branch)->create();
    $this->delete(route('admin.gyms.destroy', $this->gym), ['confirm_name' => 'Red Cross'])->assertStatus(422);
    expect(Gym::query()->find($this->gym->id))->not->toBeNull();

    Enquiry::query()->delete();
    $this->delete(route('admin.gyms.destroy', $this->gym), ['confirm_name' => 'Red Cross'])->assertRedirect(route('admin.gyms.index'));
    expect(Gym::query()->find($this->gym->id))->toBeNull()->and(User::query()->find($ownerId))->toBeNull();
});

test('a super admin can open a gym as its owner and come back', function () {
    $this->actingAs($this->admin)->post(route('admin.gyms.impersonate', $this->gym))
        ->assertRedirect(route('gym.dashboard'))
        ->assertSessionHas(ImpersonationController::SESSION_KEY, $this->admin->id);
    $this->assertAuthenticatedAs($this->gym->owner);

    app()->forgetScopedInstances();
    $this->get(route('gym.dashboard'))->assertOk()->assertSee('Return to Super Admin');

    $this->delete(route('impersonation.destroy'))->assertRedirect(route('admin.gyms.show', $this->gym));
    $this->assertAuthenticatedAs($this->admin);
});

test('a suspended gym cannot be opened and only an impersonated session can return to the admin', function () {
    $this->gym->forceFill(['status' => 'suspended'])->save();
    $this->actingAs($this->admin)->post(route('admin.gyms.impersonate', $this->gym))->assertStatus(422);
    $this->assertAuthenticatedAs($this->admin);

    $this->actingAs($this->gym->owner)->delete(route('impersonation.destroy'))->assertForbidden();
    $this->assertAuthenticatedAs($this->gym->owner);
});

test('software plans can be added, changed and deleted until sold', function () {
    $this->actingAs($this->admin)->post(route('admin.platform-plans.store'), ['name' => 'Starter', 'price' => 6000, 'duration_months' => 12, 'max_branches' => 1, 'is_active' => '1'])
        ->assertSessionHasNoErrors();
    $plan = PlatformPlan::query()->where('name', 'Starter')->sole();
    expect($plan)->is_active->toBeTrue()->max_members->toBeNull();

    $this->put(route('admin.platform-plans.update', $plan), ['name' => 'Starter', 'price' => 7000, 'duration_months' => 5])->assertSessionHasErrors('duration_months');
    $this->put(route('admin.platform-plans.update', $plan), ['name' => 'Starter', 'price' => 7000, 'duration_months' => 6])->assertSessionHasNoErrors();
    expect($plan->fresh())->price->toEqual(7000)->is_active->toBeFalse();

    PlatformSubscription::factory()->for($this->gym)->create(['platform_plan_id' => $plan->id]);
    $this->delete(route('admin.platform-plans.destroy', $plan))->assertStatus(422);

    $unsold = PlatformPlan::factory()->create();
    $this->delete(route('admin.platform-plans.destroy', $unsold))->assertSessionHas('status');
    expect(PlatformPlan::query()->find($unsold->id))->toBeNull();
});

test('a renewal starts the day after the running plan ends and a plan can be cancelled', function () {
    $plan = PlatformPlan::factory()->create(['duration_months' => 3, 'price' => 3000]);
    $running = PlatformSubscription::factory()->for($this->gym)->create(['starts_on' => today()->subMonth(), 'ends_on' => today()->addDays(10)]);

    $this->actingAs($this->admin)->post(route('admin.gyms.subscriptions.store', $this->gym), ['platform_plan_id' => $plan->id])
        ->assertSessionHasErrors('starts_on');
    $this->post(route('admin.gyms.subscriptions.store', $this->gym), ['platform_plan_id' => $plan->id, 'starts_on' => today()->addDays(11)->toDateString(), 'amount' => 2500])
        ->assertSessionHasNoErrors();

    $renewal = $this->gym->platformSubscriptions()->whereKeyNot($running->id)->sole();
    expect($renewal->ends_on->toDateString())->toBe(today()->addDays(11)->addMonthsNoOverflow(3)->subDay()->toDateString())
        ->and((float) $renewal->amount)->toBe(2500.0)
        ->and($running->status())->toBe('expiring')
        ->and($renewal->status())->toBe('upcoming');

    $this->get(route('admin.gyms.show', $this->gym))->assertSee('value="'.$renewal->ends_on->copy()->addDay()->toDateString().'"', false);

    $this->delete(route('admin.platform-subscriptions.destroy', $renewal))->assertSessionHas('status');
    expect($renewal->fresh()->status())->toBe('cancelled');
    $this->delete(route('admin.platform-subscriptions.destroy', $renewal))->assertStatus(422);
});

test('software subscriptions filter by status and export', function () {
    PlatformSubscription::factory()->for($this->gym)->create(['plan_name' => 'Running Plan']);
    PlatformSubscription::factory()->for(Gym::factory()->create(['name' => 'Lapsed Gym']))->create(['plan_name' => 'Old Plan', 'starts_on' => today()->subYear(), 'ends_on' => today()->subDay()]);
    $this->actingAs($this->admin);

    $this->get(route('admin.platform-subscriptions.index', ['status' => 'expired']))->assertSee('Lapsed Gym')->assertDontSee('Running Plan');
    $this->get(route('admin.platform-subscriptions.index', ['status' => 'active']))->assertSee('Running Plan')->assertDontSee('Lapsed Gym');

    expect($this->get(route('admin.platform-subscriptions.index', ['status' => 'active', 'export' => 1]))->streamedContent())
        ->toContain('Running Plan')->not->toContain('Old Plan');
});

test('the branch limit of the running plan stops the owner adding branches', function () {
    PlatformSubscription::factory()->for($this->gym)->create(['max_branches' => 1]);

    $this->actingAs($this->gym->owner)->get(route('gym.fitness-center.centers.create'))->assertForbidden();
    app()->forgetScopedInstances();
    $this->get(route('gym.fitness-center.centers.index'))->assertOk()->assertSee('Branch limit');

    $this->gym->platformSubscriptions()->update(['max_branches' => 2]);
    app()->forgetScopedInstances();
    $this->actingAs($this->gym->owner->fresh())->get(route('gym.fitness-center.centers.create'))->assertOk();
});

test('the owner is alerted when the software plan is about to end or has ended', function (int $endsInDays, string $title) {
    PlatformSubscription::factory()->for($this->gym)->create(['plan_name' => 'Growth', 'starts_on' => today()->subYear(), 'ends_on' => today()->addDays($endsInDays)]);

    $this->actingAs($this->gym->owner)->get(route('gym.alerts.index'))->assertOk()->assertSee([$title, 'Growth']);
})->with([
    'ending soon' => [5, 'Software plan expiring'],
    'ended' => [-2, 'Software plan expired'],
]);

test('the owner gets no plan alert while the plan has long to run', function () {
    PlatformSubscription::factory()->for($this->gym)->create();

    $this->actingAs($this->gym->owner)->get(route('gym.alerts.index'))->assertOk()->assertDontSee('Software plan');
});

test('branches across gyms can be listed and closed together', function () {
    $other = Branch::factory()->create(['name' => 'Other Branch']);

    $this->actingAs($this->admin)->get(route('admin.branches.index', ['gym_id' => $this->gym->id]))->assertSee('Sardar Ganj')->assertDontSee('Other Branch');
    $this->post(route('admin.branches.bulk'), ['action' => 'close', 'ids' => [$this->branch->id, $other->id]])->assertSessionHas('status', '2 branches closed.');

    expect($this->branch->fresh()->is_active)->toBeFalse()->and($other->fresh()->is_active)->toBeFalse();
});

test('closing branches without ticking any shows why on the branches page', function () {
    $this->actingAs($this->admin)->from(route('admin.branches.index'))
        ->followingRedirects()
        ->post(route('admin.branches.bulk'), ['action' => 'close'])
        ->assertOk()
        ->assertSee('Select at least one branch first.');

    expect($this->branch->fresh()->is_active)->toBeTrue();
});

test('statistics compare the gyms and export', function () {
    Enquiry::factory()->for($this->branch)->count(2)->create(['status' => 'converted']);
    Gym::factory()->create(['name' => 'Quiet Gym']);

    $this->actingAs($this->admin)->get(route('admin.statistics.index', ['period' => 'All_Data', 'sort' => 'members']))
        ->assertOk()->assertSeeInOrder(['Red Cross', 'Quiet Gym']);

    expect($this->get(route('admin.statistics.index', ['export' => 1]))->streamedContent())->toContain('Red Cross')->toContain('Quiet Gym');
});

test('a super admin sets a new password for a gym login but not for another super admin', function () {
    $owner = $this->gym->owner;
    $this->actingAs($this->admin)->get(route('admin.users.index', ['search' => $owner->email]))->assertSee($owner->email);

    $this->put(route('admin.users.password', $owner), ['password' => 'reset-secret-1', 'password_confirmation' => 'reset-secret-1'])->assertSessionHas('status');
    expect(Hash::check('reset-secret-1', $owner->fresh()->password))->toBeTrue();

    $otherAdmin = User::factory()->superAdmin()->create();
    $this->put(route('admin.users.password', $otherAdmin), ['password' => 'reset-secret-1', 'password_confirmation' => 'reset-secret-1'])->assertForbidden();
});
