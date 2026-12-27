<?php

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
});

test('the top bar and notifications page show today\'s alerts until they are marked as read', function () {
    Subscription::factory()->for($this->branch)->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-27']);
    Enquiry::factory()->for($this->branch)->create(['status' => 'converted', 'date_of_birth' => '1990-12-24']);
    Enquiry::factory()->create(['status' => 'converted', 'date_of_birth' => '1990-12-24']);

    $this->actingAs($this->owner)->get(route('gym.alerts.index'))
        ->assertOk()
        ->assertSee(['Membership Expiry', '1 membership ends within 7 days and needs a renewal reminder.', 'Birthday', '1 member celebrates a birthday today.', 'See All', 'Mark All as Read'])
        ->assertSee('2 new');

    $this->actingAs($this->owner)->post(route('gym.alerts.read'))->assertSessionHas('status');

    $this->actingAs($this->owner)->get(route('gym.dashboard'))->assertOk()->assertSee('0 new');
});

test('with nothing due the notifications say so', function () {
    $this->actingAs($this->owner)->get(route('gym.alerts.index'))
        ->assertOk()
        ->assertSee('Nothing needs attention today.')
        ->assertDontSee('Memberships expiring');
});

test('my profile saves the name and email and changes the password only with the current one', function () {
    $this->actingAs($this->owner)->get(route('gym.profile.edit'))->assertOk()->assertSee(['My Profile', 'Change Password']);

    $this->actingAs($this->owner)->put(route('gym.profile.update'), ['name' => 'Yogesh Thakor', 'email' => 'owner@example.com'])
        ->assertRedirect(route('gym.profile.edit'));
    expect($this->owner->fresh()->only('name', 'email'))->toBe(['name' => 'Yogesh Thakor', 'email' => 'owner@example.com']);

    $this->actingAs($this->owner)->put(route('gym.profile.password'), ['current_password' => 'wrong', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
        ->assertSessionHasErrors('current_password');

    $this->actingAs($this->owner)->put(route('gym.profile.password'), ['current_password' => 'password', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
        ->assertSessionHasNoErrors();
    expect(Hash::check('new-secret-1', $this->owner->fresh()->password))->toBeTrue();
});

test('the email must not belong to another account', function () {
    $other = Gym::factory()->create()->owner;

    $this->actingAs($this->owner)->put(route('gym.profile.update'), ['name' => 'X', 'email' => $other->email])->assertSessionHasErrors('email');
});
