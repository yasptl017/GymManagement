<?php

use App\Enums\UserRole;
use App\Jobs\SendLoggedMessage;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\StaffAccessControl;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\MessagingOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');
    Http::preventStrayRequests();
    $this->gym = Gym::factory()->create(['name' => 'Iron Pulse']);
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create();
});

/**
 * A member of the test branch with the given mobile number.
 */
function messagingMember(Branch $branch, string $mobile, string $firstName = 'Asha'): Enquiry
{
    $member = Enquiry::factory()->for($branch)->create(['customer_first_name' => $firstName, 'customer_last_name' => 'Rao', 'country_code' => '+91', 'mobile' => $mobile]);
    Subscription::factory()->create(['branch_id' => $branch->id, 'enquiry_id' => $member->id]);

    return $member;
}

test('SMS settings keep the MSG91 auth key encrypted and never show it', function () {
    $this->actingAs($this->owner)->put(route('gym.sms.settings.update'), ['auth_key' => 'abcdef1234567890', 'sender_id' => 'gymfit', 'automations' => ['birthday', 'on_expiry'], 'templates' => ['birthday' => 'tmplBday01', 'bulk' => '']])
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.sms.settings'));

    $account = MessagingAccount::query()->sole();
    expect($account->credential('auth_key'))->toBe('abcdef1234567890')
        ->and($account->getRawOriginal('credentials'))->not->toContain('abcdef1234567890')
        ->and($account->settings)->toMatchArray(['sender_id' => 'GYMFIT', 'automations' => ['birthday', 'on_expiry'], 'templates' => ['birthday' => 'tmplBday01']]);

    $this->put(route('gym.sms.settings.update'), ['sender_id' => 'GYMFIT'])->assertSessionHasNoErrors();
    expect($account->fresh()->credential('auth_key'))->toBe('abcdef1234567890');
    $this->get(route('gym.sms.settings'))->assertOk()->assertDontSee('abcdef1234567890')->assertSee('7890');
});

test('SMS settings need a six letter sender ID and an auth key', function (array $input, string $error) {
    $this->actingAs($this->owner)->put(route('gym.sms.settings.update'), ['auth_key' => 'abc123', 'sender_id' => 'GYMFIT', ...$input])->assertSessionHasErrors($error);
})->with([
    'short sender ID' => [['sender_id' => 'GYM'], 'sender_id'],
    'digits in sender ID' => [['sender_id' => 'GYM123'], 'sender_id'],
    'no auth key yet' => [['auth_key' => null], 'auth_key'],
    'unknown automation' => [['automations' => ['lottery']], 'automations.0'],
]);

test('the balance page shows the MSG91 credits left', function () {
    MessagingAccount::factory()->for($this->gym)->create();
    Http::fake(['control.msg91.com/api/balance.json*' => Http::response('1234', 200)]);

    $this->actingAs($this->owner)->get(route('gym.sms.balance'))->assertOk()->assertSee('1,234');
    Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), 'type=4'));
});

test('a test SMS is sent straight away and logged', function () {
    MessagingAccount::factory()->for($this->gym)->create(['credentials' => ['auth_key' => 'key123']]);
    Http::fake(['control.msg91.com/api/v5/flow' => Http::response(['type' => 'success', 'message' => 'req-1'])]);

    $this->actingAs($this->owner)->post(route('gym.sms.test'), ['mobile' => '98765 43210', 'template_id' => 'tmplTest'])->assertSessionHasNoErrors()->assertSessionHas('status', 'Test SMS sent to 919876543210.');

    Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader('authkey', 'key123') && $request['template_id'] === 'tmplTest' && $request['recipients'][0]['mobiles'] === '919876543210');
    expect(MessageLog::query()->sole())->toMatchArray(['status' => 'SENT', 'source' => 'TEST', 'provider_message_id' => 'req-1']);
});

test('MSG91 errors are shown and the SMS is marked failed', function () {
    MessagingAccount::factory()->for($this->gym)->create();
    Http::fake(['control.msg91.com/*' => Http::response(['type' => 'error', 'message' => 'Template not approved'])]);

    $this->actingAs($this->owner)->post(route('gym.sms.test'), ['mobile' => '9876543210', 'template_id' => 'tmplTest'])->assertSessionHasErrors(['mobile' => 'The test SMS failed: Template not approved']);
    expect(MessageLog::query()->sole()->status)->toBe('FAILED');
});

test('a bulk SMS is queued once per member number and sent with each first name', function () {
    Queue::fake();
    MessagingAccount::factory()->for($this->gym)->create();
    messagingMember($this->branch, '9876543210', 'Asha');
    messagingMember($this->branch, '9876543210', 'Twin');
    messagingMember($this->branch, '9123456789', 'Vikram');
    Enquiry::factory()->for($this->branch)->create(['mobile' => '9000000000']);
    messagingMember(Branch::factory()->create(), '9555555555');

    $this->actingAs($this->owner)->post(route('gym.sms.bulk.send'), ['audience' => 'members', 'template_id' => 'tmplBulk', 'variables' => ['var1' => '20% off'], 'body' => 'Hi ##name##, renew now and get 20% off.', 'accept_terms' => '1'])
        ->assertRedirect(route('gym.sms.campaigns'))->assertSessionHas('status', 'SMS queued for 2 numbers.');

    Queue::assertPushed(SendLoggedMessage::class, 2);
    $logs = MessageLog::query()->orderBy('id')->get();
    expect($logs->pluck('recipient')->all())->toEqualCanonicalizing(['919876543210', '919123456789'])
        ->and($logs->pluck('batch')->unique())->toHaveCount(1)
        ->and($logs->firstWhere('recipient', '919123456789')->payload)->toBe(['template_id' => 'tmplBulk', 'variables' => ['var1' => '20% off', 'name' => 'Vikram']]);

    $vikram = $logs->firstWhere('recipient', '919123456789');
    Http::fake(['control.msg91.com/api/v5/flow' => Http::response(['type' => 'success', 'message' => 'req-2'])]);
    (new SendLoggedMessage($vikram))->handle();
    Http::assertSent(fn (HttpRequest $request): bool => $request['recipients'][0] === ['mobiles' => '919123456789', 'var1' => '20% off', 'name' => 'Vikram']);
    expect($vikram->fresh()->status)->toBe('SENT');

    $this->get(route('gym.sms.campaigns'))->assertOk()->assertSee('renew now');
});

test('a bulk SMS can go to mobile numbers typed in by hand', function () {
    Queue::fake();
    MessagingAccount::factory()->for($this->gym)->create();

    $this->actingAs($this->owner)->post(route('gym.sms.bulk.send'), ['input_method' => 'manual', 'mobiles' => "9876543210, 9876543210\n9123456789\n12", 'template_id' => 'tmplBulk', 'body' => 'Hi', 'accept_terms' => '1'])
        ->assertSessionHas('status', 'SMS queued for 2 numbers.');

    expect(MessageLog::query()->pluck('recipient')->all())->toEqualCanonicalizing(['919876543210', '919123456789']);
    $this->post(route('gym.sms.bulk.send'), ['input_method' => 'manual', 'mobiles' => '12', 'template_id' => 'tmplBulk', 'body' => 'Hi', 'accept_terms' => '1'])->assertSessionHasErrors('mobiles');
});

test('a bulk message needs the terms accepted, a known group and someone to send to', function () {
    MessagingAccount::factory()->for($this->gym)->create();

    $this->actingAs($this->owner)->post(route('gym.sms.bulk.send'), ['audience' => 'members', 'template_id' => 'tmplBulk', 'body' => 'Hi'])->assertSessionHasErrors('accept_terms');
    $this->post(route('gym.sms.bulk.send'), ['audience' => 'everyone', 'template_id' => 'tmplBulk', 'body' => 'Hi', 'accept_terms' => '1'])->assertSessionHasErrors('audience');
    $this->post(route('gym.sms.bulk.send'), ['audience' => 'members', 'template_id' => 'tmplBulk', 'body' => 'Hi', 'accept_terms' => '1'])->assertSessionHasErrors(['audience' => 'No one in this group has a mobile number.']);
    $this->post(route('gym.whatsapp-gateway.bulk.send'), ['audience' => 'members', 'template_id' => 'tmplBulk', 'body' => 'Hi', 'accept_terms' => '1'])->assertSessionHasErrors('template_id');
});

test('the history counts today\'s messages and resends only failed ones of the gym', function () {
    Queue::fake();
    $failed = MessageLog::factory()->for($this->gym)->failed()->create();
    $sent = MessageLog::factory()->for($this->gym)->create();
    $old = MessageLog::factory()->for($this->gym)->failed()->create(['created_at' => '2026-12-01 09:00:00']);
    $foreign = MessageLog::factory()->failed()->create();

    $this->actingAs($this->owner)->get(route('gym.sms.history'))->assertOk()
        ->assertViewHas('stats', fn (array $stats): bool => $stats['today'] === ['total' => 2, 'success' => 1, 'failed' => 1] && $stats['recent']['total'] === 3);

    $this->post(route('gym.sms.resend'), ['scope' => 'selected', 'ids' => [$failed->id, $sent->id, $foreign->id]])->assertSessionHas('status', '1 failed SMS queued again.');
    expect($failed->fresh()->status)->toBe('QUEUED')->and($sent->fresh()->status)->toBe('SENT')->and($foreign->fresh()->status)->toBe('FAILED');

    $this->post(route('gym.sms.resend'), ['scope' => 'failed'])->assertSessionHas('status', '1 failed SMS queued again.');
    expect($old->fresh()->status)->toBe('QUEUED');
    Queue::assertPushed(SendLoggedMessage::class, 2);
});

test('the whatsapp history has a tab for queued, sent and failed messages with their counts', function () {
    $whatsapp = ['channel' => 'whatsapp', 'provider' => 'ultramsg', 'credits' => 0];
    MessageLog::factory()->for($this->gym)->count(2)->create([...$whatsapp, 'status' => 'QUEUED', 'recipient' => '919000000001']);
    MessageLog::factory()->for($this->gym)->create([...$whatsapp, 'status' => 'SENT', 'recipient' => '919000000002']);
    MessageLog::factory()->for($this->gym)->failed()->create([...$whatsapp, 'recipient' => '919000000003', 'error' => 'This number is not on WhatsApp.']);
    MessageLog::factory()->failed()->create([...$whatsapp, 'recipient' => '919000000009']);

    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.history'))->assertOk()
        ->assertViewHas('statusCounts', ['all' => 4, 'QUEUED' => 2, 'SENT' => 1, 'FAILED' => 1])
        ->assertSee(route('gym.whatsapp-gateway.history', ['status' => 'FAILED']), false);

    $this->get(route('gym.whatsapp-gateway.history', ['status' => 'FAILED']))->assertOk()
        ->assertSee(['919000000003', 'This number is not on WhatsApp.'])
        ->assertDontSee(['919000000001', '919000000002', '919000000009'])
        ->assertViewHas('statusCounts', fn (array $counts): bool => $counts['all'] === 4);
});

test('the QR manager shows the linked phone and serves the QR without the token', function () {
    $this->actingAs($this->owner)->put(route('gym.whatsapp-gateway.credentials'), ['instance_id' => 'instance777', 'token' => 'secrettoken99'])->assertSessionHasNoErrors();
    Http::fake([
        'api.ultramsg.com/instance777/instance/status*' => Http::sequence()->push(['status' => ['accountStatus' => ['status' => 'qr']]])->push(['status' => ['accountStatus' => ['status' => 'authenticated']]]),
        'api.ultramsg.com/instance777/instance/qr*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
        'api.ultramsg.com/instance777/instance/me*' => Http::response(['id' => '917048268687@c.us']),
    ]);

    $this->get(route('gym.whatsapp-gateway.manager'))->assertOk()->assertSee('Scan to link WhatsApp')->assertDontSee('secrettoken99');
    $this->get(route('gym.whatsapp-gateway.qr'))->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent('PNGDATA');
    Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), 'token=secrettoken99'));

    $this->get(route('gym.whatsapp-gateway.manager'))->assertSee('WhatsApp Connected')->assertSee('917048268687');
});

test('third-party WhatsApp bulk messages are personalised and spaced apart', function () {
    Queue::fake();
    MessagingAccount::factory()->ultraMsg()->for($this->gym)->create();
    messagingMember($this->branch, '9876543210', 'Asha');
    messagingMember($this->branch, '9123456789', 'Vikram');

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.bulk.send'), ['audience' => 'members', 'body' => 'Hi {name}, happy new year from {gym}!', 'accept_terms' => '1'])
        ->assertRedirect(route('gym.whatsapp-gateway.history'));

    expect(MessageLog::query()->pluck('body')->all())->toEqualCanonicalizing(['Hi Asha, happy new year from Iron Pulse!', 'Hi Vikram, happy new year from Iron Pulse!']);
    $delays = [];
    Queue::assertPushed(SendLoggedMessage::class, function (SendLoggedMessage $job) use (&$delays): bool {
        $delays[] = $job->delay?->getTimestamp() - now()->getTimestamp();

        return true;
    });
    expect($delays)->toBe([0, 20]);

    $log = MessageLog::query()->firstOrFail();
    Http::fake(['api.ultramsg.com/*/messages/chat' => Http::response(['error' => 'Wrong token'], 401)]);
    (new SendLoggedMessage($log))->handle();
    expect($log->fresh())->toMatchArray(['status' => 'FAILED', 'error' => 'Wrong token']);
});

test('the third-party WhatsApp settings save switches and texts', function () {
    $templates = collect(MessagingOptions::WHATSAPP_TEXTS)->map(fn (string $text): string => $text)->all();

    $this->actingAs($this->owner)->put(route('gym.whatsapp-gateway.settings.update'), ['automations' => ['birthday'], 'templates' => [...$templates, 'birthday' => 'Happy birthday {name}!']])->assertSessionHasNoErrors();
    expect(MessagingAccount::query()->sole()->settings)->toMatchArray(['automations' => ['birthday']])
        ->and(MessagingAccount::query()->sole()->settings['templates']['birthday'])->toBe('Happy birthday {name}!');
    $this->get(route('gym.whatsapp-gateway.settings'))->assertOk()->assertSee('Happy birthday {name}!');
});

test('the super admin saves the Facebook app and gyms log in with it', function () {
    $admin = User::factory()->role(UserRole::SuperAdmin)->create();
    $this->actingAs($this->owner)->get(route('gym.ads-connect.index'))->assertOk()->assertSee('the platform administrator has not set up the Facebook app');
    $this->get(route('gym.ads-connect.connect'))->assertNotFound();

    $this->actingAs($admin)->put(route('admin.facebook-app.update'), ['app_id' => '555000111', 'app_secret' => 'abc123def456'])->assertSessionHasNoErrors();
    $this->get(route('admin.facebook-app.edit'))->assertOk()->assertDontSee('abc123def456')->assertSee(route('gym.ads-connect.callback'));
    $this->actingAs($this->owner)->put(route('admin.facebook-app.update'), ['app_id' => '1'])->assertForbidden();

    $redirect = $this->get(route('gym.ads-connect.connect'))->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($redirect, PHP_URL_QUERY), $query);
    expect($redirect)->toStartWith('https://www.facebook.com/v21.0/dialog/oauth')->and($query['client_id'])->toBe('555000111')->and($query['scope'])->toContain('ads_read');

    $this->get(route('gym.ads-connect.callback', ['state' => 'forged', 'code' => 'abc']))->assertRedirect(route('gym.ads-connect.index'))->assertSessionHasErrors('facebook');

    Http::fake([
        'graph.facebook.com/v21.0/oauth/access_token*' => Http::sequence()->push(['access_token' => 'short-token'])->push(['access_token' => 'long-token']),
        'graph.facebook.com/v21.0/me?*' => Http::response(['id' => '1', 'name' => 'Asha Owner']),
        'graph.facebook.com/v21.0/me/accounts*' => Http::response(['data' => [['id' => '9001', 'name' => 'Iron Pulse Page', 'access_token' => 'page-token']]]),
    ]);
    $redirect = $this->get(route('gym.ads-connect.connect'))->headers->get('Location');
    parse_str((string) parse_url($redirect, PHP_URL_QUERY), $query);
    $this->get(route('gym.ads-connect.callback', ['state' => $query['state'], 'code' => 'login-code']))->assertRedirect(route('gym.ads-connect.index'))->assertSessionHas('status', 'Facebook connected.');

    $account = MessagingAccount::query()->where('provider', 'facebook')->sole();
    expect($account->gym_id)->toBe($this->gym->id)->and($account->credential('user_token'))->toBe('long-token')->and($account->credentials['page_tokens'])->toBe(['9001' => 'page-token']);

    Http::fake([
        'graph.facebook.com/v21.0/9001/subscribed_apps' => Http::response(['success' => true]),
        'graph.facebook.com/v21.0/me/adaccounts*' => Http::response(['data' => [['id' => 'act_42', 'name' => 'Main Ads']]]),
        'graph.facebook.com/v21.0/act_42/insights*' => Http::response(['data' => [['campaign_name' => 'New Year Offer', 'reach' => '5400', 'spend' => '1200.50']]]),
    ]);
    $this->post(route('gym.ads-connect.subscribe', '9001'))->assertSessionHas('status', 'Page subscribed to lead forms.');
    Http::assertSent(fn (HttpRequest $request): bool => str_ends_with($request->url(), '9001/subscribed_apps') && $request['access_token'] === 'page-token');
    $this->post(route('gym.ads-connect.subscribe', '777'))->assertNotFound();

    $this->get(route('gym.ads-connect.index'))->assertOk()->assertSee('Subscribed')->assertSeeInOrder(['New Year Offer', '5400', '1200.50'])->assertDontSee('long-token')->assertDontSee('page-token');
});

test('staff need broadcast access for SMS, third-party WhatsApp and Ads Connect', function () {
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['members.view']]]);

    $this->actingAs($staff)->get(route('gym.sms.settings'))->assertForbidden();
    $this->get(route('gym.whatsapp-gateway.manager'))->assertForbidden();
    $this->get(route('gym.ads-connect.index'))->assertForbidden();
});

test('saved SMS templates are listed on settings and offered on the bulk page until removed', function () {
    MessagingAccount::factory()->for($this->gym)->create();

    $this->actingAs($this->owner)->post(route('gym.sms.templates.store'), ['template_name' => 'Renewal Offer', 'template_route' => 'promotional', 'template_id' => 'tmplRenew01', 'template_body' => 'Hi ##name##, renew today.'])
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.sms.settings'));
    $this->put(route('gym.sms.settings.update'), ['sender_id' => 'GYMFIT'])->assertSessionHasNoErrors();

    $library = MessagingAccount::query()->sole()->settings['library'];
    expect($library)->toHaveCount(1)->and(array_values($library)[0])->toBe(['name' => 'Renewal Offer', 'route' => 'promotional', 'template_id' => 'tmplRenew01', 'body' => 'Hi ##name##, renew today.']);
    $this->get(route('gym.sms.settings'))->assertSeeInOrder(['SMS Template List', 'Promotional - Renewal Offer', 'tmplRenew01']);
    $this->get(route('gym.sms.bulk'))->assertOk()->assertSee('Promotional - Renewal Offer')->assertSee('tmplRenew01');

    $this->delete(route('gym.sms.templates.destroy', array_key_first($library)))->assertRedirect(route('gym.sms.settings'));
    expect(MessagingAccount::query()->sole()->settings['library'])->toBe([]);
    $this->delete(route('gym.sms.templates.destroy', array_key_first($library)))->assertNotFound();
});

test('an SMS template needs a valid route and template ID', function (array $input, string $error) {
    $this->actingAs($this->owner)->post(route('gym.sms.templates.store'), ['template_name' => 'Offer', 'template_route' => 'promotional', 'template_id' => 'tmpl01', 'template_body' => 'Hi', ...$input])->assertSessionHasErrors($error);
})->with([
    'unknown route' => [['template_route' => 'international'], 'template_route'],
    'id with symbols' => [['template_id' => 'tmpl-01'], 'template_id'],
    'missing body' => [['template_body' => ''], 'template_body'],
]);

test('a bulk SMS can go to star trainers or active staff only', function (string $audience, array $expected) {
    Queue::fake();
    MessagingAccount::factory()->for($this->gym)->create();
    $trainer = fn (array $attributes): TrainerProfile => TrainerProfile::factory()->for($this->branch)->create(['user_id' => User::factory()->role(UserRole::Trainer)->create(['gym_id' => $this->gym->id]), ...$attributes]);
    $trainer(['mobile' => '9811111111', 'is_star' => true]);
    $trainer(['mobile' => '9822222222']);
    $trainer(['mobile' => '9833333333', 'is_star' => true, 'deactivated_at' => now()]);

    $this->actingAs($this->owner)->post(route('gym.sms.bulk.send'), ['audience' => $audience, 'template_id' => 'tmplBulk', 'body' => 'Hi', 'accept_terms' => '1'])->assertSessionHasNoErrors();

    expect(MessageLog::query()->pluck('recipient')->sort()->values()->all())->toBe($expected);
})->with([
    'star trainers' => ['star_trainers', ['919811111111']],
    'active trainers' => ['active_trainers', ['919811111111', '919822222222']],
    'inactive trainers' => ['inactive_trainers', ['919833333333']],
]);
