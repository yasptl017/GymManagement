<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\StaffAccessControl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class StaffAccess
{
    private ?StaffAccessControl $control = null;

    public function __construct(private Request $request) {}

    public function isStaff(): bool
    {
        return $this->request->user()?->hasRole(UserRole::Staff) ?? false;
    }

    /** @return list<int> */
    public function branchIds(): array
    {
        $profile = $this->request->user()?->staffProfile;
        if (! $profile || ! $profile->isActive()) {
            return [];
        }

        return DB::table('branch_staff_profile')->join('branches', 'branches.id', '=', 'branch_staff_profile.branch_id')
            ->where('staff_profile_id', $profile->id)->where('branches.gym_id', $this->request->user()->gym_id)
            ->pluck('branch_id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * Pages a branch's own login leaves to the main owner: adding branches, and the gym-wide WhatsApp
     * Cloud API and Facebook connections.
     *
     * @var list<string>
     */
    public const array OWNER_ONLY_FOR_BRANCH_LOGINS = [
        'gym.fitness-center.centers.create', 'gym.fitness-center.centers.store', 'gym.fitness-center.centers.login.',
        'gym.notifications.whatsapp.', 'gym.notifications.whatsapp-api.', 'gym.ads-connect.',
    ];

    public static function isOwnerOnlyForBranchLogins(string $name): bool
    {
        foreach (self::OWNER_ONLY_FOR_BRANCH_LOGINS as $prefix) {
            if ($name === $prefix || (str_ends_with($prefix, '.') && str_starts_with($name, $prefix))) {
                return true;
            }
        }

        return false;
    }

    private function control(): ?StaffAccessControl
    {
        return $this->control ??= StaffAccessControl::query()->where('gym_id', $this->request->user()?->gym_id)->first();
    }

    /** @return list<string> */
    public function permissionsFor(string $employeeType): array
    {
        if ($employeeType === 'gym_owner') {
            return StaffOptions::permissionKeys();
        }

        return $this->control()?->permissions[$employeeType] ?? [];
    }

    public function has(string $permission): bool
    {
        return in_array($permission, $this->permissionsFor($this->request->user()?->staffProfile?->employee_type ?? ''), true);
    }

    /**
     * Whether the signed-in user may print or export an account register: the owner always, staff with its CSV permission.
     */
    public function canExportRegister(string $register): bool
    {
        return ! $this->isStaff() || $this->has('csv.'.str_replace('-', '_', $register));
    }

    /** @param array<string, mixed> $parameters */
    public function allows(string $name, array $parameters = [], ?string $bulkAction = null): bool
    {
        if (! $this->isStaff()) {
            return $this->request->user()?->hasRole(UserRole::GymOwner) ?? false;
        }
        $profile = $this->request->user()->staffProfile;
        if (! $profile?->isActive() || ! $this->request->user()->gym_id) {
            return false;
        }
        if (in_array($name, ['gym.dashboard', 'gym.current-branch.update'], true)) {
            return true;
        }
        if (str_starts_with($name, 'gym.staff.access.')) {
            return false;
        }
        if (app(BranchContext::class)->loginBranch() !== null && self::isOwnerOnlyForBranchLogins($name)) {
            return false;
        }

        $parts = explode('.', $name);
        $module = $parts[1] ?? '';
        $action = end($parts);
        if ($module === 'accounts') {
            $area = $parts[2] ?? '';
            if ($area === 'registers') {
                $register = $parameters['register'] ?? '';
                $title = AccountOptions::REGISTERS[$register]['title'] ?? '';
                $export = $this->request->query('export');

                return $this->menuAllowed($title) && (! $export || $this->canExportRegister($register));
            }
            if ($area === 'payroll') {
                return $this->has('payroll.'.match ($action) {
                    'index' => 'register', 'calculate' => 'recalculate', 'paid' => 'add',
                    'settings' => 'edit_settings', 'destroy' => 'delete', default => 'calculator',
                });
            }
            if (in_array($area, ['vendors', 'expenses'], true)) {
                return $this->has('accounts_'.$area.'.'.match ($action) {
                    'store' => 'add', 'update' => 'edit', 'bulk' => $bulkAction && $bulkAction !== 'delete' ? 'edit' : 'delete', default => 'view',
                });
            }
            if ($area === 'receipts') {
                return $this->has($action === 'print' ? 'subscriptions.billing' : 'subscriptions.payments');
            }
            if ($area === 'sessions') {
                return $this->has('edit_session.enabled');
            }
            if ($action === 'details') {
                return $this->has('subscriptions.edit_amount');
            }

            return $action === 'transaction' ? $this->has(AccountOptions::operationPermission((string) $this->request->input('operation'))) : $this->has('subscriptions.billing');
        }
        if ($module === 'analysis') {
            $page = $parts[2] ?? '';
            $allowed = $this->menuAllowed(AnalysisOptions::PAGES[$page] ?? '');
            if ($action === 'store') {
                return $allowed && $this->has('members.edit');
            }
            $csv = AnalysisOptions::CSV[$page] ?? null;

            return $allowed && (! $this->request->boolean('export') || ($csv !== null && $this->has('csv.'.$csv)));
        }
        if ($module === 'catalog') {
            return $this->menuAllowed(CatalogOptions::KINDS[$parameters['kind'] ?? '']['title'] ?? '');
        }
        if ($module === 'app-settings') {
            return $this->has('app_settings.enabled');
        }
        // Changing a member's workout routine is editing the member.
        if (str_starts_with($name, 'gym.members.workout.')) {
            return $this->has('members.edit');
        }
        $verb = match ($action) {
            'create', 'store', 'quick-create', 'quick-store' => 'add',
            'edit', 'update', 'stage', 'transfer' => 'edit',
            'destroy' => 'delete',
            'bulk' => $bulkAction === 'delete' ? 'delete' : 'edit',
            default => 'view',
        };
        if ($module === 'staff') {
            if (str_contains($name, '.targets.')) {
                return $this->has('targets.'.($action === 'bulk' ? 'delete' : $verb));
            }
            if ($action === 'bulk') {
                return $this->has('staff.'.(in_array($bulkAction, ['activate', 'deactivate'], true) ? 'edit' : 'view'));
            }

            return $this->has('staff.'.(str_contains($name, '.attendance.') ? 'view' : $verb));
        }
        if ($module === 'attendance-reports') {
            return match ($action) {
                'team', 'team-export' => $this->has('staff.view') || $this->has('trainers.view') || $this->has('members.view'),
                'clients-export' => $this->has('members.view') && $this->has('csv.customer_attendance_listing_page'),
                'destroy' => $this->has('members.view') && $this->has('customer_attendance.delete'),
                default => $this->has('members.view'),
            };
        }
        if ($module === 'fitness-center') {
            if (str_contains($name, '.announcements.')) {
                return $this->has(($parameters['kind'] ?? '') === 'rules' ? 'rules.enabled' : 'notices.enabled');
            }
            if (str_contains($name, '.feedback.')) {
                return $this->has('feedback.enabled');
            }
            if (str_contains($name, '.devices.')) {
                return $this->has('biometric.enabled');
            }

            return $this->has('fitness_center.'.$verb);
        }
        if (in_array($module, ['enquiries', 'follow-ups', 'members', 'lookups'], true)) {
            $group = $module === 'members' || ($module === 'lookups' && $action === 'members') ? 'members' : 'enquiries';
            if ($action === 'analysis') {
                return $this->menuAllowed('Enquiry Analysis');
            }
            if ($action === 'export') {
                $csv = match (true) {
                    $module === 'follow-ups' => 'follow_up_page',
                    $module !== 'members' => 'enquiry_list_page',
                    str_contains($name, '.birthdays.') => 'members_birthday_page',
                    str_contains($name, '.clients.') => 'client_database_page',
                    default => 'my_members_page',
                };

                return $this->has($group.'.view') && $this->has('csv.'.$csv);
            }

            return $this->has($group.'.'.$verb);
        }

        if ($module === 'classes') {
            $area = $parts[2] ?? '';

            return match (true) {
                $area === 'batches' => $this->has('classes.'.match ($action) {
                    'bulk' => $bulkAction === 'delete' ? 'delete' : 'activate',
                    default => $verb,
                }),
                $area === 'programs' && str_contains($name, '.attendance.') => $this->has('program_attendance.view'),
                $area === 'programs' => $this->has('programs.'.($action === 'bulk' ? 'edit' : $verb)),
                $area === 'batch-attendance' => $this->has('batch_attendance.view')
                    && (! $this->request->boolean('export') || $this->has('csv.batch_wise_attendance_listing_page')),
                $area === 'capacity' => $this->has('class_capacity.view'),
                $area === 'calendar' => $this->has('class_calendar.view'),
                default => $this->has('class_attendance.view'),
            };
        }

        return match ($module) {
            'trainers' => $this->has('trainers.'.($action === 'bulk' || str_contains($name, '.attendances.') ? 'view' : $verb)),
            'leave-requests' => $this->has('trainers.leave'),
            'transformations' => $this->has('transformations.enabled'),
            'membership-plans' => $action === 'export' ? $this->has('csv.membership_list_page') : ($verb === 'view' ? $this->has('membership_plans.add') || $this->has('membership_plans.edit') : $this->has('membership_plans.'.$verb)),
            'combo-offers' => $verb === 'view' ? $this->has('membership_plans.add') || $this->has('membership_plans.edit') : $this->has('membership_plans.'.$verb),
            'subscriptions', 'billing' => $this->has('subscriptions.billing'),
            'coupons' => $this->has('coupons.enabled'),
            'notifications', 'sms', 'whatsapp-gateway', 'ads-connect' => $this->has('broadcast.enabled'),
            'appointments' => $this->has('enquiries.'.$verb),
            'branches' => $this->has('fitness_center.view'),
            'qr-codes' => $this->has('fitness_center.'.($action === 'update' ? 'edit' : 'view')),
            'check-ins' => $this->has('members.view'),
            'client-messages' => $this->has('members.view') || $this->has('enquiries.view'),
            'help', 'alerts', 'profile' => true,
            default => false,
        };
    }

    public function menuAllowed(string $menu): bool
    {
        $role = $this->request->user()?->staffProfile?->employee_type;

        return $role === 'gym_owner' || in_array($menu, $this->control()?->menu_access[$role] ?? [], true);
    }

    /** @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    public function navigation(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            if (isset($item['children'])) {
                $item['children'] = $this->navigation($item['children']);
                if ($item['children'] !== []) {
                    $result[] = $item;
                }

                continue;
            }
            if (($item['url'] ?? '#') === '#') {
                continue;
            }
            try {
                $route = Route::getRoutes()->match(Request::create($item['url']));
                if ($this->allows($route->getName(), $route->parameters())) {
                    $result[] = $item;
                }
            } catch (NotFoundHttpException) {
                continue;
            }
        }

        return $result;
    }
}
