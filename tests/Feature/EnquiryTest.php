<?php

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\Gym;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Satellite Branch']);
    $this->otherBranch = Branch::factory()->for($this->gym)->create(['name' => 'Vesu Branch']);
    $this->owner = $this->gym->owner;
});

/**
 * @return array<string, mixed>
 */
function validEnquiry(array $overrides = []): array
{
    return [
        'branch_id' => test()->branch->id,
        'customer_name' => 'Priya Shah',
        'customer_email' => 'priya@example.com',
        'mobile' => '9876543210',
        'enquiry_date' => today()->toDateString(),
        'client_rep' => 'Front Desk',
        'gender' => 'female',
        'source_promotion' => 'instagram',
        'source_enquiry' => 'walk_in',
        'followup_type' => 'enquiry',
        'followup_assigned_to' => 'Front Desk',
        'followup_response' => 'interested',
        'followup_convertibility' => 'hot',
        'next_followup_date' => today()->addDays(2)->toDateString(),
        'followup_contact_type' => 'call',
        'followup_comment' => 'Call about the annual plan.',
        'interested_in' => ['weight_training', 'personal_training'],
        ...$overrides,
    ];
}

test('the sidebar shows the enquiry dropdown with add and list links', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Enquiry', 'Add Enquiry', 'List Enquiries'])
        ->assertSee(route('gym.enquiries.create'))
        ->assertSee(route('gym.enquiries.index'));
});

test('the add enquiry form renders every section', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.create'))
        ->assertOk()
        ->assertSeeInOrder([
            'Enquiry Basic Information', 'Lead Source &amp; Assignment', 'Add Follow Up',
            'Remarks &amp; Referral', 'Interested Gym Services', 'Location', 'Emergency Contact',
        ], false)
        ->assertSee('Customer reluctant to give mobile number');
});

test('an enquiry is saved with its first follow up', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry([
            'aadhaar_number' => '2345 6789 0123',
            'pan_number' => 'abcde1234f',
        ]))
        ->assertRedirect(route('gym.enquiries.index'))
        ->assertSessionHasNoErrors();

    $enquiry = Enquiry::sole();

    expect($enquiry->branch_id)->toBe($this->branch->id)
        ->and($enquiry->created_by)->toBe($this->owner->id)
        ->and($enquiry->interested_in)->toBe(['weight_training', 'personal_training'])
        ->and($enquiry->aadhaar_number)->toBe('234567890123')
        ->and($enquiry->pan_number)->toBe('ABCDE1234F')
        ->and($enquiry->status)->toBe('open');

    expect(DB::table('enquiries')->value('aadhaar_number'))->not->toContain('234567890123');

    $followUp = EnquiryFollowUp::sole();

    expect($followUp->enquiry_id)->toBe($enquiry->id)
        ->and($followUp->convertibility)->toBe('hot')
        ->and($followUp->next_followup_date->toDateString())->toBe(today()->addDays(2)->toDateString());
});

test('required fields are validated', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), [])
        ->assertSessionHasErrors([
            'branch_id', 'customer_name', 'mobile', 'client_rep', 'gender', 'source_promotion', 'source_enquiry',
            'followup_type', 'followup_assigned_to', 'followup_response', 'followup_convertibility',
            'followup_contact_type', 'followup_comment',
        ]);

    expect(Enquiry::count())->toBe(0);
});

test('mobile is optional when the customer will not share it', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry(['mobile' => '', 'mobile_withheld' => '1']))
        ->assertSessionHasNoErrors();

    expect(Enquiry::sole())->mobile->toBeNull()->mobile_withheld->toBeTrue();
});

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

test('an enquiry cannot be added to another gym\'s branch', function () {
    $foreignBranch = Branch::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry(['branch_id' => $foreignBranch->id]))
        ->assertSessionHasErrors('branch_id');

    expect(Enquiry::count())->toBe(0);
});

test('save and add another returns to the form', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.store'), validEnquiry(['add_another' => '1']))
        ->assertRedirect(route('gym.enquiries.create'));
});

test('the enquiry list follows the selected branch', function () {
    EnquiryFollowUp::factory()->for(Enquiry::factory()->for($this->branch)->create(['customer_name' => 'Satellite Lead']))->create();
    EnquiryFollowUp::factory()->for(Enquiry::factory()->for($this->otherBranch)->create(['customer_name' => 'Vesu Lead']))->create();
    Enquiry::factory()->create(['customer_name' => 'Other Gym Lead']);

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

test('the enquiry list can be searched and filtered by convertibility', function () {
    EnquiryFollowUp::factory()->for(Enquiry::factory()->for($this->branch)->create(['customer_name' => 'Hot Lead Person']))->create(['convertibility' => 'hot']);
    EnquiryFollowUp::factory()->for(Enquiry::factory()->for($this->branch)->create(['customer_name' => 'Cold Lead Person']))->create(['convertibility' => 'cold']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index', ['convertibility' => 'hot']))
        ->assertSee('Hot Lead Person')
        ->assertDontSee('Cold Lead Person');

    $this->get(route('gym.enquiries.index', ['search' => 'Cold Lead']))
        ->assertSee('Cold Lead Person')
        ->assertDontSee('Hot Lead Person');
});
