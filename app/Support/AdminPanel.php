<?php

namespace App\Support;

use App\Models\Gym;
use App\Models\PlatformSubscription;

/**
 * Per-panel configuration for the shared admin layout (sidebar, search and top bar).
 *
 * @phpstan-type NavLink array{label: string, url: string, active: bool}
 * @phpstan-type NavGroup array{label: string, children: list<NavLink>}
 * @phpstan-type NavItem array{label: string, icon: string, url?: string, active?: bool, children?: list<NavLink|NavGroup>}
 * @phpstan-type Notification array{title: string, body: string, time: string, url?: string}
 * @phpstan-type PanelConfig array{subtitle: string, home: string, navigation: list<NavItem>, search: array{action: string, placeholder: string}, notifications: list<Notification>, unread: int, mark_read?: string, notifications_link: array{label: string, url: string}, account_links: list<array{label: string, icon: string, url: string}>, branch_switcher: bool}
 */
class AdminPanel
{
    public const string SuperAdmin = 'super-admin';

    public const string Gym = 'gym';

    /**
     * @return PanelConfig
     */
    public static function config(string $panel): array
    {
        return match ($panel) {
            self::Gym => self::gym(),
            default => self::superAdmin(),
        };
    }

    /**
     * @return PanelConfig
     */
    private static function superAdmin(): array
    {
        $onGyms = request()->routeIs('admin.gyms.index');
        $expiring = PlatformSubscription::query()->withStatus('expiring')->with('gym:id,name')->orderBy('ends_on')->limit(5)->get();

        return [
            'subtitle' => 'Super Admin',
            'home' => route('admin.dashboard'),
            'branch_switcher' => false,
            'search' => ['action' => route('admin.gyms.index'), 'placeholder' => 'Search gyms, owners, branches, cities...'],
            'notifications' => $expiring->map(fn (PlatformSubscription $subscription): array => [
                'title' => $subscription->gym?->name ?? 'Gym',
                'body' => "{$subscription->plan_name} plan ends on {$subscription->ends_on->format('d M Y')}.",
                'time' => $subscription->daysLeft().' '.str('day')->plural($subscription->daysLeft()).' left',
                'url' => route('admin.gyms.show', $subscription->gym_id),
            ])->all(),
            'unread' => $expiring->count(),
            'account_links' => [],
            'notifications_link' => ['label' => 'View expiring plans', 'url' => route('admin.platform-subscriptions.index', ['status' => 'expiring'])],
            'navigation' => [
                ['label' => 'Dashboard', 'icon' => 'home', 'url' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
                ['label' => 'Gyms & Branches', 'icon' => 'building', 'children' => [
                    ['label' => 'All Gyms', 'url' => route('admin.gyms.index'), 'active' => $onGyms && ! request()->filled('status') && ! request()->filled('plan')],
                    ['label' => 'Register Gym', 'url' => route('admin.gyms.create'), 'active' => request()->routeIs('admin.gyms.create')],
                    ['label' => 'Active Gyms', 'url' => route('admin.gyms.index', ['status' => 'active']), 'active' => $onGyms && request('status') === 'active'],
                    ['label' => 'Suspended Gyms', 'url' => route('admin.gyms.index', ['status' => 'suspended']), 'active' => $onGyms && request('status') === 'suspended'],
                    ['label' => 'All Branches', 'url' => route('admin.branches.index'), 'active' => request()->routeIs('admin.branches.*')],
                ]],
                ['label' => 'Software Subscriptions', 'icon' => 'credit-card', 'children' => [
                    ['label' => 'All Subscriptions', 'url' => route('admin.platform-subscriptions.index'), 'active' => request()->routeIs('admin.platform-subscriptions.*') && ! request()->filled('status')],
                    ['label' => 'Expiring Soon', 'url' => route('admin.platform-subscriptions.index', ['status' => 'expiring']), 'active' => request()->routeIs('admin.platform-subscriptions.*') && request('status') === 'expiring'],
                    ['label' => 'Expired', 'url' => route('admin.platform-subscriptions.index', ['status' => 'expired']), 'active' => request()->routeIs('admin.platform-subscriptions.*') && request('status') === 'expired'],
                    ['label' => 'Software Plans', 'url' => route('admin.platform-plans.index'), 'active' => request()->routeIs('admin.platform-plans.*')],
                ]],
                ['label' => 'Statistics', 'icon' => 'chart', 'url' => route('admin.statistics.index'), 'active' => request()->routeIs('admin.statistics.*')],
                ['label' => 'Users & Logins', 'icon' => 'users', 'url' => route('admin.users.index'), 'active' => request()->routeIs('admin.users.*')],
                ['label' => 'Website', 'icon' => 'eye', 'children' => [
                    ['label' => 'Page Content', 'url' => route('admin.website.index'), 'active' => request()->routeIs('admin.website.index', 'admin.website.edit')],
                    ['label' => 'Demo Requests', 'url' => route('admin.website.leads.index'), 'active' => request()->routeIs('admin.website.leads.*')],
                    ['label' => 'View Website', 'url' => route('website.home'), 'active' => false],
                ]],
                ['label' => 'Tutorial & Help Videos', 'icon' => 'document', 'children' => [
                    ['label' => 'Tutorial Videos', 'url' => route('admin.tutorials.index'), 'active' => request()->routeIs('admin.tutorials.*')],
                    ['label' => "FAQ's", 'url' => route('admin.faqs.index'), 'active' => request()->routeIs('admin.faqs.*')],
                ]],
                ['label' => 'Integrations', 'icon' => 'settings', 'children' => [
                    ['label' => 'Facebook App', 'url' => route('admin.facebook-app.edit'), 'active' => request()->routeIs('admin.facebook-app.*')],
                    ['label' => 'WhatsApp Server', 'url' => route('admin.whatsapp-server.edit'), 'active' => request()->routeIs('admin.whatsapp-server.*')],
                ]],
                ['label' => 'Workouts & Diet', 'icon' => 'dumbbell', 'children' => [
                    ['label' => 'General Exercise List', 'url' => route('admin.exercises.index'), 'active' => request()->routeIs('admin.exercises.*')],
                ]],
            ],
        ];
    }

    /**
     * @return PanelConfig
     */
    private static function gym(): array
    {
        $user = request()->user();
        $alerts = $user === null ? collect() : GymAlerts::for(app(BranchContext::class), $user);

        return [
            'subtitle' => 'Gym Admin',
            'home' => route('gym.dashboard'),
            'branch_switcher' => true,
            'search' => ['action' => route('gym.members.index'), 'placeholder' => 'Search members by name or ID...'],
            'notifications' => $alerts->map(fn (array $alert): array => [
                'title' => $alert['title'], 'body' => $alert['body'], 'time' => $alert['at']->isToday() && $alert['at']->format('H:i') !== '00:00' ? $alert['at']->diffForHumans() : 'Today', 'url' => $alert['url'],
            ])->all(),
            'unread' => $user === null ? 0 : GymAlerts::unreadCount($alerts, $user),
            'mark_read' => route('gym.alerts.read'),
            'notifications_link' => ['label' => 'See All', 'url' => route('gym.alerts.index')],
            'account_links' => array_values(array_filter([
                ['label' => 'My Profile', 'icon' => 'user', 'url' => route('gym.profile.edit')],
                $user !== null && app(StaffAccess::class)->allows('gym.fitness-center.settings.edit') ? ['label' => 'Account Settings', 'icon' => 'settings', 'url' => route('gym.fitness-center.settings.edit', 'settings')] : null,
            ])),
            'navigation' => self::visibleTo([
                ['label' => 'Dashboard', 'icon' => 'home', 'url' => route('gym.dashboard'), 'active' => request()->routeIs('gym.dashboard')],
                ['label' => 'Enquiry', 'icon' => 'chat', 'children' => [
                    ['label' => 'Add Enquiry', 'url' => route('gym.enquiries.create'), 'active' => request()->routeIs('gym.enquiries.create')],
                    ['label' => 'Enquiry List', 'url' => route('gym.enquiries.index'), 'active' => request()->routeIs('gym.enquiries.index')],
                    ['label' => 'Follow Ups', 'url' => route('gym.follow-ups.index'), 'active' => request()->routeIs('gym.follow-ups.*')],
                    ['label' => 'Enquiry Analysis', 'url' => route('gym.enquiries.analysis'), 'active' => request()->routeIs('gym.enquiries.analysis')],
                ]],
                ['label' => 'Members', 'icon' => 'users', 'children' => [
                    ['label' => 'Add Member', 'url' => route('gym.members.create'), 'active' => request()->routeIs('gym.members.create')],
                    ['label' => 'Add Quick Member', 'url' => route('gym.members.quick-create'), 'active' => request()->routeIs('gym.members.quick-create')],
                    ['label' => 'My Members', 'url' => route('gym.members.index'), 'active' => request()->routeIs('gym.members.index')],
                    ['label' => 'Client DataBase', 'url' => route('gym.members.clients'), 'active' => request()->routeIs('gym.members.clients')],
                    ['label' => 'Client Referrals', 'url' => route('gym.members.referrals'), 'active' => request()->routeIs('gym.members.referrals')],
                    ['label' => 'Members Birthday Listing', 'url' => route('gym.members.birthdays'), 'active' => request()->routeIs('gym.members.birthdays')],
                    ['label' => 'Other Branch Members', 'url' => route('gym.members.other-branch'), 'active' => request()->routeIs('gym.members.other-branch')],
                    ['label' => 'Feedback', 'url' => route('gym.members.feedback'), 'active' => request()->routeIs('gym.members.feedback')],
                ]],
                ['label' => 'Memberships', 'icon' => 'credit-card', 'children' => [
                    ['label' => 'Membership Plans', 'children' => [
                        ['label' => 'Create Membership Plan', 'url' => route('gym.membership-plans.create'), 'active' => request()->routeIs('gym.membership-plans.create')],
                        ['label' => 'My Membership Plans', 'url' => route('gym.membership-plans.index'), 'active' => request()->routeIs('gym.membership-plans.index', 'gym.membership-plans.edit')],
                    ]],
                    ['label' => 'Subscriptions', 'url' => route('gym.subscriptions.index'), 'active' => request()->routeIs('gym.subscriptions.*')],
                    ['label' => 'Coupon', 'children' => [
                        ['label' => 'Create Coupon', 'url' => route('gym.coupons.create'), 'active' => request()->routeIs('gym.coupons.create')],
                        ['label' => 'My Coupons', 'url' => route('gym.coupons.index'), 'active' => request()->routeIs('gym.coupons.index', 'gym.coupons.edit')],
                    ]],
                    ['label' => 'Combo Offer', 'children' => [
                        ['label' => 'Add Combo Offer', 'url' => route('gym.combo-offers.create'), 'active' => request()->routeIs('gym.combo-offers.create')],
                        ['label' => 'Combo Offer List', 'url' => route('gym.combo-offers.index'), 'active' => request()->routeIs('gym.combo-offers.index')],
                    ]],
                ]],
                ['label' => 'Batches & Classes', 'icon' => 'calendar', 'children' => [
                    ['label' => 'Add Batch', 'url' => route('gym.classes.batches.create'), 'active' => request()->routeIs('gym.classes.batches.create')],
                    ['label' => 'Batch List', 'url' => route('gym.classes.batches.index'), 'active' => request()->routeIs('gym.classes.batches.index', 'gym.classes.batches.edit')],
                    ['label' => 'Class Bookings', 'url' => route('gym.classes.bookings.index'), 'active' => request()->routeIs('gym.classes.bookings.*')],
                    ['label' => 'Classes Calender', 'url' => route('gym.classes.calendar'), 'active' => request()->routeIs('gym.classes.calendar')],
                    ['label' => 'Program', 'children' => [
                        ['label' => 'Add Program', 'url' => route('gym.classes.programs.create'), 'active' => request()->routeIs('gym.classes.programs.create')],
                        ['label' => 'Program List', 'url' => route('gym.classes.programs.index'), 'active' => request()->routeIs('gym.classes.programs.index', 'gym.classes.programs.edit')],
                        ['label' => 'Program Attendance', 'url' => route('gym.classes.programs.attendance.index'), 'active' => request()->routeIs('gym.classes.programs.attendance.*')],
                    ]],
                    ['label' => 'Other Options', 'children' => [
                        ['label' => 'Classes Capacity Info', 'url' => route('gym.classes.capacity'), 'active' => request()->routeIs('gym.classes.capacity')],
                        ['label' => 'Batchwise Attendance List', 'url' => route('gym.classes.batch-attendance'), 'active' => request()->routeIs('gym.classes.batch-attendance')],
                        ['label' => 'Class Waiting List', 'url' => route('gym.classes.waiting-list'), 'active' => request()->routeIs('gym.classes.waiting-list')],
                        ['label' => 'Class Attendance', 'url' => route('gym.classes.registers', 'attendance'), 'active' => request()->routeIs('gym.classes.registers') && request()->route('register') === 'attendance'],
                        ['label' => 'Cancelled Class Register', 'url' => route('gym.classes.registers', 'cancelled'), 'active' => request()->routeIs('gym.classes.registers') && request()->route('register') === 'cancelled'],
                        ['label' => 'Deleted Class Register', 'url' => route('gym.classes.registers', 'deleted'), 'active' => request()->routeIs('gym.classes.registers') && request()->route('register') === 'deleted'],
                        ['label' => 'Class Feedbacks', 'url' => route('gym.classes.feedback'), 'active' => request()->routeIs('gym.classes.feedback')],
                        ['label' => 'Session Requests & Feedbacks', 'url' => route('gym.classes.session-feedback'), 'active' => request()->routeIs('gym.classes.session-feedback')],
                        ['label' => 'Daily Booking Appointment', 'url' => route('gym.appointments.index'), 'active' => request()->routeIs('gym.appointments.*')],
                    ]],
                ]],
                ['label' => 'Notifications', 'icon' => 'bell', 'children' => [
                    ['label' => 'Notifications', 'url' => route('gym.notifications.create'), 'active' => request()->routeIs('gym.notifications.create')],
                    ['label' => 'WhatsApp Settings', 'url' => route('gym.notifications.whatsapp.edit'), 'active' => request()->routeIs('gym.notifications.whatsapp.*')],
                    ['label' => 'WhatsApp API', 'url' => route('gym.notifications.whatsapp-api.edit'), 'active' => request()->routeIs('gym.notifications.whatsapp-api.*')],
                    ['label' => 'WhatsApp Campaigns', 'url' => route('gym.catalog.index', 'whatsapp-campaigns'), 'active' => request()->routeIs('gym.catalog.*') && request()->route('kind') === 'whatsapp-campaigns'],
                    ['label' => 'WhatsApp (Third Party)', 'children' => [
                        ['label' => 'Messages: Sent, Queued & Failed', 'url' => route('gym.whatsapp-gateway.history'), 'active' => request()->routeIs('gym.whatsapp-gateway.history')],
                        ['label' => 'Free WhatsApp Phones', 'url' => route('gym.whatsapp-gateway.devices.index'), 'active' => request()->routeIs('gym.whatsapp-gateway.devices.*')],
                        ['label' => 'QR Manager', 'url' => route('gym.whatsapp-gateway.manager'), 'active' => request()->routeIs('gym.whatsapp-gateway.manager')],
                        ['label' => 'WhatsApp Settings', 'url' => route('gym.whatsapp-gateway.settings'), 'active' => request()->routeIs('gym.whatsapp-gateway.settings')],
                        ['label' => 'Extended WhatsApp', 'url' => route('gym.whatsapp-gateway.bulk'), 'active' => request()->routeIs('gym.whatsapp-gateway.bulk')],
                    ]],
                    ['label' => 'SMS', 'children' => [
                        ['label' => 'Balance & Recharge', 'url' => route('gym.sms.balance'), 'active' => request()->routeIs('gym.sms.balance')],
                        ['label' => 'SMS Settings', 'url' => route('gym.sms.settings'), 'active' => request()->routeIs('gym.sms.settings')],
                        ['label' => 'Send Bulk Messages', 'url' => route('gym.sms.bulk'), 'active' => request()->routeIs('gym.sms.bulk')],
                        ['label' => 'Transactional SMS History', 'url' => route('gym.sms.history'), 'active' => request()->routeIs('gym.sms.history')],
                        ['label' => 'Bulk Campaigns History', 'url' => route('gym.sms.campaigns'), 'active' => request()->routeIs('gym.sms.campaigns')],
                        ['label' => 'Recharge History', 'url' => route('gym.catalog.index', 'sms-recharges'), 'active' => request()->routeIs('gym.catalog.*') && request()->route('kind') === 'sms-recharges'],
                        ['label' => 'Help Centre', 'url' => route('gym.sms.help'), 'active' => request()->routeIs('gym.sms.help')],
                    ]],
                    ['label' => 'Email', 'url' => route('gym.fitness-center.settings.edit', 'email-manager'), 'active' => false],
                    ['label' => 'Ads Connect', 'url' => route('gym.ads-connect.index'), 'active' => request()->routeIs('gym.ads-connect.*')],
                ]],
                ['label' => 'Trainers', 'icon' => 'dumbbell', 'children' => [
                    ['label' => 'Add Trainer', 'url' => route('gym.trainers.create'), 'active' => request()->routeIs('gym.trainers.create')],
                    ['label' => 'My Trainers', 'url' => route('gym.trainers.index'), 'active' => request()->routeIs('gym.trainers.index', 'gym.trainers.show', 'gym.trainers.edit')],
                    ['label' => 'Manage Client Transformations', 'url' => route('gym.transformations.index'), 'active' => request()->routeIs('gym.transformations.*')],
                    ['label' => 'Trainer Leave Requests', 'url' => route('gym.leave-requests.index'), 'active' => request()->routeIs('gym.leave-requests.*')],
                ]],
                ['label' => 'Staff', 'icon' => 'user', 'children' => [
                    ['label' => 'Add Staff Account', 'url' => route('gym.staff.create'), 'active' => request()->routeIs('gym.staff.create')],
                    ['label' => 'Staff List', 'url' => route('gym.staff.index'), 'active' => request()->routeIs('gym.staff.index', 'gym.staff.show', 'gym.staff.edit')],
                    ['label' => 'Staff Access Control', 'url' => route('gym.staff.access.edit'), 'active' => request()->routeIs('gym.staff.access.*')],
                    ['label' => 'Staff/Trainer Target', 'url' => route('gym.staff.targets.index'), 'active' => request()->routeIs('gym.staff.targets.*')],
                ]],
                ['label' => 'Attendance Reports', 'icon' => 'chart', 'children' => [
                    ['label' => 'Staff & Trainer attendance', 'url' => route('gym.attendance-reports.team'), 'active' => request()->routeIs('gym.attendance-reports.team')],
                    ['label' => 'Client Attendance', 'url' => route('gym.attendance-reports.clients'), 'active' => request()->routeIs('gym.attendance-reports.clients') && request('period') !== '3'],
                    ['label' => 'Client Attendance (Last 3 Days)', 'url' => route('gym.attendance-reports.clients', ['period' => '3']), 'active' => request()->routeIs('gym.attendance-reports.clients') && request('period') === '3'],
                    ['label' => 'Check-ins Leaderboard', 'url' => route('gym.attendance-reports.leaderboard'), 'active' => request()->routeIs('gym.attendance-reports.leaderboard')],
                ]],
                ['label' => 'Analysis', 'icon' => 'chart', 'children' => collect(AnalysisOptions::PAGES)->flatMap(fn (string $title, string $page): array => [
                    ...($page === 'collection-report' ? [['label' => 'Branch Analysis', 'url' => route('gym.branches.analysis'), 'active' => request()->routeIs('gym.branches.analysis')]] : []),
                    ['label' => $title, 'url' => route('gym.analysis.'.$page), 'active' => request()->routeIs('gym.analysis.'.$page, 'gym.analysis.'.$page.'.*')],
                    ...($page === 'conversion' ? [['label' => 'Enquiry Analysis', 'url' => route('gym.enquiries.analysis'), 'active' => false]] : []),
                ])->all()],
                ['label' => 'App Settings', 'icon' => 'settings', 'children' => [
                    ['label' => 'On/Off Permission', 'url' => route('gym.app-settings.settings.edit', 'permissions'), 'active' => request()->routeIs('gym.app-settings.settings.*') && request()->route('page') === 'permissions'],
                    ['label' => 'Services List', 'url' => route('gym.app-settings.content.index', 'services'), 'active' => request()->routeIs('gym.app-settings.content.*') && request()->route('kind') === 'services'],
                    ...collect(['gallery' => ['Gallery Image', 'Create Gallery', 'Gallery List'], 'actions' => ['Action Item', 'Create Action', 'Action List'], 'quick-actions' => ['Quick Action Item', 'Create Quick Action Item', 'Quick Action Item List'], 'banners' => ['Banner Image', 'Create Banner', 'Banner List']])->map(fn (array $labels, string $kind): array => [
                        'label' => $labels[0], 'children' => [
                            ['label' => $labels[1], 'url' => route('gym.app-settings.content.create', $kind), 'active' => request()->routeIs('gym.app-settings.content.create') && request()->route('kind') === $kind],
                            ['label' => $labels[2], 'url' => route('gym.app-settings.content.index', $kind), 'active' => request()->routeIs('gym.app-settings.content.index', 'gym.app-settings.content.edit') && request()->route('kind') === $kind],
                        ],
                    ])->values()->all(),
                    ['label' => 'Add Social Links & QR', 'url' => route('gym.app-settings.settings.edit', 'social'), 'active' => request()->routeIs('gym.app-settings.settings.*') && request()->route('page') === 'social'],
                    ['label' => 'Measurement Settings', 'url' => route('gym.app-settings.settings.edit', 'measurements'), 'active' => request()->routeIs('gym.app-settings.settings.*') && request()->route('page') === 'measurements'],
                ]],
                ['label' => 'Accounts', 'icon' => 'credit-card', 'children' => [
                    ['label' => 'Account Registers', 'children' => collect(AccountOptions::REGISTERS)->map(fn (array $definition, string $key): array => [
                        'label' => $definition['title'], 'url' => route('gym.accounts.registers.index', $key), 'active' => request()->routeIs('gym.accounts.registers.*') && request()->route('register') === $key,
                    ])->values()->all()],
                    ['label' => 'Payroll', 'children' => [
                        ['label' => 'Payroll Calculator', 'url' => route('gym.accounts.payroll.calculator'), 'active' => request()->routeIs('gym.accounts.payroll.calculator', 'gym.accounts.payroll.calculate')],
                        ['label' => 'Payroll Register', 'url' => route('gym.accounts.payroll.index'), 'active' => request()->routeIs('gym.accounts.payroll.index')],
                    ]],
                    ['label' => 'Expense', 'children' => [
                        ['label' => 'Expense List', 'url' => route('gym.accounts.expenses.index'), 'active' => request()->routeIs('gym.accounts.expenses.*')],
                        ['label' => 'Vendor List', 'url' => route('gym.accounts.vendors.index'), 'active' => request()->routeIs('gym.accounts.vendors.*')],
                    ]],
                ]],
                ['label' => 'Fitness Center', 'icon' => 'building', 'children' => [
                    ['label' => 'My Fitness Centers', 'url' => route('gym.fitness-center.centers.index'), 'active' => request()->routeIs('gym.fitness-center.centers.*')],
                    ['label' => 'Fitness Center Settings', 'url' => route('gym.fitness-center.settings.edit', 'settings'), 'active' => request()->routeIs('gym.fitness-center.settings.*') && request()->route('page') === 'settings'],
                    ['label' => 'Fitness Center Invoice Settings', 'url' => route('gym.fitness-center.settings.edit', 'invoice-settings'), 'active' => request()->routeIs('gym.fitness-center.settings.*') && request()->route('page') === 'invoice-settings'],
                    ['label' => 'Fitness Center Biometric Manager', 'url' => route('gym.fitness-center.settings.edit', 'settings').'#biometric', 'active' => false],
                    ['label' => 'Extended Biometric Manager', 'url' => route('gym.fitness-center.settings.edit', 'extended-biometric-manager'), 'active' => (request()->routeIs('gym.fitness-center.settings.*') && request()->route('page') === 'extended-biometric-manager') || request()->routeIs('gym.fitness-center.devices.*')],
                    ['label' => 'Fitness Center DLT OTP Manager', 'url' => route('gym.fitness-center.settings.edit', 'dlt-otp-manager'), 'active' => request()->routeIs('gym.fitness-center.settings.*') && request()->route('page') === 'dlt-otp-manager'],
                    ['label' => 'Fitness Center Email Manager', 'url' => route('gym.fitness-center.settings.edit', 'email-manager'), 'active' => request()->routeIs('gym.fitness-center.settings.*') && request()->route('page') === 'email-manager'],
                    ['label' => 'Fitness Center Holiday', 'url' => route('gym.fitness-center.announcements.index', 'holidays'), 'active' => request()->routeIs('gym.fitness-center.announcements.*') && request()->route('kind') === 'holidays'],
                    ['label' => 'Equipment', 'children' => [
                        ['label' => 'Equipment List', 'url' => route('gym.fitness-center.equipment.index'), 'active' => request()->routeIs('gym.fitness-center.equipment.*')],
                    ]],
                    ['label' => 'Notices & Rules', 'children' => [
                        ['label' => 'Notices', 'url' => route('gym.fitness-center.announcements.index', 'notices'), 'active' => request()->routeIs('gym.fitness-center.announcements.*') && request()->route('kind') === 'notices'],
                        ['label' => 'Rules', 'url' => route('gym.fitness-center.announcements.index', 'rules'), 'active' => request()->routeIs('gym.fitness-center.announcements.*') && request()->route('kind') === 'rules'],
                    ]],
                    ['label' => 'Currency Setting', 'url' => route('gym.fitness-center.settings.edit', 'currency'), 'active' => request()->routeIs('gym.fitness-center.settings.*') && request()->route('page') === 'currency'],
                    ['label' => 'Feedback', 'url' => route('gym.fitness-center.feedback.index'), 'active' => request()->routeIs('gym.fitness-center.feedback.*')],
                ]],
                ...self::catalogNavigation(['Workouts & Diet', 'Community', 'Challenges']),
                ['label' => 'Tutorial & Help Videos', 'icon' => 'document', 'children' => [
                    ['label' => 'Tutorial Videos', 'url' => route('gym.help.tutorials'), 'active' => request()->routeIs('gym.help.tutorials')],
                    ...collect(HelpOptions::PRODUCTS)->map(fn (string $label, string $product): array => [
                        'label' => $label."'s FAQ's", 'url' => route('gym.help.faqs', $product), 'active' => request()->routeIs('gym.help.faqs') && request()->route('product') === $product,
                    ])->values()->all(),
                    ['label' => "All FAQ's", 'url' => route('gym.help.faqs.all'), 'active' => request()->routeIs('gym.help.faqs.all')],
                ]],
                ['label' => 'Appointments', 'icon' => 'calendar', 'url' => route('gym.appointments.index'), 'active' => false],
                ...self::catalogNavigation(['More Options']),
                ['label' => 'Branches', 'icon' => 'building', 'url' => route('gym.branches.index'), 'active' => request()->routeIs('gym.branches.*')],
            ]),
        ];
    }

    /**
     * The given catalogue groups of the sidebar, as CatalogOptions::NAVIGATION lists them.
     *
     * @param  list<string>  $groups
     * @return list<array<string, mixed>>
     */
    private static function catalogNavigation(array $groups): array
    {
        $link = fn (array $entry): array => [
            'label' => $entry[0],
            'url' => route('gym.catalog.'.$entry[2], $entry[1]),
            'active' => request()->routeIs('gym.catalog.*') && request()->route('kind') === $entry[1] && ($entry[2] === 'create' ? request()->routeIs('gym.catalog.create') : ! request()->routeIs('gym.catalog.create')),
        ];

        return collect(CatalogOptions::NAVIGATION)->only($groups)->map(fn (array $group, string $label): array => [
            'label' => $label, 'icon' => $group['icon'],
            'children' => collect($group['children'])->flatMap(fn (array $entries, string $sub): array => $sub === ''
                ? array_map($link, $entries)
                : [['label' => $sub, 'children' => array_map($link, $entries)]])->values()->all(),
        ])->values()->all();
    }

    /**
     * Staff accounts only see the menu entries their role may open; the owner sees everything.
     *
     * @param  list<array<string, mixed>>  $navigation
     * @return list<array<string, mixed>>
     */
    private static function visibleTo(array $navigation): array
    {
        $access = app(StaffAccess::class);

        return $access->isStaff() ? $access->navigation($navigation) : $navigation;
    }
}
