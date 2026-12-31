<?php

use App\Enums\UserRole;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Prince Yogi']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function planForm(array $overrides = []): array
{
    return [
        'name' => 'Platinum Membership',
        'categories' => ['weight_training'],
        'show_in_app' => '1',
        'restrict_buy_in_app' => '0',
        'allow_class_booking_in_app' => '0',
        'disable_messages_and_follow_ups' => '0',
        'terms_and_conditions' => 'No membership is refundable.',
        'tenure' => '3',
        'tenure_unit' => 'month',
        'price' => '4000',
        'app_sequence' => '0',
        ...$overrides,
    ];
}

test('the memberships dropdown links to the plan pages', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSee(route('gym.membership-plans.index'))
        ->assertSee(route('gym.membership-plans.create'));
});

test('the add plan form shows the plan fields', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.membership-plans.create'))
        ->assertOk()
        ->assertSeeInOrder(['Basic Information', 'Membership Plan Name', 'Membership Plan Description', 'Membership Category', 'Weight Training', 'Personal Training / Nutrition', 'Show Membership in App'])
        ->assertSeeInOrder(['Assign Trainer', 'Prince Yogi', 'Session Count', 'Show Unlimited Sessions in App'])
        ->assertSeeInOrder(['Client App Configuration', 'Restrict Buy Now in App', 'Allow Class Booking While Buying in App', 'Disable WhatsApp Messages', 'Terms &amp; Condition', 'Membership rates can be revised by the management.'], false)
        ->assertSeeInOrder(['Pricing &amp; Duration', 'Membership Plan Tenure', 'Is One Time', 'Membership Plan Freeze Days', 'Free Trial', 'Price', 'Discounted Price', 'Total'], false)
        ->assertSeeInOrder(['Membership Plan Sequencing in App', 'Membership Plan Image', 'FAQs', 'Guidelines', 'Dos and Don', 'Shopping List', 'Snack List', 'Activities', 'Other Text', 'Appointment Type']);
});

test('a membership plan is saved for the gym', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.store'), planForm([
            'name' => '  Platinum   Membership ',
            'discounted_price' => '3500',
            'freeze_days' => '10',
            'faqs' => 'Can I pause? Yes.',
            'appointment_type' => 'once_a_week',
            'action' => 'save_and_close',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.membership-plans.index'))
        ->assertSessionHas('status');

    expect(MembershipPlan::sole())
        ->gym_id->toBe($this->gym->id)
        ->created_by->toBe($this->owner->id)
        ->name->toBe('Platinum Membership')
        ->categories->toBe(['weight_training'])
        ->show_in_app->toBeTrue()
        ->tenure->toBe(3)
        ->tenure_label->toBe('3 Months')
        ->freeze_days->toBe(10)
        ->total_price->toBe('3500.00')
        ->faqs->toBe('Can I pause? Yes.')
        ->appointment_type->toBe('once_a_week');
});

test('the add membership plan form has a single Save button', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.membership-plans.create'))
        ->assertOk()
        ->assertSee('>Save</button>', false)
        ->assertDontSee(['Save &amp; Close', 'name="action"'], false);
});

test('a personal training plan keeps its trainers and sessions', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.store'), planForm([
            'categories' => ['personal_training'],
            'trainer_ids' => [$this->trainer->id],
            'session_count' => '12',
            'show_unlimited_sessions' => '1',
        ]))
        ->assertSessionHasNoErrors();

    $plan = MembershipPlan::sole();

    expect($plan->trainers->modelKeys())->toBe([$this->trainer->id])
        ->and($plan->session_count)->toBe(12)
        ->and($plan->show_unlimited_sessions)->toBeTrue();
});

test('the assign trainer section is shown without choosing a category first', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.membership-plans.create'))
        ->assertSee('Select a trainer only if it&#039;s a personal training membership.', false)
        ->assertSee('name="trainer_ids[]" value="'.$this->trainer->id.'"', false)
        ->assertDontSee('data-show-if="categories[]', false);
});

test('a free trial plan needs no price', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.store'), planForm(['is_free_trial' => '1', 'price' => '', 'tenure' => '7', 'tenure_unit' => 'day', 'is_one_time' => '1']))
        ->assertSessionHasNoErrors();

    expect(MembershipPlan::sole())
        ->is_free_trial->toBeTrue()
        ->is_one_time->toBeTrue()
        ->price->toBe('0.00')
        ->tenure_label->toBe('7 Days');
});

test('one time only applies to plans counted in days', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.store'), planForm(['is_one_time' => '1']))
        ->assertSessionHasNoErrors();

    expect(MembershipPlan::sole()->is_one_time)->toBeFalse();
});

test('a plan image is stored on the public disk', function () {
    Storage::fake('public');

    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.store'), planForm(['image' => UploadedFile::fake()->image('plan.jpg')]))
        ->assertSessionHasNoErrors();

    Storage::disk('public')->assertExists(MembershipPlan::sole()->image_path);
});

test('the plan form validates its fields', function (array $overrides, string $error) {
    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.store'), planForm($overrides))
        ->assertSessionHasErrors($error);

    expect(MembershipPlan::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'no category' => [['categories' => []], 'categories'],
    'unknown category' => [['categories' => ['underwater_rugby']], 'categories.0'],
    'missing tenure' => [['tenure' => ''], 'tenure'],
    'zero tenure' => [['tenure' => '0'], 'tenure'],
    'unknown tenure unit' => [['tenure_unit' => 'week'], 'tenure_unit'],
    'missing price' => [['price' => ''], 'price'],
    'negative price' => [['price' => '-1'], 'price'],
    'discount above price' => [['discounted_price' => '5000'], 'discounted_price'],
    'missing terms' => [['terms_and_conditions' => ''], 'terms_and_conditions'],
    'trainer from another gym' => [['categories' => ['personal_training'], 'trainer_ids' => [999]], 'trainer_ids.0'],
    'unknown appointment type' => [['appointment_type' => 'hourly'], 'appointment_type'],
    'file that is not an image' => [['image' => UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf')], 'image'],
]);

test('the plan list shows only the gym\'s plans in app order', function () {
    MembershipPlan::factory()->for($this->gym)->discounted(3500)->create(['name' => 'Gold Plan', 'price' => 4000, 'app_sequence' => 2]);
    MembershipPlan::factory()->for($this->gym)->personalTraining()->create(['name' => 'PT Plan', 'app_sequence' => 1])
        ->trainers()->attach($this->trainer);
    MembershipPlan::factory()->create(['name' => 'Other Gym Plan']);

    $this->actingAs($this->owner)
        ->get(route('gym.membership-plans.index'))
        ->assertOk()
        ->assertSeeInOrder(['PT Plan', 'Prince Yogi', 'Personal Training / Nutrition', 'Gold Plan', '₹4,000.00', '₹3,500.00'])
        ->assertDontSee('Other Gym Plan')
        ->assertSee('2 plans');
});

test('members cannot manage membership plans', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('gym.membership-plans.index'))->assertForbidden();
    $this->actingAs($member)->post(route('gym.membership-plans.store'), planForm())->assertForbidden();
});

test('the memberships menu groups its pages into sub menus', function () {
    $response = $this->actingAs($this->owner)->get(route('gym.coupons.index'))->assertOk();

    $response->assertSeeInOrder([
        'Memberships',
        'Membership Plans', 'Create Membership Plan', 'My Membership Plans',
        'Subscriptions',
        'Coupon', 'Create Coupon', 'My Coupons',
        'Combo Offer', 'Add Combo Offer', 'Combo Offer List',
    ]);

    expect(preg_match_all('/class="sidebar-subgroup"\s+data-open/', $response->getContent()))->toBe(1);
    expect($response->getContent())->toMatch('/aria-current="page"[^>]*>\s*My Coupons<\/a>/');
});

test('a plan is edited and keeps its saved values in the form', function () {
    $plan = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Gold Plan', 'price' => 4000]);

    $this->actingAs($this->owner)
        ->get(route('gym.membership-plans.edit', $plan))
        ->assertOk()
        ->assertSee('Edit Membership Plan')
        ->assertSee('value="Gold Plan"', false);

    $this->actingAs($this->owner)
        ->put(route('gym.membership-plans.update', $plan), planForm(['name' => 'Gold Plus', 'price' => '4500', 'trainer_ids' => [$this->trainer->id]]))
        ->assertRedirect(route('gym.membership-plans.index'));

    expect($plan->refresh())->name->toBe('Gold Plus')->price->toBe('4500.00')
        ->and($plan->trainers->pluck('id')->all())->toBe([$this->trainer->id]);
});

test('another gym plan cannot be edited', function () {
    $plan = MembershipPlan::factory()->create();

    $this->actingAs($this->owner)->get(route('gym.membership-plans.edit', $plan))->assertNotFound();
    $this->actingAs($this->owner)->put(route('gym.membership-plans.update', $plan), planForm())->assertNotFound();
});

test('a deactivated plan leaves the list and is no longer offered for coupons', function () {
    $plan = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Retired Plan']);

    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.bulk'), ['action' => 'deactivate', 'ids' => [$plan->id]])
        ->assertSessionHas('status', '1 plan deactivated.');

    $this->actingAs($this->owner)->get(route('gym.membership-plans.index'))->assertDontSee('Retired Plan');
    $this->actingAs($this->owner)->get(route('gym.membership-plans.index', ['view' => 'deactivated']))->assertSee('Retired Plan');
    $this->actingAs($this->owner)->get(route('gym.coupons.create'))->assertDontSee('Retired Plan');
});

test('a sold plan is kept when deleting', function () {
    $sold = MembershipPlan::factory()->for($this->gym)->create();
    $unsold = MembershipPlan::factory()->for($this->gym)->create();
    Subscription::factory()->create(['membership_plan_id' => $sold->id]);

    $this->actingAs($this->owner)
        ->post(route('gym.membership-plans.bulk'), ['action' => 'delete', 'ids' => [$sold->id, $unsold->id]])
        ->assertSessionHas('status', '1 plan deleted. 1 sold plan kept: deactivate it instead.');

    expect($sold->fresh())->not->toBeNull()
        ->and($unsold->fresh())->toBeNull();
});

test('the plan list is searched by name or code, filtered by category and exported', function () {
    $gold = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Gold Plan', 'categories' => ['weight_training']]);
    MembershipPlan::factory()->for($this->gym)->personalTraining()->create(['name' => 'PT Plan']);

    $this->actingAs($this->owner)->get(route('gym.membership-plans.index', ['search' => $gold->code]))
        ->assertSee('Gold Plan')->assertDontSee('PT Plan');
    $this->actingAs($this->owner)->get(route('gym.membership-plans.index', ['category' => 'weight_training']))
        ->assertSee('Gold Plan')->assertDontSee('PT Plan');

    $csv = $this->actingAs($this->owner)->get(route('gym.membership-plans.export', ['search' => 'Gold']))->assertOk()->streamedContent();

    expect($csv)->toContain('Plan Name')->toContain('Plan Code')->toContain('Gold Plan')->toContain($gold->code)->not->toContain('PT Plan');
});
