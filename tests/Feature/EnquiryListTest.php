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
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
    $this->trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Prince Yogi']);
});

/**
 * Create an enquiry in the test gym with a latest follow-up.
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $followUp
 */
function enquiry(array $attributes = [], array $followUp = []): Enquiry
{
    $enquiry = Enquiry::factory()->for(test()->branch)->create($attributes);
    EnquiryFollowUp::factory()->for($enquiry)->create($followUp);

    return $enquiry;
}

test('the list shows the enquiry columns, counters and staff summary', function () {
    $enquiry = enquiry(
        ['customer_first_name' => 'Prayang', 'customer_last_name' => 'Kathuria', 'client_rep_id' => $this->owner->id, 'remarks' => 'Wants a morning batch', 'source_enquiry' => 'walk_in', 'source_promotion' => 'just_dial', 'followup_stage' => 'demo_scheduled'],
        ['comment' => 'Demo Scheduled', 'convertibility' => 'hot'],
    );
    enquiry(['status' => 'lost']);
    enquiry(['status' => 'converted']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index'))
        ->assertOk()
        ->assertSeeInOrder(['Enquiry Code', 'Date of Enquiry', 'Name &amp; Number', 'Trial Booked', 'Remarks', 'Handled By', 'Source of Enquiry', 'Source of Promotion', 'Comment', 'Action'], false)
        ->assertSee([$enquiry->code, 'Prayang Kathuria', 'Wants a morning batch', 'Walk In', 'Just Dial', 'Demo Scheduled', 'FollowUp history', 'Quick FollowUp'])
        ->assertSee(['Open Enquiries', 'Closed Enquiries', 'Not Interested'])
        ->assertSee('Total Enquiries (Open &amp; Not Interested) Added', false)
        ->assertViewHas('statusCounts', fn ($counts): bool => $counts['open'] === 1 && $counts['lost'] === 1 && $counts['converted'] === 1)
        ->assertViewHas('staffSummary', fn ($summary): bool => $summary->contains(fn (array $row): bool => $row['name'] === $this->owner->name && $row['total'] === 1));
});

test('the list can be filtered from the filter panel', function (array $filters, array $match, array $miss) {
    $expected = enquiry($match['enquiry'] ?? [], $match['follow_up'] ?? []);
    $other = enquiry($miss['enquiry'] ?? [], $miss['follow_up'] ?? []);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index', $filters))
        ->assertOk()
        ->assertViewHas('enquiries', fn ($enquiries): bool => $enquiries->pluck('id')->all() === [$expected->id]);
})->with([
    'source of promotion' => [['source_promotion' => 'just_dial'], ['enquiry' => ['source_promotion' => 'just_dial']], ['enquiry' => ['source_promotion' => 'banner']]],
    'source of enquiry' => [['source_enquiry' => 'call'], ['enquiry' => ['source_enquiry' => 'call']], ['enquiry' => ['source_enquiry' => 'walk_in']]],
    'gender' => [['gender' => 'female'], ['enquiry' => ['gender' => 'female']], ['enquiry' => ['gender' => 'male']]],
    'lead type' => [['convertibility' => 'expected'], ['follow_up' => ['convertibility' => 'expected']], ['follow_up' => ['convertibility' => 'cold']]],
    'lead status' => [['status' => 'lost'], ['enquiry' => ['status' => 'lost']], ['enquiry' => ['status' => 'open']]],
    'not assigned client rep' => [['client_rep' => 'none'], ['enquiry' => ['client_rep_id' => null]], ['enquiry' => ['client_rep_id' => 1]]],
    'on trial' => [['on_trial' => 'yes'], ['enquiry' => ['followup_stage' => 'training_scheduled']], ['enquiry' => ['followup_stage' => 'tapped']]],
    'followup stage' => [['followup_stage' => 'untapped'], ['enquiry' => ['followup_stage' => 'untapped']], ['enquiry' => ['followup_stage' => 'tapped']]],
    'age band' => [['age_band' => '25-34'], ['enquiry' => ['date_of_birth' => now()->subYears(30)]], ['enquiry' => ['date_of_birth' => now()->subYears(50)]]],
    'interested in' => [['interested_in' => ['personal_training']], ['enquiry' => ['interested_in' => ['personal_training']]], ['enquiry' => ['interested_in' => ['weight_training']]]],
    'this month' => [['period' => 'this_month'], ['enquiry' => ['enquiry_date' => today()]], ['enquiry' => ['enquiry_date' => today()->subMonthsNoOverflow(2)]]],
    'custom range' => [['period' => 'custom', 'from' => today()->subDays(3)->toDateString(), 'to' => today()->toDateString()], ['enquiry' => ['enquiry_date' => today()->subDay()]], ['enquiry' => ['enquiry_date' => today()->subDays(10)]]],
    'follow up date' => [['period' => 'last_7_days', 'date_basis' => 'follow_up'], ['follow_up' => ['next_followup_date' => today()->subDays(2)]], ['follow_up' => ['next_followup_date' => today()->subDays(20)]]],
]);

test('the assigned trainer filter matches the trainer', function () {
    $expected = enquiry(['assigned_trainer_id' => $this->trainer->id]);
    enquiry();

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.index', ['assigned_trainer' => $this->trainer->id]))
        ->assertViewHas('enquiries', fn ($enquiries): bool => $enquiries->pluck('id')->all() === [$expected->id]);
});

test('bulk actions only touch the owner\'s enquiries', function () {
    $mine = enquiry(['followup_stage' => 'untapped']);
    $foreign = Enquiry::factory()->create(['followup_stage' => 'untapped']);

    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.bulk'), ['action' => 'mark_tapped', 'ids' => [$mine->id, $foreign->id]])
        ->assertSessionHas('status', '1 enquiry marked as tapped.');

    expect($mine->fresh()->followup_stage)->toBe('tapped')
        ->and($foreign->fresh()->followup_stage)->toBe('untapped');
});

test('enquiries can be deactivated and reactivated', function () {
    $enquiry = enquiry(['customer_first_name' => 'Hidden', 'customer_last_name' => 'Lead']);

    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.bulk'), ['action' => 'deactivate', 'ids' => [$enquiry->id]]);

    expect($enquiry->fresh()->deactivated_at)->not->toBeNull();

    $this->get(route('gym.enquiries.index'))->assertDontSee('Hidden Lead');
    $this->get(route('gym.enquiries.index', ['view' => 'deactivated']))->assertSee(['Deactivated Enquiries', 'Hidden Lead', 'Reactivate']);

    $this->post(route('gym.enquiries.bulk'), ['action' => 'reactivate', 'ids' => [$enquiry->id]]);

    expect($enquiry->fresh()->deactivated_at)->toBeNull();
});

test('bulk actions need a selection', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.bulk'), ['action' => 'deactivate'])
        ->assertSessionHasErrors('ids');
});

test('row actions close, mark not interested or move the stage', function (string $action, string $status, ?string $stage) {
    $enquiry = enquiry(['followup_stage' => 'tapped']);

    $this->actingAs($this->owner)
        ->patch(route('gym.enquiries.stage', $enquiry), ['action' => $action])
        ->assertSessionHas('status');

    expect($enquiry->fresh())
        ->status->toBe($status)
        ->followup_stage->toBe($stage ?? 'tapped');
})->with([
    'close' => ['close', 'converted', null],
    'not interested' => ['not_interested', 'lost', null],
    'demo scheduled' => ['demo_scheduled', 'open', 'demo_scheduled'],
    'payment received closes' => ['payment_received', 'converted', 'payment_received'],
]);

test('a quick follow up is logged and updates the status', function () {
    $enquiry = enquiry();

    $this->actingAs($this->owner)
        ->post(route('gym.enquiries.follow-ups.store', $enquiry), [
            'followup_type' => 'pt_trial',
            'followup_assigned_to_id' => $this->trainer->id,
            'followup_response' => 'successful',
            'followup_convertibility' => 'successful',
            'followup_contact_type' => 'whatsapp',
            'followup_comment' => 'Joining Call',
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    expect($enquiry->fresh()->status)->toBe('converted')
        ->and($enquiry->followUps()->count())->toBe(2)
        ->and($enquiry->fresh()->latestFollowUp)
        ->type->toBe('pt_trial')
        ->assigned_to_id->toBe($this->trainer->id)
        ->next_followup_date->isToday()->toBeTrue();
});

test('the follow up history shows every follow up', function () {
    $enquiry = enquiry(['customer_first_name' => 'Asha', 'customer_last_name' => 'Rao'], ['comment' => 'First call made']);
    EnquiryFollowUp::factory()->for($enquiry)->create(['comment' => 'Second call made']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.follow-ups.index', $enquiry))
        ->assertOk()
        ->assertSee(['Asha Rao', $enquiry->code, 'First call made', 'Second call made', 'Add Follow up']);
});

test('an enquiry can be edited', function () {
    $enquiry = enquiry(['customer_first_name' => 'Old', 'customer_last_name' => 'Name', 'gender' => 'male']);

    $this->actingAs($this->owner)
        ->get(route('gym.enquiries.edit', $enquiry))
        ->assertOk()
        ->assertSee(['Edit Enquiry', 'value="Old"'], false)
        ->assertDontSee('Add Follow Up');

    $this->put(route('gym.enquiries.update', $enquiry), [
        'branch_id' => $this->branch->id,
        'customer_first_name' => 'New',
        'customer_last_name' => 'Name',
        'country_code' => '+91',
        'mobile' => '9876500000',
        'enquiry_date' => today()->toDateString(),
        'client_rep_id' => $this->owner->id,
        'gender' => 'female',
        'source_promotion' => 'banner',
        'source_enquiry' => 'call',
        'followup_stage' => 'demo_conducted',
    ])->assertRedirect(route('gym.enquiries.index'))->assertSessionHasNoErrors();

    expect($enquiry->fresh())
        ->customer_name->toBe('New Name')
        ->gender->toBe('female')
        ->followup_stage->toBe('demo_conducted')
        ->followUps->toHaveCount(1);
});

test('another gym\'s enquiry cannot be viewed or changed', function () {
    $foreign = EnquiryFollowUp::factory()->create()->enquiry;

    $this->actingAs($this->owner);

    $this->get(route('gym.enquiries.edit', $foreign))->assertForbidden();
    $this->get(route('gym.enquiries.follow-ups.index', $foreign))->assertForbidden();
    $this->patch(route('gym.enquiries.stage', $foreign), ['action' => 'close'])->assertForbidden();
    $this->post(route('gym.enquiries.follow-ups.store', $foreign), [])->assertForbidden();
    $this->put(route('gym.enquiries.update', $foreign), [])->assertForbidden();
});

test('the filtered list can be exported to csv', function () {
    enquiry(['customer_first_name' => 'Kavya', 'customer_last_name' => 'Mehta', 'source_promotion' => 'just_dial']);
    enquiry(['customer_first_name' => 'Ronak', 'customer_last_name' => 'Joshi', 'source_promotion' => 'banner']);
    enquiry(['customer_first_name' => '=HYPERLINK', 'customer_last_name' => 'Attack', 'source_promotion' => 'just_dial']);

    $response = $this->actingAs($this->owner)
        ->get(route('gym.enquiries.export', ['source_promotion' => 'just_dial']))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $csv = $response->streamedContent();

    expect($csv)->toContain('"Enquiry Code","Date of Enquiry"')
        ->toContain('Kavya,Mehta')
        ->not->toContain('Ronak')
        ->toContain("'=HYPERLINK");
});

test('the mobile check ignores the enquiry being edited', function () {
    $enquiry = enquiry(['mobile' => '9000000009']);

    $this->actingAs($this->owner)
        ->getJson(route('gym.enquiries.check-mobile', ['mobile' => '9000000009', 'except' => $enquiry->id]))
        ->assertJson(['exists' => false]);
});
