<?php

use App\Models\AppContent;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\FitnessCenterSetting;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\TrainerProfile;
use App\Support\WebLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create([
        'name' => 'Red Cross Patan',
        'phone' => '8469342890',
        'city' => 'Patan',
        'profile' => [
            'email' => 'hello@redcross.test',
            'description' => 'Premium fitness destination.',
            'facilities' => ['Locker', 'Cardio'],
            'working_days' => ['Monday', 'Tuesday'],
            'sessions' => [1 => ['from' => '05:30', 'to' => '09:30', 'gender' => 'unisex']],
        ],
    ]);
    $this->code = $this->branch->publicCode();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function publicEnquiryForm(array $overrides = []): array
{
    return [
        'customer_first_name' => 'Riya',
        'customer_last_name' => 'Patel',
        'customer_email' => 'Riya@Example.com',
        'country_code' => '+91',
        'mobile' => '9123456780',
        'alternate_country_code' => '+91',
        'gender' => 'female',
        'date_of_birth' => '1998-05-10',
        'address_line_1' => '5-3 Sardar Ganj',
        'address_line_2' => 'Station Road',
        ...$overrides,
    ];
}

/**
 * A small PNG signature as the enrollment form sends it.
 */
function signatureDataUrl(): string
{
    $image = imagecreatetruecolor(40, 20);
    ob_start();
    imagepng($image);
    imagedestroy($image);

    return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
}

test('the landing page shows the gym in light or dark mode', function (array $query, string $class) {
    $this->get(route('site.home', [$this->code, ...$query]))
        ->assertOk()
        ->assertSee($class, false)
        ->assertSeeInOrder(['Red Cross Patan', 'Explore', 'Enquiry', 'Packages', 'Trainers', 'About Gym', 'Offers', 'Gallery', 'Video', 'Call Us', '8469342890', 'hello@redcross.test', 'Open Time: 05:30 AM', 'Close Time: 09:30 AM']);
})->with([
    'light' => [[], 'bg-slate-50 text-slate-900'],
    'dark' => [['mode' => 'dark'], 'bg-slate-950 text-slate-100'],
]);

test('packages, trainers and about show only what is meant for the public', function () {
    MembershipPlan::factory()->for($this->gym)->create(['name' => 'Gold 3 Months', 'price' => 5000, 'show_in_app' => true]);
    MembershipPlan::factory()->for($this->gym)->create(['name' => 'Hidden Plan', 'show_in_app' => false]);
    MembershipPlan::factory()->for($this->gym)->personalTraining()->create(['name' => 'PT 12 Sessions', 'show_in_app' => true]);
    TrainerProfile::factory()->create(['branch_id' => $this->branch->id, 'first_name' => 'Himani', 'last_name' => 'Makwana', 'show_in_app' => true]);
    TrainerProfile::factory()->create(['branch_id' => $this->branch->id, 'first_name' => 'Private', 'show_in_app' => false]);

    $this->get(route('site.packages', $this->code))->assertOk()
        ->assertSeeInOrder(['General', 'Gold 3 Months', '₹ 5,000.00', 'Personal', 'PT 12 Sessions'])
        ->assertDontSee('Hidden Plan');
    $this->get(route('site.trainers', $this->code))->assertOk()->assertSee('Himani Makwana')->assertDontSee('Private');
    $this->get(route('site.about', $this->code))->assertOk()
        ->assertSeeInOrder(['Premium fitness destination.', 'Locker', 'Cardio', 'Monday', '05:30 AM - 09:30 AM', 'Sunday', 'Closed']);
});

test('public pages of an unknown code or a closed branch are not found', function () {
    $this->get(route('site.home', 'unknown-code'))->assertNotFound();

    $this->branch->update(['is_active' => false]);

    $this->get(route('site.home', $this->code))->assertNotFound();
    $this->post(route('site.enquiry.store', $this->code), publicEnquiryForm())->assertNotFound();
});

test('a gallery image is only served for its own branch', function () {
    Storage::fake('local');
    Storage::disk('local')->put('app-content/1/photo.jpg', 'image');
    $image = AppContent::factory()->create(['branch_id' => $this->branch->id, 'kind' => 'gallery', 'data' => ['image_types' => ['gallery']]]);
    $image->forceFill(['image_path' => 'app-content/1/photo.jpg'])->save();
    $other = Branch::factory()->create();

    $this->get(route('site.image', [$this->code, $image]))->assertOk();
    $this->get(route('site.image', [$other->publicCode(), $image]))->assertNotFound();
});

test('the enroll now form saves a new enquiry with a follow-up for the owner', function () {
    $this->post(route('site.enquiry.store', $this->code), publicEnquiryForm())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('site.enquiry.create', $this->code))
        ->assertSessionHas('status');

    $enquiry = Enquiry::sole();

    expect($enquiry)
        ->branch_id->toBe($this->branch->id)
        ->customer_name->toBe('Riya Patel')
        ->customer_email->toBe('riya@example.com')
        ->source_promotion->toBe('enquiry_qr_or_link')
        ->status->toBe('open')
        ->created_by->toBe($this->owner->id)
        ->enquiry_date->isToday()->toBeTrue()
        ->and($enquiry->followUps()->sole())
        ->assigned_to_id->toBe($this->owner->id)
        ->next_followup_date->isToday()->toBeTrue();
});

test('the client rep form needs a client rep of this gym and a source', function () {
    $foreignRep = Gym::factory()->create()->owner;

    $this->post(route('site.enquiry.store', [$this->code, 'client-rep']), publicEnquiryForm())
        ->assertSessionHasErrors(['client_rep_id', 'source_promotion']);
    $this->post(route('site.enquiry.store', [$this->code, 'client-rep']), publicEnquiryForm(['client_rep_id' => $foreignRep->id, 'source_promotion' => 'walk_in']))
        ->assertSessionHasErrors('client_rep_id');

    $this->post(route('site.enquiry.store', [$this->code, 'client-rep']), publicEnquiryForm(['client_rep_id' => $this->owner->id, 'source_promotion' => 'walk_in']))
        ->assertSessionHasNoErrors();

    expect(Enquiry::sole())->client_rep_id->toBe($this->owner->id)->source_promotion->toBe('walk_in');
});

test('the client rep is optional on its own form and not accepted on the plain form', function () {
    $this->get(route('site.enquiry.create', [$this->code, 'client-rep-optional']))->assertOk()->assertSee('Client Rep');
    $this->get(route('site.enquiry.create', $this->code))->assertOk()->assertDontSee('Client Rep');

    $this->post(route('site.enquiry.store', [$this->code, 'client-rep-optional']), publicEnquiryForm())->assertSessionHasNoErrors();
    $this->post(route('site.enquiry.store', $this->code), publicEnquiryForm(['mobile' => '9000000001', 'client_rep_id' => $this->owner->id]))
        ->assertSessionHasErrors('client_rep_id');
});

test('a returning mobile number gets a new follow-up instead of a duplicate enquiry', function () {
    $existing = Enquiry::factory()->for(Branch::factory()->for($this->gym))->create(['mobile' => '9123456780']);

    $this->post(route('site.enquiry.store', $this->code), publicEnquiryForm())
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    expect(Enquiry::count())->toBe(1)
        ->and($existing->followUps()->sole()->comment)->toContain('again');
});

test('the enrollment form keeps the signature, referral and message', function () {
    Storage::fake('local');
    FitnessCenterSetting::factory()->for($this->branch)->create(['settings' => ['settings' => ['enrollment_terms' => 'No outside shoes.']]]);
    $referrer = Enquiry::factory()->for($this->branch)->create(['mobile' => '9000000002']);

    $this->get(route('site.enrollment.create', $this->code))->assertOk()->assertSeeInOrder(['Terms &amp; Conditions:', 'No outside shoes.', 'Signature:'], false);

    $this->post(route('site.enrollment.store', $this->code), publicEnquiryForm([
        'source_promotion' => 'instagram',
        'referred_member_code' => strtolower($referrer->code),
        'remarks' => 'Morning batch please.',
        'signature' => signatureDataUrl(),
        'terms' => '1',
    ]))->assertSessionHasNoErrors();

    $enquiry = Enquiry::query()->where('mobile', '9123456780')->sole();

    expect($enquiry)
        ->referred_member_code->toBe($referrer->code)
        ->source_enquiry->toBe('member_referral')
        ->source_promotion->toBe('instagram')
        ->remarks->toBe('Morning batch please.')
        ->signed_at->not->toBeNull();
    Storage::disk('local')->assertExists($enquiry->signature_path);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.signature', $enquiry))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

test('the enrollment form is rejected without a valid signature, terms or a known referral code', function (array $overrides, string $field) {
    Storage::fake('local');

    $this->post(route('site.enrollment.store', $this->code), publicEnquiryForm([
        'source_promotion' => 'instagram',
        'signature' => signatureDataUrl(),
        'terms' => '1',
        ...$overrides,
    ]))->assertSessionHasErrors($field);

    expect(Enquiry::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'no signature' => [['signature' => ''], 'signature'],
    'not a PNG' => [['signature' => 'data:image/png;base64,'.base64_encode('<svg onload=alert(1)>')], 'signature'],
    'terms not accepted' => [['terms' => null], 'terms'],
    'unknown referral' => [['referred_member_code' => 'ENQ-999999'], 'referred_member_code'],
    'no address' => [['address_line_1' => ''], 'address_line_1'],
]);

test('a signature cannot be viewed from another gym', function () {
    $enquiry = Enquiry::factory()->for($this->branch)->create();
    $enquiry->forceFill(['signature_path' => 'signatures/1/sign.png'])->save();

    $this->actingAs(Gym::factory()->create()->owner)
        ->get(route('gym.enquiries.signature', $enquiry))
        ->assertNotFound();
});

test('the self service page shows the saved buttons that open on the web', function () {
    WebLinks::save($this->branch, [
        ['name' => 'Our Packages', 'type' => 'SUBSCRIPTIONS', 'icon' => 'browse_plan.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Members Only', 'type' => 'WEB', 'icon' => 'website.png', 'url' => 'https://example.com/members', 'visibility' => 'PAID'],
        ['name' => 'App Only Account', 'type' => 'MY_ACCOUNT_TAB', 'icon' => 'myprofile.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Our Blog', 'type' => 'EXTERNAL_WEB', 'icon' => 'our_blogs.png', 'url' => 'https://example.com/blog', 'visibility' => 'FREE'],
    ]);

    $this->get(route('site.self-service', $this->code))
        ->assertOk()
        ->assertSeeInOrder([route('site.packages', $this->code), 'Our Packages', 'https://example.com/blog', 'Our Blog'])
        ->assertDontSee(['Members Only', 'App Only Account']);
});

test('the app page links to the stores that are set up', function () {
    FitnessCenterSetting::factory()->for($this->branch)->create(['settings' => ['settings' => ['ios_app_url' => 'https://apps.apple.com/app/id1']]]);

    $this->get(route('site.app', $this->code))
        ->assertOk()
        ->assertSee(['Download Our App', 'Download on the App Store', 'https://apps.apple.com/app/id1'])
        ->assertDontSee('Get it on Google Play');
});
