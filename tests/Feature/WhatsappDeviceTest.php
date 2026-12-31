<?php

use App\Jobs\SendLoggedMessage;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappDevice;
use App\Support\WhatsappServer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-30 11:00:00', 'Asia/Kolkata'));
    Http::preventStrayRequests();
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
});

/**
 * The super admin's WhatsApp server at https://wa.example.test.
 */
function freeWhatsappServer(): MessagingAccount
{
    return MessagingAccount::factory()->create(['gym_id' => null, 'provider' => WhatsappServer::PROVIDER, 'credentials' => ['admin_token' => 'admin-secret-1'], 'settings' => ['base_url' => 'https://wa.example.test']]);
}

/**
 * The gym's third-party WhatsApp account with no UltraMsg instance, only room for its own phones.
 */
function ownPhonesAccount(Gym $gym): MessagingAccount
{
    return MessagingAccount::factory()->for($gym)->create(['provider' => 'ultramsg', 'credentials' => [], 'settings' => []]);
}

function queuedWhatsapp(Gym $gym): MessageLog
{
    return MessageLog::factory()->for($gym)->create(['channel' => 'whatsapp', 'provider' => 'ultramsg', 'recipient' => '919876543210', 'body' => 'Your plan ends tomorrow.', 'status' => 'QUEUED', 'credits' => 0]);
}

test('the super admin saves the WhatsApp server only after it accepts the admin token', function () {
    $admin = User::factory()->superAdmin()->create();
    Http::fake(['wa.example.test/admin/users' => Http::sequence()->push(['code' => 401, 'error' => 'unauthorized', 'success' => false], 401)->push(['code' => 200, 'data' => [], 'success' => true])]);

    $this->actingAs($admin)->put(route('admin.whatsapp-server.update'), ['mode' => 'server', 'base_url' => 'https://wa.example.test/', 'admin_token' => 'wrong-token'])
        ->assertSessionHasErrors('admin_token')->assertSessionMissing('_old_input.admin_token');
    expect(MessagingAccount::query()->where('provider', WhatsappServer::PROVIDER)->exists())->toBeFalse();

    $this->put(route('admin.whatsapp-server.update'), ['mode' => 'server', 'base_url' => 'https://wa.example.test/', 'admin_token' => 'admin-secret-1'])
        ->assertSessionHasNoErrors()->assertRedirect(route('admin.whatsapp-server.edit'));

    $server = MessagingAccount::for(null, WhatsappServer::PROVIDER);
    expect($server->setting('base_url'))->toBe('https://wa.example.test')
        ->and($server->credential('admin_token'))->toBe('admin-secret-1')
        ->and($server->getRawOriginal('credentials'))->not->toContain('admin-secret-1');
    Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader('Authorization', 'admin-secret-1'));
    $this->get(route('admin.whatsapp-server.edit'))->assertOk()->assertDontSee('admin-secret-1');
});

test('only the super admin can open the WhatsApp server settings', function () {
    $this->actingAs($this->owner)->get(route('admin.whatsapp-server.edit'))->assertForbidden();
});

test('gyms are told free WhatsApp is not available until the server is set up', function () {
    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.devices.index'))->assertOk()->assertSee('Not available yet');
    $this->post(route('gym.whatsapp-gateway.devices.store'), ['name' => 'Reception', 'daily_limit' => 50])->assertNotFound();
});

test('adding a phone creates its server user and serves its QR code without the token', function () {
    freeWhatsappServer();
    Http::fake([
        'wa.example.test/admin/users' => Http::response(['code' => 200, 'data' => ['id' => 'abc123'], 'success' => true]),
        'wa.example.test/session/connect' => Http::response(['code' => 200, 'data' => ['details' => 'Connected!'], 'success' => true]),
        'wa.example.test/session/qr' => Http::response(['code' => 200, 'data' => ['QRCode' => 'data:image/png;base64,'.base64_encode("\x89PNGqr")], 'success' => true]),
        'wa.example.test/session/status' => Http::response(['code' => 200, 'data' => ['Connected' => true, 'LoggedIn' => false], 'success' => true]),
    ]);

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.devices.store'), ['name' => 'Reception phone', 'daily_limit' => 40])
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.whatsapp-gateway.devices.index'));

    $device = WhatsappDevice::query()->sole();
    expect($device)->toMatchArray(['name' => 'Reception phone', 'daily_limit' => 40, 'gateway_user_id' => 'abc123', 'status' => 'pending'])
        ->and($device->account->gym_id)->toBe($this->gym->id)
        ->and($device->getRawOriginal('token'))->not->toBe($device->token);
    Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://wa.example.test/admin/users' && $request['token'] === $device->token);

    $this->get(route('gym.whatsapp-gateway.devices.index'))->assertOk()->assertSee('Waiting for QR scan')->assertDontSee($device->token);
    $this->get(route('gym.whatsapp-gateway.devices.qr', $device))->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent("\x89PNGqr");
    Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://wa.example.test/session/qr' && $request->hasHeader('token', $device->token));
});

test('the phones page shows a phone as connected once its QR code is scanned', function () {
    freeWhatsappServer();
    $device = WhatsappDevice::factory()->pending()->for(ownPhonesAccount($this->gym), 'account')->create();
    Http::fake(['wa.example.test/session/status' => Http::response(['code' => 200, 'data' => ['Connected' => true, 'LoggedIn' => true, 'Jid' => '917048268687:12@s.whatsapp.net'], 'success' => true])]);

    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.devices.index'))->assertOk()->assertSee('+917048268687');

    expect($device->fresh())->toMatchArray(['status' => 'connected', 'phone' => '917048268687']);
});

test('a gym can link at most ten phones', function () {
    freeWhatsappServer();
    WhatsappDevice::factory()->count(WhatsappDevice::MAX_PER_ACCOUNT)->for(ownPhonesAccount($this->gym), 'account')->create();

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.devices.store'), ['name' => 'One more', 'daily_limit' => 50])->assertSessionHasErrors('name');
    expect(WhatsappDevice::query()->count())->toBe(WhatsappDevice::MAX_PER_ACCOUNT);
});

test('a phone daily limit must be between 1 and 1000', function (int $limit) {
    freeWhatsappServer();

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.devices.store'), ['name' => 'Reception', 'daily_limit' => $limit])->assertSessionHasErrors('daily_limit');
})->with([0, 1001]);

test('a phone limit and switch can be changed', function () {
    $device = WhatsappDevice::factory()->for(ownPhonesAccount($this->gym), 'account')->create();

    $this->actingAs($this->owner)->put(route('gym.whatsapp-gateway.devices.update', $device), ['name' => 'Owner phone', 'daily_limit' => 80, 'is_active' => '0'])->assertSessionHasNoErrors();

    expect($device->fresh())->toMatchArray(['name' => 'Owner phone', 'daily_limit' => 80, 'is_active' => false]);
});

test('another gym cannot see, change or remove a phone', function (string $method, string $route) {
    $device = WhatsappDevice::factory()->for(ownPhonesAccount(Gym::factory()->create()), 'account')->create();

    $this->actingAs($this->owner)->{$method}(route($route, $device), ['name' => 'Taken', 'daily_limit' => 10, 'is_active' => '1'])->assertNotFound();
    expect($device->fresh())->not->toBeNull()->name->not->toBe('Taken');
})->with([
    'update' => ['put', 'gym.whatsapp-gateway.devices.update'],
    'qr' => ['get', 'gym.whatsapp-gateway.devices.qr'],
    'logout' => ['post', 'gym.whatsapp-gateway.devices.logout'],
    'remove' => ['delete', 'gym.whatsapp-gateway.devices.destroy'],
]);

test('removing a phone logs it out and deletes it on the server', function () {
    freeWhatsappServer();
    $device = WhatsappDevice::factory()->for(ownPhonesAccount($this->gym), 'account')->create(['gateway_user_id' => '77']);
    Http::fake(['wa.example.test/session/logout' => Http::response(['code' => 200, 'success' => true]), 'wa.example.test/admin/users/77' => Http::response(['code' => 200, 'success' => true])]);

    $this->actingAs($this->owner)->delete(route('gym.whatsapp-gateway.devices.destroy', $device))->assertRedirect(route('gym.whatsapp-gateway.devices.index'));

    expect(WhatsappDevice::query()->exists())->toBeFalse();
    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'DELETE' && $request->url() === 'https://wa.example.test/admin/users/77');
});

test('a message goes from the least used phone that still has room today', function () {
    freeWhatsappServer();
    $account = ownPhonesAccount($this->gym);
    $full = WhatsappDevice::factory()->for($account, 'account')->sentToday(50)->create();
    $busy = WhatsappDevice::factory()->for($account, 'account')->sentToday(30)->create();
    $quiet = WhatsappDevice::factory()->for($account, 'account')->sentToday(5)->create();
    WhatsappDevice::factory()->for($account, 'account')->create(['is_active' => false]);
    Http::fake(['wa.example.test/chat/send/text' => Http::response(['code' => 200, 'data' => ['Details' => 'Sent', 'Id' => 'MSG1'], 'success' => true])]);
    $log = queuedWhatsapp($this->gym);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh())->toMatchArray(['status' => 'SENT', 'whatsapp_device_id' => $quiet->id, 'provider_message_id' => 'MSG1', 'error' => null])
        ->and($quiet->fresh()->sentToday())->toBe(6)
        ->and($busy->fresh()->sentToday())->toBe(30)
        ->and($full->fresh()->sentToday())->toBe(50);
    Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader('token', $quiet->token) && $request['Phone'] === '919876543210' && $request['Body'] === 'Your plan ends tomorrow.');
});

test('a receipt message goes from a phone as a pdf document with the message as caption', function () {
    freeWhatsappServer();
    $device = WhatsappDevice::factory()->for(ownPhonesAccount($this->gym), 'account')->create();
    $subscription = Subscription::factory()->create(['branch_id' => Branch::factory()->for($this->gym)->create()->id]);
    Http::fake(['wa.example.test/chat/send/document' => Http::response(['code' => 200, 'data' => ['Id' => 'DOC1'], 'success' => true])]);
    $log = queuedWhatsapp($this->gym);
    $log->update(['payload' => ['document' => ['type' => 'subscription-receipt', 'subscription_id' => $subscription->id]]]);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh())->toMatchArray(['status' => 'SENT', 'whatsapp_device_id' => $device->id, 'provider_message_id' => 'DOC1']);
    Http::assertSent(fn (HttpRequest $request): bool => $request['Phone'] === '919876543210' && $request['Caption'] === 'Your plan ends tomorrow.'
        && $request['FileName'] === 'Receipt-'.$subscription->invoice_number.'.pdf'
        && str_starts_with(base64_decode(str_replace('data:application/octet-stream;base64,', '', $request['Document'])), '%PDF'));
});

test('a phone used yesterday starts the day with its full limit', function () {
    freeWhatsappServer();
    $device = WhatsappDevice::factory()->for(ownPhonesAccount($this->gym), 'account')->create(['daily_limit' => 1, 'sent_on' => '2026-12-29', 'sent_today' => 1]);
    Http::fake(['wa.example.test/chat/send/text' => Http::response(['code' => 200, 'data' => ['Id' => 'MSG2'], 'success' => true])]);
    $log = queuedWhatsapp($this->gym);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh()->status)->toBe('SENT')->and($device->fresh())->sent_today->toBe(1)->sent_on->toDateString()->toBe('2026-12-30');
});

test('a phone that went offline is marked disconnected and the next phone sends', function () {
    freeWhatsappServer();
    $account = ownPhonesAccount($this->gym);
    $offline = WhatsappDevice::factory()->for($account, 'account')->create();
    $backup = WhatsappDevice::factory()->for($account, 'account')->sentToday(10)->create();
    Http::fake(['wa.example.test/chat/send/text' => function (HttpRequest $request) use ($offline) {
        return $request->hasHeader('token', $offline->token)
            ? Http::response(['code' => 500, 'error' => 'no session', 'success' => false], 500)
            : Http::response(['code' => 200, 'data' => ['Id' => 'MSG3'], 'success' => true]);
    }]);
    $log = queuedWhatsapp($this->gym);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh())->toMatchArray(['status' => 'SENT', 'whatsapp_device_id' => $backup->id])
        ->and($offline->fresh()->status)->toBe('disconnected');
});

test('a phone waiting for its QR scan is checked and used once it is linked', function () {
    freeWhatsappServer();
    $device = WhatsappDevice::factory()->pending()->for(ownPhonesAccount($this->gym), 'account')->create();
    Http::fake([
        'wa.example.test/session/status' => Http::response(['code' => 200, 'data' => ['Connected' => true, 'LoggedIn' => true, 'Jid' => '917048268687:3@s.whatsapp.net'], 'success' => true]),
        'wa.example.test/chat/send/text' => Http::response(['code' => 200, 'data' => ['Id' => 'MSG4'], 'success' => true]),
    ]);
    $log = queuedWhatsapp($this->gym);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh()->status)->toBe('SENT')->and($device->fresh())->toMatchArray(['status' => 'connected', 'phone' => '917048268687']);
});

test('a message fails when none of the phones is linked', function () {
    freeWhatsappServer();
    WhatsappDevice::factory()->pending()->for(ownPhonesAccount($this->gym), 'account')->create();
    Http::fake(['wa.example.test/session/status' => Http::response(['code' => 200, 'data' => ['Connected' => false, 'LoggedIn' => false], 'success' => true])]);
    $log = queuedWhatsapp($this->gym);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh())->status->toBe('FAILED')->error->toContain('None of your linked phones is connected');
});

test('a gateway error for the message itself fails it without trying other phones', function () {
    freeWhatsappServer();
    $account = ownPhonesAccount($this->gym);
    WhatsappDevice::factory()->count(2)->for($account, 'account')->create();
    Http::fake(['wa.example.test/chat/send/text' => Http::response(['code' => 400, 'error' => 'invalid phone number', 'success' => false], 400)]);
    $log = queuedWhatsapp($this->gym);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh())->toMatchArray(['status' => 'FAILED', 'error' => 'invalid phone number']);
    Http::assertSentCount(1);
});

test('when every phone has reached its daily limit the message waits until tomorrow morning', function () {
    freeWhatsappServer();
    $account = ownPhonesAccount($this->gym);
    WhatsappDevice::factory()->for($account, 'account')->sentToday(50)->create();
    WhatsappDevice::factory()->for($account, 'account')->create(['daily_limit' => 20, 'sent_on' => WhatsappDevice::today(), 'sent_today' => 20]);
    $first = queuedWhatsapp($this->gym);
    $second = queuedWhatsapp($this->gym);
    Queue::fake([SendLoggedMessage::class]);

    (new SendLoggedMessage($first))->handle();
    (new SendLoggedMessage($second))->handle();

    expect($first->fresh())->status->toBe('QUEUED')->error->toContain('goes out tomorrow');
    $tomorrowMorning = Carbon::parse('2026-12-31 09:00:00', 'Asia/Kolkata')->getTimestamp();
    $delays = [];
    Queue::assertPushed(SendLoggedMessage::class, function (SendLoggedMessage $job) use (&$delays): bool {
        $delays[$job->log->id] = $job->delay->getTimestamp();

        return true;
    });
    expect($delays)->toBe([$first->id => $tomorrowMorning, $second->id => $tomorrowMorning + 20]);
    Http::assertNothingSent();
});

test('linked phones alone are enough to send bulk WhatsApp', function () {
    freeWhatsappServer();
    WhatsappDevice::factory()->for(ownPhonesAccount($this->gym), 'account')->create();
    $branch = Branch::factory()->for($this->gym)->create();
    Enquiry::factory()->for($branch)->create(['country_code' => '+91', 'mobile' => '9876543210']);
    Queue::fake([SendLoggedMessage::class]);

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.bulk.send'), ['audience' => 'enquiries', 'body' => 'Hello {name}', 'accept_terms' => '1'])
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.whatsapp-gateway.history'));

    Queue::assertPushed(SendLoggedMessage::class, 1);
});

test('a branch login sends from its own phones, not the gym owner\'s', function () {
    freeWhatsappServer();
    $branch = Branch::factory()->for($this->gym)->create();
    $gymPhone = WhatsappDevice::factory()->for(ownPhonesAccount($this->gym), 'account')->create();
    $branchAccount = MessagingAccount::factory()->for($this->gym)->create(['provider' => 'ultramsg', 'branch_id' => $branch->id, 'credentials' => [], 'settings' => []]);
    $branchPhone = WhatsappDevice::factory()->for($branchAccount, 'account')->create();
    Http::fake(['wa.example.test/chat/send/text' => Http::response(['code' => 200, 'data' => ['Id' => 'MSG5'], 'success' => true])]);
    $log = queuedWhatsapp($this->gym);
    $log->update(['branch_id' => $branch->id]);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh()->whatsapp_device_id)->toBe($branchPhone->id)->not->toBe($gymPhone->id);
});

test('the WhatsApp history shows which phone sent each message', function () {
    $device = WhatsappDevice::factory()->for(ownPhonesAccount($this->gym), 'account')->create(['name' => 'Front desk phone']);
    MessageLog::factory()->for($this->gym)->create(['channel' => 'whatsapp', 'provider' => 'ultramsg', 'whatsapp_device_id' => $device->id, 'credits' => 0]);

    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.history'))->assertOk()->assertSee('via Front desk phone');
});
