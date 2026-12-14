<?php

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
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function quickMemberForm(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'member_name' => 'Riya Patel',
        'country_code' => '+91',
        'mobile' => '9123456780',
        'alternate_country_code' => '+91',
        'client_rep_id' => test()->owner->id,
        'gender' => 'female',
        'member_status' => 'new_enquiry',
        'source_promotion' => 'walk_in',
        ...$overrides,
    ];
}

test('the quick member form shows only the essential fields', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.members.quick-create'))
        ->assertOk()
        ->assertSeeInOrder(['Quick Member', 'Member Name', 'Member Email', 'Mobile Number', 'Customer reluctant to give Mobile Number.', 'Alternate Mobile Number', 'Client Rep', 'Gender', 'Male', 'Female', 'Date of Birth', 'Remarks / Summary', 'Reference Number', 'Customer GST Number'])
        ->assertSeeInOrder(['Member Status', 'New Enquiry', 'Referral', 'Interested In', 'Referral by', 'Member Id', 'Source Promotion', 'Employment Status', 'Organization'])
        ->assertSeeInOrder(['Customer Address', 'Address', 'City', 'State', 'Country', 'Pincode', 'Emergency Contact Name', 'Emergency Contact Email', 'Emergency Contact Mobile Number', 'Relationship'])
        ->assertDontSee(['Aadhaar Number', 'Assign Trainer', 'Third Party Referral Name', 'Primary Tag', 'name="enquiry_date"'], false);
});

test('the gym\'s only branch is chosen without asking', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.members.quick-create'))
        ->assertSee('<input type="hidden" name="branch_id" value="'.$this->branch->id.'">', false);
});

test('the members dropdown links to quick member', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSee(['Quick Member', route('gym.members.quick-create')]);
});

test('a quick member is saved as a new enquiry dated today', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.members.quick-store'), quickMemberForm([
            'company_name' => 'Acme Labs',
            'guardian_name' => 'Mehul Patel',
            'guardian_relation' => 'Father',
            'enquiry_date' => '2020-01-01',
            'aadhaar_number' => '234567890123',
            'action' => 'save',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.members.quick-create'));

    expect(Enquiry::sole())
        ->customer_name->toBe('Riya Patel')
        ->enquiry_date->isToday()->toBeTrue()
        ->company_name->toBe('Acme Labs')
        ->guardian_first_name->toBe('Mehul')
        ->aadhaar_number->toBeNull()
        ->status->toBe('open')
        ->followUps->toHaveCount(1);
});

test('the quick member form validates its fields', function (array $overrides, string $error) {
    $this->actingAs($this->owner)
        ->post(route('gym.members.quick-store'), quickMemberForm($overrides))
        ->assertSessionHasErrors($error);

    expect(Enquiry::count())->toBe(0);
})->with([
    'missing name' => [['member_name' => ''], 'member_name'],
    'missing mobile' => [['mobile' => ''], 'mobile'],
    'other gender' => [['gender' => 'other'], 'gender'],
    'invalid GST' => [['gst_number' => 'GST'], 'gst_number'],
    'short emergency mobile' => [['guardian_mobile' => '123'], 'guardian_mobile'],
]);

test('members cannot open the quick member form', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('gym.members.quick-create'))
        ->assertForbidden();
});
