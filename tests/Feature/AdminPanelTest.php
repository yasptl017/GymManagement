<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->superAdmin()->create(['name' => 'Platform Owner']));
});

test('the admin dashboard renders with sidebar and top navigation', function () {
    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Recent registrations')
        ->assertSee('Gyms &amp; Centers', false)
        ->assertSee('data-global-search', false)
        ->assertSee('Platform Owner')
        ->assertSee(route('logout'));
});

test('the gyms page lists all registered gyms', function () {
    $this->get(route('admin.gyms.index'))
        ->assertOk()
        ->assertSee('Iron Pulse Fitness')
        ->assertSee('Zen Yoga &amp; Wellness', false);
});

test('the gyms page can be filtered by status', function () {
    $this->get(route('admin.gyms.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee('FlexZone Studio')
        ->assertDontSee('Iron Pulse Fitness');
});

test('the gyms page can be searched', function () {
    $this->get(route('admin.gyms.index', ['search' => 'mumbai']))
        ->assertOk()
        ->assertSee('Peak Performance Club')
        ->assertDontSee('Muscle Factory');
});
