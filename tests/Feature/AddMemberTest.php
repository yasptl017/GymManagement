<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
    $this->trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function memberForm(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'member_name' => 'Aarav Kumar Shah',
        'country_code' => '+91',
        'mobile' => '9876543210',
        'alternate_country_code' => '+91',
        'enquiry_date' => today()->toDateString(),
        'client_rep_id' => test()->owner->id,
        'gender' => 'male',
        'member_status' => 'new_enquiry',
        'source_promotion' => 'instagram',
        ...$overrides,
    ];
}

test('the add member form shows the member fields', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.members.create'))
        ->assertOk()
        ->assertSeeInOrder(['Member Information', 'Member Name', 'Member Email', 'Mobile Number', 'Customer reluctant to give Mobile Number.', 'Alternate Mobile Number', 'Date of Birth', 'Enquiry Date', 'Client Rep', 'Gender', 'Reference Number', 'Aadhaar Number', 'PAN Number', 'Customer GST Number', 'Customer Company Name', 'Assign Trainer'])
        ->assertSeeInOrder(['Member Status', 'until you assign a membership', 'New Enquiry', 'Remarks / Summary', 'Referral', 'Interested In', 'Referral by', 'Member Id', 'Third Party Referral Name', 'Source Promotion', 'Primary Tag', 'Secondary Tag', 'Employment Status'])
        ->assertSeeInOrder(['Customer Address', 'Address', 'City', 'State', 'Country', 'Pincode', 'Emergency Contact', 'Guardian Contact Name', 'Guardian Contact Email', 'Guardian Contact Mobile Number', 'Relation with Guardian']);
});

test('the members dropdown links to add member', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSee(route('gym.members.create'));
});

test('a new member is saved as a new enquiry with a first follow up', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.members.store'), memberForm([
            'customer_email' => 'aarav@example.com',
            'reference_number' => ' REF-42 ',
            'assigned_trainer_id' => $this->trainer->id,
            'guardian_name' => 'Nita Shah',
            'guardian_relation' => 'Mother',
            'interested_in' => ['weight_training'],
            'city' => 'Ahmedabad',
            'action' => 'save_and_close',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.enquiries.index', ['search' => '9876543210']))
        ->assertSessionHas('status');

    $member = Enquiry::sole();

    expect($member)
        ->branch_id->toBe($this->branch->id)
        ->customer_first_name->toBe('Aarav')
        ->customer_last_name->toBe('Kumar Shah')
        ->guardian_first_name->toBe('Nita')
        ->guardian_last_name->toBe('Shah')
        ->reference_number->toBe('REF-42')
        ->status->toBe('open')
        ->followup_stage->toBe('untapped')
        ->source_enquiry->toBe('unknown')
        ->interested_in->toBe(['weight_training'])
        ->created_by->toBe($this->owner->id);

    expect($member->latestFollowUp)
        ->assigned_to_id->toBe($this->owner->id)
        ->convertibility->toBe('unpitched')
        ->next_followup_date->isToday()->toBeTrue();
});

test('the add member form has a single Save button', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.members.create'))
        ->assertOk()
        ->assertSee('>Save</button>', false)
        ->assertDontSee(['Save &amp; Close', 'name="action"'], false);
});

test('the member form validates its fields', function (array $overrides, string $error) {
    $this->actingAs($this->owner)
        ->post(route('gym.members.store'), memberForm($overrides))
        ->assertSessionHasErrors($error);

    expect(Enquiry::count())->toBe(0);
})->with([
    'missing name' => [['member_name' => ''], 'member_name'],
    'name with digits' => [['member_name' => 'Aarav 2'], 'member_name'],
    'short mobile' => [['mobile' => '98765'], 'mobile'],
    'withheld mobile needs an alternate' => [['mobile_withheld' => '1', 'mobile' => null], 'alternate_mobile'],
    'missing gender' => [['gender' => null], 'gender'],
    'unknown member status' => [['member_status' => 'active'], 'member_status'],
    'client rep from another gym' => [['client_rep_id' => 999], 'client_rep_id'],
    'branch from another gym' => [['branch_id' => 999], 'branch_id'],
    'invalid PAN' => [['pan_number' => 'ABC'], 'pan_number'],
    'guardian name with digits' => [['guardian_name' => 'Nita 1'], 'guardian_name'],
]);

test('members cannot open the add member form', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('gym.members.create'))
        ->assertForbidden();
});
