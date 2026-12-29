<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Enquiry;
use App\Models\User;
use App\Support\BranchContext;

class EnquiryPolicy
{
    /**
     * Gym owners and their staff may manage enquiries of the branches they can reach; what each staff
     * role may do with them is checked by the gym access middleware.
     */
    public function manage(User $user, Enquiry $enquiry): bool
    {
        if (! $user->hasRole(UserRole::GymOwner) && ! $user->hasRole(UserRole::Staff)) {
            return false;
        }

        return app(BranchContext::class)->branches()->contains('id', $enquiry->branch_id);
    }
}
