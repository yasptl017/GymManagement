<?php

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-24 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
});

test('the client database lists enquiries and members with their type', function () {
    $lead = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Fresh', 'customer_last_name' => 'Lead', 'client_rep_id' => $this->owner->id]);
    $member = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Paid', 'customer_last_name' => 'Member']);
    Subscription::factory()->for($this->branch)->for($member, 'member')->create();
    Enquiry::factory()->for(Branch::factory())->create(['customer_first_name' => 'Other', 'customer_last_name' => 'Gym']);

    $this->actingAs($this->owner)
        ->get(route('gym.members.clients'))
        ->assertOk()
        ->assertSeeInOrder(['Clients List', 'Client Code', 'Date of Entry', 'Name &amp; Number', 'Type', 'Handled By', 'Source of Promotion', 'Action'], false)
        ->assertSee(['Fresh Lead', $lead->code, $this->owner->name, 'Paid Member', 'Close Enquiry'])
        ->assertDontSee('Other Gym')
        ->assertViewHas('totalEnquiries', 1)
        ->assertViewHas('totalMembers', 1);
});

test('clients are filtered by client type, employment type and entry date', function () {
    $lead = Enquiry::factory()->for($this->branch)->create(['employment_status' => 'student', 'enquiry_date' => '2026-12-20']);
    $member = Enquiry::factory()->for($this->branch)->create(['status' => 'converted', 'employment_status' => 'working', 'enquiry_date' => '2026-11-01']);

    $this->actingAs($this->owner);
    $ids = fn (array $query): array => $this->get(route('gym.members.clients', $query))->assertOk()->viewData('clients')->pluck('id')->all();

    expect($ids(['client_type' => 'enquiry']))->toBe([$lead->id])
        ->and($ids(['client_type' => 'member']))->toBe([$member->id])
        ->and($ids(['employment_status' => 'working']))->toBe([$member->id])
        ->and($ids(['from' => '2026-12-01', 'to' => '2026-12-24']))->toBe([$lead->id]);
});

test('the client database csv labels each client', function () {
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Csv', 'customer_last_name' => 'Lead']);
    Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Csv', 'customer_last_name' => 'Member', 'status' => 'converted']);

    $csv = $this->actingAs($this->owner)->get(route('gym.members.clients.export'))->assertOk()->streamedContent();

    expect($csv)->toContain('Client Code', 'Csv Lead', 'Enquiry', 'Csv Member', 'Member');
});
