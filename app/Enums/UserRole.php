<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case GymOwner = 'gym_owner';
    case Trainer = 'trainer';
    case Member = 'member';

    /**
     * Human-readable name for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::GymOwner => 'Gym Owner',
            self::Trainer => 'Trainer',
            self::Member => 'Member',
        };
    }
}
