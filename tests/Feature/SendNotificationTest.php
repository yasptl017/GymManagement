<?php

use App\Models\AppNotification;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\Subscription;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15');

    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Satellite']);

    $customer = fn (string $name, string $gender, array $interests = ['weight_training']): Enquiry => Enquiry::factory()
        ->for($this->branch)
        ->create(['customer_first_name' => $name, 'gender' => $gender, 'interested_in' => $interests]);
    $subscribe = fn (Enquiry $member, string $endDate): Subscription => Subscription::factory()
        ->for($this->branch)
        ->for($member, 'member')
        ->create(['start_date' => Carbon::parse($endDate)->subMonth(), 'end_date' => $endDate]);

    $this->maleEnquiry = $customer('Arjun', 'male');
    $this->femaleEnquiry = $customer('Bina', 'female', ['personal_training']);
    $this->maleMember = $customer('Chirag', 'male');
    $subscribe($this->maleMember, '2027-01-10');
    $this->femaleMember = $customer('Disha', 'female', ['personal_training']);
    $subscribe($this->femaleMember, '2027-01-10');
    $subscribe($this->femaleMember, '2026-11-01');
    $this->expiredMember = $customer('Esha', 'female');
    $subscribe($this->expiredMember, '2026-12-01');

    $deactivated = $customer('Farhan', 'male');
    $deactivated->forceFill(['deactivated_at' => now()])->save();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function notificationForm(array $overrides = []): array
{
    return [
        'user_group' => 'members',
        'fitness_category' => '',
        'title' => 'Gym closed on Sunday',
        'body' => 'The gym will stay closed this Sunday for maintenance.',
        ...$overrides,
    ];
}

test('the notifications menu links to send notification first', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.dashboard'))
        ->assertSeeInOrder(['Notifications', 'Notifications', 'WhatsApp Settings', 'WhatsApp API'])
        ->assertSee(route('gym.notifications.create'));
});

test('the send notification form shows the groups and categories', function () {
    $this->actingAs($this->owner)
        ->get(route('gym.notifications.create'))
        ->assertOk()
        ->assertSeeInOrder(['Select Group Of User', 'All Enquiries', 'All Male Enquiries', 'All Female Enquiries', 'All Members', 'All Male Members', 'All Female Members', 'Expired Membership'])
        ->assertSeeInOrder(['Select Fitness Category', 'All Categories', 'Weight Training', 'Personal Training / Nutrition'])
        ->assertSeeInOrder(['Message Title', 'Message Body', 'maxlength="160"', 'data-char-count="body"', 'Send Notification'], false)
        ->assertSee('No notifications sent yet.');
});

test('a notification goes to everyone in the chosen group', function (string $group, ?string $category, array $expected) {
    $this->actingAs($this->owner)
        ->post(route('gym.notifications.store'), notificationForm(['user_group' => $group, 'fitness_category' => $category]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gym.notifications.create'));

    $notification = AppNotification::sole();

    expect($notification->recipients->pluck('customer_first_name')->sort()->values()->all())->toBe($expected);
    expect($notification->recipient_count)->toBe(count($expected));
})->with([
    'all enquiries' => ['enquiries', null, ['Arjun', 'Bina']],
    'male enquiries' => ['male_enquiries', null, ['Arjun']],
    'female enquiries' => ['female_enquiries', null, ['Bina']],
    'all members' => ['members', null, ['Chirag', 'Disha', 'Esha']],
    'male members' => ['male_members', null, ['Chirag']],
    'female members' => ['female_members', null, ['Disha', 'Esha']],
    'active members' => ['active_members', null, ['Chirag', 'Disha']],
    'expired membership' => ['expired_members', null, ['Esha']],
    'members in a category' => ['members', 'personal_training', ['Disha']],
    'enquiries in a category' => ['enquiries', 'weight_training', ['Arjun']],
]);

test('a sent notification is saved and listed', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.notifications.store'), notificationForm(['title' => '  Gym   closed on Sunday ', 'fitness_category' => 'weight_training']))
        ->assertSessionHas('status', 'Notification sent to 2 customers.');

    expect(AppNotification::sole())
        ->gym_id->toBe($this->gym->id)
        ->branch_id->toBeNull()
        ->created_by->toBe($this->owner->id)
        ->title->toBe('Gym closed on Sunday')
        ->fitness_category->toBe('weight_training');

    $this->actingAs($this->owner)
        ->get(route('gym.notifications.create'))
        ->assertSeeInOrder(['Sent Notifications', 'Gym closed on Sunday', 'The gym will stay closed this Sunday for maintenance.', 'All Members · Weight Training', '2 customers · All branches', '15 Dec 2026', $this->owner->name]);
});

test('notifications only reach customers at the selected branch', function () {
    $otherBranch = Branch::factory()->for($this->gym)->create(['name' => 'Vesu']);
    $otherMember = Enquiry::factory()->for($otherBranch)->create();
    Subscription::factory()->for($otherBranch)->for($otherMember, 'member')->create();

    $this->actingAs($this->owner)
        ->withSession([BranchContext::SESSION_KEY => $otherBranch->id])
        ->post(route('gym.notifications.store'), notificationForm())
        ->assertSessionHas('status', 'Notification sent to 1 customer.');

    $notification = AppNotification::sole();
    expect($notification->branch_id)->toBe($otherBranch->id);
    expect($notification->recipients->pluck('id')->all())->toBe([$otherMember->id]);
});

test('customers of another gym never receive the notification', function () {
    $otherMember = Enquiry::factory()->create();
    Subscription::factory()->for($otherMember->branch)->for($otherMember, 'member')->create();

    $this->actingAs($this->owner)->post(route('gym.notifications.store'), notificationForm());

    expect(AppNotification::sole()->recipients->pluck('id'))->not->toContain($otherMember->id);
});

test('a group with no one in it is rejected', function () {
    $this->actingAs($this->owner)
        ->post(route('gym.notifications.store'), notificationForm(['user_group' => 'male_enquiries', 'fitness_category' => 'personal_training']))
        ->assertSessionHasErrors(['user_group' => 'No one in this group matches. Choose another group or category.']);

    expect(AppNotification::count())->toBe(0);
});

test('invalid notifications are rejected', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('gym.notifications.store'), notificationForm($overrides))
        ->assertSessionHasErrors($field);

    expect(AppNotification::count())->toBe(0);
})->with([
    'unknown group' => [['user_group' => 'everyone'], 'user_group'],
    'unknown category' => [['fitness_category' => 'swimming'], 'fitness_category'],
    'missing title' => [['title' => ''], 'title'],
    'missing body' => [['body' => '   '], 'body'],
    'body over 160 characters' => [['body' => str_repeat('a', 161)], 'body'],
]);

test('members cannot send notifications', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('gym.notifications.create'))->assertForbidden();
    $this->actingAs($member)->post(route('gym.notifications.store'), notificationForm())->assertForbidden();
});
