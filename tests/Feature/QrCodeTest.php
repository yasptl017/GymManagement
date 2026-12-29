<?php

use App\Models\AppSetting;
use App\Models\Branch;
use App\Models\FitnessCenterSetting;
use App\Models\Gym;
use App\Models\StaffAccessControl;
use App\Support\PublicUrl;
use App\Support\WebLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Red Cross Patan']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function webLinkRow(array $overrides = []): array
{
    return ['name' => 'Our Packages', 'type' => 'SUBSCRIPTIONS', 'icon' => 'browse_plan.png', 'url' => null, 'visibility' => 'BOTH', ...$overrides];
}

test('the page lists every public link of the branch with its QR code', function () {
    FitnessCenterSetting::factory()->for($this->branch)->create(['settings' => ['settings' => ['android_app_url' => 'https://play.google.com/store/apps/details?id=gym.app']]]);
    $code = $this->branch->publicCode();

    $this->actingAs($this->owner)
        ->get(route('gym.qr-codes.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'Red Cross Patan', 'Check(In/Out)',
            'Enroll Now', route('site.enquiry.create', $code),
            'Add Enquiry (Client Rep)', route('site.enquiry.create', [$code, 'client-rep']),
            'Android App Link', 'https://play.google.com/store/apps/details?id=gym.app',
            'iOS App Link', 'Please insert a link if avaliable.', 'Link not Available',
            'Enroll Now Form (Client Rep Optional)', 'Enrollment (enquiry) form with signature',
            'Landing page Light Mode', 'Landing page Dark Mode', 'Self Service QR', 'Page Settings',
            'App Download Page', 'Check(In/Out)', 'Check In Attendance QR Code', route('site.check-in.show', $code),
        ], false)
        ->assertSee('<svg', false)
        ->assertSee('Download QR');
});

test('the dashboard links to the QR codes page', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSee(['QR Codes &amp; Links', route('gym.qr-codes.index')], false);
});

test('a QR code downloads as an SVG of the link', function () {
    $response = $this->actingAs($this->owner)
        ->get(route('gym.qr-codes.download', ['link' => 'enroll', 'branch_id' => $this->branch->id]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml')
        ->assertDownload('red-cross-patan-enroll-now-qr.svg');

    expect($response->getContent())->toContain('<svg');
});

test('a QR code cannot be downloaded for a missing link or another gym\'s branch', function () {
    $this->actingAs($this->owner);

    $this->get(route('gym.qr-codes.download', ['link' => 'ios', 'branch_id' => $this->branch->id]))->assertNotFound();
    $this->get(route('gym.qr-codes.download', ['link' => 'unknown']))->assertNotFound();
    $this->get(route('gym.qr-codes.index', ['branch_id' => Branch::factory()->create()->id]))->assertNotFound();
});

test('each branch keeps its own unguessable public code', function () {
    $other = Branch::factory()->for($this->gym)->create();

    expect($this->branch->public_code)->toHaveLength(16)
        ->not->toBe($other->public_code);
});

test('page settings start with the default buttons', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.qr-codes.page-settings.edit'))
        ->assertOk()
        ->assertSeeInOrder(['Submit on Enquiry', 'Check In With Mobile number', 'Checkin with QR Scanner', 'Fill Enrolment Form', 'Feedback']);
});

test('page settings are saved in the order given', function () {
    $this->actingAs($this->owner)
        ->put(route('gym.qr-codes.page-settings.update', ['branch_id' => $this->branch->id]), [
            'action' => 'save',
            'links' => [
                'new1' => webLinkRow(['name' => 'Our Website', 'type' => 'WEB', 'url' => 'https://example.com', 'visibility' => 'FREE']),
                0 => webLinkRow(),
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.qr-codes.page-settings.edit', ['branch_id' => $this->branch->id]));

    expect(WebLinks::for($this->branch))->toBe([
        ['name' => 'Our Website', 'type' => 'WEB', 'icon' => 'browse_plan.png', 'url' => 'https://example.com', 'visibility' => 'FREE'],
        ['name' => 'Our Packages', 'type' => 'SUBSCRIPTIONS', 'icon' => 'browse_plan.png', 'url' => null, 'visibility' => 'BOTH'],
    ]);
});

test('deleting removes only the selected buttons and keeps other app settings', function () {
    $setting = new AppSetting(['settings' => ['social' => ['facebook_link' => 'https://facebook.com/gym']]]);
    $setting->branch_id = $this->branch->id;
    $setting->save();

    $this->actingAs($this->owner)
        ->put(route('gym.qr-codes.page-settings.update', ['branch_id' => $this->branch->id]), [
            'action' => 'delete',
            'links' => [webLinkRow(['selected' => 1]), webLinkRow(['name' => 'About Us', 'type' => 'ABOUT_US'])],
        ])
        ->assertSessionHasNoErrors();

    expect(collect(WebLinks::for($this->branch))->pluck('name')->all())->toBe(['About Us'])
        ->and($setting->fresh()->settings['social']['facebook_link'])->toBe('https://facebook.com/gym');
});

test('page settings reject invalid buttons', function (array $row, string $field) {
    $this->actingAs($this->owner)
        ->put(route('gym.qr-codes.page-settings.update', ['branch_id' => $this->branch->id]), ['action' => 'save', 'links' => [webLinkRow($row)]])
        ->assertSessionHasErrors("links.0.{$field}");

    expect(WebLinks::for($this->branch))->toBe(WebLinks::DEFAULTS);
})->with([
    'no name' => [['name' => ''], 'name'],
    'unknown type' => [['type' => 'HACK'], 'type'],
    'script link' => [['url' => 'javascript:alert(1)'], 'url'],
    'unknown visibility' => [['visibility' => 'ALL'], 'visibility'],
]);

test('staff without fitness center access cannot open QR codes', function () {
    $this->actingAs(gymStaff($this->gym, [$this->branch]))
        ->get(route('gym.qr-codes.index'))
        ->assertForbidden();
});

test('staff with fitness center view access see QR codes but cannot change page settings', function () {
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['fitness_center.view']]]);
    $this->actingAs(gymStaff($this->gym, [$this->branch]));

    $this->get(route('gym.qr-codes.index'))->assertOk();
    $this->get(route('gym.qr-codes.page-settings.edit'))->assertOk();
    $this->put(route('gym.qr-codes.page-settings.update'), ['action' => 'save', 'links' => [webLinkRow()]])->assertForbidden();
});

test('links use the live domain from APP_URL even when the server sees itself as 127.0.0.1', function () {
    config(['app.url' => 'https://redcross.example']);
    PublicUrl::configure();
    $code = $this->branch->publicCode();

    $this->actingAs($this->owner)->get('http://127.0.0.1:8000/gym/qr-codes')
        ->assertOk()
        ->assertSee('https://redcross.example/c/'.$code.'/enquiry', false)
        ->assertDontSee('http://127.0.0.1')
        ->assertDontSee('These links use a local address');
});

test('links follow the domain a hosting proxy passes on while APP_URL is still local', function () {
    $this->actingAs($this->owner)->get('http://127.0.0.1:8000/gym/qr-codes', ['X-Forwarded-Host' => 'gym.example.com', 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'])
        ->assertOk()
        ->assertSee('https://gym.example.com/', false)
        ->assertDontSee('These links use a local address');
});

test('the page warns when its links only work on this computer', function () {
    $this->actingAs($this->owner)->get('http://127.0.0.1:8000/gym/qr-codes')
        ->assertOk()
        ->assertSee(['These links use a local address (127.0.0.1)', 'APP_URL=https://yourgym.com']);
});
