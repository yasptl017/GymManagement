<?php

use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Gym;
use App\Models\StaffAccessControl;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gym = Gym::factory()->create();
    $this->owner = $this->gym->owner;
    $this->branch = Branch::factory()->for($this->gym)->create(['name' => 'Sardar Ganj']);
    $this->otherBranch = Branch::factory()->for($this->gym)->create(['name' => 'Ambaji Nagar']);
});

/**
 * Give the front desk role of the test gym the given permissions.
 *
 * @param  list<string>  $permissions
 */
function grantFrontDesk(array $permissions): void
{
    StaffAccessControl::factory()->for(test()->gym)->create(['permissions' => ['receptionist' => $permissions]]);
}

test('the owner saves each roles permissions and report menus', function () {
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['hr' => ['staff.view']]]);

    $this->actingAs($this->owner)->put(route('gym.staff.access.update'), [
        'permissions' => ['manager' => ['staff.add', 'staff.view'], 'receptionist' => ['enquiries.view']],
        'menu_access' => ['manager' => ['Collection Report']],
        'action' => 'save_and_close',
    ])->assertSessionHasNoErrors()->assertRedirect(route('gym.staff.index'));

    $control = StaffAccessControl::where('gym_id', $this->gym->id)->sole();
    expect($control->permissions)->toBe(['manager' => ['staff.add', 'staff.view'], 'receptionist' => ['enquiries.view']]);
    expect($control->menu_access)->toBe(['manager' => ['Collection Report']]);

    $this->get(route('gym.staff.access.edit'))->assertOk()
        ->assertSee('value="staff.add" checked', false)->assertSee('Front Desk Executive');
});

test('access control rejects unknown roles permissions and menus', function () {
    $this->actingAs($this->owner)->put(route('gym.staff.access.update'), [
        'permissions' => ['gym_owner' => ['staff.add'], 'manager' => ['everything']],
        'menu_access' => ['manager' => ['Secret Report']],
    ])->assertSessionHasErrors(['permissions', 'permissions.manager.0', 'menu_access.manager.0']);
    expect(StaffAccessControl::count())->toBe(0);
});

test('a staff account cannot open or change access control even with full staff permissions', function () {
    grantFrontDesk(['staff.add', 'staff.edit', 'staff.view']);
    $member = gymStaff($this->gym, [$this->branch]);

    $this->actingAs($member)->get(route('gym.staff.access.edit'))->assertForbidden();
    $this->put(route('gym.staff.access.update'), ['permissions' => ['receptionist' => ['staff.add']]])->assertForbidden();
});

test('a staff account without the staff permission cannot open the staff list', function () {
    $member = gymStaff($this->gym, [$this->branch]);

    $this->actingAs($member)->get(route('gym.staff.index'))->assertForbidden();
    $this->get(route('gym.dashboard'))->assertOk()->assertDontSee('Staff List');
});

test('a staff account only sees staff and fitness centers it is assigned to', function () {
    grantFrontDesk(['staff.view', 'staff.add']);
    $member = gymStaff($this->gym, [$this->branch], ['first_name' => 'Asha', 'last_name' => 'Patel']);
    gymStaff($this->gym, [$this->branch], ['first_name' => 'Same', 'last_name' => 'Branch']);
    $elsewhere = gymStaff($this->gym, [$this->otherBranch], ['first_name' => 'Other', 'last_name' => 'Branch']);

    $this->actingAs($member)->get(route('gym.staff.index'))->assertOk()
        ->assertSee('Same Branch')->assertDontSee('Other Branch')
        ->assertSee('Staff List')->assertDontSee('Staff Access Control');
    $this->get(route('gym.staff.show', $elsewhere))->assertNotFound();
    $this->get(route('gym.staff.create'))->assertOk()->assertSee('Sardar Ganj')->assertDontSee('Ambaji Nagar');
});

test('activating or deactivating staff needs the edit permission and never targets yourself', function () {
    $colleague = gymStaff($this->gym, [$this->branch]);

    grantFrontDesk(['staff.view']);
    $viewer = gymStaff($this->gym, [$this->branch]);
    $this->actingAs($viewer)->post(route('gym.staff.bulk'), ['action' => 'deactivate', 'ids' => [$colleague->id]])->assertForbidden();
    expect($colleague->staffProfile->fresh()->isActive())->toBeTrue();

    StaffAccessControl::where('gym_id', $this->gym->id)->update(['permissions' => ['receptionist' => ['staff.view', 'staff.edit']]]);
    $this->post(route('gym.staff.bulk'), ['action' => 'deactivate', 'ids' => [$colleague->id, $viewer->id]])
        ->assertSessionHas('status', '1 staff account deactivated.');
    expect($colleague->staffProfile->fresh()->isActive())->toBeFalse();
    expect($viewer->staffProfile->fresh()->isActive())->toBeTrue();
});

test('staff without discounting can still set up coupons but cannot give a discount on a bill', function () {
    grantFrontDesk(['coupons.enabled', 'subscriptions.billing']);
    $member = gymStaff($this->gym, [$this->branch], ['employee_type' => 'receptionist', 'allow_discounting' => false]);

    $this->actingAs($member)->post(route('gym.coupons.store'), [
        'name' => 'Ten off', 'code' => 'TENOFF', 'type' => 'percentage', 'discount' => '10', 'member_type' => 'new',
        'installment_count' => '1', 'installment_interval' => '1', 'installment_period' => 'month', 'interest_rate' => '0',
    ])->assertSessionHasNoErrors();
    expect(Coupon::query()->where('code', 'TENOFF')->exists())->toBeTrue();

    $this->post(route('gym.billing.store'), ['discount' => '100'])->assertForbidden();
});
