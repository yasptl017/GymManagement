<?php

use App\Enums\UserRole;
use App\Models\BiometricDevice;
use App\Models\Branch;
use App\Models\CenterAnnouncement;
use App\Models\CenterFeedback;
use App\Models\Equipment;
use App\Models\FitnessCenterSetting;
use App\Models\Gym;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

uses(RefreshDatabase::class);

test('remaining configuration sections persist values and unchecked switches', function (string $page, array $data, string $key, mixed $expected) {
    $this->actingAs($this->owner)->put(route('gym.fitness-center.settings.update', $page), ['branch_id' => $this->branch->id, ...$data])
        ->assertSessionHasNoErrors()->assertRedirect();
    $record = FitnessCenterSetting::where('branch_id', $this->branch->id)->sole();
    expect($record->settings[$page][$key])->toBe($expected);
    $this->get(route('gym.fitness-center.settings.edit', $page))->assertOk();
})->with([
    'general settings' => ['settings', ['freeze_max_days' => 30, 'membership_upgrade_days' => 60, 'checkin_search' => 'mobile', 'allow_workout_plan' => 1], 'allow_workout_plan', true],
    'biometric settings' => ['biometric-manager', ['device_server' => 'etime', 'serial_number' => 'DEVICE-42'], 'serial_number', 'DEVICE-42'],
    'extended biometric settings' => ['extended-biometric-manager', ['attendance_mode' => 'direction', 'checkout_minutes' => 90, 'block_balance' => 1], 'block_balance', true],
    'DLT settings' => ['dlt-otp-manager', ['operator' => 'airtel', 'otp_length' => 6, 'otp_expiry_minutes' => 10, 'customer_app_hash' => 'AbC123def45'], 'customer_app_hash', 'AbC123def45'],
]);

test('DLT secrets are encrypted and omitted from rendered forms and validation sessions', function () {
    $data = ['branch_id' => $this->branch->id, 'operator' => 'airtel', 'otp_length' => 6, 'otp_expiry_minutes' => 10, 'vendor_auth_api_key' => ' private-vendor-key '];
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
        'branch_id' => $this->branch->id, 'freeze_max_days' => 0, 'membership_upgrade_days' => 0, 'checkin_search' => 'mobile',
    ])->assertSessionHasNoErrors();
    expect(FitnessCenterSetting::where('branch_id', $this->branch->id)->sole()->settings['settings']['allow_workout_plan'])->toBeFalse();
    expect(FitnessCenterSetting::where('branch_id', $otherBranch->id)->sole()->settings['settings']['allow_workout_plan'])->toBeTrue();
});

test('end date only filters and warranty without a purchase date are supported', function () {
    Equipment::factory()->for($this->branch)->create(['name' => 'Older Machine', 'purchased_on' => '2026-01-01']);
    Equipment::factory()->for($this->branch)->create(['name' => 'Newer Machine', 'purchased_on' => '2026-12-01']);
    $this->actingAs($this->owner)->get(route('gym.fitness-center.equipment.index', ['to' => '2026-02-01']))
        ->assertOk()->assertSee('Older Machine')->assertDontSee('Newer Machine');
    $this->post(route('gym.fitness-center.equipment.store'), [
        'branch_id' => $this->branch->id, 'name' => 'Unknown Purchase Date', 'status' => 'working', 'warranty_expires_on' => '2027-01-01',
    ])->assertSessionHasNoErrors();
    expect(Equipment::where('name', 'Unknown Purchase Date')->sole()->warranty_expires_on->toDateString())->toBe('2027-01-01');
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
    ['settings/biometric-manager', 'Fitness Center Biometric Manager'],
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

test('owners can add and edit a center without changing its gym', function () {
    $data = ['name' => 'East Studio', 'city' => 'Patan', 'is_active' => 1, 'services' => 'Yoga, Cardio', 'email' => 'east@example.test'];
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), $data)
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.fitness-center.centers.index'));
    $center = $this->gym->branches()->where('name', 'East Studio')->sole();
    expect($center->profile['services'])->toBe('Yoga, Cardio');
    $this->get(route('gym.fitness-center.centers.show', $center))->assertOk()->assertSee('East Studio');
    $this->get(route('gym.fitness-center.centers.edit', $center))->assertOk();
    $otherGym = Gym::factory()->create();
    $this->put(route('gym.fitness-center.centers.update', $center), [...$data, 'name' => 'East Fitness', 'gym_id' => $otherGym->id, 'is_active' => 0])
        ->assertSessionHasNoErrors()->assertRedirect();
    expect($center->fresh())->name->toBe('East Fitness')->gym_id->toBe($this->gym->id)->is_active->toBeFalse();
});

test('center validation rejects missing required information', function () {
    $this->actingAs($this->owner)->post(route('gym.fitness-center.centers.store'), [])
        ->assertSessionHasErrors(['name', 'city', 'is_active']);
    expect($this->gym->branches()->count())->toBe(1);
});

test('another gym cannot read edit or update a center', function () {
    $other = Branch::factory()->create();
    $this->actingAs($this->owner)->get(route('gym.fitness-center.centers.show', $other))->assertNotFound();
    $this->get(route('gym.fitness-center.centers.edit', $other))->assertNotFound();
    $this->put(route('gym.fitness-center.centers.update', $other), ['name' => 'Attack', 'city' => 'Patan', 'is_active' => 1])->assertNotFound();
    $this->get(route('gym.fitness-center.centers.index'))->assertDontSee($other->name);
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
        $data += [$prefix.'_type' => 'automatic', $prefix.'_start' => 12, $prefix.'_width' => 5, $prefix.'_zero' => 1,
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
    $this->put(route('gym.fitness-center.equipment.update', $foreign), ['branch_id' => $this->branch->id, 'name' => 'Attack', 'status' => 'working'])->assertNotFound();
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
