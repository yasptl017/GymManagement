<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Placeholder gym records for the admin panel until a Gym model exists.
 */
class DemoGyms
{
    /**
     * @return Collection<int, array{id: int, name: string, type: string, owner: string, city: string, members: int, plan: string, status: string, registered_at: string}>
     */
    public static function all(): Collection
    {
        return collect([
            ['id' => 1, 'name' => 'Iron Pulse Fitness', 'type' => 'Gym', 'owner' => 'Rahul Mehta', 'city' => 'Ahmedabad', 'members' => 482, 'plan' => 'Pro', 'status' => 'active', 'registered_at' => '2026-12-12'],
            ['id' => 2, 'name' => 'FlexZone Studio', 'type' => 'Fitness Center', 'owner' => 'Neha Shah', 'city' => 'Surat', 'members' => 215, 'plan' => 'Basic', 'status' => 'pending', 'registered_at' => '2026-12-10'],
            ['id' => 3, 'name' => 'Peak Performance Club', 'type' => 'Gym', 'owner' => 'Arjun Rao', 'city' => 'Mumbai', 'members' => 1204, 'plan' => 'Enterprise', 'status' => 'active', 'registered_at' => '2026-12-07'],
            ['id' => 4, 'name' => 'Zen Yoga & Wellness', 'type' => 'Fitness Center', 'owner' => 'Priya Nair', 'city' => 'Pune', 'members' => 168, 'plan' => 'Basic', 'status' => 'active', 'registered_at' => '2026-12-03'],
            ['id' => 5, 'name' => 'Muscle Factory', 'type' => 'Gym', 'owner' => 'Vikram Singh', 'city' => 'Delhi', 'members' => 734, 'plan' => 'Pro', 'status' => 'suspended', 'registered_at' => '2026-11-28'],
            ['id' => 6, 'name' => 'CrossFit Vadodara', 'type' => 'Gym', 'owner' => 'Kiran Desai', 'city' => 'Vadodara', 'members' => 320, 'plan' => 'Pro', 'status' => 'active', 'registered_at' => '2026-11-21'],
            ['id' => 7, 'name' => 'BodyCraft Fitness Hub', 'type' => 'Fitness Center', 'owner' => 'Sana Khan', 'city' => 'Bengaluru', 'members' => 956, 'plan' => 'Enterprise', 'status' => 'active', 'registered_at' => '2026-11-15'],
            ['id' => 8, 'name' => 'Core Strength Gym', 'type' => 'Gym', 'owner' => 'Amit Patel', 'city' => 'Rajkot', 'members' => 98, 'plan' => 'Basic', 'status' => 'pending', 'registered_at' => '2026-11-09'],
        ]);
    }
}
