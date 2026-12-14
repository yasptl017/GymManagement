<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Enquiry;
use App\Models\User;

class EnquiryPolicy
{
    /**
     * Gym owners may manage enquiries that belong to one of their gym's branches.
     */
    public function manage(User $user, Enquiry $enquiry): bool
    {
        if (! $user->hasRole(UserRole::GymOwner)) {
            return false;
        }

        $gymId = $user->gym?->id;

        return $gymId !== null && $enquiry->branch()->where('gym_id', $gymId)->exists();
    }
}
