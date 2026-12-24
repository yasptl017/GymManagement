<?php

use App\Models\ComboOffer;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create(['name' => 'Iron Pulse Fitness']);
    $this->owner = $this->gym->owner;
    $this->monthly = MembershipPlan::factory()->for($this->gym)->create(['name' => '1 MONTH', 'tenure' => 1, 'price' => 1500]);
    $this->personal = MembershipPlan::factory()->for($this->gym)->personalTraining()->discounted(3500)->create(['name' => 'PT 12 SESSIONS', 'price' => 4000]);
});

test('the memberships dropdown links to the combo offer pages', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSee('Add Combo Offer')
        ->assertSee(route('gym.combo-offers.create'))
        ->assertSee('Combo Offer List')
        ->assertSee(route('gym.combo-offers.index'));
});

test('the create form lists the gym plans to choose from', function () {
    MembershipPlan::factory()->create(['name' => 'OTHER GYM PLAN']);

    $this->actingAs($this->owner)
        ->get(route('gym.combo-offers.create'))
        ->assertOk()
        ->assertSeeInOrder(['Combo Offer Name', 'Select Plan Category', 'Weight Training', 'Personal Training / Nutrition'])
        ->assertSeeInOrder(['Plan Name', 'Fitness Center', 'Services', 'Status', 'Tenure', 'Price', 'Discount Price', 'Selling Price', 'Created By'])
        ->assertSeeInOrder(['1 MONTH', 'Iron Pulse Fitness', 'Weight Training', '₹1,500.00'])
        ->assertSeeInOrder(['PT 12 SESSIONS', 'Personal Training / Nutrition', '₹4,000.00', '₹3,500.00', '₹3,500.00'])
        ->assertSee('data-categories="personal_training"', false)
        ->assertDontSee('OTHER GYM PLAN');
});

test('a combo offer is saved with its plans', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.combo-offers.store'), [
            'name' => '  New Year   Combo ',
            'membership_plan_ids' => [$this->monthly->id, $this->personal->id],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.combo-offers.index'))
        ->assertSessionHas('status', 'New Year Combo combo offer saved.');

    $comboOffer = ComboOffer::sole();

    expect($comboOffer)
        ->gym_id->toBe($this->gym->id)
        ->created_by->toBe($this->owner->id)
        ->name->toBe('New Year Combo')
        ->total_price->toBe('5000.00');
    expect($comboOffer->membershipPlans->pluck('id')->sort()->values()->all())->toBe([$this->monthly->id, $this->personal->id]);
});

test('invalid combo offers are rejected', function (Closure $form, string $field) {
    $this->actingAs($this->owner)
        ->post(route('gym.combo-offers.store'), $form($this))
        ->assertSessionHasErrors($field);

    expect(ComboOffer::count())->toBe(0);
})->with([
    'missing name' => [fn ($test) => ['name' => '', 'membership_plan_ids' => [$test->monthly->id, $test->personal->id]], 'name'],
    'no plans' => [fn ($test) => ['name' => 'Combo'], 'membership_plan_ids'],
    'only one plan' => [fn ($test) => ['name' => 'Combo', 'membership_plan_ids' => [$test->monthly->id]], 'membership_plan_ids'],
    'the same plan twice' => [fn ($test) => ['name' => 'Combo', 'membership_plan_ids' => [$test->monthly->id, $test->monthly->id]], 'membership_plan_ids.0'],
    'a plan from another gym' => [fn ($test) => ['name' => 'Combo', 'membership_plan_ids' => [$test->monthly->id, MembershipPlan::factory()->create()->id]], 'membership_plan_ids.1'],
]);

test('my combo offers lists the gym offers with their plans and price', function () {
    $comboOffer = ComboOffer::factory()->for($this->gym)->create(['name' => 'Summer Combo', 'created_by' => $this->owner->id]);
    $comboOffer->membershipPlans()->attach([$this->monthly->id, $this->personal->id]);
    ComboOffer::factory()->create(['name' => 'Other Gym Combo']);

    $this->actingAs($this->owner)
        ->get(route('gym.combo-offers.index'))
        ->assertOk()
        ->assertSeeInOrder(['Summer Combo', '1 MONTH', 'PT 12 SESSIONS', '₹5,000.00', $this->owner->name])
        ->assertDontSee('Other Gym Combo')
        ->assertSee('1 combo offer');
});

test('members cannot manage combo offers', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('gym.combo-offers.index'))->assertForbidden();
    $this->actingAs($member)->get(route('gym.combo-offers.create'))->assertForbidden();
    $this->actingAs($member)->post(route('gym.combo-offers.store'), ['name' => 'Combo'])->assertForbidden();
});

test('combo offers are deactivated, deleted and searched', function () {
    $combo = ComboOffer::factory()->for($this->gym)->create(['name' => 'Festive Combo']);
    $other = ComboOffer::factory()->for($this->gym)->create(['name' => 'Student Combo']);

    $this->actingAs($this->owner)
        ->post(route('gym.combo-offers.bulk'), ['action' => 'deactivate', 'ids' => [$combo->id]])
        ->assertSessionHas('status', '1 combo offer deactivated.');
    expect($combo->refresh()->deactivated_at)->not->toBeNull();

    $this->actingAs($this->owner)->get(route('gym.combo-offers.index', ['search' => 'festive']))
        ->assertSeeInOrder(['Festive Combo', 'Deactivated'])->assertDontSee('Student Combo');

    $this->actingAs($this->owner)
        ->post(route('gym.combo-offers.bulk'), ['action' => 'delete', 'ids' => [$other->id]])
        ->assertSessionHas('status', '1 combo offer deleted.');
    expect($other->fresh())->toBeNull();
});

test('another gym combo offer cannot be deleted', function () {
    $combo = ComboOffer::factory()->create();

    $this->actingAs($this->owner)->post(route('gym.combo-offers.bulk'), ['action' => 'delete', 'ids' => [$combo->id]]);

    expect($combo->fresh())->not->toBeNull();
});
