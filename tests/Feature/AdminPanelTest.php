<?php

use App\Models\Branch;
use App\Models\Gym;
use App\Models\User;
use App\Support\AdminPanel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->superAdmin()->create(['name' => 'Platform Owner']));
});

test('the admin dashboard renders with sidebar and top navigation', function () {
    Gym::factory()->create(['name' => 'Iron Pulse Fitness']);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Recent registrations')
        ->assertSee('Iron Pulse Fitness')
        ->assertSee('Gyms &amp; Branches', false)
        ->assertSee('data-global-search', false)
        ->assertSee('Platform Owner')
        ->assertSee(route('logout'));
});

test('the gyms page lists all registered gyms', function () {
    Gym::factory()->create(['name' => 'Iron Pulse Fitness']);
    Gym::factory()->create(['name' => 'Zen Yoga & Wellness']);

    $this->get(route('admin.gyms.index'))
        ->assertOk()
        ->assertSee('Iron Pulse Fitness')
        ->assertSee('Zen Yoga &amp; Wellness', false);
});

test('the gyms page can be filtered by status', function () {
    Gym::factory()->create(['name' => 'FlexZone Studio', 'status' => 'suspended']);
    Gym::factory()->create(['name' => 'Iron Pulse Fitness']);

    $this->get(route('admin.gyms.index', ['status' => 'suspended']))
        ->assertOk()
        ->assertSee('FlexZone Studio')
        ->assertDontSee('Iron Pulse Fitness');
});

test('the gyms page can be searched', function () {
    Branch::factory()->for(Gym::factory()->create(['name' => 'Peak Performance Club']))->create(['city' => 'Mumbai']);
    Branch::factory()->for(Gym::factory()->create(['name' => 'Muscle Factory']))->create(['city' => 'Pune']);

    $this->get(route('admin.gyms.index', ['search' => 'mumbai']))
        ->assertOk()
        ->assertSee('Peak Performance Club')
        ->assertDontSee('Muscle Factory');
});

test('every sidebar link of both panels opens a page', function (string $panel) {
    $urls = collect(AdminPanel::config($panel)['navigation'])
        ->flatMap(fn (array $item): array => [$item, ...($item['children'] ?? [])])
        ->flatMap(fn (array $item): array => [$item, ...($item['children'] ?? [])])
        ->pluck('url')
        ->filter();

    expect($urls)->not->toBeEmpty()
        ->and($urls->filter(fn (string $url): bool => str_starts_with($url, '#'))->all())->toBe([]);
})->with([AdminPanel::SuperAdmin, AdminPanel::Gym]);
