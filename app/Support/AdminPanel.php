<?php

namespace App\Support;

/**
 * Per-panel configuration for the shared admin layout (sidebar, search and top bar).
 *
 * @phpstan-type NavLink array{label: string, url: string, active: bool}
 * @phpstan-type NavGroup array{label: string, children: list<NavLink>}
 * @phpstan-type NavItem array{label: string, icon: string, url?: string, active?: bool, children?: list<NavLink|NavGroup>}
 * @phpstan-type Notification array{title: string, body: string, time: string}
 * @phpstan-type PanelConfig array{subtitle: string, home: string, navigation: list<NavItem>, search: array{action: string, placeholder: string}, notifications: list<Notification>, notifications_link: array{label: string, url: string}, branch_switcher: bool}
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

        return [
            'subtitle' => 'Super Admin',
            'home' => route('admin.dashboard'),
            'branch_switcher' => false,
            'search' => ['action' => route('admin.gyms.index'), 'placeholder' => 'Search gyms, owners, cities...'],
            'notifications' => [
                ['title' => 'FlexZone Studio', 'body' => 'registered and awaits approval.', 'time' => '4 days ago'],
                ['title' => 'Core Strength Gym', 'body' => 'submitted documents.', 'time' => '1 month ago'],
            ],
            'notifications_link' => ['label' => 'View pending approvals', 'url' => route('admin.gyms.index', ['status' => 'pending'])],
            'navigation' => [
                ['label' => 'Dashboard', 'icon' => 'home', 'url' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
                ['label' => 'Gyms & Centers', 'icon' => 'building', 'children' => [
                    ['label' => 'All Registrations', 'url' => route('admin.gyms.index'), 'active' => $onGyms && ! request()->filled('status')],
                    ['label' => 'Active', 'url' => route('admin.gyms.index', ['status' => 'active']), 'active' => $onGyms && request('status') === 'active'],
                    ['label' => 'Pending Approvals', 'url' => route('admin.gyms.index', ['status' => 'pending']), 'active' => $onGyms && request('status') === 'pending'],
                    ['label' => 'Suspended', 'url' => route('admin.gyms.index', ['status' => 'suspended']), 'active' => $onGyms && request('status') === 'suspended'],
                ]],
                ['label' => 'Subscriptions', 'icon' => 'credit-card', 'children' => self::placeholders(['Plans', 'Invoices', 'Payments'])],
                ['label' => 'Reports', 'icon' => 'chart', 'children' => self::placeholders(['Revenue', 'Gym Growth', 'Member Activity'])],
                ['label' => 'Users & Roles', 'icon' => 'shield', 'children' => self::placeholders(['Administrators', 'Roles & Permissions'])],
                ['label' => 'Settings', 'icon' => 'settings', 'url' => '#', 'active' => false],
            ],
        ];
    }

    /**
     * @return PanelConfig
     */
    private static function gym(): array
    {
        $onMembers = request()->routeIs('gym.members.index');

        return [
            'subtitle' => 'Gym Admin',
            'home' => route('gym.dashboard'),
            'branch_switcher' => true,
            'search' => ['action' => route('gym.members.index'), 'placeholder' => 'Search members by name or ID...'],
            'notifications' => [
                ['title' => 'Memberships expiring', 'body' => 'this week need renewal reminders.', 'time' => 'Today'],
                ['title' => 'New member', 'body' => 'joined through the front desk.', 'time' => '2 hours ago'],
            ],
            'notifications_link' => ['label' => 'View expiring memberships', 'url' => route('gym.members.index', ['status' => 'expiring'])],
            'navigation' => [
                ['label' => 'Dashboard', 'icon' => 'home', 'url' => route('gym.dashboard'), 'active' => request()->routeIs('gym.dashboard')],
                ['label' => 'Enquiry', 'icon' => 'chat', 'children' => [
                    ['label' => 'Add Enquiry', 'url' => route('gym.enquiries.create'), 'active' => request()->routeIs('gym.enquiries.create')],
                    ['label' => 'List Enquiries', 'url' => route('gym.enquiries.index'), 'active' => request()->routeIs('gym.enquiries.index')],
                    ['label' => 'Enquiry Analysis', 'url' => route('gym.enquiries.analysis'), 'active' => request()->routeIs('gym.enquiries.analysis')],
                ]],
                ['label' => 'Follow Ups', 'icon' => 'phone', 'url' => route('gym.follow-ups.index'), 'active' => request()->routeIs('gym.follow-ups.*')],
                ['label' => 'Members', 'icon' => 'users', 'children' => [
                    ['label' => 'All Members', 'url' => route('gym.members.index'), 'active' => $onMembers && ! request()->filled('status')],
                    ['label' => 'Expiring Soon', 'url' => route('gym.members.index', ['status' => 'expiring']), 'active' => $onMembers && request('status') === 'expiring'],
                    ['label' => 'Expired', 'url' => route('gym.members.index', ['status' => 'expired']), 'active' => $onMembers && request('status') === 'expired'],
                    ['label' => 'Add Member', 'url' => route('gym.members.create'), 'active' => request()->routeIs('gym.members.create')],
                    ['label' => 'Quick Member', 'url' => route('gym.members.quick-create'), 'active' => request()->routeIs('gym.members.quick-create')],
                    ['label' => 'Client Referrals', 'url' => route('gym.members.referrals'), 'active' => request()->routeIs('gym.members.referrals')],
                    ['label' => 'Member Birthday', 'url' => route('gym.members.birthdays'), 'active' => request()->routeIs('gym.members.birthdays')],
                ]],
                ['label' => 'Memberships', 'icon' => 'credit-card', 'children' => [
                    ['label' => 'Membership', 'children' => [
                        ['label' => 'My Membership Plans', 'url' => route('gym.membership-plans.index'), 'active' => request()->routeIs('gym.membership-plans.index')],
                        ['label' => 'Add Membership Plan', 'url' => route('gym.membership-plans.create'), 'active' => request()->routeIs('gym.membership-plans.create')],
                    ]],
                    ['label' => 'Subscriptions', 'url' => route('gym.subscriptions.index'), 'active' => request()->routeIs('gym.subscriptions.*')],
                    ['label' => 'Coupons', 'children' => [
                        ['label' => 'Add Coupon', 'url' => route('gym.coupons.create'), 'active' => request()->routeIs('gym.coupons.create')],
                        ['label' => 'My Coupons', 'url' => route('gym.coupons.index'), 'active' => request()->routeIs('gym.coupons.index')],
                    ]],
                    ['label' => 'Combos', 'children' => [
                        ['label' => 'Add Combo Offer', 'url' => route('gym.combo-offers.create'), 'active' => request()->routeIs('gym.combo-offers.create')],
                        ['label' => 'My Combo Offers', 'url' => route('gym.combo-offers.index'), 'active' => request()->routeIs('gym.combo-offers.index')],
                    ]],
                ]],
                ['label' => 'Appointments', 'icon' => 'calendar', 'url' => route('gym.appointments.index'), 'active' => request()->routeIs('gym.appointments.*')],
                ['label' => 'Notifications', 'icon' => 'bell', 'children' => [
                    ['label' => 'Notifications', 'url' => route('gym.notifications.create'), 'active' => request()->routeIs('gym.notifications.create')],
                    ['label' => 'WhatsApp Settings', 'url' => route('gym.notifications.whatsapp.edit'), 'active' => request()->routeIs('gym.notifications.whatsapp.*')],
                    ['label' => 'WhatsApp API', 'url' => route('gym.notifications.whatsapp-api.edit'), 'active' => request()->routeIs('gym.notifications.whatsapp-api.*')],
                ]],
                ['label' => 'Trainers', 'icon' => 'dumbbell', 'children' => [
                    ['label' => 'Add Trainer', 'url' => route('gym.trainers.create'), 'active' => request()->routeIs('gym.trainers.create')],
                    ['label' => 'My Trainers', 'url' => route('gym.trainers.index'), 'active' => request()->routeIs('gym.trainers.index', 'gym.trainers.show', 'gym.trainers.edit')],
                ]],
                ['label' => 'Classes', 'icon' => 'clock', 'children' => self::placeholders(['Timetable', 'Bookings'])],
                ['label' => 'Payments', 'icon' => 'document', 'children' => self::placeholders(['Invoices', 'Payments', 'Expenses'])],
                ['label' => 'Branches', 'icon' => 'building', 'url' => route('gym.branches.index'), 'active' => request()->routeIs('gym.branches.*')],
                ['label' => 'Reports', 'icon' => 'chart', 'url' => '#', 'active' => false],
                ['label' => 'Settings', 'icon' => 'settings', 'url' => '#', 'active' => false],
            ],
        ];
    }

    /**
     * Sub-menu entries for pages that are not built yet.
     *
     * @param  list<string>  $labels
     * @return list<NavChild>
     */
    private static function placeholders(array $labels): array
    {
        return array_map(fn (string $label): array => ['label' => $label, 'url' => '#', 'active' => false], $labels);
    }
}
