<?php

use App\Models\Gym;
use App\Models\PlatformPlan;
use App\Models\User;
use App\Models\WebsiteLead;
use App\Models\WebsiteSection;
use App\Support\WebsiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->superAdmin()->create();
});

test('the home page promotes the software with its default content and a login link', function () {
    PlatformPlan::factory()->create(['name' => 'Growth Plan', 'price' => 15000, 'duration_months' => 12]);
    PlatformPlan::factory()->create(['name' => 'Retired Plan', 'is_active' => false]);

    $this->get('/')
        ->assertOk()
        ->assertSee('BrandClick Fitness')
        ->assertSee('Everything a modern gym needs')
        ->assertSee('Frequently asked questions')
        ->assertSee(route('login'), false)
        ->assertSee('Growth Plan')
        ->assertSee('₹15,000')
        ->assertDontSee('Retired Plan');
});

test('signed-in users get a dashboard link instead of login', function () {
    $this->actingAs($this->admin)->get('/')->assertOk()->assertSee(route('home'), false)->assertSee('Dashboard');
});

test('the super admin edits a section and the page shows the new content', function () {
    $this->actingAs($this->admin)->put(route('admin.website.update', 'faq'), [
        'heading' => 'Questions gyms ask',
        'items' => [
            ['question' => 'Is there a mobile app?', 'answer' => 'It works in any phone browser.'],
            ['question' => '', 'answer' => ''],
        ],
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.website.edit', 'faq'));

    expect(WebsiteSection::query()->where('key', 'faq')->value('content'))
        ->toBe(['heading' => 'Questions gyms ask', 'items' => [['question' => 'Is there a mobile app?', 'answer' => 'It works in any phone browser.']]]);

    $this->get('/')->assertSee('Questions gyms ask')->assertSee('Is there a mobile app?')->assertDontSee('Do I need to install anything?');
});

test('a partly filled item is rejected and the form keeps what was typed', function () {
    $this->actingAs($this->admin)->from(route('admin.website.edit', 'faq'))->put(route('admin.website.update', 'faq'), [
        'heading' => '',
        'items' => [['question' => 'Only a question', 'answer' => '']],
    ])->assertSessionHasErrors(['heading', 'items.0.answer'])->assertRedirect(route('admin.website.edit', 'faq'));

    expect(WebsiteSection::query()->where('key', 'faq')->exists())->toBeFalse();
});

test('list fields are saved one line per entry', function () {
    $this->actingAs($this->admin)->put(route('admin.website.update', 'hero'), [
        'title' => 'Grow your gym', 'primary_label' => 'Book Demo',
        'points' => "No setup fee\r\n\r\n  Free import  \nSupport on WhatsApp",
    ])->assertSessionHasNoErrors();

    expect(WebsiteSection::query()->where('key', 'hero')->value('content')['points'])->toBe(['No setup fee', 'Free import', 'Support on WhatsApp']);
    $this->get('/')->assertSee('Grow your gym')->assertSee('Free import');
});

test('content typed by the admin is escaped on the page', function () {
    $this->actingAs($this->admin)->put(route('admin.website.update', 'hero'), [
        'title' => '<script>alert(1)</script>', 'primary_label' => 'Book Demo',
    ])->assertSessionHasNoErrors();

    $this->get('/')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

test('hidden sections leave the page and the order follows the layout', function () {
    $this->actingAs($this->admin)->put(route('admin.website.layout'), ['sections' => [
        'testimonials' => ['sort_order' => 5, 'visible' => '1'],
        'faq' => ['sort_order' => 6, 'visible' => '0'],
        'brand' => ['sort_order' => 1, 'visible' => '0'],
    ]])->assertRedirect(route('admin.website.index'));

    $page = $this->get('/')->assertOk()->assertDontSee('Frequently asked questions')->assertSee('BrandClick Fitness')->getContent();
    expect(strpos($page, 'Loved by gym owners'))->toBeLessThan(strpos($page, 'id="top"'));
    expect(WebsiteSection::query()->where('key', 'brand')->exists())->toBeFalse();
});

test('uploaded images are shown on the page and removed when replaced or deleted', function () {
    Storage::fake('local');

    $this->actingAs($this->admin)->put(route('admin.website.update', 'brand'), [
        'name' => 'FitDesk', 'login_label' => 'Login', 'cta_label' => 'Book Demo',
        'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
    ])->assertSessionHasNoErrors();
    $logo = WebsiteSection::query()->where('key', 'brand')->value('content')['logo'];
    Storage::disk('local')->assertExists($logo);

    $this->get('/')->assertSee(route('website.image', basename($logo)), false);
    $this->get(route('website.image', basename($logo)))->assertOk();

    $this->actingAs($this->admin)->put(route('admin.website.update', 'brand'), [
        'name' => 'FitDesk', 'login_label' => 'Login', 'cta_label' => 'Book Demo', 'remove_images' => ['logo'],
    ])->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($logo);
    expect(WebsiteSection::query()->where('key', 'brand')->value('content')['logo'])->toBeNull();
});

test('website images only serve files from the website folder', function () {
    Storage::fake('local');
    Storage::disk('local')->put('private/secret.png', 'x');

    $this->get('/website/images/secret.png')->assertNotFound();
    $this->get('/website/images/..%2Fprivate%2Fsecret.png')->assertNotFound();
});

test('a non image upload is rejected', function () {
    Storage::fake('local');

    $this->actingAs($this->admin)->put(route('admin.website.update', 'hero'), [
        'title' => 'Grow', 'primary_label' => 'Book', 'image' => UploadedFile::fake()->create('page.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('image');
});

test('only super admins can manage the website', function () {
    $owner = Gym::factory()->create()->owner;

    $this->actingAs($owner)->get(route('admin.website.index'))->assertForbidden();
    $this->actingAs($owner)->put(route('admin.website.update', 'hero'), ['title' => 'Hacked', 'primary_label' => 'x'])->assertForbidden();
    $this->actingAs($owner)->get(route('admin.website.leads.index'))->assertForbidden();
    expect(WebsiteSection::query()->count())->toBe(0);
});

test('the admin pages list every section and open each editor', function () {
    $this->actingAs($this->admin)->get(route('admin.website.index'))->assertOk()->assertSee('Demo Request Form')->assertSee('Contact Details');
    foreach (array_keys(WebsiteContent::sections()) as $key) {
        $this->actingAs($this->admin)->get(route('admin.website.edit', $key))->assertOk();
    }
    $this->actingAs($this->admin)->get('/admin/website/unknown')->assertNotFound();
});

test('a gym can request a demo from the website', function () {
    $this->post(route('website.leads.store'), [
        'name' => 'Ravi Shah', 'phone' => '+91 98765 43210', 'gym_name' => 'Pulse Fitness', 'city' => 'Vadodara', 'branches' => 2,
    ])->assertRedirect(route('website.home').'#demo')->assertSessionHas('demo_sent');

    expect(WebsiteLead::query()->sole())->name->toBe('Ravi Shah')->status->toBe('new')->branches->toBe(2);
    $this->get('/')->assertSee('Our team will call you shortly');
});

test('a demo request needs a name and a valid mobile number', function () {
    $this->post(route('website.leads.store'), ['name' => '', 'phone' => 'call me'])
        ->assertSessionHasErrorsIn('demo', ['name', 'phone']);

    expect(WebsiteLead::query()->count())->toBe(0);
});

test('demo requests filled in by bots are dropped', function () {
    $this->post(route('website.leads.store'), ['name' => 'Bot', 'phone' => '9876543210', 'website' => 'http://spam.test'])
        ->assertRedirect(route('website.home').'#demo');

    expect(WebsiteLead::query()->count())->toBe(0);
});

test('the super admin follows up demo requests', function () {
    $lead = WebsiteLead::factory()->create(['name' => 'Ravi Shah']);
    WebsiteLead::factory()->create(['name' => 'Old Lead', 'status' => 'closed']);

    $this->actingAs($this->admin)->get(route('admin.website.leads.index', ['status' => 'new']))->assertOk()->assertSee('Ravi Shah')->assertDontSee('Old Lead');
    $this->actingAs($this->admin)->get(route('admin.website.index'))->assertSee('1 new');

    $this->actingAs($this->admin)->put(route('admin.website.leads.update', $lead), ['status' => 'contacted', 'notes' => 'Demo on Monday'])->assertSessionHasNoErrors();
    expect($lead->fresh())->status->toBe('contacted')->notes->toBe('Demo on Monday');

    $this->actingAs($this->admin)->put(route('admin.website.leads.update', $lead), ['status' => 'unknown'])->assertSessionHasErrors('status');

    $this->actingAs($this->admin)->delete(route('admin.website.leads.destroy', $lead))->assertRedirect();
    expect(WebsiteLead::query()->find($lead->id))->toBeNull();
});
