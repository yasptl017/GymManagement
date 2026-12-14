<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\Gym;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-14 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
    $this->staff = User::factory()->role(UserRole::Staff)->for($this->gym, 'employer')->create();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function analysedEnquiry(array $attributes = []): Enquiry
{
    return Enquiry::factory()->for(test()->branch)->create([
        'status' => 'open',
        'gender' => 'male',
        'enquiry_date' => '2026-12-01',
        'city' => 'Ahmedabad',
        'source_promotion' => 'walk_in',
        ...$attributes,
    ]);
}

test('the analysis page shows totals, ages and the gender table', function () {
    analysedEnquiry(['enquiry_date' => '2026-12-10']);
    analysedEnquiry(['enquiry_date' => '2026-10-01', 'gender' => 'female']);
    analysedEnquiry(['status' => 'lost', 'enquiry_date' => '2026-11-20']);
    analysedEnquiry(['status' => 'converted', 'gender' => 'other']);
    analysedEnquiry(['deactivated_at' => now()]);
    Enquiry::factory()->create(['enquiry_date' => '2026-12-01']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.analysis'))
        ->assertOk()
        ->assertSee(['Enquiry Analysis', 'Average Enquiries Per Month', 'Enquiry month-wise graph', 'This v/s That Comparison', 'Enquiry Gender Analysis', 'Enquiry Source Analysis', 'Enquiry Conversions From Enquiries', 'Enquiry Followup Analysis', 'Enquiry Location Analysis'])
        ->assertViewHas('overview', fn (array $overview): bool => $overview['total'] === 4
            && $overview['open'] === 2
            && $overview['lost'] === 1
            && $overview['converted'] === 1
            && $overview['new_last_30_days'] === 3
            && $overview['average_per_month'] === 1
            && $overview['open_by_age'] === ['Under 15 days' => 1, '15 - 30 days' => 0, '30 - 60 days' => 0, '60 - 90 days' => 1, 'More than 90 days' => 0])
        ->assertViewHas('genderByStatus', fn (array $table): bool => $table['all'] === ['male' => 2, 'female' => 1, 'other' => 1]
            && $table['open'] === ['male' => 1, 'female' => 1, 'other' => 0]);
});

test('the month-wise graph counts the chosen year', function () {
    analysedEnquiry(['enquiry_date' => '2025-03-05']);
    analysedEnquiry(['enquiry_date' => '2025-03-25']);
    analysedEnquiry(['enquiry_date' => '2026-03-25']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.analysis', ['year' => 2025]))
        ->assertOk()
        ->assertSee('March 2025')
        ->assertViewHas('years', [2026, 2025])
        ->assertViewHas('monthly', fn (array $monthly): bool => $monthly[3] === 2 && array_sum($monthly) === 2);
});

test('this v/s that compares date ranges and client reps', function () {
    $mine = analysedEnquiry(['client_rep_id' => $this->owner->id, 'gender' => 'female', 'status' => 'converted', 'source_promotion' => 'just_dial', 'city' => 'Surat']);
    EnquiryFollowUp::factory()->count(3)->for($mine)->create();
    analysedEnquiry(['client_rep_id' => $this->staff->id]);
    analysedEnquiry(['enquiry_date' => '2026-11-15']);

    $response = $this->actingAs($this->owner)->get(route('gym.enquiries.analysis', [
        'this_rep' => $this->owner->id,
        'that_from' => '2026-11-01',
        'that_to' => '2026-11-30',
    ]))->assertOk();

    $sides = $response->viewData('sides');

    expect($sides['this']['data'])
        ->total->toBe(1)
        ->gender->toBe(['Male' => 0, 'Female' => 1, 'Other' => 0])
        ->sources->toBe(['Just Dial' => 1])
        ->conversions->toBe(['open' => 0, 'converted' => 1, 'lost' => 0, 'rate' => 100.0])
        ->follow_ups->toBe(['0 - 1' => 0, '2 - 5' => 1, '6 - 10' => 0, 'Above 10' => 0])
        ->locations->toBe(['Surat' => 1]);

    expect($sides['that']['data']['total'])->toBe(1)
        ->and($sides['that']['from']->toDateString())->toBe('2026-11-01');
});

test('the comparison rejects a client rep from another gym', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.analysis', ['this_rep' => User::factory()->create()->id]))
        ->assertSessionHasErrors('this_rep');
});

test('the analysis page is linked from the sidebar and the list', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index'))
        ->assertSee(['Enquiry Analysis', 'View Analysis', route('gym.enquiries.analysis')]);
});

test('the list and history pages offer the whatsapp composer', function () {
    $enquiry = analysedEnquiry();
    EnquiryFollowUp::factory()->for($enquiry)->create();

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index'))
        ->assertSee(['Send Customized WhatsApp', 'WhatsApp Template', 'Thank you for enquiring', 'data-whatsapp-open'], false);

    $this->get(route('gym.enquiries.follow-ups.index', $enquiry))
        ->assertSee(['WhatsApp Template', 'id="whatsapp-dialog"'], false);
});

test('members cannot open the analysis page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('gym.enquiries.analysis'))
        ->assertForbidden();
});
