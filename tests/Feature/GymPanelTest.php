<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Subscription;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create(['name' => 'Iron Pulse Fitness']);
    $this->satellite = Branch::factory()->for($this->gym)->create(['name' => 'Satellite Branch']);
    $this->vesu = Branch::factory()->for($this->gym)->create(['name' => 'Vesu Branch']);
    $this->owner = $this->gym->owner;
});

test('a gym owner is sent to the gym dashboard after signing in', function () {
    $this->post(route('login.store'), ['email' => $this->owner->email, 'password' => 'password']);

    $this->get(route('home'))->assertRedirect(route('gym.dashboard'));
});

test('the gym dashboard shows the gym, the branch switcher and every branch by default', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertOk()
        ->assertSee('Iron Pulse Fitness')
        ->assertSee('Gym Admin')
        ->assertSee('Switch branch')
        ->assertSee('All branches')
        ->assertSee('Present Checked In Clients Analysis')
        ->assertSee('Satellite Branch')
        ->assertSee('Vesu Branch');
});

test('a gym owner can switch to one of their branches', function () {
    $vesuMember = Enquiry::factory()->for($this->vesu)->create(['status' => 'converted']);
    Enquiry::factory()->for($this->satellite)->create(['status' => 'converted']);

    $this->actingAs($this->owner)
        ->from(route('gym.dashboard'))
        ->put(route('gym.current-branch.update'), ['branch_id' => $this->vesu->id])
        ->assertRedirect(route('gym.dashboard'))
        ->assertSessionHas(BranchContext::SESSION_KEY, $this->vesu->id);

    $this->get(route('gym.members.index'))
        ->assertOk()
        ->assertViewHas('selectedBranch', fn (?Branch $branch): bool => $branch?->is($this->vesu) ?? false)
        ->assertViewHas('members', fn ($members): bool => $members->pluck('id')->all() === [$vesuMember->id]);
});

test('a gym owner can switch back to all branches', function () {
    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $this->vesu->id])
        ->put(route('gym.current-branch.update'), ['branch_id' => ''])
        ->assertSessionMissing(BranchContext::SESSION_KEY);
});

test('a gym owner cannot switch to another gym\'s branch', function () {
    $otherBranch = Branch::factory()->create();

    $this->actingAs($this->owner)
        ->put(route('gym.current-branch.update'), ['branch_id' => $otherBranch->id])
        ->assertSessionHasErrors('branch_id')
        ->assertSessionMissing(BranchContext::SESSION_KEY);
});

test('the branches page lists the owner\'s branches only', function () {
    $otherBranch = Branch::factory()->create(['name' => 'Someone Else Branch']);

    $this->actingAs($this->owner)
        ->get(route('gym.branches.index'))
        ->assertOk()
        ->assertSee('Satellite Branch')
        ->assertSee('Vesu Branch')
        ->assertDontSee($otherBranch->name);
});

test('members can be filtered by status', function () {
    $live = Enquiry::factory()->for($this->vesu)->create();
    Subscription::factory()->for($this->vesu)->for($live, 'member')->create(['start_date' => today()->subDay(), 'end_date' => today()->addMonth()]);
    $expired = Enquiry::factory()->for($this->vesu)->create();
    Subscription::factory()->for($this->vesu)->for($expired, 'member')->create(['start_date' => today()->subMonths(2), 'end_date' => today()->subMonth()]);

    $this->actingAs($this->owner)
        ->get(route('gym.members.index', ['member_status' => 'live']))
        ->assertOk()
        ->assertViewHas('members', fn ($members): bool => $members->pluck('id')->all() === [$live->id]);
});

test('only gym owners can open the gym panel', function (UserRole $role) {
    $this->actingAs(User::factory()->role($role)->create())
        ->get(route('gym.dashboard'))
        ->assertForbidden();
})->with([UserRole::SuperAdmin, UserRole::Trainer, UserRole::Member]);

test('a gym owner without a gym cannot open the gym panel', function () {
    $this->actingAs(User::factory()->role(UserRole::GymOwner)->create())
        ->get(route('gym.dashboard'))
        ->assertForbidden();
});
