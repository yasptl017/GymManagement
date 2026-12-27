<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use App\Models\User;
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

test('transfer client moves every client of one client rep to another', function () {
    $rep = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();
    TrainerProfile::factory()->for($rep)->create(['branch_id' => $this->branch->id]);
    $mine = Enquiry::factory()->for($this->branch)->count(2)->create(['client_rep_id' => $this->owner->id]);
    $theirs = Enquiry::factory()->for($this->branch)->create(['client_rep_id' => $rep->id]);
    $foreign = Enquiry::factory()->create(['client_rep_id' => $this->owner->id]);

    $this->actingAs($this->owner)->get(route('gym.members.clients'))->assertSee('Transfer Client');
    $this->post(route('gym.members.clients.transfer'), ['transfer_from' => $this->owner->id, 'transfer_to' => $this->owner->id])->assertSessionHasErrors('transfer_to');
    $this->post(route('gym.members.clients.transfer'), ['transfer_from' => $this->owner->id, 'transfer_to' => User::factory()->create()->id])->assertSessionHasErrors('transfer_to');

    $this->post(route('gym.members.clients.transfer'), ['transfer_from' => $this->owner->id, 'transfer_to' => $rep->id])
        ->assertSessionHas('status', '2 clients transferred.');

    expect(Enquiry::query()->whereKey($mine->modelKeys())->pluck('client_rep_id')->unique()->all())->toBe([$rep->id])
        ->and($theirs->fresh()->client_rep_id)->toBe($rep->id)
        ->and($foreign->fresh()->client_rep_id)->toBe($this->owner->id);
});

test('only the owner and managers may transfer clients', function () {
    $receptionist = gymStaff($this->gym, [$this->branch], ['employee_type' => 'receptionist']);
    $client = Enquiry::factory()->for($this->branch)->create(['client_rep_id' => $this->owner->id]);

    $this->actingAs($receptionist)
        ->post(route('gym.members.clients.transfer'), ['transfer_from' => $this->owner->id, 'transfer_to' => $receptionist->id])
        ->assertForbidden();

    expect($client->fresh()->client_rep_id)->toBe($this->owner->id);
});
