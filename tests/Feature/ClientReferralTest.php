<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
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
 * @param  array<string, mixed>  $attributes
 */
function referral(array $attributes = []): Enquiry
{
    return Enquiry::factory()->for(test()->branch)->create([
        'referred_by_user_id' => null,
        'referred_member_code' => null,
        'third_party_referral_name' => null,
        ...$attributes,
    ]);
}

test('the client referrals page lists referred clients with the format columns', function () {
    $byStaff = referral([
        'customer_first_name' => 'Kavya', 'customer_last_name' => 'Mehta', 'mobile' => '9876500001',
        'referred_by_user_id' => $this->staff->id,
        'address_line_1' => '12 Lake View', 'city' => 'Ahmedabad', 'address_line_2' => null, 'state' => null, 'pincode' => '380015',
    ]);
    referral(['customer_first_name' => 'Ronak', 'customer_last_name' => 'Joshi', 'referred_member_code' => 'M-01101']);
    referral(['customer_first_name' => 'Isha', 'customer_last_name' => 'Rao', 'third_party_referral_name' => 'City Clinic']);
    referral(['customer_first_name' => 'Walk', 'customer_last_name' => 'In']);

    $this->actingAs($this->owner)
        ->get(route('gym.members.referrals'))
        ->assertOk()
        ->assertSeeInOrder(['Client Referrals List', 'Created Date', 'Client Code', 'Date of Referral', 'Referral from', 'Referral from type', 'Referred to', 'Referral No.', 'Referral Address', 'Referral Has Downloaded'])
        ->assertSee(['November 14, 2026 - December 14, 2026', $byStaff->code, 'data-copy="'.$byStaff->code.'"', 'Yogesh Zala', 'Staff', 'Kavya Mehta', '+91 9876500001', '12 Lake View, Ahmedabad, 380015'], false)
        ->assertSee(['M-01101', 'Member', 'Ronak Joshi', 'City Clinic', 'Third Party', 'Isha Rao'])
        ->assertDontSee('Walk In')
        ->assertViewHas('referrals', fn ($referrals): bool => $referrals->total() === 3);
});

test('referrals are filtered by created date', function () {
    $recent = referral(['third_party_referral_name' => 'Recent']);
    $old = referral(['third_party_referral_name' => 'Old']);
    $old->forceFill(['created_at' => '2026-09-01 10:00:00'])->save();

    $this->actingAs($this->owner);

    $this->get(route('gym.members.referrals'))
        ->assertViewHas('referrals', fn ($referrals): bool => $referrals->pluck('id')->all() === [$recent->id]);

    $this->get(route('gym.members.referrals', ['from' => '2026-08-01', 'to' => '2026-09-30']))
        ->assertSee('August 1, 2026 - September 30, 2026')
        ->assertViewHas('referrals', fn ($referrals): bool => $referrals->pluck('id')->all() === [$old->id]);
});

test('the referral dates must be in order', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.members.referrals', ['from' => '2026-12-10', 'to' => '2026-12-01']))
        ->assertSessionHasErrors('to');
});

test('referrals of other gyms and deactivated clients are hidden', function () {
    Enquiry::factory()->create(['third_party_referral_name' => 'Elsewhere']);
    referral(['third_party_referral_name' => 'Hidden', 'deactivated_at' => now()]);

    $this->actingAs($this->owner)
        ->get(route('gym.members.referrals'))
        ->assertSee('No referrals in these dates')
        ->assertDontSee(['Elsewhere', 'Hidden']);
});

test('client referrals is in the members dropdown', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSee(['Client Referrals', route('gym.members.referrals')]);
});

test('members cannot open client referrals', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('gym.members.referrals'))
        ->assertForbidden();
});

test('a member id referral shows who that client is', function () {
    $referrer = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Hetal', 'customer_last_name' => 'Desai', 'status' => 'converted']);
    $lead = Enquiry::factory()->for($this->branch)->create(['customer_first_name' => 'Mitesh', 'customer_last_name' => 'Patel']);
    referral(['customer_first_name' => 'Brought', 'customer_last_name' => 'ByMember', 'referred_member_code' => $referrer->code]);
    referral(['customer_first_name' => 'Brought', 'customer_last_name' => 'ByLead', 'referred_member_code' => $lead->code]);

    $this->actingAs($this->owner)
        ->get(route('gym.members.referrals'))
        ->assertOk()
        ->assertSeeInOrder(['Hetal Desai', $referrer->code, 'Member', 'Brought ByMember'])
        ->assertSeeInOrder(['Mitesh Patel', $lead->code, 'Enquiry', 'Brought ByLead']);
});

test('referrals can be searched by mobile number or email', function () {
    referral(['customer_first_name' => 'Found', 'mobile' => '9876544444', 'third_party_referral_name' => 'Clinic']);
    referral(['customer_first_name' => 'Hidden', 'mobile' => '9876555555', 'third_party_referral_name' => 'Clinic']);

    $this->actingAs($this->owner)
        ->get(route('gym.members.referrals', ['search' => '9876544444']))
        ->assertOk()
        ->assertSee('Found')
        ->assertDontSee('Hidden');
});
