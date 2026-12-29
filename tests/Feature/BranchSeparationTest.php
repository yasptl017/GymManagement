<?php

use App\Enums\UserRole;
use App\Jobs\SendLoggedMessage;
use App\Models\Branch;
use App\Models\ComboOffer;
use App\Models\Coupon;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\BranchLogins;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    $this->gym = Gym::factory()->create(['name' => 'Red Cross']);
    $this->owner = $this->gym->owner;
    $this->sardar = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj', 'phone' => '9876543210']);
    $this->ambaji = Branch::factory()->for($this->gym)->create(['name' => 'Ambaji Nagar', 'phone' => '9876543211']);
    $this->sardarLogin = BranchLogins::create($this->sardar, ['name' => 'Sardar Manager', 'email' => 'sardar@example.test', 'password' => 'branch-secret-1'], false);
    $this->ambajiLogin = BranchLogins::create($this->ambaji, ['name' => 'Ambaji Manager', 'email' => 'ambaji@example.test', 'password' => 'branch-secret-1'], false);
});

/**
 * Drop the request-scoped branch context, as a new request in the app would, before acting as someone else.
 */
function resetBranchContext(): void
{
    app()->forgetScopedInstances();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function separatePlanForm(array $overrides = []): array
{
    return [
        'name' => 'Branch Plan', 'categories' => ['weight_training'], 'show_in_app' => '1', 'restrict_buy_in_app' => '0',
        'allow_class_booking_in_app' => '0', 'disable_messages_and_follow_ups' => '0', 'terms_and_conditions' => 'No refunds.',
        'tenure' => '1', 'tenure_unit' => 'month', 'price' => '2000', 'app_sequence' => '0', 'action' => 'save_and_close', ...$overrides,
    ];
}

test('only the main owner can add branches', function () {
    $this->actingAs($this->sardarLogin)->get(route('gym.fitness-center.centers.index'))->assertOk()->assertDontSee('Add Fitness Center');
    $this->get(route('gym.fitness-center.centers.create'))->assertForbidden();
    $this->post(route('gym.fitness-center.centers.store'), ['name' => 'Third'])->assertForbidden();

    resetBranchContext();
    $this->actingAs($this->owner)->get(route('gym.fitness-center.centers.index'))->assertSee('Add Fitness Center');
    $this->get(route('gym.fitness-center.centers.create'))->assertOk();

    $privateOwner = Gym::factory()->create(['parent_gym_id' => $this->gym->id])->owner;
    resetBranchContext();
    $this->actingAs($privateOwner)->get(route('gym.fitness-center.centers.create'))->assertForbidden();
});

test('a branch login cannot open owner only pages or close the other branch', function (string $method, string $route) {
    $this->actingAs($this->sardarLogin)->{$method}(route($route, $route === 'gym.fitness-center.centers.login.update' ? $this->sardar : []))->assertForbidden();
})->with([
    'whatsapp cloud api' => ['get', 'gym.notifications.whatsapp-api.edit'],
    'whatsapp settings' => ['get', 'gym.notifications.whatsapp.edit'],
    'facebook ads' => ['get', 'gym.ads-connect.index'],
    'branch login settings' => ['put', 'gym.fitness-center.centers.login.update'],
    'staff access control' => ['get', 'gym.staff.access.edit'],
]);

test('a branch login cannot deactivate the other branch', function () {
    $this->actingAs($this->sardarLogin)->post(route('gym.fitness-center.centers.bulk'), ['action' => 'deactivate', 'ids' => [$this->ambaji->id, $this->sardar->id]])
        ->assertSessionHas('status', '1 fitness center deactivated.');

    expect($this->ambaji->fresh()->is_active)->toBeTrue()->and($this->sardar->fresh()->is_active)->toBeFalse();
});

test('each branch login keeps its own plans and only the owner changes shared ones', function () {
    $shared = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Shared Monthly']);
    $ambajiPlan = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Ambaji Only']);
    $ambajiPlan->forceFill(['branch_id' => $this->ambaji->id])->save();

    $this->actingAs($this->sardarLogin)->post(route('gym.membership-plans.store'), separatePlanForm(['name' => 'Sardar Only', 'available_branch_id' => $this->ambaji->id]))
        ->assertSessionHasNoErrors();
    $sardarPlan = MembershipPlan::query()->where('name', 'Sardar Only')->sole();
    expect($sardarPlan->branch_id)->toBe($this->sardar->id);

    $this->get(route('gym.membership-plans.index'))->assertSee('Shared Monthly')->assertSee('Sardar Only')->assertDontSee('Ambaji Only')->assertSee('Shared by owner');
    $this->get(route('gym.membership-plans.create'))->assertSee('Kept for')->assertDontSee('Available At');
    $this->get(route('gym.membership-plans.edit', $shared))->assertForbidden();
    $this->get(route('gym.membership-plans.edit', $ambajiPlan))->assertNotFound();
    $this->get(route('gym.membership-plans.edit', $sardarPlan))->assertOk();
    $this->post(route('gym.membership-plans.bulk'), ['action' => 'deactivate', 'ids' => [$shared->id, $ambajiPlan->id, $sardarPlan->id]])->assertSessionHas('status', '1 plan deactivated.');
    expect($shared->fresh()->deactivated_at)->toBeNull()->and($ambajiPlan->fresh()->deactivated_at)->toBeNull();

    resetBranchContext();
    $this->actingAs($this->owner)->get(route('gym.membership-plans.index', ['view' => 'deactivated']))->assertSee('Sardar Only');
    $this->get(route('gym.membership-plans.create'))->assertSee('Available At');
    $this->post(route('gym.membership-plans.store'), separatePlanForm(['name' => 'Owner For Ambaji', 'available_branch_id' => $this->ambaji->id]))->assertSessionHasNoErrors();
    $this->post(route('gym.membership-plans.store'), separatePlanForm(['name' => 'Owner For All']))->assertSessionHasNoErrors();
    $this->post(route('gym.membership-plans.store'), separatePlanForm(['name' => 'Bad', 'available_branch_id' => Branch::factory()->create()->id]))->assertSessionHasErrors('available_branch_id');
    expect(MembershipPlan::query()->where('name', 'Owner For Ambaji')->value('branch_id'))->toBe($this->ambaji->id)
        ->and(MembershipPlan::query()->where('name', 'Owner For All')->value('branch_id'))->toBeNull();
    $this->put(route('gym.membership-plans.update', $shared), separatePlanForm(['name' => 'Shared Monthly']))->assertSessionHasNoErrors();
    expect($shared->fresh()->branch_id)->toBeNull();
});

test('another branch\'s plan cannot be sold to a member', function () {
    $shared = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Shared Monthly']);
    $ambajiPlan = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Ambaji Only']);
    $ambajiPlan->forceFill(['branch_id' => $this->ambaji->id])->save();
    $sale = ['client_type' => 'new', 'branch_id' => $this->sardar->id];

    $this->actingAs($this->owner)->post(route('gym.billing.store'), [...$sale, 'membership_plan_id' => $ambajiPlan->id])->assertSessionHasErrors('membership_plan_id');
    $this->post(route('gym.billing.store'), [...$sale, 'membership_plan_id' => $shared->id])->assertSessionDoesntHaveErrors('membership_plan_id');

    resetBranchContext();
    $this->actingAs($this->sardarLogin)->get(route('gym.billing.create'))->assertOk()->assertSee('Shared Monthly')->assertDontSee('Ambaji Only');
});

test('coupons and combo offers are kept per branch for branch logins', function () {
    $planA = MembershipPlan::factory()->for($this->gym)->create();
    $planB = MembershipPlan::factory()->for($this->gym)->create();
    $ambajiCoupon = Coupon::factory()->for($this->gym)->create(['name' => 'Ambaji Coupon']);
    $ambajiCoupon->forceFill(['branch_id' => $this->ambaji->id])->save();
    $ambajiCombo = ComboOffer::factory()->for($this->gym)->create(['name' => 'Ambaji Combo']);
    $ambajiCombo->forceFill(['branch_id' => $this->ambaji->id])->save();

    $this->actingAs($this->sardarLogin)->post(route('gym.combo-offers.store'), ['name' => 'Sardar Combo', 'membership_plan_ids' => [$planA->id, $planB->id]])->assertSessionHasNoErrors();
    expect(ComboOffer::query()->where('name', 'Sardar Combo')->value('branch_id'))->toBe($this->sardar->id);
    $this->get(route('gym.combo-offers.index'))->assertSee('Sardar Combo')->assertDontSee('Ambaji Combo');
    $this->get(route('gym.coupons.index'))->assertDontSee('Ambaji Coupon');
    $this->get(route('gym.coupons.edit', $ambajiCoupon))->assertNotFound();
    $this->post(route('gym.combo-offers.bulk'), ['action' => 'delete', 'ids' => [$ambajiCombo->id]])->assertSessionHas('status', '0 combo offers deleted.');

    resetBranchContext();
    $this->actingAs($this->ambajiLogin)->get(route('gym.coupons.index'))->assertSee('Ambaji Coupon');
    $this->get(route('gym.combo-offers.index'))->assertSee('Ambaji Combo')->assertDontSee('Sardar Combo');
});

test('a branch login saves and uses its own SMS account and sees only its own messages', function () {
    Queue::fake();
    $gymAccount = MessagingAccount::factory()->for($this->gym)->create(['credentials' => ['auth_key' => 'ownerkey123']]);
    Enquiry::factory()->for($this->sardar)->create(['customer_first_name' => 'Sardarclient', 'country_code' => '+91', 'mobile' => '9811111111']);
    MessageLog::factory()->for($this->gym)->create(['branch_id' => $this->ambaji->id, 'channel' => 'sms', 'recipient' => '919822222222', 'recipient_name' => 'Ambajiclient']);

    $this->actingAs($this->sardarLogin)->get(route('gym.sms.settings'))->assertOk()->assertDontSee('-123');
    $this->put(route('gym.sms.settings.update'), ['auth_key' => 'sardarkey456', 'sender_id' => 'SARDAR'])->assertSessionHasNoErrors();
    $branchAccount = MessagingAccount::query()->where('branch_id', $this->sardar->id)->sole();
    expect($branchAccount->credential('auth_key'))->toBe('sardarkey456')
        ->and($gymAccount->fresh()->credential('auth_key'))->toBe('ownerkey123');

    $this->post(route('gym.sms.bulk.send'), ['audience' => 'enquiries', 'template_id' => 'tmplSardar', 'body' => 'Hi', 'accept_terms' => '1'])->assertSessionHasNoErrors();
    $log = MessageLog::query()->where('recipient', '919811111111')->sole();
    expect($log->branch_id)->toBe($this->sardar->id);
    $this->get(route('gym.sms.history'))->assertOk()->assertDontSee('Ambajiclient');

    Http::fake(['*' => Http::response(['type' => 'success', 'message' => 'req-1'])]);
    (new SendLoggedMessage($log))->handle();
    Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader('authkey', 'sardarkey456'));

    resetBranchContext();
    $this->actingAs($this->owner)->get(route('gym.sms.history'))->assertSee('Ambajiclient');
    $this->get(route('gym.sms.settings'))->assertSee('SMS Settings');
    expect(MessagingAccount::for($this->gym, 'msg91')->is($gymAccount))->toBeTrue();
});

test('automatic messages go out from each branch\'s own account, and the gym account covers the rest', function () {
    Queue::fake();
    $this->travelTo('2026-12-24 02:30:00');
    $automations = ['settings' => ['instance_id' => 'instance12345', 'automations' => ['on_expiry']]];
    MessagingAccount::factory()->for($this->gym)->ultraMsg()->create($automations);
    $branchAccount = MessagingAccount::factory()->for($this->gym)->ultraMsg()->create($automations);
    $branchAccount->forceFill(['branch_id' => $this->ambaji->id])->save();
    foreach ([$this->sardar, $this->ambaji] as $branch) {
        $member = Enquiry::factory()->for($branch)->create(['status' => 'converted', 'country_code' => '+91', 'mobile' => '9'.fake()->unique()->numerify('#########')]);
        Subscription::factory()->for($branch)->for($member, 'member')->create(['start_date' => '2026-11-25', 'end_date' => '2026-12-24']);
    }

    $this->artisan('app:send-automatic-messages')->expectsOutput('Queued 0 SMS and 2 WhatsApp messages.')->assertSuccessful();

    expect(MessageLog::query()->orderBy('branch_id')->pluck('branch_id')->all())->toBe([$this->sardar->id, $this->ambaji->id])
        ->and(MessagingAccount::sendingFor($this->gym->id, 'ultramsg', $this->ambaji->id)->is($branchAccount))->toBeTrue()
        ->and(MessagingAccount::sendingFor($this->gym->id, 'ultramsg', $this->sardar->id)->branch_id)->toBeNull();
});

test('the owner still sees every branch in the switcher list and reports', function () {
    $this->actingAs($this->owner)->get(route('gym.dashboard'))->assertSeeInOrder(['All branches', 'Ambaji Nagar', 'Sardar Ganj']);
    $this->put(route('gym.current-branch.update'), ['branch_id' => $this->ambaji->id])->assertSessionHas(BranchContext::SESSION_KEY, $this->ambaji->id);
});

test('a branch login edits and follows up its own enquiries but not the other branch\'s', function () {
    $own = Enquiry::factory()->for($this->sardar)->create();
    $other = Enquiry::factory()->for($this->ambaji)->create();

    $this->actingAs($this->sardarLogin)->get(route('gym.enquiries.edit', $own))->assertOk();
    $this->get(route('gym.enquiries.follow-ups.index', $own))->assertOk();
    $this->get(route('gym.enquiries.edit', $other))->assertForbidden();
    $this->get(route('gym.enquiries.follow-ups.index', $other))->assertForbidden();
});

test('a branch login sees and acts on only its own branch\'s trainers', function () {
    $sardarTrainer = TrainerProfile::factory()->for($this->sardar)->create(['first_name' => 'Himanix', 'last_name' => 'Makwana']);
    $sardarTrainer->user->forceFill(['gym_id' => $this->gym->id, 'name' => 'Himanix Makwana'])->save();
    $ambajiTrainer = TrainerProfile::factory()->for($this->ambaji)->create(['first_name' => 'Princex', 'last_name' => 'Yogi']);
    $ambajiTrainer->user->forceFill(['gym_id' => $this->gym->id, 'name' => 'Princex Yogi'])->save();

    $this->actingAs($this->sardarLogin)->get(route('gym.trainers.index'))->assertSee('Himanix')->assertDontSee('Princex');
    $this->get(route('gym.members.index'))->assertSee('Himanix Makwana')->assertDontSee('Princex Yogi');
    $this->get(route('gym.enquiries.create'))->assertSee('Himanix Makwana')->assertDontSee('Princex Yogi');

    $this->post(route('gym.trainers.bulk'), ['action' => 'deactivate', 'ids' => [$ambajiTrainer->user_id, $sardarTrainer->user_id]]);
    expect($ambajiTrainer->fresh()->deactivated_at)->toBeNull()->and($sardarTrainer->fresh()->deactivated_at)->not->toBeNull();

    resetBranchContext();
    $this->actingAs($this->owner)->get(route('gym.trainers.index'))->assertSee('Himanix')->assertSee('Princex');
});

test('a branch login\'s team messages reach only its own branch\'s trainers', function () {
    Queue::fake();
    MessagingAccount::factory()->for($this->gym)->create(['branch_id' => $this->sardar->id]);
    foreach ([[$this->sardar, '9811111111'], [$this->ambaji, '9822222222']] as [$branch, $mobile]) {
        TrainerProfile::factory()->for($branch)->create(['mobile' => $mobile, 'user_id' => User::factory()->role(UserRole::Trainer)->create(['gym_id' => $this->gym->id])]);
    }

    $this->actingAs($this->sardarLogin)->post(route('gym.sms.bulk.send'), ['audience' => 'active_trainers', 'template_id' => 'tmplTeam', 'body' => 'Hi', 'accept_terms' => '1'])
        ->assertSessionHasNoErrors();

    expect(MessageLog::query()->pluck('recipient')->all())->toBe(['919811111111']);
});

test('a branch login can create its own percentage coupon and give discounts', function () {
    expect($this->sardarLogin->staffProfile->allow_discounting)->toBeTrue();

    $this->actingAs($this->sardarLogin)->post(route('gym.coupons.store'), [
        'name' => 'Ten off', 'code' => 'TENOFF', 'type' => 'percentage', 'discount' => '10', 'member_type' => 'new',
        'installment_count' => '1', 'installment_interval' => '1', 'installment_period' => 'month', 'interest_rate' => '0',
    ])->assertSessionHasNoErrors();

    expect(Coupon::query()->where('code', 'TENOFF')->sole()->branch_id)->toBe($this->sardar->id);
});
