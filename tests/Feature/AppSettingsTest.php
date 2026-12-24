<?php

use App\Models\AppContent;
use App\Models\AppSetting;
use App\Models\Branch;
use App\Models\Gym;
use App\Models\StaffAccessControl;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);
beforeEach(function (): void {
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->otherBranch = Branch::factory()->for($this->gym)->create();
    $this->actingAs($this->gym->owner);
});
/** @param array<string, mixed> $overrides
 * @return array<string, mixed>
 */
function appActionPayload(array $overrides = []): array
{
    return array_replace(['branch_id' => test()->branch->id, 'name' => 'Track Workout', 'icon' => 'wk.png', 'color' => '#6366f1', 'is_active' => 1, 'link' => 'TRACK_WORKOUT', 'audience' => 'Both', 'ordering' => 2], $overrides);
}
test('app setting pages render the reference controls', function (string $page, string $heading): void {
    $this->get(route('gym.app-settings.settings.edit', $page))->assertOk()->assertSee($heading)->assertSee('App Settings');
})->with([['permissions', 'Operations'], ['social', 'Whatsapp Number'], ['measurements', 'Heart Rate']]);
test('all app content lists and creation forms render', function (string $kind): void {
    $this->get(route('gym.app-settings.content.index', $kind))->assertOk();
    $this->get(route('gym.app-settings.content.create', $kind))->assertOk()->assertSee('Save &amp; add another', false);
})->with(['gallery', 'actions', 'quick-actions', 'banners']);
test('permissions open on the reference defaults and save the terms message', function (): void {
    $this->get(route('gym.app-settings.settings.edit', 'permissions'))->assertOk()
        ->assertSee('name="allow_workout" value="1" checked', false)
        ->assertSee('name="is_online_training" value="0" checked', false)
        ->assertSee('Trainer Prefix Like - TT')
        ->assertSee('Show Customized Terms And Conditions (Visible in Customer App)');
    $this->put(route('gym.app-settings.settings.update', 'permissions'), ['branch_id' => $this->branch->id, 'terms_message' => 'Welcome to our gym app.', 'terms_url' => 'https://example.com/terms'])->assertSessionHasNoErrors()->assertRedirect();
    expect(AppSetting::where('branch_id', $this->branch->id)->sole()->settings['permissions'])->toMatchArray(['terms_message' => 'Welcome to our gym app.', 'terms_url' => 'https://example.com/terms']);
});
test('save and add another returns to a blank creation form', function (): void {
    $this->post(route('gym.app-settings.content.store', 'actions'), appActionPayload(['after_save' => 'add_another']))->assertRedirect(route('gym.app-settings.content.create', 'actions'));
    $this->post(route('gym.app-settings.content.store', 'actions'), appActionPayload(['after_save' => 'close']))->assertRedirect(route('gym.app-settings.content.index', 'actions'));
    expect(AppContent::count())->toBe(2);
});
test('permissions persist booleans and retain independent settings pages', function (): void {
    $this->put(route('gym.app-settings.settings.update', 'permissions'), ['branch_id' => $this->branch->id, 'can_sign_up' => 1, 'trainer_prefix_name' => 'Coach', 'prefered_food_type' => 'VEG', 'untrusted' => 'ignored'])
        ->assertSessionHasNoErrors()->assertRedirect();
    $record = AppSetting::where('branch_id', $this->branch->id)->sole();
    expect($record->settings['permissions'])->toMatchArray(['can_sign_up' => true, 'allow_workout' => false, 'trainer_prefix_name' => 'Coach', 'prefered_food_type' => 'VEG'])->not->toHaveKey('untrusted');
    $this->put(route('gym.app-settings.settings.update', 'social'), ['branch_id' => $this->branch->id, 'facebook_link' => 'https://example.com/gym', 'whatsapp_number' => '+919876543210'])->assertSessionHasNoErrors()->assertRedirect();
    expect($record->fresh()->settings)->toHaveKeys(['permissions', 'social']);
    $this->get(route('gym.app-settings.settings.edit', ['page' => 'permissions', 'branch_id' => $this->branch->id]))->assertOk()->assertSee('Coach');
});
test('measurement visibility and ordering persist and unknown keys are rejected', function (): void {
    $this->put(route('gym.app-settings.settings.update', 'measurements'), ['branch_id' => $this->branch->id, 'measurements' => ['height' => ['enabled' => 1, 'order' => 5], 'weight_kg' => ['enabled' => 0, 'order' => 2]]])->assertSessionHasNoErrors()->assertRedirect();
    $settings = AppSetting::where('branch_id', $this->branch->id)->sole()->settings['measurements'];
    expect($settings['height'])->toBe(['enabled' => true, 'order' => 5]);
    expect($settings['weight_kg'])->toBe(['enabled' => false, 'order' => 2]);
    $this->putJson(route('gym.app-settings.settings.update', 'measurements'), ['branch_id' => $this->branch->id, 'measurements' => ['unexpected' => ['enabled' => 1]]])->assertUnprocessable()->assertJsonValidationErrors('measurements');
});
test('permission images are preserved replaced and privately served', function (): void {
    Storage::fake('local');
    $url = route('gym.app-settings.settings.update', 'permissions');
    $this->put($url, ['branch_id' => $this->branch->id, 'ecommerce_banner_upload' => UploadedFile::fake()->image('banner.png')])->assertSessionHasNoErrors()->assertRedirect();
    $record = AppSetting::where('branch_id', $this->branch->id)->sole();
    $old = $record->settings['permissions']['ecommerce_banner_upload'];
    Storage::disk('local')->assertExists($old);
    $this->put($url, ['branch_id' => $this->branch->id, 'can_sign_up' => 1])->assertRedirect();
    expect($record->fresh()->settings['permissions']['ecommerce_banner_upload'])->toBe($old);
    $this->get(route('gym.app-settings.settings.image', ['page' => 'permissions', 'field' => 'ecommerce_banner_upload', 'branch_id' => $this->branch->id]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->put($url, ['branch_id' => $this->branch->id, 'ecommerce_banner_upload' => UploadedFile::fake()->image('replacement.png')])->assertRedirect();
    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($record->fresh()->settings['permissions']['ecommerce_banner_upload']);
});
test('actions and quick actions support create edit and deletion', function (string $kind): void {
    $this->post(route('gym.app-settings.content.store', $kind), appActionPayload(['kind' => 'banners', 'image_path' => '/etc/passwd']))->assertSessionHasNoErrors()->assertRedirect();
    $item = AppContent::sole();
    expect($item->kind)->toBe($kind);
    expect($item->image_path)->toBeNull();
    expect($item->data)->toMatchArray(['icon' => 'wk.png', 'link' => 'TRACK_WORKOUT', 'audience' => 'Both']);
    $this->get(route('gym.app-settings.content.edit', [$kind, $item]))->assertOk()->assertSee('Track Workout');
    $this->put(route('gym.app-settings.content.update', [$kind, $item]), appActionPayload(['name' => 'Changed', 'is_active' => 0]))->assertSessionHasNoErrors()->assertRedirect();
    expect($item->fresh()->name)->toBe('Changed');
    expect($item->fresh()->is_active)->toBeFalse();
    $this->delete(route('gym.app-settings.content.destroy', [$kind, $item]))->assertRedirect();
    $this->assertModelMissing($item);
})->with(['actions', 'quick-actions']);
test('gallery image types and login screen save with image lifecycle', function (): void {
    Storage::fake('local');
    $data = ['branch_id' => $this->branch->id, 'image_types' => ['gallery', 'offer'], 'login_type' => 'SLIDER_LOGIN'];
    $this->post(route('gym.app-settings.content.store', 'gallery'), [...$data, 'image' => UploadedFile::fake()->image('gallery.jpg')])->assertSessionHasNoErrors()->assertRedirect();
    $item = AppContent::sole();
    expect($item->data)->toMatchArray(['image_types' => ['gallery', 'offer'], 'login_type' => 'SLIDER_LOGIN']);
    $old = $item->image_path;
    $this->get(route('gym.app-settings.content.image', ['gallery', $item]))->assertOk();
    $this->put(route('gym.app-settings.content.update', ['gallery', $item]), $data)->assertSessionHasNoErrors()->assertRedirect();
    expect($item->fresh()->image_path)->toBe($old);
    $this->put(route('gym.app-settings.content.update', ['gallery', $item]), [...$data, 'image' => UploadedFile::fake()->image('new.png')])->assertSessionHasNoErrors()->assertRedirect();
    Storage::disk('local')->assertMissing($old);
    $image = $item->fresh()->image_path;
    Storage::disk('local')->assertExists($image);
    $this->delete(route('gym.app-settings.content.destroy', ['gallery', $item]))->assertRedirect();
    Storage::disk('local')->assertMissing($image);
});
test('banners save category audience and external link information', function (): void {
    Storage::fake('local');
    $this->post(route('gym.app-settings.content.store', 'banners'), ['branch_id' => $this->branch->id, 'name' => 'Sponsored Banner', 'image' => UploadedFile::fake()->image('banner.jpg'), 'categories' => ['Sponsored', 'Custom Screen 1'], 'audience' => 'Paid', 'is_external_link' => 1, 'website_url' => 'https://example.com', 'ordering' => 3])->assertSessionHasNoErrors()->assertRedirect();
    $item = AppContent::sole();
    expect($item->data)->toMatchArray(['categories' => ['Sponsored', 'Custom Screen 1'], 'audience' => 'Paid', 'is_external_link' => true]);
    Storage::disk('local')->assertExists($item->image_path);
    $this->get(route('gym.app-settings.content.index', ['kind' => 'banners', 'category' => 'Sponsored']))->assertOk()->assertSee('Sponsored Banner');
    $this->get(route('gym.app-settings.content.index', ['kind' => 'banners', 'category' => 'Top Sponsored']))->assertOk()->assertDontSee('Sponsored Banner');
});
test('services list the fitness center categories in their order and cannot be created by hand', function (): void {
    $this->branch->update(['profile' => ['categories' => ['Weight Training', 'Cardio', 'Zumba']]]);
    $this->otherBranch->update(['profile' => ['categories' => ['Yoga']]]);
    $this->get(route('gym.app-settings.content.index', ['kind' => 'services', 'branch_id' => $this->branch->id]))->assertOk()
        ->assertSeeInOrder(['Weight Training', 'Cardio', 'Zumba'])->assertSee('3 services found')->assertDontSee('Yoga');
    expect(AppContent::where('branch_id', $this->branch->id)->orderBy('ordering')->pluck('name')->all())->toBe(['Weight Training', 'Cardio', 'Zumba']);
    $this->get(route('gym.app-settings.content.index', ['kind' => 'services', 'branch_id' => $this->branch->id]))->assertOk();
    expect(AppContent::where('kind', 'services')->where('branch_id', $this->branch->id)->count())->toBe(3);
    $this->get(route('gym.app-settings.content.create', 'services'))->assertNotFound();
    $this->post(route('gym.app-settings.content.store', 'services'), ['branch_id' => $this->branch->id, 'name' => 'Boxing'])->assertNotFound();
    $this->get(route('gym.app-settings.content.index', ['kind' => 'services', 'branch_id' => AppSetting::factory()->create()->branch_id]))->assertNotFound();
});
test('services persist custom names destinations order and app visibility', function (): void {
    $this->branch->update(['profile' => ['categories' => ['Weight Training']]]);
    $this->get(route('gym.app-settings.content.index', ['kind' => 'services', 'branch_id' => $this->branch->id]))->assertOk();
    $item = AppContent::sole();
    $this->put(route('gym.app-settings.content.update', ['services', $item]), ['branch_id' => $this->otherBranch->id, 'name' => 'Renamed', 'custom_name' => 'Strength Zone', 'destination' => 'CLASS_LISTING', 'is_active' => 0, 'ordering' => 4])
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.app-settings.content.index', ['kind' => 'services', 'branch_id' => $this->branch->id]));
    $item->refresh();
    expect($item->only(['name', 'branch_id', 'is_active', 'ordering']))->toBe(['name' => 'Weight Training', 'branch_id' => $this->branch->id, 'is_active' => false, 'ordering' => 4]);
    expect($item->data)->toMatchArray(['custom_name' => 'Strength Zone', 'destination' => 'CLASS_LISTING']);
    $this->get(route('gym.app-settings.content.index', ['kind' => 'services', 'branch_id' => $this->branch->id, 'search' => 'Strength']))->assertOk()->assertSee('Weight Training');
    $this->post(route('gym.app-settings.content.bulk', 'services'), ['ids' => [$item->id], 'action' => 'activate'])->assertRedirect();
    expect($item->fresh()->is_active)->toBeTrue();
    $this->post(route('gym.app-settings.content.bulk', 'services'), ['ids' => [$item->id], 'action' => 'delete'])->assertSessionHasErrors('action');
    $this->assertModelExists($item);
});
test('removing a service takes the category off the fitness center but keeps its last category', function (): void {
    Storage::fake('local');
    $this->branch->update(['profile' => ['tagline' => 'Train hard', 'categories' => ['Weight Training', 'Cardio']]]);
    $this->get(route('gym.app-settings.content.index', ['kind' => 'services', 'branch_id' => $this->branch->id]))->assertOk();
    $cardio = AppContent::where('name', 'Cardio')->sole();
    $this->put(route('gym.app-settings.content.update', ['services', $cardio]), ['is_active' => 1, 'image' => UploadedFile::fake()->image('cardio.png')])->assertSessionHasNoErrors();
    $banner = $cardio->fresh()->image_path;
    $this->delete(route('gym.app-settings.content.destroy', ['services', $cardio]))->assertRedirect();
    $this->assertModelMissing($cardio);
    Storage::disk('local')->assertMissing($banner);
    expect($this->branch->fresh()->profile)->toBe(['tagline' => 'Train hard', 'categories' => ['Weight Training']]);
    $last = AppContent::where('name', 'Weight Training')->sole();
    $this->delete(route('gym.app-settings.content.destroy', ['services', $last]))->assertSessionHasErrors('service');
    $this->assertModelExists($last);
    expect($this->branch->fresh()->profile['categories'])->toBe(['Weight Training']);
});
test('content lists and bulk actions respect branch scope and selected kind atomically', function (): void {
    $item = AppContent::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Allowed Item']);
    $other = AppContent::factory()->create(['branch_id' => $this->otherBranch->id, 'name' => 'Other Branch Item']);
    $foreign = AppContent::factory()->create(['name' => 'Foreign Gym Item']);
    $this->withSession([BranchContext::SESSION_KEY => $this->branch->id])->get(route('gym.app-settings.content.index', 'actions'))->assertOk()->assertSee('Allowed Item')->assertDontSee('Other Branch Item')->assertDontSee('Foreign Gym Item');
    $this->post(route('gym.app-settings.content.bulk', 'actions'), ['ids' => [$item->id, $other->id], 'action' => 'delete'])->assertNotFound();
    $this->assertModelExists($item);
    $this->post(route('gym.app-settings.content.bulk', 'actions'), ['ids' => [$item->id], 'action' => 'deactivate'])->assertRedirect();
    expect($item->fresh()->is_active)->toBeFalse();
    $this->post(route('gym.app-settings.content.bulk', 'actions'), ['ids' => [$item->id], 'action' => 'activate'])->assertRedirect();
    expect($item->fresh()->is_active)->toBeTrue();
    $this->get(route('gym.app-settings.content.edit', ['gallery', $item]))->assertNotFound();
    $this->get(route('gym.app-settings.content.edit', ['actions', $foreign]))->assertNotFound();
    $this->delete(route('gym.app-settings.content.destroy', ['actions', $foreign]))->assertNotFound();
});
test('unsafe URLs unsupported uploads and unknown options are rejected', function (): void {
    $this->putJson(route('gym.app-settings.settings.update', 'social'), ['branch_id' => $this->branch->id, 'facebook_link' => 'javascript:alert(1)', 'whatsapp_number' => '<script>'])->assertUnprocessable()->assertJsonValidationErrors(['facebook_link', 'whatsapp_number']);
    $this->postJson(route('gym.app-settings.content.store', 'actions'), appActionPayload(['icon' => '../evil.svg', 'color' => 'red;position:absolute', 'link' => 'UNSUPPORTED', 'ordering' => -1]))->assertUnprocessable()->assertJsonValidationErrors(['icon', 'color', 'link', 'ordering']);
    $this->postJson(route('gym.app-settings.content.store', 'gallery'), ['branch_id' => $this->branch->id, 'image_types' => ['gallery'], 'image' => UploadedFile::fake()->create('evil.svg', 1, 'image/svg+xml')])->assertUnprocessable()->assertJsonValidationErrors('image');
    $this->postJson(route('gym.app-settings.content.store', 'actions'), appActionPayload(['link' => 'WEB', 'link_id' => 'javascript:alert(1)']))->assertUnprocessable()->assertJsonValidationErrors('link_id');
});
test('staff require app settings permission and cannot access unassigned branches', function (): void {
    $staff = gymStaff($this->gym, [$this->branch]);
    $this->actingAs($staff)->get(route('gym.app-settings.settings.edit', 'permissions'))->assertForbidden();
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['app_settings.enabled']]]);
    $this->get(route('gym.app-settings.settings.edit', 'permissions'))->assertOk();
    $this->get(route('gym.app-settings.settings.edit', ['page' => 'permissions', 'branch_id' => $this->otherBranch->id]))->assertNotFound();
    $this->putJson(route('gym.app-settings.settings.update', 'permissions'), ['branch_id' => $this->otherBranch->id, 'can_sign_up' => 1])->assertNotFound();
    expect(AppSetting::count())->toBe(0);
    $item = AppContent::factory()->create(['branch_id' => $this->otherBranch->id]);
    $this->get(route('gym.app-settings.content.image', ['actions', $item]))->assertNotFound();
});
test('foreign settings cannot be read or updated and invalid pages return not found', function (): void {
    $foreign = AppSetting::factory()->create();
    $this->get(route('gym.app-settings.settings.edit', ['page' => 'social', 'branch_id' => $foreign->branch_id]))->assertNotFound();
    $this->putJson(route('gym.app-settings.settings.update', 'social'), ['branch_id' => $foreign->branch_id, 'facebook_link' => 'https://example.com'])->assertUnprocessable()->assertJsonValidationErrors('branch_id');
    $this->get(route('gym.app-settings.settings.edit', 'unknown'))->assertNotFound();
    $this->get(route('gym.app-settings.content.index', 'unknown'))->assertNotFound();
});
test('user entered content is escaped and unauthenticated users must log in', function (): void {
    AppContent::factory()->create(['branch_id' => $this->branch->id, 'name' => '<script>alert(1)</script>']);
    $this->get(route('gym.app-settings.content.index', 'actions'))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    auth()->logout();
    $this->get(route('gym.app-settings.content.index', 'actions'))->assertRedirect(route('login'));
});
