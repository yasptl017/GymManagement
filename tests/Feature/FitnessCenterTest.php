<?php

use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\BiometricDevice;
use App\Models\Branch;
use App\Models\CenterAnnouncement;
use App\Models\CenterFeedback;
use App\Models\Enquiry;
use App\Models\Equipment;
use App\Models\FitnessCenterSetting;
use App\Models\Gym;
use App\Models\Subscription;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

uses(RefreshDatabase::class);

$generalSettings = ['freeze_max_days' => 30, 'membership_upgrade_days' => 60, 'checkin_search' => 'mobile', 'device_server' => 'epush', 'dashboard_design' => 'A'];

test('remaining configuration sections persist values and unchecked switches', function (string $page, array $data, string $key, mixed $expected) {
    $this->actingAs($this->owner)->put(route('gym.fitness-center.settings.update', $page), ['branch_id' => $this->branch->id, ...$data])
        ->assertSessionHasNoErrors()->assertRedirect();
    $record = FitnessCenterSetting::where('branch_id', $this->branch->id)->sole();
    expect($record->settings[$page][$key])->toBe($expected);
    $this->get(route('gym.fitness-center.settings.edit', $page))->assertOk();
})->with([
    'general settings' => ['settings', [...$generalSettings, 'allow_workout_plan' => 1], 'allow_workout_plan', true],
    'biometric settings' => ['settings', [...$generalSettings, 'device_server' => 'etime', 'serial_number' => 'DEVICE-42'], 'serial_number', 'DEVICE-42'],
    'role and notification lists' => ['settings', [...$generalSettings, 'pt_cancel_roles' => ['owner', 'admin']], 'pt_cancel_roles', ['owner', 'admin']],
    'unticked lists' => ['settings', $generalSettings, 'coach_notifications', []],
    'extended biometric settings' => ['extended-biometric-manager', ['attendance_mode' => 'direction', 'checkout_minutes' => 90, 'block_balance' => 1], 'block_balance', true],
    'DLT settings' => ['dlt-otp-manager', ['operator' => 'airtel', 'sender_id' => 'GYMOTP', 'otp_message' => 'Your OTP is {otp}', 'otp_length' => 6, 'otp_expiry_minutes' => 10, 'customer_app_hash' => 'AbC123def45'], 'customer_app_hash', 'AbC123def45'],
]);

test('DLT secrets are encrypted and omitted from rendered forms and validation sessions', function () {
    $data = ['branch_id' => $this->branch->id, 'operator' => 'airtel', 'sender_id' => 'GYMOTP', 'otp_message' => 'Your OTP is {otp}', 'otp_length' => 6, 'otp_expiry_minutes' => 10, 'vendor_auth_api_key' => ' private-vendor-key '];
    $this->actingAs($this->owner)->put(route('gym.fitness-center.settings.update', 'dlt-otp-manager'), $data)->assertSessionHasNoErrors();
    $record = FitnessCenterSetting::sole();
    expect($record->vendor_auth_api_key)->toBe(' private-vendor-key ');
    expect($record->getRawOriginal('vendor_auth_api_key'))->not->toContain('private-vendor-key');
    $this->get(route('gym.fitness-center.settings.edit', 'dlt-otp-manager'))->assertDontSee('private-vendor-key');
    $this->put(route('gym.fitness-center.settings.update', 'dlt-otp-manager'), [...$data, 'otp_length' => 100, 'customer_app_hash' => 'short'])
        ->assertSessionHasErrors(['otp_length', 'customer_app_hash'])->assertSessionMissing('_old_input.vendor_auth_api_key');
});

test('clearing a saved switch does not affect another centers settings', function () {
    $otherBranch = Branch::factory()->for($this->gym)->create();
    FitnessCenterSetting::factory()->for($otherBranch)->create(['settings' => ['settings' => ['allow_workout_plan' => true]]]);
    FitnessCenterSetting::factory()->for($this->branch)->create(['settings' => ['settings' => ['allow_workout_plan' => true]]]);
    $this->actingAs($this->owner)->put(route('gym.fitness-center.settings.update', 'settings'), [
        'branch_id' => $this->branch->id, 'freeze_max_days' => 0, 'membership_upgrade_days' => 0, 'checkin_search' => 'mobile', 'device_server' => 'epush', 'dashboard_design' => 'A',
    ])->assertSessionHasNoErrors();
    expect(FitnessCenterSetting::where('branch_id', $this->branch->id)->sole()->settings['settings']['allow_workout_plan'])->toBeFalse();
    expect(FitnessCenterSetting::where('branch_id', $otherBranch->id)->sole()->settings['settings']['allow_workout_plan'])->toBeTrue();
});

test('end date only filters work and equipment needs a serial number and purchase date', function () {
    Equipment::factory()->for($this->branch)->create(['name' => 'Older Machine', 'purchased_on' => '2026-01-01']);
    Equipment::factory()->for($this->branch)->create(['name' => 'Newer Machine', 'purchased_on' => '2026-12-01']);
    $this->actingAs($this->owner)->get(route('gym.fitness-center.equipment.index', ['to' => '2026-02-01']))
        ->assertOk()->assertSee('Older Machine')->assertDontSee('Newer Machine');
    $this->post(route('gym.fitness-center.equipment.store'), [
        'branch_id' => $this->branch->id, 'name' => 'Unknown Purchase Date', 'status' => 'working', 'warranty_expires_on' => '2027-01-01',
    ])->assertSessionHasErrors(['serial_number', 'purchased_on']);
    expect(Equipment::where('name', 'Unknown Purchase Date')->exists())->toBeFalse();
    $this->get(route('gym.fitness-center.feedback.index', ['to' => '2026-02-01']))->assertOk();
});

test('email transport failures show a useful error without exposing credentials', function () {
    FitnessCenterSetting::factory()->for($this->branch)->create([
        'settings' => ['email-manager' => ['hostname' => 'smtp.example.test', 'port' => 587, 'security' => 'tls', 'username' => 'sender@example.test']],
        'smtp_password' => 'server-secret',
    ]);
    Mail::shouldReceive('build')->once()->andThrow(new TransportException('server-secret'));
    $this->actingAs($this->owner)->post(route('gym.fitness-center.email.test'), [
        'branch_id' => $this->branch->id, 'test_email' => 'recipient@example.test',
    ])->assertSessionHasErrors(['test_email' => 'The email server could not send the test. Check the saved connection settings and try again.']);
});

test('email tests cannot use another gyms SMTP settings', function () {
    Mail::fake();
    $foreign = Branch::factory()->create();
    $this->actingAs($this->owner)->post(route('gym.fitness-center.email.test'), [
        'branch_id' => $foreign->id, 'test_email' => 'recipient@example.test',
    ])->assertNotFound();
    Mail::assertNothingSent();
});

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
});

test('fitness center pages render and are linked in the sidebar', function (string $path, string $title) {
    $this->actingAs($this->owner)->get('/gym/fitness-center/'.$path)
        ->assertOk()->assertSee($title)->assertSee('My Fitness Centers');
})->with([
    ['centers', 'My Fitness Centers'],
    ['centers/create', 'Add Fitness Center'],
    ['settings/settings', 'Fitness Center Settings'],
    ['settings/invoice-settings', 'Fitness Center Invoice Settings'],
    ['settings/extended-biometric-manager', 'Extended Biometric Manager'],
    ['settings/dlt-otp-manager', 'Fitness Center DLT OTP Manager'],
    ['settings/email-manager', 'Fitness Center Email Manager'],
    ['settings/currency', 'Currency Setting'],
    ['announcements/holidays', 'Fitness Center Holiday'],
    ['announcements/notices', 'Notices'],
    ['announcements/rules', 'Rules'],
    ['equipment', 'Equipment List'],
    ['devices', 'Biometric Devices'],
    ['feedback', 'Feedback'],
]);

test('guests cannot open the fitness center panel', function () {
    $this->get(route('gym.fitness-center.centers.index'))->assertRedirect(route('login'));
    $this->post(route('gym.fitness-center.equipment.store'), [])->assertRedirect(route('login'));
});

test('non owners cannot read or change fitness center records', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
    $this->actingAs($user)->get(route('gym.fitness-center.centers.index'))->assertForbidden();
    $this->post(route('gym.fitness-center.feedback.store'), [])->assertForbidden();
})->with([UserRole::Member, UserRole::Trainer, UserRole::Staff, UserRole::SuperAdmin]);

test('owners add a center from the basic information step and continue through the wizard', function () {
    $basic = ['name' => 'East Studio', 'tagline' => 'Train smart', 'categories' => ['Yoga', 'Tabata'], 'facilities' => ['Locker', 'Wifi'],
        'capacity' => 80, 'email' => 'east@example.test', 'phone' => '9876543210', 'action' => 'next'];
    $response = $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), $basic)->assertSessionHasNoErrors();
    $center = $this->gym->branches()->where('name', 'East Studio')->sole();
    $response->assertRedirect(route('gym.fitness-center.centers.edit', ['center' => $center, 'step' => 2]));
    expect($center)->phone->toBe('9876543210')->is_active->toBeTrue();
    expect($center->profile)->categories->toBe(['Yoga', 'Tabata'])->capacity->toBe(80);

    $this->put(route('gym.fitness-center.centers.update', $center), [
        'step' => 2, 'action' => 'next', 'address_line1' => 'B-11, Sun Plaza', 'address_line2' => 'Ring Road', 'locality' => 'Tilak nagar',
        'city' => 'Patan', 'state' => 'Gujarat', 'country' => 'India', 'pincode' => '384265',
    ])->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.edit', ['center' => $center, 'step' => 3]));
    expect($center->fresh())->city->toBe('Patan')->address->toBe('B-11, Sun Plaza, Ring Road, Tilak nagar');

    $this->put(route('gym.fitness-center.centers.update', $center), [
        'step' => 3, 'action' => 'save', 'working_days' => ['Tuesday', 'Monday'],
        'sessions' => [1 => ['from' => '06:00', 'to' => '11:00', 'gender' => 'unisex'], 2 => ['from' => '17:00', 'to' => '22:00', 'gender' => 'women'], 3 => ['from' => '', 'to' => '']],
    ])->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.edit', ['center' => $center, 'step' => 3]));

    $this->put(route('gym.fitness-center.centers.update', $center), [
        'step' => 4, 'action' => 'next', 'company_name' => 'East Fitness LLP', 'billing_address_one' => 'B-11', 'billing_address_two' => 'Ring Road',
        'billing_city' => 'Patan', 'billing_state' => 'Gujarat', 'billing_pincode' => '384265', 'billing_country' => 'India',
        'gst_registered' => 0, 'gst_number' => 'IGNORED', 'owner_name' => 'Asha', 'owner_email' => 'asha@example.test',
        'manager_name' => 'Ravi', 'support_email' => 'help@example.test', 'gym_id' => Gym::factory()->create()->id,
    ])->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.show', $center));

    $profile = $center->fresh()->profile;
    expect($profile)->working_days->toBe(['Monday', 'Tuesday'])->tagline->toBe('Train smart')->gst_number->toBeNull();
    expect($profile['sessions'])->toBe([1 => ['from' => '06:00', 'to' => '11:00', 'gender' => 'unisex'], 2 => ['from' => '17:00', 'to' => '22:00', 'gender' => 'women']]);
    expect($center->fresh()->gym_id)->toBe($this->gym->id);
    $this->get(route('gym.fitness-center.centers.show', $center))->assertOk()
        ->assertSee('East Studio')->assertSee('Train smart')->assertSee('Tabata')->assertSee('06:00 AM - 11:00 AM')->assertSee('Ravi');
    $this->get(route('gym.fitness-center.centers.index'))->assertSee('Train smart')->assertSee('Yoga, Tabata');
    foreach ([1, 2, 3, 4] as $step) {
        $this->get(route('gym.fitness-center.centers.edit', ['center' => $center, 'step' => $step]))->assertOk();
    }
});

test('each wizard step validates its required information', function (int $step, array $errors) {
    $this->actingAs($this->owner)->put(route('gym.fitness-center.centers.update', $this->branch), ['step' => $step])
        ->assertSessionHasErrors($errors);
})->with([
    'basic information' => [1, ['name', 'categories', 'facilities', 'capacity', 'email', 'phone']],
    'address' => [2, ['address_line1', 'address_line2', 'locality', 'city', 'state', 'country', 'pincode']],
    'timings' => [3, ['working_days', 'sessions.1.from', 'sessions.1.to', 'sessions.1.gender']],
    'billing' => [4, ['company_name', 'billing_address_one', 'billing_city', 'gst_registered', 'owner_name', 'owner_email', 'support_email']],
]);

test('wizard rejects unknown categories, half filled sessions and a missing GST number', function () {
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), ['categories' => ['Hacking'], 'facilities' => ['Moat']])
        ->assertSessionHasErrors(['categories.0', 'facilities.0']);
    $this->put(route('gym.fitness-center.centers.update', $this->branch), [
        'step' => 3, 'working_days' => ['Funday'], 'sessions' => [1 => ['from' => '06:00', 'to' => '06:00', 'gender' => 'unisex'], 2 => ['from' => '17:00']],
    ])->assertSessionHasErrors(['working_days.0', 'sessions.1.to', 'sessions.2.to']);
    $this->put(route('gym.fitness-center.centers.update', $this->branch), ['step' => 4, 'gst_registered' => 1])->assertSessionHasErrors('gst_number');
    expect($this->gym->branches()->count())->toBe(1);
});

test('centers can be activated and deactivated in bulk only within the gym', function () {
    $second = Branch::factory()->for($this->gym)->create();
    $foreign = Branch::factory()->create();
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.bulk'), ['action' => 'deactivate', 'ids' => [$this->branch->id, $second->id]])
        ->assertSessionHasNoErrors()->assertSessionHas('status', '2 fitness centers deactivated.');
    expect($this->branch->fresh()->is_active)->toBeFalse();
    $this->post(route('gym.fitness-center.centers.bulk'), ['action' => 'activate', 'ids' => [$foreign->id]])->assertSessionHasErrors('ids.0');
    $this->post(route('gym.fitness-center.centers.bulk'), ['action' => 'activate', 'ids' => [$second->id]])->assertSessionHasNoErrors();
    expect($second->fresh()->is_active)->toBeTrue();
});

test('another gym cannot read edit or update a center', function () {
    $other = Branch::factory()->create();
    $this->actingAs($this->owner)->get(route('gym.fitness-center.centers.show', $other))->assertNotFound();
    $this->get(route('gym.fitness-center.centers.edit', $other))->assertNotFound();
    $this->put(route('gym.fitness-center.centers.update', $other), ['step' => 1, 'name' => 'Attack'])->assertNotFound();
    $this->get(route('gym.fitness-center.centers.index'))->assertDontSee($other->name);
});

test('the biometric manager link opens the biometric section of the settings page', function () {
    $this->actingAs($this->owner)->get(route('gym.fitness-center.settings.edit', ['page' => 'biometric-manager', 'branch_id' => $this->branch->id]))
        ->assertRedirect(route('gym.fitness-center.settings.edit', ['page' => 'settings', 'branch_id' => $this->branch->id]).'#biometric');
    $this->get(route('gym.fitness-center.settings.edit', 'settings'))->assertOk()->assertSee('id="biometric"', false)->assertSee('Dashboard Homepage Design');
});

test('settings reject unknown list options and save and close returns to the centers', function () {
    $this->actingAs($this->owner)->put(route('gym.fitness-center.settings.update', 'settings'), [
        'branch_id' => $this->branch->id, 'freeze_max_days' => 0, 'membership_upgrade_days' => 0, 'checkin_search' => 'mobile',
        'device_server' => 'epush', 'dashboard_design' => 'Z', 'pt_cancel_roles' => ['superuser'],
    ])->assertSessionHasErrors(['dashboard_design', 'pt_cancel_roles.0']);
    $invoice = ['branch_id' => $this->branch->id, 'action' => 'close'];
    foreach (['invoice', 'receipt'] as $prefix) {
        $invoice += [$prefix.'_type' => 'automatic', $prefix.'_start' => 1, $prefix.'_width' => 5, $prefix.'_from' => '2026-04-01', $prefix.'_restart' => 'year'];
    }
    $this->put(route('gym.fitness-center.settings.update', 'invoice-settings'), $invoice)
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.index'));
});

test('settings are saved per center and section and ignore unexpected input', function () {
    $this->actingAs($this->owner)->put(route('gym.fitness-center.settings.update', 'currency'), [
        'branch_id' => $this->branch->id, 'currency' => 'USD', 'tax_name' => 'VAT', 'is_admin' => true,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->put(route('gym.fitness-center.settings.update', 'email-manager'), [
        'branch_id' => $this->branch->id, 'hostname' => 'smtp.example.test', 'port' => 587, 'security' => 'tls',
        'username' => 'studio@example.test', 'sender_name' => 'Studio', 'smtp_password' => 'private-smtp-secret',
    ])->assertSessionHasNoErrors()->assertRedirect();
    $record = FitnessCenterSetting::where('branch_id', $this->branch->id)->sole();
    expect($record->settings['currency'])->toBe(['currency' => 'USD', 'tax_name' => 'VAT']);
    expect($record->settings['email-manager'])->not->toHaveKey('smtp_password');
    expect($record->smtp_password)->toBe('private-smtp-secret');
    expect($record->getRawOriginal('smtp_password'))->not->toContain('private-smtp-secret');
    expect($record->toArray())->not->toHaveKey('smtp_password');
    $this->get(route('gym.fitness-center.settings.edit', ['page' => 'email-manager', 'branch_id' => $this->branch->id]))
        ->assertOk()->assertSee('A credential is saved')->assertDontSee('private-smtp-secret');
    $this->put(route('gym.fitness-center.settings.update', 'email-manager'), [
        'branch_id' => $this->branch->id, 'hostname' => 'smtp.example.test', 'port' => 465, 'security' => 'ssl',
        'username' => 'studio@example.test', 'smtp_password' => '',
    ])->assertSessionHasNoErrors();
    expect($record->fresh()->smtp_password)->toBe('private-smtp-secret');
});

test('settings reject foreign centers unknown pages and invalid values', function () {
    $other = Branch::factory()->create();
    $this->actingAs($this->owner)->get(route('gym.fitness-center.settings.edit', ['page' => 'currency', 'branch_id' => $other->id]))->assertNotFound();
    $this->put(route('gym.fitness-center.settings.update', 'currency'), ['branch_id' => $other->id, 'currency' => 'USD'])->assertSessionHasErrors('branch_id');
    $this->put(route('gym.fitness-center.settings.update', 'currency'), ['branch_id' => $this->branch->id, 'currency' => 'FAKE'])->assertSessionHasErrors('currency');
    $this->get(route('gym.fitness-center.settings.edit', 'unknown'))->assertNotFound();
    expect(FitnessCenterSetting::count())->toBe(0);
});

test('invalid settings never flash credentials back into the session', function () {
    $this->actingAs($this->owner)->from(route('gym.fitness-center.settings.edit', 'email-manager'))
        ->put(route('gym.fitness-center.settings.update', 'email-manager'), [
            'branch_id' => $this->branch->id, 'port' => 99999, 'security' => 'tls', 'smtp_password' => 'never-flash-this',
        ])->assertSessionHasErrors('port')->assertSessionMissing('_old_input.smtp_password');
});

test('invoice settings persist and display the formatted number preview', function () {
    $data = ['branch_id' => $this->branch->id];
    foreach (['invoice', 'receipt'] as $prefix) {
        $data += [$prefix.'_type' => 'automatic', $prefix.'_start' => 12, $prefix.'_width' => 5, $prefix.'_zero' => 1, $prefix.'_from' => '2026-04-01',
            $prefix.'_restart' => 'year', $prefix.'_prefix' => strtoupper($prefix).'/', $prefix.'_suffix' => '/26'];
    }
    $this->actingAs($this->owner)->put(route('gym.fitness-center.settings.update', 'invoice-settings'), $data)->assertSessionHasNoErrors();
    $this->get(route('gym.fitness-center.settings.edit', 'invoice-settings'))->assertSee('INVOICE/00012/26')->assertSee('RECEIPT/00012/26');
});

test('notices rules and holidays can be saved edited deactivated and deleted', function (string $kind) {
    $data = ['branch_id' => $this->branch->id, 'title' => 'Maintenance Closure', 'description' => 'Closed for maintenance', 'audience' => 'customer', 'is_active' => 1];
    if ($kind === 'holidays') {
        $data += ['event_at' => '2027-01-01T09:00', 'event_type' => 'gym', 'is_holiday' => 1, 'send_wish' => 0];
    }
    $this->actingAs($this->owner)->post(route('gym.fitness-center.announcements.store', $kind), $data)
        ->assertSessionHasNoErrors()->assertRedirect();
    $item = CenterAnnouncement::sole();
    expect($item->branch_id)->toBe($this->branch->id);
    expect($item->kind)->toBe($kind);
    $this->get(route('gym.fitness-center.announcements.index', ['kind' => $kind, 'edit' => $item->id]))->assertOk()->assertSee('Maintenance Closure');
    $this->put(route('gym.fitness-center.announcements.update', ['kind' => $kind, 'announcement' => $item]), [...$data, 'is_active' => 0])
        ->assertSessionHasNoErrors()->assertRedirect();
    expect($item->fresh()->is_active)->toBeFalse();
    $this->delete(route('gym.fitness-center.announcements.destroy', ['kind' => $kind, 'announcement' => $item]))->assertRedirect();
    $this->assertModelMissing($item);
})->with(['holidays', 'notices', 'rules']);

test('announcements can be deleted activated and deactivated in bulk within their kind and gym', function () {
    $notice = CenterAnnouncement::factory()->for($this->branch)->create(['kind' => 'notices', 'is_active' => true]);
    $rule = CenterAnnouncement::factory()->for($this->branch)->create(['kind' => 'rules', 'is_active' => true]);
    $foreign = CenterAnnouncement::factory()->create(['kind' => 'notices', 'is_active' => true]);
    $this->actingAs($this->owner)->post(route('gym.fitness-center.announcements.bulk', 'notices'), ['action' => 'deactivate', 'ids' => [$notice->id, $rule->id, $foreign->id]])
        ->assertRedirect(route('gym.fitness-center.announcements.index', 'notices'))->assertSessionHas('status', '1 item deactivated.');
    expect($notice->fresh()->is_active)->toBeFalse();
    expect($rule->fresh()->is_active)->toBeTrue();
    expect($foreign->fresh()->is_active)->toBeTrue();
    $this->post(route('gym.fitness-center.announcements.bulk', 'notices'), ['action' => 'delete', 'ids' => [$notice->id, $foreign->id]]);
    $this->assertModelMissing($notice);
    $this->assertModelExists($foreign);
});

test('announcement types and ownership cannot be bypassed', function () {
    $item = CenterAnnouncement::factory()->for($this->branch)->create(['kind' => 'rules']);
    $other = CenterAnnouncement::factory()->create();
    $this->actingAs($this->owner)->delete(route('gym.fitness-center.announcements.destroy', ['kind' => 'notices', 'announcement' => $item]))->assertNotFound();
    $this->delete(route('gym.fitness-center.announcements.destroy', ['kind' => 'notices', 'announcement' => $other]))->assertNotFound();
    $this->get(route('gym.fitness-center.announcements.index', ['kind' => 'notices', 'edit' => $other->id]))->assertNotFound();
    expect(CenterAnnouncement::count())->toBe(2);
});

test('holiday date and type are required and notice content is escaped', function () {
    $this->actingAs($this->owner)->post(route('gym.fitness-center.announcements.store', 'holidays'), [
        'branch_id' => $this->branch->id, 'title' => 'Holiday', 'audience' => 'customer', 'is_active' => 1,
    ])->assertSessionHasErrors(['event_at', 'event_type', 'is_holiday', 'send_wish']);
    CenterAnnouncement::factory()->for($this->branch)->create(['title' => '<script>alert(1)</script>']);
    $this->get(route('gym.fitness-center.announcements.index', 'notices'))
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
});

test('equipment can be created filtered edited and deleted', function () {
    $data = ['branch_id' => $this->branch->id, 'name' => 'Treadmill Alpha', 'serial_number' => 'TM-42', 'status' => 'working', 'purchased_on' => '2026-12-01', 'purchase_cost' => 40000];
    $this->actingAs($this->owner)->post(route('gym.fitness-center.equipment.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $item = Equipment::sole();
    expect($item)->branch_id->toBe($this->branch->id)->purchase_cost->toBe('40000.00');
    $this->get(route('gym.fitness-center.equipment.index', ['search' => 'TM-42', 'from' => '2026-12-01']))->assertOk()->assertSee('Treadmill Alpha');
    $this->get(route('gym.fitness-center.equipment.index', ['status' => 'faulty']))->assertDontSee('Treadmill Alpha');
    $this->get(route('gym.fitness-center.equipment.index', ['edit' => $item->id]))->assertOk();
    $this->put(route('gym.fitness-center.equipment.update', $item), [...$data, 'status' => 'faulty'])->assertSessionHasNoErrors();
    expect($item->fresh()->status)->toBe('faulty');
    $this->delete(route('gym.fitness-center.equipment.destroy', $item))->assertRedirect();
    $this->assertModelMissing($item);
});

test('equipment rejects duplicate serials invalid status and reversed dates', function () {
    Equipment::factory()->for($this->branch)->create(['serial_number' => 'TM-42']);
    $this->actingAs($this->owner)->post(route('gym.fitness-center.equipment.store'), [
        'branch_id' => $this->branch->id, 'name' => 'Bike', 'serial_number' => 'TM-42', 'status' => 'unknown',
        'purchased_on' => '2026-12-01', 'warranty_expires_on' => '2026-01-01', 'purchase_cost' => -1,
    ])->assertSessionHasErrors(['serial_number', 'status', 'warranty_expires_on', 'purchase_cost']);
    $this->get(route('gym.fitness-center.equipment.index', ['from' => '2026-12-01', 'to' => '2026-01-01']))->assertSessionHasErrors('to');
    expect(Equipment::count())->toBe(1);
});

test('equipment is isolated by gym and selected branch', function () {
    $otherBranch = Branch::factory()->for($this->gym)->create();
    $visible = Equipment::factory()->for($this->branch)->create(['name' => 'Visible Equipment']);
    Equipment::factory()->for($otherBranch)->create(['name' => 'Other Branch Equipment']);
    $foreign = Equipment::factory()->create(['name' => 'Foreign Equipment']);
    $this->actingAs($this->owner)->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->get(route('gym.fitness-center.equipment.index'))->assertSee('Visible Equipment')->assertDontSee('Other Branch Equipment')->assertDontSee('Foreign Equipment');
    $this->delete(route('gym.fitness-center.equipment.destroy', $foreign))->assertNotFound();
    $this->put(route('gym.fitness-center.equipment.update', $foreign), ['branch_id' => $this->branch->id, 'name' => 'Attack', 'serial_number' => 'ATK-1', 'purchased_on' => '2026-12-01', 'status' => 'working'])->assertNotFound();
    $this->post(route('gym.fitness-center.equipment.store'), ['branch_id' => $foreign->branch_id, 'name' => 'Attack', 'status' => 'working'])->assertSessionHasErrors('branch_id');
    expect($visible->fresh())->not->toBeNull();
});

test('biometric devices persist their configuration and can be edited and removed', function () {
    $data = ['branch_id' => $this->branch->id, 'name' => 'Front Door', 'serial_number' => 'ESSL-1', 'device_type' => 'face',
        'storage_types' => ['customers', 'staff'], 'expiry_rule' => 1, 'server' => 'etime'];
    $this->actingAs($this->owner)->post(route('gym.fitness-center.devices.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $item = BiometricDevice::sole();
    expect($item)->storage_types->toBe(['customers', 'staff'])->expiry_rule->toBeTrue();
    $this->get(route('gym.fitness-center.settings.edit', 'extended-biometric-manager'))->assertOk()->assertSee('Front Door')->assertSee('Connection not configured');
    $this->get(route('gym.fitness-center.devices.index', ['edit' => $item->id]))->assertOk();
    $this->put(route('gym.fitness-center.devices.update', $item), [...$data, 'device_type' => 'face_finger'])->assertSessionHasNoErrors();
    expect($item->fresh()->device_type)->toBe('face_finger');
    $this->delete(route('gym.fitness-center.devices.destroy', $item))->assertRedirect();
    $this->assertModelMissing($item);
});

test('device validation and tenant ownership are enforced', function () {
    $foreign = BiometricDevice::factory()->create();
    $this->actingAs($this->owner)->post(route('gym.fitness-center.devices.store'), [
        'branch_id' => $this->branch->id, 'name' => 'Front Door', 'serial_number' => 'ESSL-1',
        'device_type' => 'unknown', 'storage_types' => ['administrators'], 'expiry_rule' => 1, 'server' => 'arbitrary',
    ])->assertSessionHasErrors(['device_type', 'storage_types.0', 'server']);
    $this->get(route('gym.fitness-center.devices.index', ['edit' => $foreign->id]))->assertNotFound();
    $this->delete(route('gym.fitness-center.devices.destroy', $foreign))->assertNotFound();
    expect(BiometricDevice::count())->toBe(1);
});

test('feedback can be recorded and filtered and exported without other branches or spreadsheet formulas', function () {
    $data = ['branch_id' => $this->branch->id, 'customer_name' => '=SUM(1,1)', 'customer_email' => 'member@example.test',
        'feedback' => 'More morning classes please', 'submitted_at' => '2026-12-20T10:00'];
    $this->actingAs($this->owner)->post(route('gym.fitness-center.feedback.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    expect(CenterFeedback::sole()->feedback)->toBe('More morning classes please');
    $otherBranch = Branch::factory()->for($this->gym)->create();
    CenterFeedback::factory()->for($otherBranch)->create(['feedback' => 'Other branch feedback']);
    CenterFeedback::factory()->create(['feedback' => 'Foreign feedback']);
    $this->withSession([BranchContext::SESSION_KEY => $this->branch->id])
        ->get(route('gym.fitness-center.feedback.index', ['search' => 'morning']))->assertOk()->assertSee('More morning classes please')->assertDontSee('Foreign feedback')->assertDontSee('Other branch feedback');
    $response = $this->get(route('gym.fitness-center.feedback.export', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()->assertDownload('fitness-center-feedback.csv');
    expect($response->streamedContent())->toContain("'=SUM(1,1)")->toContain('More morning classes please')->not->toContain('Foreign feedback')->not->toContain('Other branch feedback');
});

test('feedback requires content and a center owned by the requester', function () {
    $foreign = Branch::factory()->create();
    $this->actingAs($this->owner)->post(route('gym.fitness-center.feedback.store'), ['branch_id' => $foreign->id])
        ->assertSessionHasErrors(['branch_id', 'customer_name', 'feedback', 'submitted_at']);
    expect(CenterFeedback::count())->toBe(0);
});

test('test email requires saved connection settings', function () {
    Mail::fake();
    $this->actingAs($this->owner)->post(route('gym.fitness-center.email.test'), ['branch_id' => $this->branch->id, 'test_email' => 'test@example.test'])
        ->assertSessionHasErrors('test_email');
    Mail::assertNothingSent();
});

test('test email uses the configured sender without a network connection in tests', function () {
    FitnessCenterSetting::factory()->for($this->branch)->create([
        'settings' => ['email-manager' => ['hostname' => 'smtp.example.test', 'port' => 587, 'security' => 'tls', 'username' => 'sender@example.test', 'sender_name' => 'Studio']],
        'smtp_password' => 'saved-secret',
    ]);
    $mailer = app(MailManager::class)->build(['transport' => 'array']);
    Mail::shouldReceive('build')->once()->with(Mockery::on(fn (array $config): bool => $config['host'] === 'smtp.example.test' && $config['password'] === 'saved-secret' && $config['scheme'] === 'smtp'
    ))->andReturn($mailer);
    $this->actingAs($this->owner)->post(route('gym.fitness-center.email.test'), ['branch_id' => $this->branch->id, 'test_email' => 'recipient@example.test'])
        ->assertSessionHasNoErrors()->assertSessionHas('status', 'Test email sent.');
    $message = $mailer->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($message->getTo()[0]->getAddress())->toBe('recipient@example.test');
    expect($message->getFrom()[0]->getAddress())->toBe('sender@example.test');
});

test('send notification pushes active customer announcements to the members of their branch', function () {
    $member = Enquiry::factory()->for($this->branch)->create();
    Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $member->id]);
    Enquiry::factory()->for($this->branch)->create();
    $holiday = CenterAnnouncement::factory()->for($this->branch)->create(['kind' => 'holidays', 'audience' => 'customer', 'is_active' => true, 'title' => 'Diwali Holiday', 'description' => 'Gym closed on Diwali']);
    $inactive = CenterAnnouncement::factory()->for($this->branch)->create(['kind' => 'holidays', 'audience' => 'customer', 'is_active' => false]);

    $this->actingAs($this->owner)
        ->post(route('gym.fitness-center.announcements.bulk', 'holidays'), ['action' => 'notify', 'ids' => [$holiday->id, $inactive->id]])
        ->assertRedirect(route('gym.fitness-center.announcements.index', 'holidays'))
        ->assertSessionHas('status', '1 notification sent to 1 member. Inactive, trainer-only or empty-branch items were skipped.');

    $notification = AppNotification::sole();
    expect($notification)->title->toBe('Diwali Holiday')->body->toBe('Gym closed on Diwali')->branch_id->toBe($this->branch->id)
        ->and($notification->recipients()->pluck('enquiries.id')->all())->toBe([$member->id]);
});
