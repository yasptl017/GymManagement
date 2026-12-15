<?php

use App\Models\Gym;
use App\Models\User;
use App\Models\WhatsappSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function whatsappCredentials(array $overrides = []): array
{
    return [
        'phone_number_id' => '106540352242922',
        'business_account_id' => '102290129340398',
        'access_token' => 'EAAGnewPermanentToken9876',
        'api_version' => 'v23.0',
        ...$overrides,
    ];
}

function fakeWhatsappPhoneNumber(): void
{
    Http::fake([
        'graph.facebook.com/v23.0/106540352242922?*' => Http::response([
            'display_phone_number' => '+91 98250 11224',
            'verified_name' => 'Iron Pulse Fitness',
            'id' => '106540352242922',
        ]),
    ]);
}

test('the api page shows the setup instructions', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.notifications.whatsapp-api.edit'))
        ->assertOk()
        ->assertSee('Not connected')
        ->assertSeeInOrder(['Phone Number ID', 'WhatsApp Business Account ID', 'Permanent Access Token', 'Graph API Version', 'v23.0'])
        ->assertSeeInOrder([
            'Create a Meta Business portfolio',
            'Create a Meta app with WhatsApp',
            'Add your phone number and copy its IDs',
            'Create a permanent access token',
            'whatsapp_business_messaging',
            'Add a payment method',
            'Save, verify and send a test',
            'Get your message templates approved',
        ]);
});

test('saving credentials verifies them with whatsapp and stores the token encrypted', function () {
    fakeWhatsappPhoneNumber();

    $this->actingAs($this->owner)
        ->put(route('gym.notifications.whatsapp-api.update'), whatsappCredentials(['access_token' => "  EAAGnewPermanent\nToken9876 "]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.notifications.whatsapp-api.edit'))
        ->assertSessionHas('status', 'WhatsApp API credentials saved. Connected to WhatsApp as Iron Pulse Fitness (+91 98250 11224).');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && str_starts_with($request->url(), 'https://graph.facebook.com/v23.0/106540352242922?')
        && $request->hasHeader('Authorization', 'Bearer EAAGnewPermanentToken9876'));

    $settings = $this->gym->whatsappSetting()->sole();

    expect($settings)
        ->phone_number_id->toBe('106540352242922')
        ->access_token->toBe('EAAGnewPermanentToken9876')
        ->verified_name->toBe('Iron Pulse Fitness')
        ->verified_at->not->toBeNull();
    expect(DB::table('whatsapp_settings')->value('access_token'))->not->toContain('EAAGnewPermanentToken9876');

    $this->actingAs($this->owner)
        ->get(route('gym.notifications.whatsapp-api.edit'))
        ->assertSee('Connected')
        ->assertSee('Iron Pulse Fitness · +91 98250 11224')
        ->assertSee('••••••••9876')
        ->assertDontSee('EAAGnewPermanentToken9876');
});

test('rejected credentials are saved but shown as not verified', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid OAuth access token - Cannot parse access token', 'code' => 190]], 401)]);

    $this->actingAs($this->owner)
        ->put(route('gym.notifications.whatsapp-api.update'), whatsappCredentials())
        ->assertSessionHas('whatsapp_error', 'Could not connect to WhatsApp: Invalid OAuth access token - Cannot parse access token');

    expect($this->gym->whatsappSetting()->sole()->verified_at)->toBeNull();

    $this->actingAs($this->owner)
        ->get(route('gym.notifications.whatsapp-api.edit'))
        ->assertSee('Not verified');
});

test('an empty token field keeps the saved token', function () {
    fakeWhatsappPhoneNumber();
    WhatsappSetting::factory()->for($this->gym)->connected()->create(['access_token' => 'EAAGsavedTokenKeepMe1234']);

    $this->actingAs($this->owner)
        ->put(route('gym.notifications.whatsapp-api.update'), whatsappCredentials(['access_token' => '']))
        ->assertSessionHasNoErrors();

    expect($this->gym->whatsappSetting()->sole()->access_token)->toBe('EAAGsavedTokenKeepMe1234');
});

test('invalid credentials are rejected without calling whatsapp', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->put(route('gym.notifications.whatsapp-api.update'), whatsappCredentials($overrides))
        ->assertSessionHasErrors($field)
        ->assertSessionMissing('_old_input.access_token');

    Http::assertNothingSent();
    expect(WhatsappSetting::count())->toBe(0);
})->with([
    'missing phone number id' => [['phone_number_id' => ''], 'phone_number_id'],
    'phone number instead of id' => [['phone_number_id' => '+91 98250'], 'phone_number_id'],
    'letters in account id' => [['business_account_id' => 'abc123456'], 'business_account_id'],
    'missing token' => [['access_token' => '', 'phone_number_id' => 'x'], 'access_token'],
    'short token' => [['access_token' => 'abc', 'phone_number_id' => 'x'], 'access_token'],
    'bad api version' => [['api_version' => '23'], 'api_version'],
]);

test('check connection re-verifies the saved credentials', function () {
    fakeWhatsappPhoneNumber();
    WhatsappSetting::factory()->for($this->gym)->connected()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.notifications.whatsapp-api.verify'))
        ->assertRedirect(route('gym.notifications.whatsapp-api.edit'))
        ->assertSessionHas('status', 'Connected to WhatsApp as Iron Pulse Fitness (+91 98250 11224).');
});

test('check connection needs saved credentials', function () {
    $this->actingAs($this->owner)
        ->from(route('gym.notifications.whatsapp-api.edit'))
        ->post(route('gym.notifications.whatsapp-api.verify'))
        ->assertSessionHas('whatsapp_error', 'Save your phone number ID and access token first.');

    Http::assertNothingSent();
});

test('a test template message is sent to the number', function () {
    Http::fake(['graph.facebook.com/v23.0/106540352242922/messages' => Http::response(['messages' => [['id' => 'wamid.HBgM']]])]);
    WhatsappSetting::factory()->for($this->gym)->connected()->create();

    $this->actingAs($this->owner)
        ->from(route('gym.notifications.whatsapp-api.edit'))
        ->post(route('gym.notifications.whatsapp-api.test'), ['test_phone' => '98250 11224', 'test_template' => 'hello_world', 'test_language' => 'en_US'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Test message accepted by WhatsApp for +919825011224. It can take a minute to arrive.');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer EAAGtestTokenAbcd1234')
        && $request->data() === [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => '919825011224',
            'type' => 'template',
            'template' => ['name' => 'hello_world', 'language' => ['code' => 'en_US']],
        ]);
});

test('a failed test message shows the whatsapp error', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => '(#131030) Recipient phone number not in allowed list', 'code' => 131030]], 400)]);
    WhatsappSetting::factory()->for($this->gym)->connected()->create();

    $this->actingAs($this->owner)
        ->from(route('gym.notifications.whatsapp-api.edit'))
        ->post(route('gym.notifications.whatsapp-api.test'), ['test_phone' => '+44 7700 900123', 'test_template' => 'hello_world', 'test_language' => 'en_US'])
        ->assertSessionHas('whatsapp_error', '(#131030) Recipient phone number not in allowed list');
});

test('an unreachable whatsapp server is reported', function () {
    Http::fake(fn () => throw new ConnectionException('timed out'));
    WhatsappSetting::factory()->for($this->gym)->connected()->create();

    $this->actingAs($this->owner)
        ->from(route('gym.notifications.whatsapp-api.edit'))
        ->post(route('gym.notifications.whatsapp-api.test'), ['test_phone' => '+919825011224', 'test_template' => 'hello_world', 'test_language' => 'en_US'])
        ->assertSessionHas('whatsapp_error', "WhatsApp could not be reached. Check the server's internet connection and try again.");
});

test('test message input is validated', function (array $form, string $field) {
    WhatsappSetting::factory()->for($this->gym)->connected()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.notifications.whatsapp-api.test'), ['test_phone' => '+919825011224', 'test_template' => 'hello_world', 'test_language' => 'en_US', ...$form])
        ->assertSessionHasErrors($field);

    Http::assertNothingSent();
})->with([
    'missing number' => [['test_phone' => ''], 'test_phone'],
    'short number' => [['test_phone' => '12345'], 'test_phone'],
    'template with spaces' => [['test_template' => 'Hello World'], 'test_template'],
    'bad language' => [['test_language' => 'english'], 'test_language'],
]);

test('members cannot manage the whatsapp api', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('gym.notifications.whatsapp-api.edit'))->assertForbidden();
    $this->actingAs($member)->put(route('gym.notifications.whatsapp-api.update'), whatsappCredentials())->assertForbidden();
    $this->actingAs($member)->post(route('gym.notifications.whatsapp-api.verify'))->assertForbidden();
    $this->actingAs($member)->post(route('gym.notifications.whatsapp-api.test'))->assertForbidden();
    Http::assertNothingSent();
});
