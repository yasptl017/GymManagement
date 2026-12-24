<?php

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Satellite']);
    $this->owner = $this->gym->owner;
});

test('the member and enquiry forms offer both lookups in a popup', function (string $route) {
    $this->actingAs($this->owner)
        ->get(route($route))
        ->assertOk()
        ->assertSee(['Lookup member code', 'Lookup enquiry code', 'id="lookup-dialog"'], false)
        ->assertSee('data-lookup="'.route('gym.lookups.members').'"', false)
        ->assertSee('data-lookup="'.route('gym.lookups.enquiries').'"', false);
})->with(['gym.members.create', 'gym.members.quick-create', 'gym.enquiries.create']);

test('the enquiry lookup lists codes with a copy button', function () {
    $enquiry = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Kavya', 'customer_last_name' => 'Mehta']);

    $this->actingAs($this->owner)
        ->get(route('gym.lookups.enquiries'))
        ->assertOk()
        ->assertDontSee('<html', false)
        ->assertSee(['Kavya Mehta', $enquiry->code, 'data-copy="'.$enquiry->code.'"'], false);
});

test('the enquiry lookup searches by name and by enquiry code', function () {
    $kavya = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Kavya', 'customer_last_name' => 'Mehta']);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Ronak', 'customer_last_name' => 'Joshi']);

    $this->actingAs($this->owner);

    $this->get(route('gym.lookups.enquiries', ['search' => 'kavya']))
        ->assertSee('Kavya Mehta')
        ->assertDontSee('Ronak Joshi');

    $this->get(route('gym.lookups.enquiries', ['search' => strtolower($kavya->code)]))
        ->assertSee('Kavya Mehta')
        ->assertDontSee('Ronak Joshi');

    $this->get(route('gym.lookups.enquiries', ['search' => 'nobody']))
        ->assertSee('No enquiries match');
});

test('the enquiry lookup only shows the gym\'s own enquiries', function () {
    Enquiry::factory()->create(['customer_first_name' => 'Other', 'customer_last_name' => 'Gym']);

    $this->actingAs($this->owner)
        ->get(route('gym.lookups.enquiries'))
        ->assertDontSee('Other Gym')
        ->assertSee('No enquiries yet.');
});

test('the member lookup lists and searches member codes with a copy button', function () {
    $member = Enquiry::factory()->for($this->branch)->create(['status' => 'converted']);
    Enquiry::factory()->for($this->branch)->create(['status' => 'converted']);
    $code = $member->code;

    $this->actingAs($this->owner)
        ->get(route('gym.lookups.members'))
        ->assertOk()
        ->assertSee([$code, 'data-copy="'.$code.'"'], false);

    $this->get(route('gym.lookups.members', ['search' => $code]))
        ->assertViewHas('total', 1);
});

test('the enquiry and member list pages show a copy button beside each code', function () {
    $enquiry = Enquiry::factory()->for($this->branch)->create();
    $member = Enquiry::factory()->for($this->branch)->create(['status' => 'converted']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index'))
        ->assertSee('data-copy="'.$enquiry->code.'"', false);

    $this->get(route('gym.members.index'))
        ->assertSee('data-copy="'.$member->code.'"', false);
});

test('members cannot use the lookups', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('gym.lookups.enquiries'))
        ->assertForbidden();
});
