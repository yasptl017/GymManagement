<?php

use App\Mail\ClientMessageMail;
use App\Models\AppNotification;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MemberFeedback;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');
    Queue::fake();
    $this->gym = Gym::factory()->create(['name' => 'Red Cross']);
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
    $this->asha = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Asha', 'customer_last_name' => 'Patel', 'gender' => 'female', 'status' => 'converted', 'country_code' => '+91', 'mobile' => '9000000001']);
    $this->ravi = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Ravi', 'customer_last_name' => 'Shah', 'gender' => 'male', 'status' => 'converted', 'country_code' => '+91', 'mobile' => '9000000002']);
});

test('the feedback listing filters answers and averages the ratings', function () {
    MemberFeedback::factory()->for($this->asha, 'member')->create(['rating' => 5]);
    MemberFeedback::factory()->for($this->ravi, 'member')->create(['rating' => 2]);
    MemberFeedback::factory()->for($this->ravi, 'member')->text()->create(['answer' => 'More cardio machines please']);
    MemberFeedback::factory()->for($this->asha, 'member')->create(['rating' => 1, 'submitted_at' => now()->subDays(40)]);
    MemberFeedback::factory()->create(['answer' => null, 'rating' => 3]);

    $this->actingAs($this->owner)->get(route('gym.members.feedback'))
        ->assertOk()
        ->assertSee(['Total Feedback: <span class="tabular-nums">3</span>', 'Average Rating: <span class="tabular-nums">3.5 / 5</span>', 'More cardio machines please'], false);

    $this->actingAs($this->owner)->get(route('gym.members.feedback', ['gender' => 'female']))
        ->assertOk()
        ->assertSee('Average Rating: <span class="tabular-nums">5.0 / 5</span>', false)
        ->assertDontSee('Ravi Shah');

    $this->actingAs($this->owner)->get(route('gym.members.feedback', ['question_type' => 'text']))
        ->assertSee('Average Rating: <span class="tabular-nums">—</span>', false)
        ->assertSee('More cardio machines please');
});

test('selected clients get one app notification', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.client-messages.store'), ['channel' => 'notification', 'ids' => [$this->asha->id, $this->ravi->id, $this->asha->id], 'title' => 'Thanks', 'message' => 'Thanks for your feedback'])
        ->assertSessionHas('status', 'Notification sent to 2 clients. They see it once they install your app.');

    $notification = AppNotification::query()->sole();
    expect($notification->user_group)->toBe('selected_clients')
        ->and($notification->recipient_count)->toBe(2)
        ->and($notification->recipients()->pluck('enquiries.id')->sort()->values()->all())->toBe([$this->asha->id, $this->ravi->id]);
});

test('sms to selected clients needs the msg91 key and a template, then is queued', function () {
    $payload = ['channel' => 'sms', 'ids' => [$this->asha->id, $this->ravi->id], 'template_id' => 'tmpl1', 'message' => 'Hi {name}'];

    $this->actingAs($this->owner)->post(route('gym.client-messages.store'), $payload)->assertSessionHasErrors('message');
    $this->actingAs($this->owner)->post(route('gym.client-messages.store'), [...$payload, 'template_id' => ''])->assertSessionHasErrors('template_id');

    MessagingAccount::factory()->for($this->gym)->create();
    $this->actingAs($this->owner)->post(route('gym.client-messages.store'), $payload)->assertSessionHas('status', 'SMS queued for 2 numbers.');

    $logs = MessageLog::query()->orderBy('id')->get();
    expect($logs->pluck('body')->all())->toBe(['Hi Asha', 'Hi Ravi'])
        ->and($logs->pluck('source')->unique()->all())->toBe(['MANUAL'])
        ->and($logs[0]->payload['template_id'])->toBe('tmpl1');
});

test('whatsapp without a linked number opens one client in whatsapp and refuses several', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.client-messages.store'), ['channel' => 'whatsapp', 'enquiry_id' => $this->asha->id, 'message' => 'Hi {name} from {gym}'])
        ->assertRedirect('https://wa.me/919000000001?text='.rawurlencode('Hi Asha from Red Cross'));

    $this->actingAs($this->owner)
        ->post(route('gym.client-messages.store'), ['channel' => 'whatsapp', 'ids' => [$this->asha->id, $this->ravi->id], 'message' => 'Hi'])
        ->assertSessionHasErrors('message');
    expect(MessageLog::query()->count())->toBe(0);
});

test('whatsapp through a linked number is queued for every selected client', function () {
    MessagingAccount::factory()->for($this->gym)->ultraMsg()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.client-messages.store'), ['channel' => 'whatsapp', 'ids' => [$this->asha->id, $this->ravi->id], 'message' => 'Hi {name}'])
        ->assertSessionHas('status', 'WhatsApp queued for 2 numbers.');

    expect(MessageLog::query()->where('channel', 'whatsapp')->count())->toBe(2);
});

test('clients of another gym cannot be messaged', function () {
    $foreign = Enquiry::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.client-messages.store'), ['channel' => 'notification', 'ids' => [$this->asha->id, $foreign->id], 'title' => 'Hi', 'message' => 'Hi'])
        ->assertNotFound();
    expect(AppNotification::query()->count())->toBe(0);
});

test('send email reaches only the selected clients with an email address', function () {
    Mail::fake();
    $this->asha->update(['customer_email' => 'asha@example.com']);
    $this->ravi->update(['customer_email' => null]);

    $this->actingAs($this->owner)
        ->post(route('gym.client-messages.store'), ['channel' => 'email', 'ids' => [$this->asha->id, $this->ravi->id], 'title' => 'New batch timings', 'message' => 'Morning batch now starts at 6.'])
        ->assertSessionHas('status', 'Email sent to 1 client.');

    Mail::assertQueued(ClientMessageMail::class, fn (ClientMessageMail $mail): bool => $mail->hasTo('asha@example.com') && $mail->emailSubject === 'New batch timings');
    Mail::assertQueuedCount(1);

    $this->post(route('gym.client-messages.store'), ['channel' => 'email', 'ids' => [$this->ravi->id], 'message' => 'Hi'])->assertSessionHasErrors('title');
    $this->post(route('gym.client-messages.store'), ['channel' => 'email', 'ids' => [$this->ravi->id], 'title' => 'Hi', 'message' => 'Hi'])->assertSessionHasErrors('message');
});
