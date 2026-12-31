<?php

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\Gym;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Satellite Branch']);
    $this->otherBranch = Branch::factory()->for($this->gym)->create(['name' => 'Vesu Branch']);
    $this->owner = $this->gym->owner;
    $this->trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Shubh Raval']);
    $this->staff = User::factory()->role(UserRole::Staff)->for($this->gym, 'employer')->create(['name' => 'Yogesh Zala']);
});

/**
 * @return array<string, mixed>
 */
function validEnquiry(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'customer_first_name' => 'Priya',
        'customer_last_name' => 'Shah',
        'customer_email' => 'priya@example.com',
        'country_code' => '+91',
        'mobile' => '9876543210',
        'enquiry_date' => today()->toDateString(),
        'client_rep_id' => test()->owner->id,
        'gender' => 'female',
        'source_promotion' => 'instagram',
        'source_enquiry' => 'walk_in',
        'followup_stage' => 'tapped',
        'followup_type' => 'enquiry',
        'followup_assigned_to_id' => test()->staff->id,
        'followup_response' => 'follow_up_again',
        'followup_convertibility' => 'hot',
        'next_followup_date' => today()->addDays(2)->toDateString(),
        'followup_contact_type' => 'phone',
        'followup_comment' => 'Demo Scheduled',
        'interested_in' => ['weight_training', 'personal_training'],
        ...$overrides,
    ];
}

test('the sidebar shows the enquiry dropdown with add, list and follow up links', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Enquiry', 'Add Enquiry', 'Enquiry List', 'Follow Ups'])
        ->assertSee(route('gym.enquiries.create'))
        ->assertSee(route('gym.enquiries.index'))
        ->assertSee(route('gym.follow-ups.index'));
});

test('the add enquiry form offers the gym team and every option list', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.create'))
        ->assertOk()
        ->assertSeeInOrder([
            'Enquiry Basic Information', 'Lead Source &amp; Assignment', 'Add Follow Up',
            'Remarks &amp; Referral', 'Hide optional fields', 'Interested Gym Services', 'Customer Address', 'Emergency Contact',
        ], false)
        ->assertSee('Customer reluctant to give Mobile Number.')
        ->assertSee(['Shubh Raval', 'Yogesh Zala', $this->owner->name])
        ->assertSee(['Exterior Sign', 'Just Dial', 'Tenant'])
        ->assertSee(['Not Interested - Joined Another Gym', 'Unpitched', 'In Person'])
        ->assertSee(['Demo Scheduled Waiting For Final Confirmation', 'House Wife'])
        ->assertSee('>Save</button>', false);
});

test('an enquiry is saved with its first follow up', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry([
            'aadhaar_number' => '2345 6789 0123',
            'pan_number' => 'abcde1234f',
            'assigned_trainer_id' => $this->trainer->id,
            'referred_by_user_id' => $this->staff->id,
            'address_line_1' => '12 Shanti Flats',
            'address_line_2' => 'Satellite Road',
            'guardian_first_name' => 'Rakesh',
            'guardian_last_name' => 'Shah',
            'guardian_relation' => 'Father',
            'action' => 'save_and_close',
        ]))
        ->assertRedirect(route('gym.enquiries.index'))
        ->assertSessionHasNoErrors();

    $enquiry = Enquiry::sole();

    expect($enquiry)
        ->branch_id->toBe($this->branch->id)
        ->created_by->toBe($this->owner->id)
        ->customer_name->toBe('Priya Shah')
        ->contact_number->toBe('+91 9876543210')
        ->client_rep_id->toBe($this->owner->id)
        ->assigned_trainer_id->toBe($this->trainer->id)
        ->referred_by_user_id->toBe($this->staff->id)
        ->interested_in->toBe(['weight_training', 'personal_training'])
        ->aadhaar_number->toBe('234567890123')
        ->pan_number->toBe('ABCDE1234F')
        ->guardian_relation->toBe('Father')
        ->status->toBe('open');

    expect(DB::table('enquiries')->value('aadhaar_number'))->not->toContain('234567890123');

    expect(EnquiryFollowUp::sole())
        ->enquiry_id->toBe($enquiry->id)
        ->assigned_to_id->toBe($this->staff->id)
        ->convertibility->toBe('hot')
        ->expected_amount->toBeNull()
        ->comment->toBe('Demo Scheduled');
});

test('the add enquiry form has a single Save button', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.create'))
        ->assertOk()
        ->assertSee('>Save</button>', false)
        ->assertDontSee(['Save &amp; Close', 'name="action"'], false);
});

test('required fields are validated', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), [])
        ->assertSessionHasErrors([
            'branch_id', 'customer_first_name', 'mobile', 'client_rep_id', 'gender', 'source_promotion', 'source_enquiry',
            'followup_type', 'followup_assigned_to_id', 'followup_response', 'followup_convertibility',
            'followup_contact_type', 'followup_comment',
        ])
        ->assertSessionDoesntHaveErrors(['customer_last_name', 'expected_date', 'expected_amount']);

    expect(Enquiry::count())->toBe(0);
});

test('names only accept letters and mobile numbers must be ten digits', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry([
            'customer_first_name' => 'Priya123',
            'mobile' => '98765',
            'guardian_mobile' => '12345678901',
        ]))
        ->assertSessionHasErrors(['customer_first_name', 'mobile', 'guardian_mobile']);
});

test('a reluctant customer must give an alternate number instead', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry(['mobile' => '', 'mobile_withheld' => '1']))
        ->assertSessionHasErrors('alternate_mobile');

    $this->post(route('gym.enquiries.store'), validEnquiry([
        'mobile' => '9876543210',
        'mobile_withheld' => '1',
        'alternate_mobile' => '9123456780',
    ]))->assertSessionHasNoErrors();

    expect(Enquiry::sole())
        ->mobile->toBeNull()
        ->mobile_withheld->toBeTrue()
        ->contact_number->toBe('+91 9123456780');
});

test('expected leads need an expected date and amount', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry(['followup_convertibility' => 'expected']))
        ->assertSessionHasErrors(['expected_date', 'expected_amount']);

    $this->post(route('gym.enquiries.store'), validEnquiry([
        'followup_convertibility' => 'expected',
        'expected_date' => today()->addWeek()->toDateString(),
        'expected_amount' => '12000',
    ]))->assertSessionHasNoErrors();

    expect(EnquiryFollowUp::sole())
        ->expected_amount->toBe('12000.00')
        ->expected_date->toDateString()->toBe(today()->addWeek()->toDateString());
});

test('the follow up response sets the enquiry status', function (string $response, string $status) {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry(['followup_response' => $response]))
        ->assertSessionHasNoErrors();

    expect(Enquiry::sole()->status)->toBe($status);
})->with([
    ['follow_up_again', 'open'],
    ['successful', 'converted'],
    ['not_interested_high_price', 'lost'],
]);

test('the next follow up date defaults to today', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry(['next_followup_date' => '']))
        ->assertSessionHasNoErrors();

    expect(EnquiryFollowUp::sole()->next_followup_date->isToday())->toBeTrue();
});

test('identity numbers are format checked', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry([
            'aadhaar_number' => '1234',
            'pan_number' => '12345',
            'gst_number' => 'NOT-A-GSTIN',
        ]))
        ->assertSessionHasErrors(['aadhaar_number', 'pan_number', 'gst_number']);
});

test('people and branches must belong to the owner\'s gym', function () {
    $outsider = User::factory()->role(UserRole::Trainer)->for(Gym::factory(), 'employer')->create();

    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry([
            'branch_id' => Branch::factory()->create()->id,
            'client_rep_id' => $outsider->id,
            'followup_assigned_to_id' => $outsider->id,
            'assigned_trainer_id' => $outsider->id,
            'referred_by_user_id' => $outsider->id,
        ]))
        ->assertSessionHasErrors(['branch_id', 'client_rep_id', 'followup_assigned_to_id', 'assigned_trainer_id', 'referred_by_user_id']);

    expect(Enquiry::count())->toBe(0);
});

test('member id must be the code of another client of this gym and is stored in full', function () {
    $referrer = Enquiry::factory()->for($this->otherBranch)->create(['status' => 'converted']);
    $outsider = Enquiry::factory()->for(Branch::factory())->create(['status' => 'converted']);

    $this->actingAs($this->owner);

    $this->post(route('gym.enquiries.store'), validEnquiry(['referred_member_code' => 'ENQ-'.$outsider->id]))
        ->assertSessionHasErrors('referred_member_code');
    $this->post(route('gym.enquiries.store'), validEnquiry(['referred_member_code' => 'M-01101']))
        ->assertSessionHasErrors('referred_member_code');

    $this->post(route('gym.enquiries.store'), validEnquiry(['referred_member_code' => 'enq-'.$referrer->id]))
        ->assertSessionHasNoErrors();

    $enquiry = Enquiry::query()->latest('id')->first();
    expect($enquiry->referred_member_code)->toBe($referrer->code);

    $this->put(route('gym.enquiries.update', $enquiry), validEnquiry(['referred_member_code' => $enquiry->code]))
        ->assertSessionHasErrors('referred_member_code');
});

test('only trainers can be assigned as the trainer', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry(['assigned_trainer_id' => $this->staff->id]))
        ->assertSessionHasErrors('assigned_trainer_id');
});

test('the mobile check reports numbers already on file for this gym only', function () {
    Enquiry::factory()->for($this->otherBranch)->create(['customer_first_name' => 'Asha', 'customer_last_name' => 'Rao', 'mobile' => '9000000001']);
    Enquiry::factory()->create(['mobile' => '9000000002']);

    $this->actingAs($this->owner)
        ->getJson(route('gym.enquiries.check-mobile', ['mobile' => '9000000001']))
        ->assertOk()
        ->assertJson(['exists' => true, 'name' => 'Asha Rao', 'branch' => 'Vesu Branch']);

    $this->getJson(route('gym.enquiries.check-mobile', ['mobile' => '9000000002']))
        ->assertOk()
        ->assertJson(['exists' => false]);
});

test('the enquiry list follows the selected branch', function () {
    EnquiryFollowUp::factory()->for(Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Satellite', 'customer_last_name' => 'Lead']))->create();
    EnquiryFollowUp::factory()->for(Enquiry::factory()->for($this->otherBranch)->create(['customer_first_name' => 'Vesu', 'customer_last_name' => 'Lead']))->create();
    Enquiry::factory()->create(['customer_first_name' => 'Other', 'customer_last_name' => 'Gym Lead']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index'))
        ->assertOk()
        ->assertSee('Satellite Lead')
        ->assertSee('Vesu Lead')
        ->assertDontSee('Other Gym Lead');

    $this->withSession([BranchContext::SESSION_KEY => $this->otherBranch->id])
        ->get(route('gym.enquiries.index'))
        ->assertOk()
        ->assertSee('Vesu Lead')
        ->assertDontSee('Satellite Lead');
});

test('the enquiry list can be searched by full name and filtered by convertibility', function () {
    EnquiryFollowUp::factory()->for(Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Kavya', 'customer_last_name' => 'Mehta']))->create(['convertibility' => 'hot']);
    EnquiryFollowUp::factory()->for(Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Ronak', 'customer_last_name' => 'Joshi']))->create(['convertibility' => 'cold']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index', ['convertibility' => 'hot']))
        ->assertSee('Kavya Mehta')
        ->assertDontSee('Ronak Joshi');

    $this->get(route('gym.enquiries.index', ['search' => 'Ronak Joshi']))
        ->assertSee('Ronak Joshi')
        ->assertDontSee('Kavya Mehta');
});

test('editing a client gives them a fixed batch of their own branch only', function () {
    $enquiry = Enquiry::factory()->for($this->branch)->create();
    $batch = Batch::factory()->for($this->branch)->create(['name' => 'Early Birds']);
    $otherBranchBatch = Batch::factory()->for(Branch::factory()->for($this->gym))->create();

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.edit', $enquiry))
        ->assertOk()
        ->assertSeeInOrder(['Fixed Batch', 'Early Birds']);

    $this->actingAs($this->owner)
        ->put(route('gym.enquiries.update', $enquiry), validEnquiry(['batch_id' => $otherBranchBatch->id]))
        ->assertSessionHasErrors('batch_id');

    $this->actingAs($this->owner)
        ->put(route('gym.enquiries.update', $enquiry), validEnquiry(['batch_id' => $batch->id]))
        ->assertSessionHasNoErrors();

    expect($enquiry->refresh()->batch_id)->toBe($batch->id);
});
