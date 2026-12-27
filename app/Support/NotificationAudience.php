<?php

namespace App\Support;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The groups of customers a notification can be sent to. A member is anyone with a
 * subscription; an enquiry is an active enquiry that has not subscribed yet.
 */
class NotificationAudience
{
    /**
     * Audiences of notifications sent to chosen clients: one member from their profile, or the rows picked on a listing.
     *
     * @var array<string, string>
     */
    public const array SINGLE_MEMBER_LABELS = ['single_member' => 'Single Member', 'selected_clients' => 'Selected Clients'];

    /**
     * @var array<string, string>
     */
    public const array GROUPS = [
        'enquiries' => 'All Enquiries',
        'male_enquiries' => 'All Male Enquiries',
        'female_enquiries' => 'All Female Enquiries',
        'members' => 'All Members',
        'active_members' => 'All Active Members',
        'male_members' => 'All Male Members',
        'female_members' => 'All Female Members',
        'expired_members' => 'Expired Membership',
    ];

    /**
     * The customers in a group at the given branches, optionally only those interested in a fitness category.
     *
     * @param  Collection<int, int>  $branchIds
     * @return Builder<Enquiry>
     */
    public static function query(string $group, ?string $fitnessCategory, Collection $branchIds): Builder
    {
        $query = Enquiry::query()->whereIn('branch_id', $branchIds)->active();

        match ($group) {
            'enquiries', 'male_enquiries', 'female_enquiries' => $query->whereDoesntHave('subscriptions'),
            'members', 'male_members', 'female_members' => $query->whereHas('subscriptions'),
            'active_members' => $query->whereHas('subscriptions', fn (Builder $subscriptions) => $subscriptions->active()),
            'expired_members' => $query->whereHas('subscriptions')
                ->whereDoesntHave('subscriptions', fn (Builder $subscriptions) => $subscriptions->where('end_date', '>=', today())),
        };

        if (str_starts_with($group, 'male_') || str_starts_with($group, 'female_')) {
            $query->where('gender', strstr($group, '_', true));
        }

        if ($fitnessCategory !== null) {
            $query->whereJsonContains('interested_in', $fitnessCategory);
        }

        return $query;
    }

    /**
     * The fitness categories a notification can be limited to.
     *
     * @return array<string, string>
     */
    public static function fitnessCategories(): array
    {
        return MembershipPlanOptions::categories();
    }
}
