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
    $this->staff = User::factory()->role(UserRole::Staff)->for($this->gym, 'employer')->create(['name' => 'Yogesh Zala']);
});

/**
 * An enquiry in the test gym whose latest follow-up is scheduled for the given date.
 *
 * @param  array<string, mixed>  $followUp
 * @param  array<string, mixed>  $enquiry
 */
function followUpOn(string $date, array $followUp = [], array $enquiry = []): EnquiryFollowUp
{
    $record = Enquiry::factory()->for(test()->branch)->create(['status' => 'open', ...$enquiry]);

    return EnquiryFollowUp::factory()->for($record)->create([
        'next_followup_date' => $date,
        'assigned_to_id' => test()->owner->id,
        ...$followUp,
    ]);
}

/**
 * @return list<int>
 */
function listedFollowUpIds(mixed $followUps): array
{
    return $followUps->pluck('id')->sort()->values()->all();
}

test('the dashboard lists missed and due follow ups by default', function () {
    $missed = followUpOn('2026-12-10', enquiry: ['customer_first_name' => 'Kavya', 'customer_last_name' => 'Mehta']);
    $today = followUpOn('2026-12-14');
    $expected = followUpOn('2026-12-20');
    followUpOn('2026-12-01', enquiry: ['status' => 'lost']);
    followUpOn('2026-12-01', enquiry: ['deactivated_at' => now()]);

    $superseded = followUpOn('2026-12-05');
    EnquiryFollowUp::factory()->for($superseded->enquiry)->create(['next_followup_date' => '2026-12-25']);

    $this->actingAs($this->owner)
        ->get(route('gym.follow-ups.index'))
        ->assertOk()
        ->assertSee(['Follow Up Dashboard', 'Missed / Due Follow Ups', 'Kavya Mehta', '4 days overdue', 'Transfer Follow Ups', 'Show all staff insights'])
        ->assertViewHas('followUps', fn ($followUps): bool => listedFollowUpIds($followUps) === [$missed->id, $today->id])
        ->assertViewHas('modeCounts', fn ($counts): bool => $counts['due'] === 2 && $counts['expected'] === 2);
});

test('expected follow ups are the ones scheduled after today', function () {
    followUpOn('2026-12-14');
    $expected = followUpOn('2026-12-18');

    $this->actingAs($this->owner)
        ->get(route('gym.follow-ups.index', ['mode' => 'expected']))
        ->assertViewHas('followUps', fn ($followUps): bool => listedFollowUpIds($followUps) === [$expected->id]);
});

test('follow ups done can be filtered by call response and date logged', function () {
    $notInterested = followUpOn('2026-12-20', ['response' => 'not_interested_high_price']);
    followUpOn('2026-12-20', ['response' => 'successful']);
    $old = followUpOn('2026-12-20', ['response' => 'not_interested_other']);
    $old->forceFill(['created_at' => '2026-11-01 10:00:00'])->save();

    $this->actingAs($this->owner)
        ->get(route('gym.follow-ups.index', ['mode' => 'done', 'response' => 'not_interested', 'from' => '2026-12-01']))
        ->assertOk()
        ->assertSee('Logged On')
        ->assertViewHas('followUps', fn ($followUps): bool => listedFollowUpIds($followUps) === [$notInterested->id]);
});

test('the dashboard filters by staff, client and follow up details', function (array $filters, array $match, array $miss) {
    $expected = followUpOn('2026-12-14', $match['follow_up'] ?? [], $match['enquiry'] ?? []);
    followUpOn('2026-12-14', $miss['follow_up'] ?? [], $miss['enquiry'] ?? []);

    $this->actingAs($this->owner)
        ->get(route('gym.follow-ups.index', $filters))
        ->assertViewHas('followUps', fn ($followUps): bool => listedFollowUpIds($followUps) === [$expected->id]);
})->with([
    'convertibility' => [['convertibility' => 'hot'], ['follow_up' => ['convertibility' => 'hot']], ['follow_up' => ['convertibility' => 'cold']]],
    'gender' => [['gender' => 'female'], ['enquiry' => ['gender' => 'female']], ['enquiry' => ['gender' => 'male']]],
    'follow up type' => [['type' => 'pt_trial'], ['follow_up' => ['type' => 'pt_trial']], ['follow_up' => ['type' => 'enquiry']]],
    'system generated assignee' => [['assigned_to' => 'system'], ['follow_up' => ['assigned_to_id' => null]], []],
    'system generated comment' => [['comment_by' => 'system'], ['follow_up' => ['created_by' => null]], ['follow_up' => ['created_by' => 1]]],
    'date range' => [['from' => '2026-12-12'], ['follow_up' => ['next_followup_date' => '2026-12-13']], ['follow_up' => ['next_followup_date' => '2026-12-02']]],
]);

test('the dashboard filters by the assigned staff member and client rep', function () {
    $mine = followUpOn('2026-12-14', ['assigned_to_id' => $this->staff->id], ['client_rep_id' => $this->staff->id]);
    followUpOn('2026-12-14');

    $this->actingAs($this->owner);

    $this->get(route('gym.follow-ups.index', ['assigned_to' => $this->staff->id]))
        ->assertViewHas('followUps', fn ($followUps): bool => listedFollowUpIds($followUps) === [$mine->id]);
    $this->get(route('gym.follow-ups.index', ['client_rep' => $this->staff->id]))
        ->assertViewHas('followUps', fn ($followUps): bool => listedFollowUpIds($followUps) === [$mine->id]);
});

test('staff insights count missed, today, expected and done follow ups per staff member', function () {
    followUpOn('2026-12-10', ['assigned_to_id' => $this->staff->id, 'created_by' => $this->staff->id]);
    followUpOn('2026-12-14', ['assigned_to_id' => $this->staff->id]);
    followUpOn('2026-12-20', ['assigned_to_id' => $this->staff->id]);

    $this->actingAs($this->owner)
        ->get(route('gym.follow-ups.index'))
        ->assertViewHas('staffInsights', fn ($rows): bool => $rows->firstWhere('name', 'Yogesh Zala') === [
            'name' => 'Yogesh Zala', 'missed' => 1, 'today' => 1, 'expected' => 1, 'done_today' => 1,
        ]);
});

test('open follow ups can be transferred to another staff member', function () {
    $open = followUpOn('2026-12-10');
    $closed = followUpOn('2026-12-10', enquiry: ['status' => 'converted']);
    $foreign = EnquiryFollowUp::factory()->create(['assigned_to_id' => $this->owner->id]);

    $this->actingAs($this->owner)
        ->from(route('gym.follow-ups.index'))
        ->post(route('gym.follow-ups.transfer'), ['transfer_from' => $this->owner->id, 'transfer_to' => $this->staff->id])
        ->assertRedirect(route('gym.follow-ups.index'))
        ->assertSessionHas('status', '1 open follow up transferred.');

    expect($open->fresh()->assigned_to_id)->toBe($this->staff->id)
        ->and($closed->fresh()->assigned_to_id)->toBe($this->owner->id)
        ->and($foreign->fresh()->assigned_to_id)->toBe($this->owner->id);
});

test('a transfer needs two different staff members of the gym', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.follow-ups.transfer'), ['transfer_from' => $this->owner->id, 'transfer_to' => $this->owner->id])
        ->assertSessionHasErrors('transfer_to');

    $this->post(route('gym.follow-ups.transfer'), ['transfer_from' => $this->owner->id, 'transfer_to' => User::factory()->create()->id])
        ->assertSessionHasErrors('transfer_to');
});

test('selected follow ups can be deleted, but not another gym\'s', function () {
    $mine = followUpOn('2026-12-10');
    $foreign = EnquiryFollowUp::factory()->create();

    $this->actingAs($this->owner)
        ->delete(route('gym.follow-ups.destroy'), ['ids' => [$mine->id, $foreign->id]])
        ->assertSessionHas('status', '1 follow up deleted.');

    expect($mine->fresh())->toBeNull()
        ->and($foreign->fresh())->not->toBeNull();
});

test('the shown follow ups can be exported to csv', function () {
    followUpOn('2026-12-10', ['comment' => '=cmd'], ['customer_first_name' => 'Kavya', 'customer_last_name' => 'Mehta']);
    followUpOn('2026-12-20', enquiry: ['customer_first_name' => 'Ronak', 'customer_last_name' => 'Joshi']);

    $csv = $this->actingAs($this->owner)
        ->get(route('gym.follow-ups.export'))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('"Follow Up Type"')
        ->toContain('Kavya Mehta')
        ->toContain("'=cmd")
        ->not->toContain('Ronak Joshi');
});

test('the follow ups page is in the sidebar and offers respond and whatsapp actions', function () {
    followUpOn('2026-12-14');

    $this->actingAs($this->owner)
        ->get(route('gym.follow-ups.index'))
        ->assertSee([route('gym.follow-ups.index'), 'Respond', 'id="follow-up-dialog"', 'id="whatsapp-dialog"', 'id="transfer-dialog"'], false);
});

test('members cannot open the follow up dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('gym.follow-ups.index'))
        ->assertForbidden();
});
