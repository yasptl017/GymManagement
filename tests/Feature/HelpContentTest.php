<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Faq;
use App\Models\Gym;
use App\Models\StaffAccessControl;
use App\Models\TutorialVideo;
use App\Models\User;
use App\Support\HelpOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->role(UserRole::SuperAdmin)->create();
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
});

test('the super admin adds, edits and deletes a tutorial video', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.tutorials.store'), [
            'title' => 'How To Freeze Members Subscription?', 'description' => 'Freeze a plan.', 'video_url' => 'https://youtu.be/VVadUkzwVrk',
            'category' => 'software', 'tags' => 'Gym, Software , Gym', 'sort_order' => 2, 'is_active' => '1',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.tutorials.index'));

    $video = TutorialVideo::query()->sole();
    expect($video)->toMatchArray(['title' => 'How To Freeze Members Subscription?', 'tags' => ['Gym', 'Software'], 'sort_order' => 2, 'is_active' => true])
        ->and($video->embed_url)->toBe('https://www.youtube.com/embed/VVadUkzwVrk');

    $this->put(route('admin.tutorials.update', $video), ['title' => 'Freeze a plan', 'video_url' => $video->video_url, 'category' => 'app'])
        ->assertSessionHasNoErrors();
    expect($video->fresh())->toMatchArray(['title' => 'Freeze a plan', 'category' => 'app', 'is_active' => false, 'sort_order' => 0]);

    $this->get(route('admin.tutorials.index', ['edit' => $video->id]))->assertOk()->assertSee('Edit Tutorial Video')->assertSee('Freeze a plan');

    $this->delete(route('admin.tutorials.destroy', $video))->assertRedirect();
    expect(TutorialVideo::query()->count())->toBe(0);
});

test('a tutorial video must be a playable YouTube, Google Drive or Vimeo link', function (string $url) {
    $this->actingAs($this->admin)
        ->post(route('admin.tutorials.store'), ['title' => 'Video', 'video_url' => $url, 'category' => 'software'])
        ->assertSessionHasErrors('video_url');
})->with(['https://evil.example/watch?v=abc123', 'http://www.youtube.com/watch?v=VVadUkzwVrk', 'https://www.youtube.com/watch', 'javascript:alert(1)']);

test('video links become player addresses', function (string $url, string $embed) {
    expect(HelpOptions::embedUrl($url))->toBe($embed);
})->with([
    ['https://www.youtube.com/watch?v=VVadUkzwVrk&t=10', 'https://www.youtube.com/embed/VVadUkzwVrk'],
    ['https://www.youtube.com/embed/zucwjqNCzb4', 'https://www.youtube.com/embed/zucwjqNCzb4'],
    ['https://drive.google.com/file/d/1VnUguNego27-nu7c/view?usp=sharing', 'https://drive.google.com/file/d/1VnUguNego27-nu7c/preview'],
    ['https://vimeo.com/123456789', 'https://player.vimeo.com/video/123456789'],
]);

test('the super admin manages FAQs, and a module must belong to the product', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.faqs.store'), ['product' => 'admin-dashboard', 'module' => 'Memberships', 'question' => 'How to create PT membership?', 'answer' => "1. Go to Memberships.\n2. Save.", 'is_active' => '1'])
        ->assertSessionHasNoErrors();
    $faq = Faq::query()->sole();

    $this->put(route('admin.faqs.update', $faq), ['product' => 'customer-app', 'module' => 'Memberships', 'question' => 'Q', 'answer' => 'A'])
        ->assertSessionHasErrors('module');
    $this->put(route('admin.faqs.update', $faq), ['product' => 'customer-app', 'module' => 'OTP Issue', 'question' => 'Not getting OTP?', 'answer' => 'Check the number.', 'video_url' => 'https://youtube.com/embed/safuBK_2lOo', 'is_active' => '1'])
        ->assertSessionHasNoErrors();
    expect($faq->fresh())->toMatchArray(['product' => 'customer-app', 'module' => 'OTP Issue', 'video_url' => 'https://youtube.com/embed/safuBK_2lOo']);

    $this->get(route('admin.faqs.index', ['product' => 'customer-app']))->assertOk()->assertSee('Not getting OTP?');
    $this->delete(route('admin.faqs.destroy', $faq))->assertRedirect();
    expect(Faq::query()->count())->toBe(0);
});

test('only the super admin manages help content', function () {
    $video = TutorialVideo::factory()->create();

    $this->actingAs($this->owner)->get(route('admin.tutorials.index'))->assertForbidden();
    $this->post(route('admin.faqs.store'), ['product' => 'admin-dashboard', 'module' => 'Enquiry', 'question' => 'Q', 'answer' => 'A'])->assertForbidden();
    $this->delete(route('admin.tutorials.destroy', $video))->assertForbidden();
    expect(Faq::query()->count())->toBe(0)->and($video->fresh())->not->toBeNull();
});

test('gyms see active tutorial videos, searchable and by category', function () {
    TutorialVideo::factory()->create(['title' => 'Freeze a subscription', 'category' => 'software', 'sort_order' => 2]);
    TutorialVideo::factory()->create(['title' => 'Scan the QR in the app', 'category' => 'app', 'sort_order' => 1]);
    TutorialVideo::factory()->hidden()->create(['title' => 'Draft video']);

    $this->actingAs($this->owner)
        ->get(route('gym.help.tutorials'))
        ->assertOk()
        ->assertSeeInOrder(['Scan the QR in the app', 'Freeze a subscription'])
        ->assertDontSee('Draft video')
        ->assertSee('https://www.youtube.com/embed/', false);

    $this->get(route('gym.help.tutorials', ['category' => 'app']))->assertSee('Scan the QR in the app')->assertDontSee('Freeze a subscription');
    $this->get(route('gym.help.tutorials', ['search' => 'freeze']))->assertSee('Freeze a subscription')->assertDontSee('Scan the QR in the app');
});

test('gyms browse a product\'s FAQs by module and search all FAQs', function () {
    Faq::factory()->create(['product' => 'admin-dashboard', 'module' => 'Memberships', 'question' => 'How to create PT membership?', 'answer' => "Step one\nStep two"]);
    Faq::factory()->create(['product' => 'admin-dashboard', 'module' => 'Enquiry', 'question' => 'How to add an enquiry?']);
    Faq::factory()->create(['product' => 'trainer-app', 'module' => 'Workout Plan', 'question' => 'How to log a workout?']);
    Faq::factory()->hidden()->create(['product' => 'admin-dashboard', 'module' => 'Memberships', 'question' => 'Hidden question']);

    $this->actingAs($this->owner)
        ->get(route('gym.help.faqs', 'admin-dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Enquiry', '1 question', 'Memberships', '1 question'])
        ->assertDontSee('How to create PT membership?');

    $this->get(route('gym.help.faqs', ['admin-dashboard', 'module' => 'Memberships']))
        ->assertSee('How to create PT membership?')
        ->assertSee('Step one<br />', false)
        ->assertDontSee('How to add an enquiry?')
        ->assertDontSee('Hidden question');

    $this->get(route('gym.help.faqs', 'unknown-product'))->assertNotFound();

    $this->get(route('gym.help.faqs.all'))->assertOk()->assertSeeInOrder(['Admin Dashboard', 'How to', 'Trainer Application', 'How to log a workout?']);
    $this->get(route('gym.help.faqs.all', ['search' => 'Trainer Application']))->assertSee('How to log a workout?')->assertDontSee('How to add an enquiry?');
});

test('staff can open the help pages and see them in the sidebar', function () {
    $branch = Branch::factory()->for($this->gym)->create();
    $staff = gymStaff($this->gym, [$branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => []], 'menu_access' => ['receptionist' => []]]);

    $this->actingAs($staff)->get(route('gym.help.tutorials'))->assertOk()->assertSee(route('gym.help.faqs.all'), false);
    $this->get(route('gym.help.faqs', 'customer-app'))->assertOk();
});
