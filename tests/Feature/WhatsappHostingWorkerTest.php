<?php

use App\Jobs\SendLoggedMessage;
use App\Models\Branch;
use App\Models\Gym;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappDevice;
use App\Support\Scheduler;
use App\Support\WhatsappHostingWorker;
use App\Support\WhatsappServer;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-30 11:00:00', 'Asia/Kolkata'));
    Http::preventStrayRequests();
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
});

function sendFromHosting(): MessagingAccount
{
    return MessagingAccount::factory()->create(['gym_id' => null, 'provider' => WhatsappServer::PROVIDER, 'credentials' => [], 'settings' => ['mode' => WhatsappServer::MODE_HOSTING]]);
}

function hostingAccount(Gym $gym, ?Branch $branch = null): MessagingAccount
{
    return MessagingAccount::factory()->for($gym)->create(['provider' => 'ultramsg', 'branch_id' => $branch?->id, 'credentials' => [], 'settings' => []]);
}

/**
 * A phone on this hosting; linked unless other attributes say otherwise.
 *
 * @param  array<string, mixed>  $attributes
 */
function hostingPhone(MessagingAccount $account, array $attributes = []): WhatsappDevice
{
    return WhatsappDevice::factory()->for($account, 'account')->create(['driver' => WhatsappServer::MODE_HOSTING, 'gateway_user_id' => null, ...$attributes]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function waitingWhatsapp(Gym $gym, array $attributes = []): MessageLog
{
    return MessageLog::factory()->for($gym)->create(['channel' => 'whatsapp', 'provider' => 'ultramsg', 'status' => 'QUEUED', 'credits' => 0, 'recipient' => '919876543210', 'body' => 'See you at the gym!', ...$attributes]);
}

/**
 * Run `php artisan whatsapp:worker` as the Node.js worker does and decode its JSON answer.
 *
 * @param  array<string, mixed>  $options
 * @return array<string, mixed>
 */
function worker(string $action, array $options = []): array
{
    Artisan::call('whatsapp:worker', ['action' => $action, ...collect($options)->mapWithKeys(fn (mixed $value, string $key): array => ['--'.$key => (string) $value])->all()]);

    return json_decode(trim(Artisan::output()), true);
}

test('the super admin switches free WhatsApp to send from this hosting and sees the cron job to add', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->put(route('admin.whatsapp-server.update'), ['mode' => 'hosting'])->assertSessionHasNoErrors()->assertRedirect(route('admin.whatsapp-server.edit'));

    expect(WhatsappServer::mode())->toBe(WhatsappServer::MODE_HOSTING)->and(WhatsappServer::available())->toBeTrue()->and(WhatsappServer::configured())->toBeNull();
    $this->get(route('admin.whatsapp-server.edit'))->assertOk()->assertSee(base_path().'/whatsapp-worker/worker.mjs --php=/usr/bin/php', false)->assertSee('The worker has not run yet.');
    Http::assertNothingSent();
});

test('the super admin sees whether background jobs run and the scheduler cron job to add', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.whatsapp-server.edit'))->assertOk()
        ->assertSee('/usr/bin/php '.base_path('artisan').' schedule:run &gt;&gt; '.storage_path('logs/scheduler.log').' 2&gt;&amp;1', false)
        ->assertSee('The scheduler has not run yet.')
        ->assertDontSee('QUEUE_CONNECTION in the .env file');

    Scheduler::beat();
    config(['queue.default' => 'file']);

    $this->get(route('admin.whatsapp-server.edit'))->assertOk()
        ->assertSee('The scheduler last ran')
        ->assertSee('QUEUE_CONNECTION in the .env file is set to "file"', false);
});

test('every scheduler run works through the queued messages and records that it ran', function () {
    $events = collect(app(Schedule::class)->events());

    expect($events->contains(fn (Event $event): bool => str_contains((string) $event->command, 'queue:work --stop-when-empty') && $event->expression === '* * * * *'))->toBeTrue();

    $events->firstWhere('description', 'scheduler-heartbeat')->run(app());

    expect(Scheduler::running())->toBeTrue();
});

test('the sending mode must be one of the two choices', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->put(route('admin.whatsapp-server.update'), ['mode' => 'cloud'])->assertSessionHasErrors('mode');
});

test('adding a phone on this hosting asks the worker for a pairing code', function () {
    sendFromHosting();

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.devices.store'), ['name' => 'Reception phone', 'whatsapp_number' => '+91 98765-43210', 'daily_limit' => 40])
        ->assertSessionHasNoErrors()->assertRedirect(route('gym.whatsapp-gateway.devices.index'));

    $device = WhatsappDevice::query()->sole();
    expect($device)->toMatchArray(['driver' => 'hosting', 'pairing_phone' => '919876543210', 'status' => 'pending', 'daily_limit' => 40])
        ->and(worker('tasks')['devices'])->toBe([['id' => $device->id, 'action' => 'pair', 'phone' => '919876543210']]);
    $this->get(route('gym.whatsapp-gateway.devices.index'))->assertOk()->assertSee('Getting a pairing code for +919876543210')->assertSee('data-auto-reload', false);
    Http::assertNothingSent();
});

test('a phone on this hosting needs its WhatsApp number with the country code', function (string $number) {
    sendFromHosting();

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.devices.store'), ['name' => 'Reception', 'whatsapp_number' => $number, 'daily_limit' => 50])->assertSessionHasErrors('whatsapp_number');
    expect(WhatsappDevice::query()->exists())->toBeFalse();
})->with(['too short' => '98765', 'letters' => 'call me', 'too long' => '9198765432101234']);

test('the pairing code shows on the page until the phone is linked', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym), ['status' => 'pending', 'phone' => null, 'pairing_phone' => '919876543210', 'pairing_requested_at' => now()]);

    expect(worker('code', ['device' => $device->id, 'code' => 'ab3d-k9x2']))->toBe(['ok' => true])
        ->and(worker('tasks')['devices'])->toBe([]);
    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.devices.index'))->assertOk()->assertSee('AB3D-K9X2')->assertSee('Link with phone number instead');

    worker('connected', ['device' => $device->id, 'phone' => '919876543210']);

    expect($device->fresh())->toMatchArray(['status' => 'connected', 'phone' => '919876543210', 'pairing_code' => null, 'pairing_requested_at' => null]);
    $this->get(route('gym.whatsapp-gateway.devices.index'))->assertSee('Connected')->assertDontSee('AB3D-K9X2')->assertDontSee('data-auto-reload', false);
});

test('a pairing code stops showing once it can no longer be used', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym), ['status' => 'pending', 'pairing_phone' => '919876543210', 'pairing_requested_at' => now()]);
    worker('code', ['device' => $device->id, 'code' => 'AB3DK9X2']);

    $this->travel(WhatsappHostingWorker::CODE_VALID_MINUTES + 1)->minutes();

    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.devices.index'))->assertOk()->assertDontSee('AB3D-K9X2')->assertSee('Get Pairing Code');
});

test('a failed pairing shows why and a new code can be asked for', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym), ['status' => 'pending', 'pairing_phone' => '919876543210', 'pairing_requested_at' => now()]);

    worker('pair-failed', ['device' => $device->id, 'error' => 'The code was not entered in time. Ask for a new code.']);
    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.devices.index'))->assertSee('The code was not entered in time.');
    expect(worker('tasks')['devices'])->toBe([]);

    $this->post(route('gym.whatsapp-gateway.devices.pair', $device), ['whatsapp_number' => '919123456789'])->assertSessionHasNoErrors();

    expect($device->fresh())->pairing_phone->toBe('919123456789')->pairing_error->toBeNull()
        ->and(worker('tasks')['devices'])->toBe([['id' => $device->id, 'action' => 'pair', 'phone' => '919123456789']]);
});

test('a linked phone cannot ask for a pairing code', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym));

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.devices.pair', $device), ['whatsapp_number' => '919123456789'])->assertSessionHasErrors('name');
    expect($device->fresh()->pairing_requested_at)->toBeNull();
});

test('waiting messages are left for the worker instead of being sent by the queue', function () {
    sendFromHosting();
    hostingPhone(hostingAccount($this->gym));
    $log = waitingWhatsapp($this->gym);

    (new SendLoggedMessage($log))->handle();

    expect($log->fresh()->status)->toBe('QUEUED');
    Http::assertNothingSent();
});

test('the worker is given only linked phones with room today and messages waiting', function () {
    sendFromHosting();
    $account = hostingAccount($this->gym);
    $ready = hostingPhone($account);
    hostingPhone($account)->forceFill(['sent_on' => WhatsappDevice::today(), 'sent_today' => 50])->save();
    hostingPhone($account, ['is_active' => false]);
    $idle = hostingPhone(hostingAccount(Gym::factory()->create()));
    waitingWhatsapp($this->gym);

    $tasks = worker('tasks');

    expect($tasks['devices'])->toBe([['id' => $ready->id, 'action' => 'send']])->and($tasks['gap_seconds'])->toBe(20)
        ->and(collect($tasks['devices'])->pluck('id'))->not->toContain($idle->id)
        ->and(WhatsappHostingWorker::running())->toBeTrue();
});

test('two phones never get the same message and each counts what it sent', function () {
    sendFromHosting();
    $account = hostingAccount($this->gym);
    $first = hostingPhone($account);
    $second = hostingPhone($account);
    $older = waitingWhatsapp($this->gym, ['recipient' => '919000000001', 'body' => 'First']);
    $newer = waitingWhatsapp($this->gym, ['recipient' => '919000000002', 'body' => 'Second']);

    expect(worker('next', ['device' => $first->id])['message'])->toBe(['log_id' => $older->id, 'phone' => '919000000001', 'body' => 'First'])
        ->and(worker('next', ['device' => $second->id])['message']['log_id'])->toBe($newer->id)
        ->and(worker('next', ['device' => $first->id])['message'])->toBeNull();

    worker('sent', ['device' => $first->id, 'log' => $older->id, 'message-id' => 'WA123']);

    expect($older->fresh())->toMatchArray(['status' => 'SENT', 'whatsapp_device_id' => $first->id, 'provider_message_id' => 'WA123', 'claimed_at' => null])
        ->and($first->fresh()->sentToday())->toBe(1)
        ->and($second->fresh()->sentToday())->toBe(0);
});

test('a receipt message reaches the worker with its pdf saved, which is removed once sent', function () {
    Storage::fake('local');
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym));
    $subscription = Subscription::factory()->create(['branch_id' => Branch::factory()->for($this->gym)->create()->id]);
    $log = waitingWhatsapp($this->gym, ['payload' => ['document' => ['type' => 'subscription-receipt', 'subscription_id' => $subscription->id]]]);

    $message = worker('next', ['device' => $device->id])['message'];

    $path = WhatsappHostingWorker::documentPath($log);
    expect($message['document'])->toBe(['path' => Storage::disk('local')->path($path), 'filename' => 'Receipt-'.$subscription->invoice_number.'.pdf', 'mimetype' => 'application/pdf'])
        ->and(Storage::disk('local')->get($path))->toStartWith('%PDF');

    worker('sent', ['device' => $device->id, 'log' => $log->id]);

    Storage::disk('local')->assertMissing($path);
});

test('a phone that reached its daily limit gets no more messages', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym), ['daily_limit' => 1]);
    $first = waitingWhatsapp($this->gym);
    waitingWhatsapp($this->gym);

    worker('next', ['device' => $device->id]);
    worker('sent', ['device' => $device->id, 'log' => $first->id]);

    expect(worker('next', ['device' => $device->id])['message'])->toBeNull();
});

test('a message picked up by a run that never reported back is picked up again later', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym));
    $log = waitingWhatsapp($this->gym);
    worker('next', ['device' => $device->id]);

    expect(worker('next', ['device' => $device->id])['message'])->toBeNull();
    $this->travel(WhatsappHostingWorker::CLAIM_MINUTES + 1)->minutes();

    expect(worker('next', ['device' => $device->id])['message']['log_id'])->toBe($log->id);
});

test('a branch login messages go only to the branch phones', function () {
    sendFromHosting();
    $branch = Branch::factory()->for($this->gym)->create();
    $gymPhone = hostingPhone(hostingAccount($this->gym));
    $branchPhone = hostingPhone(hostingAccount($this->gym, $branch));
    $branchLog = waitingWhatsapp($this->gym, ['branch_id' => $branch->id]);
    $gymLog = waitingWhatsapp($this->gym);

    expect(worker('next', ['device' => $gymPhone->id])['message']['log_id'])->toBe($gymLog->id)
        ->and(worker('next', ['device' => $branchPhone->id])['message']['log_id'])->toBe($branchLog->id);
});

test('the worker reports failed and handed back messages', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym));
    $failing = waitingWhatsapp($this->gym);
    $handedBack = waitingWhatsapp($this->gym);
    worker('next', ['device' => $device->id]);
    worker('next', ['device' => $device->id]);

    worker('failed', ['device' => $device->id, 'log' => $failing->id, 'error' => 'This number is not on WhatsApp.']);
    worker('release', ['device' => $device->id, 'log' => $handedBack->id]);

    expect($failing->fresh())->toMatchArray(['status' => 'FAILED', 'error' => 'This number is not on WhatsApp.'])
        ->and($handedBack->fresh())->toMatchArray(['status' => 'QUEUED', 'claimed_at' => null, 'whatsapp_device_id' => null]);
});

test('a phone cannot report on a message it did not pick up', function () {
    sendFromHosting();
    $account = hostingAccount($this->gym);
    $device = hostingPhone($account);
    $other = hostingPhone($account);
    $log = waitingWhatsapp($this->gym);
    worker('next', ['device' => $other->id]);

    expect(worker('sent', ['device' => $device->id, 'log' => $log->id]))->toHaveKey('error')
        ->and($log->fresh()->status)->toBe('QUEUED');
});

test('messages waiting longer than two days are failed instead of sent late', function () {
    sendFromHosting();
    hostingPhone(hostingAccount($this->gym));
    $old = waitingWhatsapp($this->gym, ['created_at' => now()->subHours(WhatsappHostingWorker::MAX_WAIT_HOURS + 1)]);
    $recent = waitingWhatsapp($this->gym);

    worker('tasks');

    expect($old->fresh())->status->toBe('FAILED')->error->toContain('Not sent within')
        ->and($recent->fresh()->status)->toBe('QUEUED');
});

test('logging out and removing a linked phone is done by the worker', function () {
    sendFromHosting();
    worker('tasks');
    $account = hostingAccount($this->gym);
    $loggingOut = hostingPhone($account);
    $removing = hostingPhone($account);

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.devices.logout', $loggingOut))->assertSessionHasNoErrors();
    $this->delete(route('gym.whatsapp-gateway.devices.destroy', $removing))->assertRedirect(route('gym.whatsapp-gateway.devices.index'));

    expect(worker('tasks')['devices'])->toBe([['id' => $loggingOut->id, 'action' => 'logout'], ['id' => $removing->id, 'action' => 'logout']]);
    worker('done', ['device' => $loggingOut->id]);
    worker('done', ['device' => $removing->id]);

    expect($loggingOut->fresh())->toMatchArray(['status' => 'pending', 'phone' => null, 'pending_action' => null])
        ->and($removing->fresh())->toBeNull();
});

test('a phone that was never linked is removed straight away', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym), ['status' => 'pending', 'pairing_phone' => '919876543210']);

    $this->actingAs($this->owner)->delete(route('gym.whatsapp-gateway.devices.destroy', $device));

    expect($device->fresh())->toBeNull();
});

test('WhatsApp logging a phone out marks it disconnected', function () {
    sendFromHosting();
    $device = hostingPhone(hostingAccount($this->gym));

    worker('logged-out', ['device' => $device->id]);

    expect($device->fresh()->status)->toBe('disconnected');
    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.devices.index'))->assertSee('WhatsApp logged this phone out');
});

test('the worker does nothing while sending from this hosting is switched off', function () {
    $device = hostingPhone(hostingAccount($this->gym));
    waitingWhatsapp($this->gym);

    expect(worker('tasks'))->toMatchArray(['devices' => []])->toHaveKey('error')
        ->and(worker('next', ['device' => $device->id]))->not->toHaveKey('message');
});

test('a test message on this hosting is queued for the worker', function () {
    sendFromHosting();
    hostingPhone(hostingAccount($this->gym));

    $this->actingAs($this->owner)->post(route('gym.whatsapp-gateway.test'), ['country_code' => '91', 'mobile' => '9876543210', 'body' => 'Hello'])
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'is queued'));

    expect(MessageLog::query()->sole())->toMatchArray(['status' => 'QUEUED', 'recipient' => '919876543210']);
});

test('the gym is warned when the worker has stopped running', function () {
    sendFromHosting();
    worker('tasks');
    $this->travel(WhatsappHostingWorker::STALE_MINUTES + 1)->minutes();

    $this->actingAs($this->owner)->get(route('gym.whatsapp-gateway.devices.index'))->assertOk()->assertSee('The WhatsApp sender is not running');
});
