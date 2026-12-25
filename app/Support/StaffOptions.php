<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StaffOptions
{
    public const array ROLES = [
        'manager' => 'Manager/General Manager',
        'floor_manager' => 'Floor Manager/Fitness Manager',
        'receptionist' => 'Front Desk Executive',
        'gym_sales' => 'Sales',
        'helper' => 'Support Staff/Helper',
        'sales_manager' => 'Sales Manager',
        'admin' => 'Admin',
        'hr' => 'HR',
    ];

    public const array EMPLOYEE_TYPES = ['gym_owner' => 'Owner', ...self::ROLES];

    public const array DESIGNATIONS = ['sales_manager' => 'Sales Head', 'sales_executive' => 'Sales Executive', 'housekeeping' => 'Housekeeping', 'security' => 'Security', 'valet' => 'Valet', 'teamowner' => 'Team Owner', 'scorekeeper' => 'Score Keeper'];

    public const array PERMISSIONS = [
        'enquiries' => [
            'label' => 'Enquiry & Follow Ups',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'delete' => 'Delete',
                'change' => 'Change',
                'view' => 'View',
            ],
        ],
        'members' => [
            'label' => 'Members',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'delete' => 'Delete',
                'change' => 'Change',
                'view' => 'View',
            ],
        ],
        'client_rep' => [
            'label' => 'Change Client Representative',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'traffic_insight' => [
            'label' => 'Traffic Insight',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'members_insight' => [
            'label' => 'Members Insight',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'subscription_insight' => [
            'label' => 'Subscription Insight',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'bounced_insight' => [
            'label' => 'Bounced Insight',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'notices' => [
            'label' => 'Notices (Add/Edit/View/Send Notification)',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'membership_plans' => [
            'label' => 'Membership Plans & Packages (Create/Edit/View)',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'delete' => 'Delete',
            ],
        ],
        'accounts_vendors' => ['label' => 'Accounts Vendors', 'actions' => ['view' => 'View', 'add' => 'Add', 'edit' => 'Edit / Activate', 'delete' => 'Delete']],
        'accounts_expenses' => ['label' => 'Accounts Expenses', 'actions' => ['view' => 'View / Export', 'add' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete']],
        'payroll' => [
            'label' => 'Payroll Section',
            'actions' => [
                'calculator' => 'View Payroll Calculator',
                'register' => 'View Payroll Register',
                'recalculate' => 'Recalculate',
                'add' => 'Add',
                'view_settings' => 'View Settings',
                'edit_settings' => 'Edit Settings',
                'delete' => 'Delete',
            ],
        ],
        'classes' => [
            'label' => 'Batch/Class (Create/Edit/View/Delete)',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'delete' => 'Delete',
                'view' => 'View Batch Listing',
                'activate' => 'Activate & Deactivate',
            ],
        ],
        'programs' => [
            'label' => 'Program (Create/Edit/View/Delete)',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'view' => 'View',
            ],
        ],
        'program_attendance' => [
            'label' => 'Program Attendance',
            'actions' => [
                'view' => 'View',
            ],
        ],
        'batch_attendance' => [
            'label' => 'Batch Attendance',
            'actions' => [
                'view' => 'View',
            ],
        ],
        'class_attendance' => [
            'label' => 'Class Attendance',
            'actions' => [
                'view' => 'View',
            ],
        ],
        'class_capacity' => [
            'label' => 'Class Capacity Info',
            'actions' => [
                'view' => 'View',
            ],
        ],
        'class_calendar' => [
            'label' => 'Class Calendar',
            'actions' => [
                'view' => 'View',
            ],
        ],
        'customer_attendance' => [
            'label' => 'Customer Attendance',
            'actions' => [
                'delete' => 'Delete',
            ],
        ],
        'subscriptions' => [
            'label' => 'Subscriptions & Payments (Create/Edit/View)',
            'actions' => [
                'add' => 'Add',
                'edit_date' => 'Edit Subscription Date',
                'edit' => 'Edit',
                'delete' => 'Delete',
                'upgrade' => 'Upgrade',
                'transfer' => 'Transfer',
                'freeze' => 'Freeze',
                'extend' => 'Extend',
                'downgrade' => 'Downgrade',
                'edit_amount' => 'Edit Bill Amount',
                'billing' => 'Billing Screen',
                'cancel' => 'Cancel',
                'payments' => 'Payments',
                'receipt_date' => 'Can change receipt date',
                'receipt_price' => 'Can change receipt price',
                'bill_rep' => 'Can change Bill Rep',
                'upgrade_amount' => 'Can modify amount in upgrade',
            ],
        ],
        'edit_subscription' => [
            'label' => 'Allow Edit Subscription',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'edit_session' => [
            'label' => 'Allow Edit & Delete Session',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'extend_subscription' => [
            'label' => 'Allow Extension Subscription',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'freeze_subscription' => [
            'label' => 'Allow Freeze',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'coupons' => [
            'label' => 'Coupon (Create/Edit/View)',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'broadcast' => [
            'label' => 'Broadcast SMS & Whatsapp (Create/Edit/View/Broadcast & Whatsapp Messages)',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'transformations' => [
            'label' => 'Transformations (Create/Edit/View)',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'community' => [
            'label' => 'Community (Accept/Decline/Delete)',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'trainers' => [
            'label' => 'Trainer (Add/Edit/View/Mark Attendance)',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'view' => 'View/Mark Attendance',
                'leave' => 'Trainer Leave Request',
            ],
        ],
        'fitness_center' => [
            'label' => 'Fitness Center (Add/Edit/View)',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'view' => 'View',
            ],
        ],
        'staff' => [
            'label' => 'Staff Accounts (Add/Edit/View/Mark Attendance)',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'view' => 'View/Mark Attendance',
            ],
        ],
        'targets' => [
            'label' => 'Staff/Trainer Target (Add/Edit/View/Delete)',
            'actions' => [
                'add' => 'Add',
                'edit' => 'Edit',
                'delete' => 'Delete',
                'view' => 'View Listing',
            ],
        ],
        'rules' => [
            'label' => 'Rules (Add/Edit/View)',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'feedback' => [
            'label' => 'Feedback',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'app_settings' => [
            'label' => 'App Settings',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'transfer_client' => [
            'label' => 'Transfer Client',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'biometric' => [
            'label' => 'Biometric Device Operation',
            'actions' => [
                'enabled' => 'Allow',
            ],
        ],
        'dashboard' => [
            'label' => 'Dashboard Homepage Cards',
            'actions' => [
                'today_collection' => 'Today\'s Collection',
                'month_collection' => 'Current Month\'s Collection',
                'year_collection' => 'Current Year\'s Collection',
                'balance' => 'Balance Amount',
                'active_gym' => 'Active Gym Subscriptions',
                'active_pt' => 'Active PT Subscriptions',
                'expired_gym' => 'Expired Gym Subscriptions',
                'expired_pt' => 'Expired PT Subscriptions',
                'enquiries' => 'Total Open Enquiries',
                'members' => 'Total Active Members',
            ],
        ],
        'csv' => [
            'label' => 'Download CSV Access',
            'actions' => [
                'collection_register' => 'Collection Register',
                'receipt_register' => 'Receipt Register',
                'advance_receipt_register' => 'Advance Receipt Register',
                'receipt_register_log' => 'Receipt Register Log',
                'subscription_register' => 'Subscription Register',
                'session_register' => 'Session Register',
                'expiry_register' => 'Expiry Register',
                'tax_register' => 'Tax Register',
                'upgrade_register' => 'Upgrade Register',
                'balance_due_register' => 'Balance Due Register',
                'recorded_session_register' => 'Recorded Session Register',
                'deleted_subscription_register' => 'Deleted Subscription Register',
                'transfer_subscription_register' => 'Transfer Subscription Register',
                'extend_subscription_register' => 'Extend Subscription Register',
                'downgrade_subscription_register' => 'Downgrade Subscription Register',
                'trial_register' => 'Trial Register',
                'cancel_subscription_register' => 'Cancel Subscription Register',
                'weight_loss_analysis' => 'Weight Loss Analysis',
                'lead_source_analysis' => 'Lead Source Analysis',
                'payroll_register' => 'Payroll Register',
                'my_members_page' => 'My Members Page',
                'enquiry_list_page' => 'Enquiry List Page',
                'follow_up_page' => 'Follow Up Page',
                'client_database_page' => 'Client Database Page',
                'members_birthday_page' => 'Members Birthday Page',
                'customer_attendance_listing_page' => 'Customer Attendance Listing Page',
                'batch_wise_attendance_listing_page' => 'Batch Wise Attendance Listing Page',
                'membership_list_page' => 'Membership List Page',
            ],
        ],
    ];

    public const array MENUS = ['Traffic Analysis', 'Members Analysis', 'Enquiry FollowUp Stage Analysis', 'Collection Analysis', 'Subscriptions Analysis', 'Renewal Analysis', 'Follow up Analysis', 'Conversion Analysis', 'Enquiry Analysis', 'Enquiry Conversion Report', 'Expense Analysis', 'Profit & Loss Analysis', 'Billing Analysis', 'Sales Leaderboard', 'Daily Collection Analysis', 'PT Analysis', 'Leaderboard', 'Revenue Forecast', 'Weight Loss Analysis', 'Lead Source Analysis', 'Collection Report', 'Receipt Register', 'Advance Receipt Register', 'Subscriptions Register', 'Cash Register', 'Session Register', 'Recorded Session Register', 'Deleted Session Register', 'Coupon Code Register', 'Expired Membership Register', 'Expired Session Register', 'Balance Due Register', 'TAX Register', 'Write Off Register', 'Deleted Subscription Register', 'Trial Register', 'Cancel Subscription Register', 'Transfer Register', 'Freeze Register', 'Upgrade Register', 'Extension Register', 'Downgrade Register', 'Course Orders', 'Receipt Register Log', 'Recurring Payments Register', 'Classes Point deduction on Booking', 'My Workout Plans', 'My Diet Plans', 'Verify Diet Food Listing', 'Verify Diet Recipe Listing', 'Recipe Listing', 'Exercise List', 'Audition List', 'Community', 'Challenge List', 'Team List', 'Category List', 'My Activity Plans', 'Activity Traffic', 'Wallet Register', 'Store List', 'Client Orders', 'Campaign List', 'Campaign Orders', 'WhatsApp Campaigns', 'Recharge History'];

    public const array TARGET_TYPES = ['PT' => 'Personal Training', 'GT' => 'General Training', 'BT' => 'Both', 'NEWPT' => 'New Personal Training', 'NEWGT' => 'New General Training', 'RENPT' => 'Renew Personal Training', 'RENGT' => 'Renew General Training'];

    public const array COMMISSION_TYPES = ['FV' => 'Flat Value', 'PC' => 'Percentage'];

    public const array MONTHS = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];

    /** @return list<string> */
    public static function permissionKeys(): array
    {
        $keys = [];
        foreach (self::PERMISSIONS as $group => $row) {
            foreach (array_keys($row['actions']) as $action) {
                $keys[] = $group.'.'.$action;
            }
        }

        return $keys;
    }

    /** @return Collection<int, User> */
    public static function employees(BranchContext $context, ?int $branchId = null): Collection
    {
        $gym = $context->gymOrFail();
        $ids = $branchId === null ? $context->inScope()->pluck('id')->all() : [$branchId];

        return User::query()->where(function (Builder $query) use ($gym, $ids): void {
            $query->whereKey($gym->owner_id)->orWhere(function (Builder $query) use ($gym, $ids): void {
                $query->where('gym_id', $gym->id)->where(function (Builder $query) use ($ids): void {
                    $query->where(function (Builder $query) use ($ids): void {
                        $query->where('role', UserRole::Staff)->whereHas('staffProfile', fn (Builder $profiles) => $profiles
                            ->whereNull('deactivated_at')->whereHas('branches', fn (Builder $branches) => $branches->whereIn('branches.id', $ids)));
                    })->orWhere(function (Builder $query) use ($ids): void {
                        $query->where('role', UserRole::Trainer)->whereHas('trainerProfile', fn (Builder $profiles) => $profiles
                            ->whereNull('deactivated_at')->whereIn('branch_id', $ids));
                    });
                });
            });
        })->orderBy('name')->get();
    }
}
