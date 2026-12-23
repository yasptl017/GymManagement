<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\ClientTransformation;
use App\Models\Gym;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();
    TrainerProfile::factory()->for($this->trainer)->for($this->branch)->create();
});

/** @return array<string, mixed> */
function transformationForm(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'trainer_id' => test()->trainer->id,
        'client_name' => 'Jamie Client',
        'period' => 3,
        'unit' => 'Months',
        'title' => 'Weight Loss',
        'description' => 'Consistent progress with strength training.',
        ...$overrides,
    ];
}

function clientTransformation(array $overrides = []): ClientTransformation
{
    return ClientTransformation::factory()->create([
        'gym_id' => test()->gym->id,
        ...transformationForm(),
        ...$overrides,
    ]);
}

test('the gym trainer menu links to the styled transformations page and empty state', function () {
    $this->actingAs($this->gym->owner)->get(route('gym.transformations.index'))
        ->assertOk()
        ->assertSeeInOrder(['Trainers', 'Add Trainer', 'My Trainers', 'Client Transformations'])
        ->assertSee('Manage Client Transformations')
        ->assertSee('No client transformations found')
        ->assertSee('Upload Transformation')
        ->assertSee($this->trainer->name);
});

test('owners can upload a transformation and cannot override its gym or storage path', function () {
    Storage::fake('local');
    $image = UploadedFile::fake()->image('progress.jpg');

    $this->actingAs($this->gym->owner)->post(route('gym.transformations.store'), transformationForm([
        'image' => $image, 'gym_id' => 999999, 'image_path' => 'untrusted.jpg',
    ]))->assertRedirect(route('gym.transformations.index'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('client_transformations', [
        'gym_id' => $this->gym->id, ...transformationForm(),
    ]);
    $transformation = ClientTransformation::sole();
    Storage::disk('local')->assertExists($transformation->image_path);
    expect($transformation->image_path)->not->toBe('untrusted.jpg');

    $this->get(route('gym.transformations.image', $transformation))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
});

test('branch and trainer filters exclude other records and other gyms', function () {
    $visible = clientTransformation(['client_name' => 'Visible Client']);
    $secondTrainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();
    TrainerProfile::factory()->for($secondTrainer)->for($this->branch)->create();
    clientTransformation(['trainer_id' => $secondTrainer->id, 'client_name' => 'Different Trainer Client']);
    $otherBranch = Branch::factory()->for($this->gym)->create();
    clientTransformation(['branch_id' => $otherBranch->id, 'client_name' => 'Different Branch Client']);
    ClientTransformation::factory()->create(['client_name' => 'Different Gym Client']);

    $this->actingAs($this->gym->owner)->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->get(route('gym.transformations.index', ['trainer' => $this->trainer->id]))
        ->assertOk()->assertSee($visible->client_name)
        ->assertDontSee('Different Trainer Client')->assertDontSee('Different Branch Client')->assertDontSee('Different Gym Client');
});

test('owners can edit text while retaining the image', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('existing.jpg')->store('client-transformations', 'local');
    $transformation = clientTransformation(['image_path' => $path]);

    $this->actingAs($this->gym->owner)->get(route('gym.transformations.index', ['edit' => $transformation->id]))
        ->assertOk()->assertSee('Edit Transformation')->assertSee('data-open-on-load', false)->assertSee($transformation->client_name);

    $this->put(route('gym.transformations.update', $transformation), transformationForm(['title' => 'Improved Strength']))
        ->assertRedirect(route('gym.transformations.index'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('client_transformations', ['id' => $transformation->id, 'title' => 'Improved Strength', 'image_path' => $path]);
    Storage::disk('local')->assertExists($path);
});

test('replacing an image removes the old file', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('old.jpg')->store('client-transformations', 'local');
    $transformation = clientTransformation(['image_path' => $path]);

    $this->actingAs($this->gym->owner)->put(route('gym.transformations.update', $transformation), transformationForm([
        'image' => UploadedFile::fake()->image('new.png'), 'remove_image' => 1,
    ]))->assertRedirect(route('gym.transformations.index'))->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($path);
    Storage::disk('local')->assertExists($transformation->fresh()->image_path);
    expect($transformation->fresh()->image_path)->not->toBe($path);
});

test('removing an image retains the transformation', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('old.jpg')->store('client-transformations', 'local');
    $transformation = clientTransformation(['image_path' => $path]);

    $this->actingAs($this->gym->owner)->put(route('gym.transformations.update', $transformation), transformationForm(['remove_image' => 1]))
        ->assertRedirect(route('gym.transformations.index'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('client_transformations', ['id' => $transformation->id, 'image_path' => null]);
    Storage::disk('local')->assertMissing($path);
    $this->get(route('gym.transformations.image', $transformation))->assertNotFound();
});

test('bulk deletion removes selected records and files and retains unselected records', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('old.jpg')->store('client-transformations', 'local');
    $selected = clientTransformation(['image_path' => $path]);
    $alsoSelected = clientTransformation();
    $retained = clientTransformation();

    $this->actingAs($this->gym->owner)->delete(route('gym.transformations.destroy'), ['ids' => [$selected->id, $alsoSelected->id]])
        ->assertRedirect(route('gym.transformations.index'))->assertSessionHasNoErrors();

    $this->assertModelMissing($selected);
    $this->assertModelMissing($alsoSelected);
    $this->assertModelExists($retained);
    Storage::disk('local')->assertMissing($path);
});

test('other gyms cannot edit or read transformation images', function () {
    $foreign = ClientTransformation::factory()->create();

    $this->actingAs($this->gym->owner)->get(route('gym.transformations.index', ['edit' => $foreign->id]))->assertNotFound();
    $this->get(route('gym.transformations.image', $foreign))->assertNotFound();
    $this->put(route('gym.transformations.update', $foreign), transformationForm())->assertNotFound();

    expect($foreign->fresh()->client_name)->toBe($foreign->client_name);
});

test('a mixed bulk deletion cannot delete another gyms record or any selected record', function () {
    $owned = clientTransformation();
    $foreign = ClientTransformation::factory()->create();

    $this->actingAs($this->gym->owner)->delete(route('gym.transformations.destroy'), ['ids' => [$owned->id, $foreign->id]])
        ->assertSessionHasErrors('ids.1');

    $this->assertModelExists($owned);
    $this->assertModelExists($foreign);
});

test('the selected branch limits edits image access and deletion', function () {
    $otherBranch = Branch::factory()->for($this->gym)->create();
    $record = clientTransformation(['branch_id' => $otherBranch->id]);

    $this->actingAs($this->gym->owner)->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->get(route('gym.transformations.index', ['edit' => $record->id]))->assertNotFound();
    $this->get(route('gym.transformations.image', $record))->assertNotFound();
    $this->put(route('gym.transformations.update', $record), transformationForm())->assertNotFound();
    $this->delete(route('gym.transformations.destroy'), ['ids' => [$record->id]])->assertSessionHasErrors('ids.0');

    $this->assertModelExists($record);
});

test('a trainer must belong to the selected gym and branch', function (string $kind) {
    $foreign = ClientTransformation::factory()->create();
    $otherBranch = Branch::factory()->for($this->gym)->create();
    $trainerId = match ($kind) {
        'other gym' => $foreign->trainer_id,
        'owner' => $this->gym->owner->id,
        default => $this->trainer->id,
    };

    $this->actingAs($this->gym->owner)->post(route('gym.transformations.store'), transformationForm([
        'trainer_id' => $trainerId,
        'branch_id' => $kind === 'other branch' ? $otherBranch->id : $this->branch->id,
        'image' => UploadedFile::fake()->image('valid.jpg'),
    ]))->assertSessionHasErrors(['trainer_id' => 'Select a trainer from the selected branch.']);

    $this->assertDatabaseMissing('client_transformations', ['gym_id' => $this->gym->id]);
})->with(['other gym', 'owner', 'other branch']);

test('foreign branches cannot be assigned', function () {
    $foreign = ClientTransformation::factory()->create();

    $this->actingAs($this->gym->owner)->post(route('gym.transformations.store'), transformationForm([
        'branch_id' => $foreign->branch_id, 'image' => UploadedFile::fake()->image('valid.jpg'),
    ]))->assertSessionHasErrors('branch_id');

    $this->assertDatabaseMissing('client_transformations', ['gym_id' => $this->gym->id]);
});

test('invalid transformation fields do not persist and reopen the form with old input', function (string $field, mixed $value) {
    $url = route('gym.transformations.index');

    $this->actingAs($this->gym->owner)->from($url)->post(route('gym.transformations.store'), transformationForm([
        'image' => UploadedFile::fake()->image('valid.jpg'),
        $field => $value,
    ]))->assertRedirect($url)->assertSessionHasErrors($field);

    $this->assertDatabaseCount('client_transformations', 0);
    $this->withCookie(config('session.cookie'), session()->getId())
        ->get($url)->assertOk()->assertSee('data-open-on-load', false);
})->with([
    'missing image' => ['image', null],
    'nonpositive duration' => ['period', 0],
    'fractional duration' => ['period', 1.5],
    'unknown period unit' => ['unit', 'Decades'],
    'missing client' => ['client_name', ''],
    'missing title' => ['title', ''],
    'long description' => ['description', str_repeat('a', 501)],
]);

test('non-image and oversized uploads are rejected', function (string $kind) {
    Storage::fake('local');
    $image = $kind === 'oversized'
        ? UploadedFile::fake()->image('large.jpg')->size(5121)
        : UploadedFile::fake()->create('document.txt', 1, 'text/plain');

    $this->actingAs($this->gym->owner)->post(route('gym.transformations.store'), transformationForm(['image' => $image]))
        ->assertSessionHasErrors('image');

    $this->assertDatabaseCount('client_transformations', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with(['oversized', 'wrong type']);

test('free text is escaped in the listing and edit form', function () {
    $text = '<script>alert("test")</script>';
    $record = clientTransformation(['client_name' => $text, 'title' => $text, 'description' => $text]);

    $this->actingAs($this->gym->owner)->get(route('gym.transformations.index', ['edit' => $record->id]))
        ->assertOk()->assertSee($text)->assertDontSee($text, false);
});

test('guests must sign in to access transformations', function () {
    $this->get(route('gym.transformations.index'))->assertRedirect(route('login'));
    $this->post(route('gym.transformations.store'), [])->assertRedirect(route('login'));
});

test('non-owner roles cannot manage transformations', function (UserRole $role) {
    $user = User::factory()->role($role)->create();

    $this->actingAs($user)->get(route('gym.transformations.index'))->assertForbidden();
    $this->post(route('gym.transformations.store'), [])->assertForbidden();
})->with([UserRole::SuperAdmin, UserRole::Trainer, UserRole::Staff, UserRole::Member]);
