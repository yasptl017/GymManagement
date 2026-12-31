<?php

use App\Enums\UserRole;
use App\Models\AccountEvent;
use App\Models\AccountExpense;
use App\Models\AccountPayroll;
use App\Models\AccountReceipt;
use App\Models\AccountSession;
use App\Models\AccountVendor;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\StaffAccessControl;
use App\Models\StaffAttendance;
use App\Models\Subscription;
use App\Models\User;
use App\Support\AccountOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);
beforeEach(function (): void {
    $this->travelTo(now()->setDate(2026, 12, 24)->setTime(15, 0));
    $this->gym = Gym::factory()->create();
    $this->branch = Branch::factory()->for($this->gym)->create();
    $this->member = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'AccountsAlice']);
    $this->subscription = Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $this->member->id, 'paid_amount' => 0, 'total_price' => 2000, 'payment_status' => 'pending']);
    $this->actingAs($this->gym->owner);
});
/** @param array<string,mixed> $extra
 * @return array<string,mixed>
 */
function accountOperation(string $operation, array $extra = []): array
{
    return array_replace(['operation' => $operation, 'operation_token' => (string) Str::uuid(), 'date' => today()->toDateString(), 'note' => 'Test operation'], $extra);
}
test('each reference account register is accessible', function (string $register): void {
    $this->get(route('gym.accounts.registers.index', $register))->assertOk()->assertSee(AccountOptions::REGISTERS[$register]['title']);
})->with(array_keys(AccountOptions::REGISTERS));
test('vendors support saves activation and scoped deletion', function (): void {
    $data = ['branch_id' => $this->branch->id, 'name' => 'Supply Company', 'contact_name' => 'Vendor Contact', 'phone_one' => '9876543210', 'note' => 'Office supplies'];
    $this->post(route('gym.accounts.vendors.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $vendor = AccountVendor::sole();
    $this->get(route('gym.accounts.vendors.index'))->assertOk()->assertSee('Supply Company');
    $this->put(route('gym.accounts.vendors.update', $vendor), [...$data, 'name' => 'Updated Supply'])->assertSessionHasNoErrors()->assertRedirect();
    expect($vendor->fresh()->name)->toBe('Updated Supply');
    $this->post(route('gym.accounts.vendors.bulk'), ['ids' => [$vendor->id], 'action' => 'deactivate'])->assertRedirect();
    expect($vendor->fresh()->is_active)->toBeFalse();
    $foreign = AccountVendor::factory()->create();
    $this->post(route('gym.accounts.vendors.bulk'), ['ids' => [$vendor->id, $foreign->id], 'action' => 'delete'])->assertNotFound();
    $this->assertModelExists($vendor);
});
test('expenses calculate totals on server and export and print the saved values', function (): void {
    $vendor = AccountVendor::factory()->create(['branch_id' => $this->branch->id]);
    $data = ['branch_id' => $this->branch->id, 'vendor_id' => $vendor->id, 'title' => '=Electricity', 'category' => '2', 'expense_date' => today()->toDateString(), 'payment_mode' => 'CH', 'principal' => '100.10', 'tax' => '18.02', 'total' => 999, 'note' => 'December bill'];
    $this->post(route('gym.accounts.expenses.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $expense = AccountExpense::sole();
    expect($expense->total)->toBe('118.12');
    $this->get(route('gym.accounts.expenses.index'))->assertOk()->assertSee('118.12');
    $this->get(route('gym.accounts.expenses.show', $expense))->assertOk()->assertSee('Expense Voucher')->assertSee('118.12');
    $csv = $this->get(route('gym.accounts.expenses.index', ['export' => 'csv']))->assertOk()->streamedContent();
    expect($csv)->toContain("'=Electricity", '118.12');
    $this->put(route('gym.accounts.expenses.update', $expense), [...$data, 'tax' => 0])->assertSessionHasNoErrors()->assertRedirect();
    expect($expense->fresh()->total)->toBe('100.10');
});
test('expense validation rejects foreign vendors and negative amounts', function (): void {
    $vendor = AccountVendor::factory()->create();
    $this->postJson(route('gym.accounts.expenses.store'), ['branch_id' => $this->branch->id, 'vendor_id' => $vendor->id, 'title' => 'Bad', 'category' => '2', 'expense_date' => '2026-12-24', 'payment_mode' => 'CH', 'principal' => -1, 'tax' => 0, 'note' => 'Invalid'])
        ->assertUnprocessable()->assertJsonValidationErrors(['vendor_id', 'principal']);
});
test('payment receipt is atomic prevents overpayment and is idempotent', function (): void {
    $url = route('gym.accounts.subscriptions.transaction', $this->subscription);
    $data = accountOperation('payment', ['amount' => '1000.25', 'payment_mode' => 'CH']);
    $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect();
    $this->post($url, $data)->assertRedirect();
    expect(AccountReceipt::count())->toBe(1);
    expect($this->subscription->fresh()->paid_amount)->toBe('1000.25');
    $this->postJson($url, accountOperation('payment', ['amount' => 1000, 'payment_mode' => 'OL']))->assertUnprocessable()->assertJsonValidationErrors('amount');
    expect(AccountReceipt::count())->toBe(1);
    $this->get(route('gym.accounts.registers.index', 'receipt-register'))->assertOk()->assertSee('AccountsAlice')->assertSee('1000.25');
    $this->get(route('gym.accounts.subscriptions.show', $this->subscription))->assertOk()->assertSee('Record Payment');
});
test('receipts filter cash date branch and export all matching records', function (): void {
    AccountReceipt::factory()->create(['subscription_id' => $this->subscription->id, 'branch_id' => $this->branch->id, 'amount' => 125, 'payment_mode' => 'CH']);
    AccountReceipt::factory()->create(['subscription_id' => $this->subscription->id, 'branch_id' => $this->branch->id, 'amount' => 300, 'payment_mode' => 'OL']);
    $foreign = AccountReceipt::factory()->create();
    $this->get(route('gym.accounts.registers.index', ['register' => 'cash-register', 'from' => '2026-12-24', 'to' => '2026-12-24']))->assertOk()->assertSee('125.00')->assertDontSee('300.00');
    $response = $this->get(route('gym.accounts.registers.index', ['register' => 'receipt-register', 'export' => 'csv']))->assertOk();
    expect($response->streamedContent())->toContain('125.00', '300.00')->not->toContain($foreign->subscription->member->customer_name);
    $this->get(route('gym.accounts.registers.index', ['register' => 'receipt-register', 'export' => 'print']))->assertOk()->assertSee('125.00')->assertSee('300.00');
});
test('receipt edits update balance and retain the old receipt in the log', function (): void {
    $this->post(route('gym.accounts.subscriptions.transaction', $this->subscription), accountOperation('payment', ['amount' => 1000, 'payment_mode' => 'CH']))->assertRedirect();
    $receipt = AccountReceipt::sole();
    $this->put(route('gym.accounts.receipts.update', $receipt), ['amount' => 800, 'date' => '2026-12-23', 'payment_mode' => 'OL', 'note' => 'Corrected'])->assertSessionHasNoErrors()->assertRedirect();
    expect($this->subscription->fresh()->paid_amount)->toBe('800.00');
    $this->get(route('gym.accounts.registers.index', 'receipt-register-log'))->assertOk()->assertSee('1000.00');
});
test('write offs settle balances without inflating paid amounts and refunds restore balances', function (): void {
    $url = route('gym.accounts.subscriptions.transaction', $this->subscription);
    $this->post($url, accountOperation('payment', ['amount' => 1000, 'payment_mode' => 'CH']))->assertRedirect();
    $this->post($url, accountOperation('refund', ['amount' => 200, 'payment_mode' => 'CH']))->assertRedirect();
    expect($this->subscription->fresh()->paid_amount)->toBe('800.00');
    $this->post($url, accountOperation('write-off', ['amount' => 1200]))->assertSessionHasNoErrors()->assertRedirect();
    expect($this->subscription->fresh()->written_off)->toBe('1200.00');
    $this->get(route('gym.accounts.registers.index', 'balance-due-register'))->assertOk()->assertDontSee('AccountsAlice');
    $this->get(route('gym.accounts.registers.index', 'write-off-register'))->assertOk()->assertSee('1200.00');
});
test('freezing extension and transfer record history and change the subscription', function (): void {
    $url = route('gym.accounts.subscriptions.transaction', $this->subscription);
    $end = $this->subscription->end_date->copy();
    $this->post($url, accountOperation('freeze', ['days' => 3, 'fee' => 50]))->assertSessionHasNoErrors()->assertRedirect();
    expect($this->subscription->fresh()->end_date->toDateString())->toBe($end->addDays(3)->toDateString());
    $this->post($url, accountOperation('extend', ['days' => 2]))->assertRedirect();
    $member = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'TransferBob']);
    $this->post($url, accountOperation('transfer', ['member_id' => $member->id, 'fee' => 25]))->assertSessionHasNoErrors()->assertRedirect();
    expect($this->subscription->fresh()->enquiry_id)->toBe($member->id);
    $this->get(route('gym.accounts.registers.index', 'transfer-register'))->assertOk()->assertSee('AccountsAlice')->assertSee('TransferBob');
    expect(AccountEvent::count())->toBe(3);
});
test('extension and freeze accept the days as the form sends them', function (string $operation): void {
    $end = $this->subscription->end_date->copy();

    $this->post(route('gym.accounts.subscriptions.transaction', $this->subscription), accountOperation($operation, ['days' => '2', 'fee' => '0']))
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($this->subscription->fresh()->end_date->toDateString())->toBe($end->addDays(2)->toDateString());
})->with(['extend', 'freeze']);
test('a coupon limited to a member applies with the member code shown in the app', function (): void {
    $coupon = Coupon::factory()->for($this->gym)->create(['code' => 'QA50', 'type' => 'flat', 'discount' => 50, 'member_code' => $this->member->code, 'member_type' => 'both']);

    $this->post(route('gym.accounts.subscriptions.transaction', $this->subscription), accountOperation('coupon', ['coupon_code' => 'QA50']))->assertSessionHasNoErrors();

    expect($this->subscription->fresh()->total_price)->toBe('1950.00')->and($coupon->code)->toBe('QA50');
});
test('a coupon that cannot be applied says why', function (array $coupon, string $reason): void {
    Coupon::factory()->for($this->gym)->create(['code' => 'QA50', 'type' => 'flat', 'discount' => 50, 'member_type' => 'both', ...$coupon]);

    $this->post(route('gym.accounts.subscriptions.transaction', $this->subscription), accountOperation('coupon', ['coupon_code' => 'QA50']))
        ->assertSessionHasErrors(['coupon_code' => $reason]);
})->with([
    'another member' => [['member_code' => 'ENQ-999999'], 'This coupon is only for member ENQ-999999.'],
    'expired' => [['expires_on' => '2026-12-01'], 'This coupon expired on 01 Dec 2026.'],
    'bill too small' => [['min_order' => 5000], 'This coupon needs a bill of at least ₹5,000.00.'],
    'existing members only' => [['member_type' => 'existing'], 'This coupon is only for existing members (with an earlier membership).'],
]);
test('upgrade downgrade cancellation and deletion keep audit records', function (): void {
    $plan = MembershipPlan::factory()->for($this->gym)->create(['name' => 'Premium']);
    $url = route('gym.accounts.subscriptions.transaction', $this->subscription);
    $this->post($url, accountOperation('upgrade', ['plan_id' => $plan->id, 'new_price' => 3000]))->assertSessionHasNoErrors()->assertRedirect();
    expect($this->subscription->fresh()->total_price)->toBe('3000.00');
    $this->post($url, accountOperation('downgrade', ['plan_id' => $plan->id, 'new_price' => 2500]))->assertRedirect();
    $this->post($url, accountOperation('cancel'))->assertRedirect();
    $this->get(route('gym.accounts.registers.index', 'cancel-subscription-register'))->assertOk()->assertSee('AccountsAlice');
    $this->get(route('gym.accounts.registers.index', 'subscriptions-register'))->assertOk()->assertDontSee('AccountsAlice');
    $this->postJson($url, accountOperation('payment', ['amount' => 1, 'payment_mode' => 'CH']))->assertUnprocessable();
});
test('staff menu and operation permissions are enforced separately', function (): void {
    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['subscriptions.billing']], 'menu_access' => ['receptionist' => ['Subscriptions Register']]]);
    $this->actingAs($staff)->get(route('gym.accounts.registers.index', 'subscriptions-register'))->assertOk();
    $this->get(route('gym.accounts.registers.index', 'receipt-register'))->assertForbidden();
    $this->get(route('gym.accounts.registers.index', ['register' => 'subscriptions-register', 'export' => 'csv']))->assertForbidden();
    $this->post(route('gym.accounts.subscriptions.transaction', $this->subscription), accountOperation('payment', ['amount' => 100, 'payment_mode' => 'CH']))->assertForbidden();
    $this->get(route('gym.accounts.vendors.index'))->assertForbidden();
});
test('register export buttons show only to those allowed to export', function (): void {
    $this->get(route('gym.accounts.registers.index', 'subscriptions-register'))->assertSee('Export to CSV')->assertSee('Print / PDF');

    $staff = gymStaff($this->gym, [$this->branch]);
    StaffAccessControl::factory()->for($this->gym)->create(['permissions' => ['receptionist' => ['csv.transfer_register']], 'menu_access' => ['receptionist' => ['Subscriptions Register', 'Transfer Register']]]);
    $this->actingAs($staff)->get(route('gym.accounts.registers.index', 'subscriptions-register'))->assertOk()->assertDontSee('Export to CSV')->assertDontSee('Print / PDF');
    $this->get(route('gym.accounts.registers.index', 'transfer-register'))->assertOk()->assertSee('Export to CSV')->assertSee('Print / PDF');
});
test('cross gym subscription writes and reads cannot escape branch scope', function (): void {
    $foreign = Subscription::factory()->create();
    $this->get(route('gym.accounts.subscriptions.show', $foreign))->assertNotFound();
    $this->post(route('gym.accounts.subscriptions.transaction', $foreign), accountOperation('payment', ['amount' => 10, 'payment_mode' => 'CH']))->assertNotFound();
    $this->getJson(route('gym.accounts.registers.index', ['register' => 'subscriptions-register', 'from' => '2026-12-25', 'to' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('to');
});
test('payroll counts one attendance day and records one salary expense per payout', function (): void {
    $staff = gymStaff($this->gym, [$this->branch], ['basic_pay' => 3100, 'pay_period' => 'month', 'working_hours' => [], 'deduct_absent' => true]);
    StaffAttendance::factory()->count(2)->create(['user_id' => $staff->id, 'branch_id' => $this->branch->id, 'checked_in_at' => '2026-12-01 09:00:00']);
    $this->get(route('gym.accounts.payroll.calculator', ['from' => '2026-12-01', 'to' => '2026-12-02']))->assertOk()->assertViewHas('rows', fn ($rows) => $rows[0]['present'] === 1 && $rows[0]['absent'] == 1 && $rows[0]['payable'] === 100.0);
    $data = ['from' => '2026-12-01', 'to' => '2026-12-02', 'type' => 'staff', 'branch_id' => $this->branch->id, 'command' => 'save', 'ids' => [$staff->id]];
    $this->post(route('gym.accounts.payroll.calculate'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $payroll = AccountPayroll::sole();
    expect($payroll->payable)->toBe('100.00');
    $this->get(route('gym.accounts.payroll.index'))->assertOk()->assertSee($staff->name);
    $this->post(route('gym.accounts.payroll.paid', $payroll), ['paid_on' => '2026-12-24'])->assertRedirect();
    expect(AccountExpense::count())->toBe(1);
    $this->postJson(route('gym.accounts.payroll.paid', $payroll), ['paid_on' => '2026-12-24'])->assertUnprocessable();
    expect(AccountExpense::count())->toBe(1);
    $this->deleteJson(route('gym.accounts.payroll.destroy', $payroll))->assertUnprocessable();
});
test('account screens require authentication', function (): void {
    auth()->logout();
    $this->get(route('gym.accounts.registers.index', 'receipt-register'))->assertRedirect(route('login'));
});
test('the advance receipt register lists only receipts paid before the plan starts', function (): void {
    $future = Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $this->member->id, 'start_date' => '2027-01-01', 'end_date' => '2027-01-31']);
    $this->subscription->update(['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
    AccountReceipt::factory()->create(['subscription_id' => $future->id, 'amount' => 777, 'paid_on' => '2026-12-20']);
    AccountReceipt::factory()->create(['subscription_id' => $this->subscription->id, 'amount' => 125, 'paid_on' => '2026-12-20']);
    $this->get(route('gym.accounts.registers.index', 'advance-receipt-register'))->assertOk()->assertSee('Advance Receipt Register Listing')->assertSee('777.00')->assertDontSee('125.00');
});
test('receipt registers open on this month and preset periods narrow the dates', function (): void {
    AccountReceipt::factory()->create(['subscription_id' => $this->subscription->id, 'amount' => 125, 'paid_on' => '2026-12-20']);
    AccountReceipt::factory()->create(['subscription_id' => $this->subscription->id, 'amount' => 345, 'paid_on' => '2026-11-10']);
    $this->get(route('gym.accounts.registers.index', 'receipt-register'))->assertOk()->assertSee('125.00')->assertDontSee('345.00');
    $this->get(route('gym.accounts.registers.index', ['register' => 'receipt-register', 'period' => 'All_Data']))->assertOk()->assertSee('125.00')->assertSee('345.00');
    $this->get(route('gym.accounts.registers.index', ['register' => 'receipt-register', 'period' => 'Last_Month']))->assertOk()->assertSee('345.00')->assertDontSee('125.00');
    $this->get(route('gym.accounts.registers.index', ['register' => 'receipt-register', 'period' => 'Custom', 'from' => '2026-11-01', 'to' => '2026-12-31']))->assertOk()->assertSee('125.00')->assertSee('345.00');
    $this->get(route('gym.accounts.registers.index', 'subscriptions-register'))->assertOk()->assertSee('AccountsAlice');
});
test('receipt filters use the receipt creator and status while subscription filters use the member', function (): void {
    $staff = gymStaff($this->gym, [$this->branch]);
    AccountReceipt::factory()->create(['subscription_id' => $this->subscription->id, 'amount' => 125, 'created_by' => $staff->id]);
    AccountReceipt::factory()->create(['subscription_id' => $this->subscription->id, 'amount' => -45, 'kind' => 'refund', 'created_by' => $this->gym->owner->id]);
    $this->get(route('gym.accounts.registers.index', ['register' => 'receipt-register', 'created_by' => $staff->id]))->assertOk()->assertSee('125.00')->assertDontSee('-45.00');
    $this->get(route('gym.accounts.registers.index', ['register' => 'receipt-register', 'receipt_status' => 'cancel']))->assertOk()->assertSee('-45.00')->assertDontSee('125.00');
    $other = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'RepOnlyCarol', 'client_rep_id' => $staff->id]);
    Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $other->id]);
    $this->get(route('gym.accounts.registers.index', ['register' => 'subscriptions-register', 'client_rep' => $staff->id]))->assertOk()->assertSee('RepOnlyCarol')->assertDontSee('AccountsAlice');
    $this->get(route('gym.accounts.registers.index', ['register' => 'subscriptions-register', 'search' => $this->subscription->invoice_number]))->assertOk()->assertSee('AccountsAlice')->assertDontSee('RepOnlyCarol');
});
test('history registers filter by the person who made the change', function (): void {
    $staff = gymStaff($this->gym, [$this->branch]);
    AccountEvent::factory()->create(['subscription_id' => $this->subscription->id, 'kind' => 'cancel-subscription-register', 'created_by' => $staff->id]);
    $other = Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'OwnerCancelDan'])->id]);
    AccountEvent::factory()->create(['subscription_id' => $other->id, 'kind' => 'cancel-subscription-register', 'created_by' => $this->gym->owner->id]);
    $this->get(route('gym.accounts.registers.index', ['register' => 'cancel-subscription-register', 'actor_id' => $staff->id]))->assertOk()->assertSee('Cancelled By')->assertSee('AccountsAlice')->assertDontSee('OwnerCancelDan');
});
test('expired register switches between expired to be expired and bounced subscriptions', function (): void {
    $this->subscription->update(['start_date' => '2026-10-01', 'end_date' => '2026-11-30']);
    $soon = Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'SoonEve']);
    Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => $soon->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-27']);
    $this->get(route('gym.accounts.registers.index', 'expired-membership-register'))->assertOk()->assertSee('AccountsAlice')->assertDontSee('SoonEve')->assertSee('Add Follow Up');
    $this->get(route('gym.accounts.registers.index', ['register' => 'expired-membership-register', 'expiry' => 'to_be_expired']))->assertOk()->assertSee('SoonEve')->assertDontSee('AccountsAlice');
});
test('receipt and invoice print views show the saved values and stay within the gym', function (): void {
    $this->post(route('gym.accounts.subscriptions.transaction', $this->subscription), accountOperation('payment', ['amount' => 750, 'payment_mode' => 'UPI']))->assertSessionHasNoErrors();
    $receipt = AccountReceipt::sole();
    $this->get(route('gym.accounts.receipts.print', $receipt))->assertOk()->assertSee('REC-'.str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT))->assertSee('750.00')->assertSee('UPI')->assertSee('1,250.00');
    $this->get(route('gym.accounts.subscriptions.invoice', $this->subscription))->assertOk()->assertSee($this->subscription->invoice_number)->assertSee('Rs. 2000.00')->assertSee('Rs. 750.00')->assertSee('Download PDF');
    $this->get(route('gym.accounts.registers.index', 'receipt-register'))->assertOk()->assertSee('Print Receipt')->assertSee('Balance Amount : 1,250.00');
    $foreign = AccountReceipt::factory()->create();
    $this->get(route('gym.accounts.receipts.print', $foreign))->assertNotFound();
    $this->get(route('gym.accounts.subscriptions.invoice', $foreign->subscription))->assertNotFound();
});
test('registers offer csv export only where the reference panel does', function (): void {
    $this->get(route('gym.accounts.registers.index', 'receipt-register'))->assertOk()->assertSee('Export to CSV');
    $this->get(route('gym.accounts.registers.index', 'cash-register'))->assertOk()->assertDontSee('Export to CSV');
});
test('vendors need a contact and note and expenses use the expense payment modes', function (): void {
    $this->postJson(route('gym.accounts.vendors.store'), ['branch_id' => $this->branch->id, 'name' => 'Tea Vendor'])->assertUnprocessable()->assertJsonValidationErrors(['contact_name', 'note']);
    $expense = ['branch_id' => $this->branch->id, 'title' => 'Window Banners', 'category' => '12', 'expense_date' => '2026-12-24', 'principal' => 50, 'tax' => 0, 'note' => 'Diwali'];
    $this->postJson(route('gym.accounts.expenses.store'), [...$expense, 'payment_mode' => 'UPI'])->assertUnprocessable()->assertJsonValidationErrors('payment_mode');
    $vendor = AccountVendor::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Print House']);
    $this->post(route('gym.accounts.expenses.store'), [...$expense, 'payment_mode' => 'GPAY', 'vendor_id' => $vendor->id])->assertSessionHasNoErrors();
    $this->get(route('gym.accounts.expenses.index', ['search' => 'Print House']))->assertOk()->assertSee('Window Banners');
    $this->get(route('gym.accounts.expenses.index', ['search' => 'Nobody']))->assertOk()->assertDontSee('Window Banners');
});
test('history registers filter bounced subscriptions and messaging registers offer bulk messages', function (): void {
    $bounced = Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'BouncedBob'])->id, 'total_price' => 1000, 'is_bounced' => true]);
    $url = fn (Subscription $subscription) => route('gym.accounts.subscriptions.transaction', $subscription);
    $this->post($url($bounced), accountOperation('freeze', ['days' => 5]))->assertSessionHasNoErrors();
    $this->post($url($this->subscription), accountOperation('freeze', ['days' => 5]))->assertSessionHasNoErrors();
    $this->get(route('gym.accounts.registers.index', ['register' => 'freeze-register', 'bounced' => 1]))->assertOk()->assertSee('BouncedBob')->assertDontSee('AccountsAlice');
    $this->get(route('gym.accounts.registers.index', 'balance-due-register'))->assertOk()->assertSee('Send Customized WhatsApp')->assertSee('data-client-id="'.$this->member->id.'"', false);
});
test('registers filter by the member batch and the receipt log by payment mode', function (): void {
    $batch = Batch::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Morning Six']);
    $this->member->forceFill(['batch_id' => $batch->id])->save();
    $other = Subscription::factory()->create(['branch_id' => $this->branch->id, 'enquiry_id' => Enquiry::factory()->create(['branch_id' => $this->branch->id, 'customer_first_name' => 'NoBatchNed'])->id, 'total_price' => 1000, 'paid_amount' => 0, 'payment_status' => 'pending']);
    foreach ([$this->subscription, $other] as $subscription) {
        $this->post(route('gym.accounts.subscriptions.transaction', $subscription), accountOperation('payment', ['amount' => 100, 'payment_mode' => 'CH']))->assertSessionHasNoErrors();
    }
    $this->get(route('gym.accounts.registers.index', ['register' => 'cash-register', 'batch_id' => $batch->id]))->assertOk()->assertSee('Morning Six')->assertSee('AccountsAlice')->assertDontSee('NoBatchNed');
    $this->get(route('gym.accounts.registers.index', ['register' => 'cash-register', 'batch_id' => Batch::factory()->create()->id]))->assertSessionHasErrors('batch_id');

    AccountEvent::factory()->create(['subscription_id' => $this->subscription->id, 'branch_id' => $this->branch->id, 'kind' => 'receipt-register-log', 'data' => ['Mode' => 'CASH'], 'occurred_on' => today()]);
    AccountEvent::factory()->create(['subscription_id' => $other->id, 'branch_id' => $this->branch->id, 'kind' => 'receipt-register-log', 'data' => ['Mode' => 'ONLINE'], 'occurred_on' => today()]);
    $this->get(route('gym.accounts.registers.index', ['register' => 'receipt-register-log', 'payment_mode' => 'CH']))->assertOk()->assertSee('AccountsAlice')->assertDontSee('NoBatchNed');
});
test('the recorded session register exports incentives counted per trainer', function (): void {
    $trainer = User::factory()->role(UserRole::Trainer)->for($this->gym, 'employer')->create(['name' => 'Raj Yogi']);
    AccountSession::factory()->count(2)->create(['subscription_id' => $this->subscription->id, 'trainer_id' => $trainer->id, 'attended' => true]);
    AccountSession::factory()->create(['subscription_id' => $this->subscription->id, 'trainer_id' => $trainer->id, 'attended' => false]);
    AccountSession::factory()->create(['trainer_id' => $trainer->id]);

    $csv = $this->get(route('gym.accounts.registers.index', ['register' => 'recorded-session-register', 'export' => 'incentives']))->assertOk()->streamedContent();

    expect($csv)->toBe("\"Trainer Name\",\"Recorded Sessions\",\"Client Show\",\"Client No Show\",Clients\n\"Raj Yogi\",3,2,1,1\n");
});
test('balance due reminders send the whatsapp balance template to the picked members', function (): void {
    Queue::fake();
    $this->member->update(['mobile' => '9876543210', 'country_code' => '+91']);
    $url = route('gym.accounts.registers.reminders', 'balance-due-register');

    $this->post($url, ['ids' => [$this->subscription->id]])->assertSessionHasErrors('ids');

    MessagingAccount::factory()->ultraMsg()->for($this->gym)->create();
    $foreign = Subscription::factory()->create();
    $this->post($url, ['ids' => [$this->subscription->id, $foreign->id]])->assertSessionHas('status', '1 WhatsApp reminder queued.');

    $log = MessageLog::sole();
    expect($log->enquiry_id)->toBe($this->member->id)
        ->and($log->body)->toContain('a balance of ₹2000.00 is due');
    $this->get(route('gym.accounts.registers.index', 'balance-due-register'))->assertSee('Send WhatsApp Reminders');
});
