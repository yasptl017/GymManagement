<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-14 10:00:00');

    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->owner = $this->gym->owner;
});

/**
 * @param  array<string, mixed>  $attributes
 */
function birthdayMember(string $dateOfBirth, array $attributes = []): Enquiry
{
    return Enquiry::factory()->for(test()->branch)->create(['date_of_birth' => $dateOfBirth, ...$attributes]);
}

test('the page lists birthdays of the last 30 days by day and month, in any year', function () {
    $today = birthdayMember('2009-12-14', ['customer_first_name' => 'Kunj', 'customer_last_name' => 'Thakkar']);
    $earlier = birthdayMember('2011-11-16', ['customer_first_name' => 'Kayan', 'customer_last_name' => 'Patel']);
    birthdayMember('2012-07-28', ['customer_first_name' => 'Yatharth', 'customer_last_name' => 'Thakkar']);
    birthdayMember('2010-12-20', ['customer_first_name' => 'Madhav', 'customer_last_name' => 'Joshi']);
    Enquiry::factory()->for($this->branch)->create(['date_of_birth' => null, 'customer_first_name' => 'Nobirth']);

    $this->actingAs($this->owner)
        ->get(route('gym.members.birthdays'))
        ->assertOk()
        ->assertSeeInOrder(['Members Birthday', 'Birth Date', 'Member Name &amp; Number', 'Member Code', 'Gender', 'Added By', 'Birthday Date', 'Status', 'Action'], false)
        ->assertSee(['November 14 - December 14', 'Total Members', 'data-copy="'.$today->code.'"', 'Birthday today', 'Dec 14, 2009'], false)
        ->assertSeeInOrder(['Kayan Patel', 'Kunj Thakkar'])
        ->assertDontSee(['Yatharth Thakkar', 'Madhav Joshi', 'Nobirth'])
        ->assertViewHas('members', fn ($members): bool => $members->total() === 2 && $members->first()->is($earlier));
});

test('a birth date range that crosses the new year wraps around', function () {
    birthdayMember('2000-12-28', ['customer_first_name' => 'December']);
    birthdayMember('2001-01-03', ['customer_first_name' => 'January']);
    birthdayMember('2002-06-01', ['customer_first_name' => 'June']);

    $this->actingAs($this->owner)
        ->get(route('gym.members.birthdays', ['from' => '2026-12-25', 'to' => '2027-01-05']))
        ->assertOk()
        ->assertSee('December 25 - January 5')
        ->assertSeeInOrder(['December', 'January'])
        ->assertDontSee('June');
});

test('birthdays can be filtered by search, gender, status, client rep and trainer', function () {
    $staff = User::factory()->role(UserRole::Staff)->for($this->gym, 'employer')->create();
    $trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create();
    $match = birthdayMember('1995-12-10', [
        'customer_first_name' => 'Heer', 'gender' => 'female', 'mobile' => '9313225649',
        'client_rep_id' => $staff->id, 'assigned_trainer_id' => $trainer->id,
    ]);
    birthdayMember('1995-12-10', ['customer_first_name' => 'Other', 'gender' => 'male', 'mobile' => '9000000000']);
    birthdayMember('1995-12-10', ['customer_first_name' => 'Gone', 'gender' => 'female', 'deactivated_at' => now()]);

    $this->actingAs($this->owner);

    $totalFor = fn (array $query): int => $this->get(route('gym.members.birthdays', $query))->assertOk()->viewData('members')->total();

    expect($totalFor(['search' => '3225649']))->toBe(1)
        ->and($totalFor(['gender' => 'female']))->toBe(2)
        ->and($totalFor(['member_status' => 'live']))->toBe(2)
        ->and($totalFor(['member_status' => 'inactive']))->toBe(1)
        ->and($totalFor(['client_rep' => $staff->id]))->toBe(1)
        ->and($totalFor(['assigned_trainer' => $trainer->id]))->toBe(1);

    $this->get(route('gym.members.birthdays', ['client_rep' => $staff->id]))->assertSee($match->customer_name);
});

test('the page only shows members of the owner\'s branches', function () {
    birthdayMember('1990-12-01', ['customer_first_name' => 'Mine']);
    Enquiry::factory()->for(Branch::factory()->create())->create(['date_of_birth' => '1990-12-01', 'customer_first_name' => 'Theirs']);

    $this->actingAs($this->owner)
        ->get(route('gym.members.birthdays'))
        ->assertSee('Mine')
        ->assertDontSee('Theirs');
});

test('the birthday list exports to csv', function () {
    $member = birthdayMember('1999-12-01', ['customer_first_name' => 'Rudra', 'customer_last_name' => 'Barot']);

    $response = $this->actingAs($this->owner)->get(route('gym.members.birthdays.export'));

    $response->assertOk()->assertDownload();
    expect($response->streamedContent())
        ->toContain('"Member Code","Member Name"')
        ->toContain($member->code)
        ->toContain('Rudra Barot')
        ->toContain('1999-12-01');
});

test('selected members can be deactivated, activated and deleted', function () {
    $member = birthdayMember('1999-12-01');
    $member->followUps()->create([
        'type' => 'enquiry', 'response' => 'follow_up_again', 'convertibility' => 'hot', 'contact_type' => 'phone',
        'next_followup_date' => today(), 'comment' => 'Call', 'created_by' => $this->owner->id,
    ]);
    $theirs = Enquiry::factory()->for(Branch::factory()->create())->create();

    $this->actingAs($this->owner)->from(route('gym.members.birthdays'));

    $this->post(route('gym.enquiries.bulk'), ['action' => 'deactivate', 'subject' => 'member', 'ids' => [$member->id]])
        ->assertRedirect(route('gym.members.birthdays'))
        ->assertSessionHas('status', '1 member deactivated.');
    expect($member->fresh()->deactivated_at)->not->toBeNull();

    $this->post(route('gym.enquiries.bulk'), ['action' => 'reactivate', 'subject' => 'member', 'ids' => [$member->id]]);
    expect($member->fresh()->deactivated_at)->toBeNull();

    $this->post(route('gym.enquiries.bulk'), ['action' => 'delete', 'subject' => 'member', 'ids' => [$member->id, $theirs->id]])
        ->assertSessionHas('status', '1 member deleted.');
    expect(Enquiry::find($member->id))->toBeNull()
        ->and($member->followUps()->count())->toBe(0)
        ->and($theirs->fresh())->not->toBeNull();
});

test('member birthday is in the members menu', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.members.birthdays'))
        ->assertSee(['Member Birthday', route('gym.members.birthdays')]);
});

test('birthdays can be filtered by age band, level and member segment', function () {
    $young = birthdayMember('2004-12-10', ['fitness_level' => 1]);
    $older = birthdayMember('1985-12-10', ['fitness_level' => 3]);
    Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $older->id, 'is_bounced' => true]);

    $this->actingAs($this->owner);
    $idsFor = fn (array $query): array => $this->get(route('gym.members.birthdays', $query))->assertOk()->viewData('members')->pluck('id')->all();

    expect($idsFor(['age_band' => '18-24']))->toBe([$young->id])
        ->and($idsFor(['level' => '3']))->toBe([$older->id])
        ->and($idsFor(['segment' => 'bounced']))->toBe([$older->id]);
    $this->get(route('gym.members.birthdays', ['segment' => 'unknown']))->assertSessionHasErrors('segment');
});
