<?php

use App\Models\Gym;
use App\Models\User;
use App\Models\WhatsappSetting;
use App\Support\WhatsappOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
});

test('the sidebar has a notifications menu with the whatsapp pages', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSeeInOrder(['Notifications', 'WhatsApp Settings', 'WhatsApp API'])
        ->assertSee(route('gym.notifications.whatsapp.edit'))
        ->assertSee(route('gym.notifications.whatsapp-api.edit'));
});

test('the settings page shows the defaults before anything is saved', function () {
    $response = $this->actingAs($this->owner)
        ->get(route('gym.notifications.whatsapp.edit'))
        ->assertOk()
        ->assertSee('WhatsApp is not connected yet')
        ->assertSeeInOrder(['Scheduled Automatic Messages', 'Birthday', '04:00 AM', 'Balance Due', '05:00 AM', 'On Expiry', 'Before Expiry', 'After Expiry', 'Irregular Members'])
        ->assertSeeInOrder(['Event Triggered Messages', 'Enquiry', 'Subscription Bill', 'Paid Balance'])
        ->assertSeeInOrder(['Important WhatsApp Settings', 'Auto Resend', 'Internationalization', 'Customized Bill Message'])
        ->assertSeeInOrder(['Customer Salutation', 'Dear', 'Hello', 'Respected', 'Hi', 'Hey', 'Greetings', 'This will be added to all templates.'])
        ->assertSeeInOrder(['Birthday Template', '{cust_first_name}', 'Irregular Members Template', 'New Enquiry Welcome Message Template', '{android_url}', 'Fully Customized Bill Creation Template', '{receipt_link}'])
        ->assertSeeInOrder(['Subscription Bill Creation Message', 'Before Expiry Message', 'After Expiry Message', 'On Day Of Expiry Message', 'Renewal Balance Due Message', 'Balance Paid Message'])
        ->assertSee('Dear John Doe, Your Membership Plan (Golden Membership) Will Expire in 3 Days.')
        ->assertSee('Renew Immediately to continue using the services.</textarea>', false);

    expect($response->getContent())
        ->toMatch('/value="birthday" checked/')
        ->not->toMatch('/value="irregular_members" checked/')
        ->not->toMatch('/value="paid_balance" checked/');
    expect(WhatsappSetting::count())->toBe(0);
});

test('whatsapp settings are saved for the gym', function () {
    $this->actingAs($this->owner)
        ->put(route('gym.notifications.whatsapp.update'), [
            'enabled_automations' => ['birthday', 'irregular_members', 'paid_balance'],
            'salutation' => 'Hello',
            'birthday_template' => 'Happy Birthday {cust_first_name} from {fitness_center_name}!',
            'suffix_before_expiry' => 'Renew today and get 10% off.',
            'suffix_paid_balance' => '',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.notifications.whatsapp.edit'))
        ->assertSessionHas('status', 'WhatsApp settings saved.');

    $settings = $this->gym->whatsappSetting()->sole();

    expect($settings)
        ->enabled_automations->toBe(['birthday', 'irregular_members', 'paid_balance'])
        ->salutation->toBe('Hello')
        ->birthday_template->toBe('Happy Birthday {cust_first_name} from {fitness_center_name}!')
        ->suffix_before_expiry->toBe('Renew today and get 10% off.')
        ->suffix_paid_balance->toBeNull();
    expect($settings->isEnabled('birthday'))->toBeTrue();
    expect($settings->isEnabled('enquiry'))->toBeFalse();

    $this->actingAs($this->owner)
        ->get(route('gym.notifications.whatsapp.edit'))
        ->assertSee('Hello John Doe, Your Membership Plan (Golden Membership) Will Expire in 3 Days.');
});

test('switching everything off is saved', function () {
    WhatsappSetting::factory()->for($this->gym)->create();

    $this->actingAs($this->owner)
        ->put(route('gym.notifications.whatsapp.update'), ['salutation' => 'Dear'])
        ->assertSessionHasNoErrors();

    expect($this->gym->whatsappSetting()->sole()->enabled_automations)->toBe([]);
});

test('invalid whatsapp settings are rejected', function (array $form, string $field) {
    $this->actingAs($this->owner)
        ->put(route('gym.notifications.whatsapp.update'), ['salutation' => 'Dear', ...$form])
        ->assertSessionHasErrors($field);
})->with([
    'unknown switch' => [['enabled_automations' => ['send_spam']], 'enabled_automations.0'],
    'unknown salutation' => [['salutation' => 'Yo'], 'salutation'],
    'missing salutation' => [['salutation' => ''], 'salutation'],
    'template too long' => [['birthday_template' => str_repeat('a', WhatsappOptions::MAX_MESSAGE_LENGTH + 1)], 'birthday_template'],
]);

test('templates fill in their variables', function () {
    expect(WhatsappOptions::fill('Happy Birthday {cust_first_name} {cust_last_name} from {fitness_center_name}. {unknown}', [
        'cust_first_name' => 'Asha',
        'cust_last_name' => 'Patel',
        'fitness_center_name' => 'Iron Pulse',
    ]))->toBe('Happy Birthday Asha Patel from Iron Pulse. {unknown}');
});

test('members cannot change whatsapp settings', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('gym.notifications.whatsapp.edit'))->assertForbidden();
    $this->actingAs($member)->put(route('gym.notifications.whatsapp.update'), ['salutation' => 'Dear'])->assertForbidden();
});
