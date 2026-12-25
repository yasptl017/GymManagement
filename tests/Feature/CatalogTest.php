<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\CatalogItem;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\StaffAccessControl;
use App\Models\User;
use App\Support\CatalogOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->client = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Wallet', 'customer_last_name' => 'Walker']);
    $this->other = Branch::factory()->create();
});

/**
 * An item of a catalogue list in the given branch.
 *
 * @param  array<string, mixed>  $data
 * @param  array<string, mixed>  $attributes
 */
function catalogItem(Branch $branch, string $kind, array $data = [], array $attributes = []): CatalogItem
{
    return CatalogItem::factory()->kind($kind, $data)->create(['branch_id' => $branch->id, ...$attributes]);
}

test('every catalogue list and form opens and is in the sidebar in the old order', function (string $kind) {
    $definition = CatalogOptions::KINDS[$kind];

    $this->actingAs($this->owner)->get(route('gym.catalog.index', $kind))->assertOk()->assertSee($definition['heading'], false);
    $this->get(route('gym.catalog.create', $kind))->assertOk()->assertSee($definition['singular'].' Basic Information');
    $this->get(route('gym.dashboard'))->assertSee(route('gym.catalog.index', $kind), false);
})->with(array_keys(CatalogOptions::KINDS));

test('the sidebar keeps the old order of the new groups', function () {
    $this->actingAs($this->owner)->get(route('gym.dashboard'))
        ->assertSeeInOrder(['App Settings', 'Workouts &amp; Diet', 'My Workout Plans', 'My Diet Plans', 'Verify Diet Food Listing', 'Verify Diet Recipe Listing', 'Recipe Listing', 'Exercise List', 'Community', 'Challenges', 'Create Challenge', 'Challenge List', 'Create Teams', 'Team List', 'Tutorial &amp; Help Videos', 'Appointments', 'More Options', 'Wallet Categories', 'Activity Plans', 'Wallet Register', 'E-commerce', 'Client Orders', 'Campaign'], false);
});

test('the owner adds a workout plan, makes it public, deactivates and deletes it', function () {
    $trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Coach Nirmal']);

    $this->actingAs($this->owner)->post(route('gym.catalog.store', 'workout-plans'), [
        'branch_id' => $this->branch->id, 'name' => 'Beginner B', 'trainer' => $trainer->id, 'days' => '6', 'goal' => 'Build Body strength', 'level' => 'Beginner', 'is_active' => '1',
    ])->assertSessionHasNoErrors()->assertRedirect(route('gym.catalog.index', 'workout-plans'));

    $plan = CatalogItem::query()->sole();
    expect($plan)->toMatchArray(['kind' => 'workout-plans', 'name' => 'Beginner B', 'user_id' => $trainer->id, 'created_by' => $this->owner->id, 'is_active' => true, 'is_public' => false])
        ->and($plan->data)->toMatchArray(['goal' => 'Build Body strength', 'days' => '6']);
    $this->get(route('gym.catalog.index', 'workout-plans'))->assertSeeInOrder(['Beginner B', 'Coach Nirmal', '6 Days a week', 'Build Body strength', 'Make Public', 'Active']);

    $this->post(route('gym.catalog.bulk', 'workout-plans'), ['ids' => [$plan->id], 'action' => 'public'])->assertRedirect();
    $this->post(route('gym.catalog.bulk', 'workout-plans'), ['ids' => [$plan->id], 'action' => 'deactivate'])->assertRedirect();
    expect($plan->fresh())->toMatchArray(['is_public' => true, 'is_active' => false]);

    $this->post(route('gym.catalog.bulk', 'workout-plans'), ['ids' => [$plan->id], 'action' => 'delete'])->assertRedirect();
    expect(CatalogItem::query()->count())->toBe(0);
});

test('a catalogue item is checked against its list', function (array $input, string $error) {
    $this->actingAs($this->owner)->post(route('gym.catalog.store', 'workout-plans'), [
        'branch_id' => $this->branch->id, 'name' => 'Plan', 'goal' => 'Muscle Gain', 'level' => 'Beginner', ...$input,
    ])->assertSessionHasErrors($error);
})->with([
    'unknown goal' => [['goal' => 'Fly'], 'goal'],
    'another gym\'s trainer' => [fn (): array => ['trainer' => User::factory()->role(UserRole::Trainer)->create()->id], 'trainer'],
    'another gym\'s branch' => [fn (): array => ['branch_id' => test()->other->id], 'branch_id'],
]);

test('a customer code must be a client of the chosen fitness center, and recipes are approved in bulk', function () {
    $outsider = Enquiry::factory()->for($this->other)->create();
    $recipe = ['branch_id' => $this->branch->id, 'name' => 'Oats Bowl', 'quantity' => 1, 'units' => 'bowl', 'calorie' => 320];

    $this->actingAs($this->owner)->post(route('gym.catalog.store', 'client-recipes'), [...$recipe, 'client' => $outsider->code])->assertSessionHasErrors('client');
    $this->post(route('gym.catalog.store', 'client-recipes'), [...$recipe, 'client' => strtolower($this->client->code)])->assertSessionHasNoErrors();

    $item = CatalogItem::query()->sole();
    expect($item->enquiry_id)->toBe($this->client->id)->and($item->is_active)->toBeFalse();
    $this->get(route('gym.catalog.index', ['kind' => 'client-recipes', 'tab' => 'verified']))->assertDontSee('Oats Bowl');

    $this->post(route('gym.catalog.bulk', 'client-recipes'), ['ids' => [$item->id], 'action' => 'activate'])->assertRedirect();
    $this->get(route('gym.catalog.index', ['kind' => 'client-recipes', 'tab' => 'verified']))->assertSee('Oats Bowl')->assertSee('Wallet Walker');
    $this->post(route('gym.catalog.bulk', 'client-recipes'), ['ids' => [$item->id], 'action' => 'public'])->assertSessionHasErrors('action');
});

test('challenges are split into active and expired, and a team needs a challenge of the gym', function () {
    $running = catalogItem($this->branch, 'challenges', attributes: ['name' => 'Plank Month', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']);
    catalogItem($this->branch, 'challenges', attributes: ['name' => 'Summer Shred', 'starts_on' => '2026-06-01', 'ends_on' => '2026-06-30']);
    $foreign = catalogItem($this->other, 'challenges', attributes: ['name' => 'Elsewhere']);

    $this->actingAs($this->owner)->get(route('gym.catalog.index', 'challenges'))->assertSee('Plank Month')->assertDontSee('Summer Shred');
    $this->get(route('gym.catalog.index', ['kind' => 'challenges', 'tab' => 'expired']))->assertSee('Summer Shred')->assertDontSee('Plank Month');

    $this->post(route('gym.catalog.store', 'challenge-teams'), ['branch_id' => $this->branch->id, 'name' => 'Team Core', 'challenge' => $foreign->id])->assertSessionHasErrors('challenge');
    $this->post(route('gym.catalog.store', 'challenge-teams'), ['branch_id' => $this->branch->id, 'name' => 'Team Core', 'challenge' => $running->id, 'is_active' => '1'])->assertSessionHasNoErrors();
    $this->get(route('gym.catalog.index', 'challenge-teams'))->assertSeeInOrder(['Team Core', 'Plank Month', $this->owner->name]);
});

test('a challenge cannot end before it starts', function () {
    $this->actingAs($this->owner)->post(route('gym.catalog.store', 'challenges'), [
        'branch_id' => $this->branch->id, 'name' => 'Backwards', 'starts_on' => '2026-12-20', 'ends_on' => '2026-12-10', 'terms' => '1. Show up', 'client_level' => '0',
    ])->assertSessionHasErrors('ends_on');
});

test('wallet categories and activities get codes, and an activity session is charged to the wallet by the hour', function () {
    $this->actingAs($this->owner)->post(route('gym.catalog.store', 'wallet-categories'), ['branch_id' => $this->branch->id, 'name' => 'Sports', 'is_active' => '1'])->assertSessionHasNoErrors();
    $category = CatalogItem::query()->ofKind('wallet-categories')->sole();
    expect($category->code)->toBe('WC-'.str_pad((string) $category->id, 5, '0', STR_PAD_LEFT));

    $this->post(route('gym.catalog.store', 'activity-plans'), ['branch_id' => $this->branch->id, 'name' => 'Badminton Court', 'price' => 200, 'duration_hours' => 1, 'category' => $category->id, 'is_active' => '1'])->assertSessionHasNoErrors();
    $activity = CatalogItem::query()->ofKind('activity-plans')->sole();

    $this->post(route('gym.catalog.store', 'activity-sessions'), ['branch_id' => $this->branch->id, 'client' => $this->client->code, 'activity' => $activity->id, 'started_at' => '2026-12-24T07:00', 'ended_at' => '2026-12-24T08:30'])->assertSessionHasNoErrors();
    $session = CatalogItem::query()->ofKind('activity-sessions')->sole();
    $debit = CatalogItem::query()->ofKind('wallet-transactions')->sole();
    expect((float) $session->amount)->toBe(300.0)
        ->and($debit)->toMatchArray(['status' => 'Debit', 'enquiry_id' => $this->client->id, 'amount' => '300.00'])
        ->and($session->data['transaction_id'])->toBe($debit->id);
    $this->get(route('gym.catalog.index', 'activity-sessions'))->assertSeeInOrder(['Wallet Walker', 'Badminton Court', '1 hr', '1.5 hr', '300.00']);

    $this->put(route('gym.catalog.update', ['activity-sessions', $session]), ['branch_id' => $this->branch->id, 'client' => $this->client->code, 'activity' => $activity->id, 'started_at' => '2026-12-24T07:00', 'ended_at' => '2026-12-24T09:00'])->assertSessionHasNoErrors();
    expect(CatalogItem::query()->ofKind('wallet-transactions')->sole()->amount)->toBe('400.00');

    $this->delete(route('gym.catalog.destroy', ['activity-sessions', $session]))->assertRedirect();
    expect(CatalogItem::query()->ofKind('wallet-transactions')->count())->toBe(0);
});

test('a one-time activity costs its price whatever the time used', function () {
    $activity = catalogItem($this->branch, 'activity-plans', ['is_one_time' => true], ['name' => 'Steam Bath', 'amount' => 150]);

    $this->actingAs($this->owner)->post(route('gym.catalog.store', 'activity-sessions'), ['branch_id' => $this->branch->id, 'client' => $this->client->code, 'activity' => $activity->id, 'started_at' => '2026-12-24T07:00', 'ended_at' => '2026-12-24T10:00'])->assertSessionHasNoErrors();

    expect(CatalogItem::query()->ofKind('activity-sessions')->sole()->amount)->toBe('150.00');
});

test('the wallet register filters by period and exports a CSV', function () {
    catalogItem($this->branch, 'wallet-transactions', attributes: ['name' => 'Top up', 'enquiry_id' => $this->client->id, 'status' => 'Credit', 'amount' => 1000, 'starts_on' => '2026-12-24']);
    catalogItem($this->branch, 'wallet-transactions', attributes: ['name' => 'Old top up', 'status' => 'Credit', 'amount' => 555, 'starts_on' => '2026-10-01']);

    $this->actingAs($this->owner)->get(route('gym.catalog.index', ['kind' => 'wallet-transactions', 'period' => 'Today']))->assertSee('1,000.00')->assertDontSee('555.00');

    $response = $this->get(route('gym.catalog.index', ['kind' => 'wallet-transactions', 'export' => 'csv']))->assertOk();
    expect($response->streamedContent())->toContain('"Customer Name","Client Rep","Transaction Date","Transaction Amount","Transaction Type"')->toContain('Wallet Walker')->toContain('555.00');
});

test('client orders show totals and balances, filter by payment status and refuse overpayment', function () {
    $store = catalogItem($this->branch, 'stores', attributes: ['name' => 'Protein Shop']);
    catalogItem($this->branch, 'store-orders', ['items_count' => 2, 'received_amount' => 600, 'payment_status' => 'Pending', 'payment_type' => 'Cash'], ['enquiry_id' => $this->client->id, 'parent_id' => $store->id, 'amount' => 1000, 'status' => 'Pending', 'starts_on' => '2026-12-20']);
    catalogItem($this->branch, 'store-orders', ['items_count' => 1, 'received_amount' => 250, 'payment_status' => 'Paid', 'payment_type' => 'UPI'], ['parent_id' => $store->id, 'amount' => 250, 'status' => 'Collected', 'starts_on' => '2026-12-21']);

    $this->actingAs($this->owner)->get(route('gym.catalog.index', 'store-orders'))
        ->assertViewHas('summary', ['total' => 1250.0, 'received' => 850.0, 'pending' => 400.0, 'orders' => 2, 'items' => 3])
        ->assertSee('400.00');
    $this->get(route('gym.catalog.index', ['kind' => 'store-orders', 'payment_status' => 'Paid']))->assertViewHas('summary', fn (array $summary): bool => $summary['orders'] === 1 && $summary['total'] === 250.0);

    $this->post(route('gym.catalog.store', 'store-orders'), [
        'branch_id' => $this->branch->id, 'client' => $this->client->code, 'store' => $store->id, 'ordered_on' => '2026-12-24', 'items' => 'Whey 1kg', 'items_count' => 1,
        'total_price' => 100, 'received_amount' => 150, 'payment_type' => 'Cash', 'order_type' => 'Pickup', 'order_status' => 'Pending', 'payment_status' => 'Pending',
    ])->assertSessionHasErrors('received_amount');
});

test('community posts move between pending, active and declined', function () {
    $post = catalogItem($this->branch, 'community-posts', ['body' => 'My first 5k!'], ['name' => 'Ran 5k', 'status' => 'pending', 'enquiry_id' => $this->client->id]);

    $this->actingAs($this->owner)->get(route('gym.catalog.index', 'community-posts'))->assertSee('Ran 5k')->assertSee('Wallet Walker');
    $this->post(route('gym.catalog.bulk', 'community-posts'), ['ids' => [$post->id], 'action' => 'accept'])->assertRedirect();
    $this->get(route('gym.catalog.index', 'community-posts'))->assertDontSee('Ran 5k');
    $this->get(route('gym.catalog.index', ['kind' => 'community-posts', 'tab' => 'active']))->assertSee('Ran 5k');
    $this->post(route('gym.catalog.bulk', 'community-posts'), ['ids' => [$post->id], 'action' => 'decline'])->assertRedirect();
    expect($post->fresh()->status)->toBe('declined');
});

test('recipes are imported from a CSV and a bad row imports nothing', function () {
    $csv = "name,quantity,units,proteins,calorie,is_veg\nPaneer Bhurji,1,bowl,18,280,yes\nEgg Curry,1,bowl,14,240,no\n";

    $this->actingAs($this->owner)->post(route('gym.catalog.import', 'recipes'), ['branch_id' => $this->branch->id, 'file' => UploadedFile::fake()->createWithContent('recipes.csv', $csv)])
        ->assertSessionHasNoErrors()->assertSessionHas('status', '2 recipes imported.');
    $paneer = CatalogItem::query()->ofKind('recipes')->where('name', 'Paneer Bhurji')->sole();
    expect($paneer->data)->toMatchArray(['units' => 'bowl', 'proteins' => '18', 'is_veg' => true]);

    $this->post(route('gym.catalog.import', 'recipes'), ['branch_id' => $this->branch->id, 'file' => UploadedFile::fake()->createWithContent('bad.csv', "name,quantity,units,calorie\nToast,1,loaf,90\n")])
        ->assertSessionHasErrors(['file' => 'Line 2: The selected units is invalid.']);
    expect(CatalogItem::query()->ofKind('recipes')->count())->toBe(2);
    $this->post(route('gym.catalog.import', 'workout-plans'), ['branch_id' => $this->branch->id, 'file' => UploadedFile::fake()->createWithContent('plans.csv', $csv)])->assertNotFound();
});

test('a diet plan prints its meals', function () {
    $plan = catalogItem($this->branch, 'diet-plans', ['goal' => 'Weight Loss', 'level' => 'General', 'schedule' => "Breakfast: Oats 50 gm\nLunch: Dal, 2 roti"], ['name' => 'Weight loss']);

    $this->actingAs($this->owner)->get(route('gym.catalog.print', ['diet-plans', $plan]))->assertOk()->assertSeeInOrder(['Weight loss', 'Breakfast: Oats 50 gm', 'Lunch: Dal, 2 roti']);
    $workout = catalogItem($this->branch, 'workout-plans');
    $this->get(route('gym.catalog.print', ['workout-plans', $workout]))->assertNotFound();
});

test('images are stored privately, replaced and only served to the gym', function () {
    Storage::fake('local');
    $data = ['branch_id' => $this->branch->id, 'name' => 'Plank Month', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'terms' => '1. Daily', 'client_level' => '0'];

    $this->actingAs($this->owner)->post(route('gym.catalog.store', 'challenges'), [...$data, 'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
    $this->post(route('gym.catalog.store', 'challenges'), [...$data, 'image' => UploadedFile::fake()->image('plank.png')])->assertSessionHasNoErrors();
    $challenge = CatalogItem::query()->sole();
    $first = $challenge->image_path;
    Storage::disk('local')->assertExists($first);
    $this->get(route('gym.catalog.image', ['challenges', $challenge]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->put(route('gym.catalog.update', ['challenges', $challenge]), [...$data, 'image' => UploadedFile::fake()->image('new.png')])->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($first);

    $foreign = catalogItem($this->other, 'challenges', attributes: ['image_path' => $challenge->fresh()->image_path]);
    $this->get(route('gym.catalog.image', ['challenges', $foreign]))->assertNotFound();
});

test('another gym\'s items cannot be opened, changed or deleted', function () {
    $foreign = catalogItem($this->other, 'workout-plans');
    $own = catalogItem($this->branch, 'workout-plans');

    $this->actingAs($this->owner)->get(route('gym.catalog.edit', ['workout-plans', $foreign]))->assertNotFound();
    $this->put(route('gym.catalog.update', ['workout-plans', $foreign]), ['branch_id' => $this->branch->id, 'name' => 'Taken', 'goal' => 'Muscle Gain', 'level' => 'Beginner'])->assertNotFound();
    $this->delete(route('gym.catalog.destroy', ['workout-plans', $foreign]))->assertNotFound();
    $this->post(route('gym.catalog.bulk', 'workout-plans'), ['ids' => [$own->id, $foreign->id], 'action' => 'delete'])->assertNotFound();
    $this->get(route('gym.catalog.edit', ['diet-plans', $own]))->assertNotFound();
    $this->get(route('gym.catalog.index', 'unknown'))->assertNotFound();
    expect(CatalogItem::query()->count())->toBe(2);
});

test('staff open only the catalogue lists their role was given', function () {
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['menu_access' => ['receptionist' => ['My Workout Plans']]]);

    $this->actingAs($staff)->get(route('gym.catalog.index', 'workout-plans'))->assertOk();
    $this->get(route('gym.catalog.index', 'store-orders'))->assertForbidden();
    $this->get(route('gym.dashboard'))->assertSee(route('gym.catalog.index', 'workout-plans'), false)->assertDontSee(route('gym.catalog.index', 'store-orders'), false);
});

test('the super admin keeps the general exercise list that gyms see', function () {
    $admin = User::factory()->role(UserRole::SuperAdmin)->create();

    $this->actingAs($admin)->post(route('admin.exercises.store'), ['name' => 'Flat Dumbbell Press', 'exercise_type' => 'Weight Training', 'body_part' => 'Chest', 'is_active' => '1'])->assertSessionHasNoErrors();
    $this->post(route('admin.exercises.store'), ['name' => 'Hidden Move', 'exercise_type' => 'Cardio', 'body_part' => 'Cardio'])->assertSessionHasNoErrors();
    $this->post(route('admin.exercises.store'), ['name' => 'Bad', 'exercise_type' => 'Weight Training', 'body_part' => 'Tail'])->assertSessionHasErrors('body_part');
    $press = CatalogItem::query()->where('name', 'Flat Dumbbell Press')->sole();
    expect($press->branch_id)->toBeNull();
    $this->put(route('admin.exercises.update', $press), ['name' => 'Flat Dumbbell Press', 'exercise_type' => 'Weight Training', 'body_part' => 'Chest', 'is_active' => '1', 'video_url' => 'https://youtu.be/abc'])->assertSessionHasNoErrors();

    catalogItem($this->branch, 'exercises', ['exercise_type' => 'Core', 'body_part' => 'Core'], ['name' => 'Gym Basic']);
    $this->actingAs($this->owner)->get(route('gym.catalog.index', 'exercises'))->assertSee('Gym Basic')->assertSee('General Exercise List')->assertSee('Flat Dumbbell Press')->assertDontSee('Hidden Move');
    $this->get(route('gym.catalog.index', ['kind' => 'exercises', 'body_part' => 'Core']))->assertSee('Gym Basic')->assertDontSee('Flat Dumbbell Press');
    $this->get(route('admin.exercises.index'))->assertForbidden();
    $this->get(route('gym.catalog.edit', ['exercises', $press]))->assertNotFound();

    $gymExercise = CatalogItem::query()->where('name', 'Gym Basic')->sole();
    $this->actingAs($admin)->delete(route('admin.exercises.destroy', $gymExercise))->assertNotFound();
    $this->delete(route('admin.exercises.destroy', $press))->assertRedirect();
    expect(CatalogItem::query()->whereNull('branch_id')->count())->toBe(1);
});
