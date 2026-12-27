<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class AccountOptions
{
    /**
     * The staff permission an operation on the subscription billing page needs.
     */
    public static function operationPermission(string $operation): string
    {
        return match ($operation) {
            'payment', 'refund', 'write-off' => 'subscriptions.payments',
            'record-session' => 'trainers.view',
            'coupon' => 'coupons.enabled',
            'bill-amount' => 'subscriptions.edit_amount',
            default => 'subscriptions.'.$operation,
        };
    }

    /**
     * Every register of the reference panel: its sidebar title, page heading, search placeholder,
     * the filters it offers, whether it exports to CSV, its default period, and its columns.
     *
     * @var array<string, array{title: string, heading: string, search: ?string, filters: list<string>, csv: bool, period?: string, balance?: bool, actor?: string, plan?: string, columns: list<string>}>
     */
    public const array REGISTERS = [
        'collection-report' => [
            'title' => 'Collection Report',
            'heading' => 'Collection Report',
            'search' => null,
            'filters' => [],
            'csv' => false,
            'columns' => [],
        ],
        'receipt-register' => [
            'title' => 'Receipt Register',
            'heading' => 'Receipt Register Listing',
            'search' => 'Search By Name or Phone or Invoice Number or Email',
            'filters' => ['period', 'plan_id', 'service', 'created_by', 'payment_mode', 'receipt_status', 'client_rep', 'gender', 'status', 'batch_id'],
            'csv' => true,
            'period' => 'This_Month',
            'balance' => true,
            'columns' => ['Invoice No..', 'Receipt No.', 'Receipt Date', 'Customer Id.', 'Customer Name', 'Receipt added by', 'Plan Name', 'Start Date', 'End Date', 'Mode', 'Total Bill Amount', 'Receipt Paid Amount', 'Total Balance Amount', 'Action'],
        ],
        'advance-receipt-register' => [
            'title' => 'Advance Receipt Register',
            'heading' => 'Advance Receipt Register Listing',
            'search' => 'Search By Name or Phone or Invoice Number or Email',
            'filters' => ['period', 'plan_id', 'service', 'created_by'],
            'csv' => true,
            'period' => 'This_Month',
            'balance' => true,
            'columns' => ['Receipt No.', 'Receipt Date', 'Invoice No.', 'Customer Name', 'Receipt added by', 'Plan Name', 'Start Date', 'End Date', 'Mode', 'Total Bill Amount', 'Receipt Paid Amount', 'Total Balance Amount', 'Action'],
        ],
        'subscriptions-register' => [
            'title' => 'Subscriptions Register',
            'heading' => 'Subscription Register Listing',
            'search' => 'Search',
            'filters' => ['period', 'plan_id', 'service', 'created_by', 'payment_status', 'date_by', 'gender', 'status', 'sub_type', 'service_type'],
            'csv' => true,
            'columns' => ['Invoice No.', 'Invoice Date', 'Customer Name', 'Plan Name', 'Start Date', 'End Date', 'Plan Status', 'Net Sale Amount', 'GST', 'Total Sale Amount', 'Payment Status', 'Action !'],
        ],
        'cash-register' => [
            'title' => 'Cash Register',
            'heading' => 'Cash Payment Register Listing',
            'search' => 'Search By Name or Phone or Invoice Number or Email',
            'filters' => ['period', 'plan_id', 'service', 'created_by', 'batch_id', 'receipt_status', 'client_rep', 'gender', 'status'],
            'csv' => false,
            'period' => 'This_Month',
            'balance' => true,
            'columns' => ['Invoice No..', 'Receipt No.', 'Receipt Date', 'Customer Id.', 'Customer Name', 'Receipt added by', 'Plan Name', 'Start Date', 'End Date', 'Mode', 'Total Bill Amount', 'Receipt Paid Amount', 'Total Balance Amount', 'Action'],
        ],
        'session-register' => [
            'title' => 'Session Register',
            'heading' => 'Session Register Listing',
            'search' => 'Search',
            'filters' => ['plan_id', 'trainer_id', 'created_by', 'client_rep', 'payment_status', 'gender', 'status'],
            'csv' => false,
            'columns' => ['Invoice Date', 'Customer Name', 'Plan Name', 'Trainer Name', 'Start Date', 'End Date', 'Sessions', 'Sale Amount', 'Payment Status', 'Action'],
        ],
        'recorded-session-register' => [
            'title' => 'Recorded Session Register',
            'heading' => 'Recorded Session Listing',
            'search' => 'Search',
            'filters' => ['period', 'trainer_id', 'client_rep', 'attended', 'gender', 'batch_id'],
            'csv' => true,
            'columns' => ['Record Date', 'Customer Name', 'Trainer Name', 'Action Taken By', 'Activity', 'Client Show/No Show'],
        ],
        'deleted-session-register' => [
            'title' => 'Deleted Session Register',
            'heading' => 'Deleted Session Register',
            'search' => 'Search by Name or Mobile Number or Email',
            'filters' => ['period', 'actor_id'],
            'csv' => false,
            'actor' => 'Select Staff',
            'columns' => ['Customer Name', 'Plan Name', 'Deduct Date-Time', 'Show/No Show', 'Trainer', 'Service', 'Class', 'Deleted On', 'Delete Source'],
        ],
        'coupon-code-register' => [
            'title' => 'Coupon Code Register',
            'heading' => 'Coupon Code Register',
            'search' => 'Search by Name or Mobile Number or Email',
            'filters' => ['period', 'plan_id', 'coupon_id', 'status'],
            'csv' => false,
            'columns' => ['Customer Name', 'Plan Name', 'Start Date', 'End Date', 'Plan Status', 'Payment Date', 'Coupon Name', 'Coupon Code', 'Coupon Type', 'Coupon Status', 'Sale Amount', 'Coupon Discount', 'Total Sale Amount', 'Payment Status'],
        ],
        'expired-membership-register' => [
            'title' => 'Expired Membership Register',
            'heading' => 'Expired Memberships Register Listing',
            'search' => 'Search by Name or invoice Number or Email',
            'filters' => ['period', 'plan_id', 'service', 'created_by', 'client_rep', 'payment_status', 'service_type', 'expiry', 'assigned_trainer'],
            'csv' => false,
            'columns' => ['Invoice No.', 'Invoice Date', 'Customer Name', 'Plan Name', 'Start Date', 'End Date', 'Net Sale Amount', 'GST', 'Total Sale Amount', 'Payment Status', 'Action'],
        ],
        'expired-session-register' => [
            'title' => 'Expired Session Register',
            'heading' => 'Expired Session Register Listing',
            'search' => 'Search by Name or invoice Number or Email',
            'filters' => ['period', 'client_rep', 'payment_status', 'expiry', 'assigned_trainer'],
            'csv' => false,
            'columns' => ['Invoice No.', 'Invoice Date', 'Customer Name', 'Plan Name', 'Start Date', 'End Date', 'Net Sale Amount', 'GST', 'Total Sale Amount', 'Payment Status', 'Action'],
        ],
        'balance-due-register' => [
            'title' => 'Balance Due Register',
            'heading' => 'Balance Due Register Listing',
            'search' => 'Search by Name or invoice Number or Email',
            'filters' => ['period', 'plan_id', 'service', 'created_by', 'service_type'],
            'csv' => true,
            'columns' => ['Invoice No.', 'Customer Name', 'Plan Name', 'Start Date', 'End Date', 'Balance Due Date', 'Total Bill Amount', 'Balance Amount', 'Total Balance Amount', 'Action'],
        ],
        'tax-register' => [
            'title' => 'TAX Register',
            'heading' => 'TAX Register Listing',
            'search' => 'Search',
            'filters' => ['period', 'plan_id', 'service', 'created_by', 'payment_mode'],
            'csv' => false,
            'columns' => ['Receipt No.', 'Receipt Date', 'Invoice No.', 'Added by', 'Customer Name', 'Plan Name', 'Start Date', 'End Date', 'Mode', 'Receipt Paid Amount', 'Net Sale Amount', 'Total TAX Amount', 'Action'],
        ],
        'write-off-register' => [
            'title' => 'Write Off Register',
            'heading' => 'Write Off Register Listing',
            'search' => 'Search',
            'filters' => ['period', 'plan_id', 'service', 'created_by'],
            'csv' => false,
            'columns' => ['Receipt No.', 'Receipt Date', 'Invoice No.', 'Customer Name', 'Plan Name', 'Total Bill Amount', 'Write Off Amount', 'Payment Status', 'Action'],
        ],
        'deleted-subscription-register' => [
            'title' => 'Deleted Subscription Register',
            'heading' => 'Deleted Subscriptions Listing',
            'search' => 'Search',
            'filters' => ['period', 'plan_id', 'actor_id', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => true,
            'actor' => 'Deleted By',
            'columns' => ['Invoice No.', 'Customer Name', 'Deleted By', 'Deleted Date', 'Plan Name', 'Start Date', 'End Date', 'Plan Status', 'Cancel Reason', 'Total Price', 'Paid Price', 'Balance Price'],
        ],
        'trial-register' => [
            'title' => 'Trial Register',
            'heading' => 'Trial Subscriptions Listing',
            'search' => 'Search by Name or Mobile Number or Email',
            'filters' => ['period', 'client_rep', 'assigned_trainer', 'customer_type', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => true,
            'columns' => ['Customer Name', 'Plan Name', 'Subscription Type', 'Start Date', 'End Date', 'Client Rep', 'Assign Trainer', 'Assign on'],
        ],
        'cancel-subscription-register' => [
            'title' => 'Cancel Subscription Register',
            'heading' => 'Cancel Subscriptions Listing',
            'search' => 'Search',
            'filters' => ['period', 'plan_id', 'actor_id', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => true,
            'actor' => 'Cancelled By',
            'columns' => ['Invoice No.', 'Customer Name', 'Cancelled By', 'Cancel Date', 'Plan Name', 'Start Date', 'End Date', 'Plan Status', 'Cancel Reason', 'Total Price'],
        ],
        'transfer-register' => [
            'title' => 'Transfer Register',
            'heading' => 'Transfer Subscriptions Listing',
            'search' => 'Search by Name or Mobile Number or Email',
            'filters' => ['period', 'client_rep', 'actor_id', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => true,
            'actor' => 'Transfered By',
            'columns' => ['Package Name', 'Transfered From', 'Transfered To', 'Transfer Fees', 'Transfered By', 'Client Rep', 'Transfer On'],
        ],
        'freeze-register' => [
            'title' => 'Freeze Register',
            'heading' => 'Freezed Subscriptions Listing',
            'search' => 'Search',
            'filters' => ['period', 'client_rep', 'actor_id', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => true,
            'actor' => 'Freezed By',
            'columns' => ['Customer Name', 'Package Name', 'Freeze Days', 'Freeze Dates', 'Freezed By', 'Notes', 'Client Rep', 'Freeze Fees'],
        ],
        'upgrade-register' => [
            'title' => 'Upgrade Register',
            'heading' => 'Upgrade Register Listing',
            'search' => 'Search by Name or Mobile Number or Email',
            'filters' => ['period', 'service', 'client_rep', 'actor_id', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => true,
            'actor' => 'Upgraded by',
            'columns' => ['Customer Name', 'Plan Name', 'Upgraded Package', 'Upgraded By', 'Client Rep.', 'Old Amount', 'Upgrade Amount'],
        ],
        'extension-register' => [
            'title' => 'Extension Register',
            'heading' => 'Extension Register',
            'search' => 'Search by Name or Mobile Number or Email',
            'filters' => ['period', 'client_rep', 'actor_id', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => true,
            'actor' => 'Extended By',
            'columns' => ['Customer Name', 'Subscription Name', 'Extension Done by', 'No. of Days Added', 'Extension Date', 'Notes', 'Client Rep.', 'Extension Fees'],
        ],
        'downgrade-register' => [
            'title' => 'Downgrade Register',
            'heading' => 'Downgrade Register Listing',
            'search' => 'Search by Name or Mobile Number or Email',
            'filters' => ['period', 'service', 'actor_id', 'client_rep', 'plan_id', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => true,
            'actor' => 'Downgraded By',
            'plan' => 'Downgrade Packages',
            'columns' => ['Customer Name', 'Plan Name', 'Downgraded Package', 'Downgraded By', 'Notes', 'Client Rep', 'Old Amount', 'Downgrade Amount', 'Refund'],
        ],
        'course-orders' => [
            'title' => 'Course Orders',
            'heading' => 'Course Orders Listing',
            'search' => 'Search',
            'filters' => ['period', 'course_type', 'payment_status'],
            'csv' => false,
            'columns' => ['Invoice Date', 'Customer Name', 'Course Name', 'Validity', 'Sale Amount', 'Payment Status', 'Action'],
        ],
        'receipt-register-log' => [
            'title' => 'Receipt Register Log',
            'heading' => 'Receipt Register Log Listing',
            'search' => 'Search By Name or Phone or Invoice Number or Email',
            'filters' => ['period', 'plan_id', 'service', 'created_by', 'payment_mode', 'receipt_status', 'client_rep', 'gender', 'status', 'batch_id'],
            'csv' => true,
            'period' => 'This_Month',
            'balance' => true,
            'columns' => ['Invoice No..', 'Receipt No.', 'Receipt Date.', 'Receipt Created Date', 'Customer Id.', 'Customer Name', 'Receipt added by', 'Plan Name', 'Start Date', 'End Date', 'Mode', 'Total Bill Amount', 'Receipt Paid Amount', 'Total Balance Amount', 'Action'],
        ],
        'recurring-payments-register' => [
            'title' => 'Recurring Payments Register',
            'heading' => 'Recurring Payment Register Listings',
            'search' => 'Search',
            'filters' => ['period', 'plan_id', 'gender', 'status', 'payment_status', 'bounced'],
            'csv' => false,
            'columns' => ['Invoice No.', 'Customer Name', 'Purchase Date', 'Plan Name', 'Start Date', 'End Date', 'Plan Status', 'Total Price', 'Total Balance Amount', 'Paid Price', 'Next Payable Amount', 'Next Payable Date', 'Action'],
        ],
    ];

    /**
     * The date ranges a register can be narrowed to, as the reference panel offers them.
     *
     * @var array<string, string>
     */
    public const array PERIODS = [
        'All_Data' => 'All Data',
        'Today' => 'Today',
        'This_Month' => 'This Month',
        'Last_Month' => 'Last Month',
        'Last_3_Days' => 'Last 3 Days',
        'Last_7_Days' => 'Last 7 Days',
        'Last_15_Days' => 'Last 15 Days',
        'Last_30_Days' => 'Last 30 Days',
        'Custom' => 'Custom',
    ];

    /** @var array<string, string> */
    public const array CATEGORIES = [
        '1' => 'Salary',
        '2' => 'Electricity Bills',
        '3' => 'PT Incentives',
        '4' => 'Sales Incentives',
        '5' => 'Rent',
        '6' => 'Printing Stationary',
        '7' => 'Travelling',
        '8' => 'Misc expenses',
        '9' => 'Food bevarages',
        '10' => 'Tel Bills',
        '11' => 'Housekeeping',
        '12' => 'Advertisement',
        '13' => 'Service Tax paid',
        '14' => 'Repair maintenance',
        '15' => 'Assets Purchased',
        '16' => 'Income Tax Paid',
        '17' => 'Assets Purchased',
        '18' => 'Management Expense',
        '19' => 'Refund',
        '20' => 'Cash Handover',
        '21' => 'Bonus',
        '22' => 'Advance Salary',
        '23' => 'PETTY CASH',
    ];

    /**
     * Payment modes a receipt can be recorded with.
     *
     * @var array<string, string>
     */
    public const array PAYMENT_MODES = [
        'CH' => 'CASH',
        'PayU' => 'Pay U',
        'OL' => 'ONLINE',
        'UPI' => 'UPI',
        'CC' => 'Credit Card',
        'DC' => 'Debit Card',
        'CD' => 'Card',
        'PAYTM' => 'PAYTM',
        'BEMI' => 'Bajaj EMI',
        'CHQ' => 'Cheque',
        'NEFT' => 'NEFT',
        'RZ' => 'Razorpay',
        'GPAY' => 'Google Pay',
        'PPay' => 'PhonePay',
        'PPal' => 'PayPal',
        'FTRNY' => 'Fitternity',
        'FITPASS' => 'FIT PASS',
        'PAYPERFIN' => 'Paper finance',
        'PayApp' => 'PayedApp',
        'IDFC_S' => 'IDFC- S',
        'IDFC_K' => 'IDFC- K',
        'HDFC' => 'HDFC',
        'Save_In' => 'Save In',
        'Tabby' => 'Tabby',
        'TabbyCD' => 'Tabby Card',
        'Postpay' => 'Postpay',
        'Tamara' => 'Tamara',
        'BTRF' => 'Bank Transfer',
        'TP' => 'Third party',
        'Draft' => 'Draft',
        'Bharatpe' => 'Bharatpe',
        'MPESA' => 'MPESA',
        'EMI' => 'EMI',
        'FED' => 'Federal',
        'PLI' => 'Payment Link',
        'PL' => 'Paylater',
    ];

    /**
     * The shorter list the reference panel offers for expenses.
     *
     * @var array<string, string>
     */
    public const array EXPENSE_PAYMENT_MODES = [
        'CH' => 'CASH',
        'OL' => 'ONLINE',
        'CC' => 'Credit Card',
        'DC' => 'DebitCard',
        'PAYTM' => 'PAYTM',
        'CHQ' => 'Cheque',
        'NEFT' => 'NEFT',
        'GPAY' => 'Google Pay',
        'PPay' => 'PhonePay',
        'FTRNY' => 'Fitternity',
    ];

    /**
     * The first and last day of a preset period; null for All Data or Custom.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public static function periodRange(string $period): ?array
    {
        $today = today();

        return match ($period) {
            'Today' => [$today, $today->copy()],
            'This_Month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'Last_Month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'Last_3_Days' => [$today->copy()->subDays(3), $today],
            'Last_7_Days' => [$today->copy()->subDays(7), $today],
            'Last_15_Days' => [$today->copy()->subDays(15), $today],
            'Last_30_Days' => [$today->copy()->subDays(30), $today],
            default => null,
        };
    }

    /**
     * The period label with its dates, as the reference panel shows it in the dropdown.
     */
    public static function periodLabel(string $period): string
    {
        $range = self::periodRange($period);

        return $range ? self::PERIODS[$period].' ('.$range[0]->format('d F Y').' - '.$range[1]->format('d F Y').')' : self::PERIODS[$period];
    }
}
