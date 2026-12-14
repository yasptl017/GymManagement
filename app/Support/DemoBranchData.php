<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Placeholder member, revenue and class figures for the gym admin panel,
 * generated deterministically per branch until real member models exist.
 */
class DemoBranchData
{
    /**
     * @var list<string>
     */
    private const array NAMES = [
        'Aarav Sharma', 'Diya Patel', 'Kabir Mehta', 'Ananya Iyer', 'Rohan Gupta', 'Isha Reddy',
        'Vivaan Joshi', 'Meera Nair', 'Arjun Desai', 'Saanvi Rao', 'Reyansh Shah', 'Kiara Kapoor',
        'Aditya Verma', 'Myra Singh', 'Krish Malhotra', 'Tara Bhatt', 'Dev Chauhan', 'Nisha Pillai',
    ];

    /**
     * @var list<string>
     */
    private const array PLANS = ['Monthly', 'Quarterly', 'Half-Yearly', 'Annual'];

    /**
     * Headline numbers for a single branch.
     *
     * @return array{members: int, active: int, check_ins: int, revenue: int, expiring: int, trainers: int}
     */
    public static function statsFor(Branch $branch): array
    {
        $members = 140 + ($branch->id * 137) % 360;

        return [
            'members' => $members,
            'active' => (int) round($members * 0.86),
            'check_ins' => (int) round($members / 5),
            'revenue' => $members * 1450,
            'expiring' => 4 + ($branch->id * 7) % 18,
            'trainers' => 4 + $branch->id % 6,
        ];
    }

    /**
     * Combined headline numbers for several branches.
     *
     * @param  Collection<int, Branch>  $branches
     * @return array{members: int, active: int, check_ins: int, revenue: int, expiring: int, trainers: int}
     */
    public static function totalsFor(Collection $branches): array
    {
        $stats = $branches->map(fn (Branch $branch): array => self::statsFor($branch));

        return [
            'members' => $stats->sum('members'),
            'active' => $stats->sum('active'),
            'check_ins' => $stats->sum('check_ins'),
            'revenue' => $stats->sum('revenue'),
            'expiring' => $stats->sum('expiring'),
            'trainers' => $stats->sum('trainers'),
        ];
    }

    /**
     * Sample members across the given branches, newest first.
     *
     * @param  Collection<int, Branch>  $branches
     * @return Collection<int, array{code: string, name: string, branch: string, plan: string, status: string, joined_at: Carbon, expires_at: Carbon}>
     */
    public static function membersFor(Collection $branches): Collection
    {
        return $branches->flatMap(function (Branch $branch): array {
            return collect(range(0, 7))->map(function (int $index) use ($branch): array {
                $joinedAt = Carbon::today()->subDays(($index * 11 + $branch->id * 5) % 120);
                $expiresAt = $joinedAt->copy()->addDays(30 * (1 + ($index + $branch->id) % 4));

                return [
                    'code' => sprintf('M-%02d%03d', $branch->id, 101 + $index),
                    'name' => self::NAMES[($index + $branch->id * 5) % count(self::NAMES)],
                    'branch' => $branch->name,
                    'plan' => self::PLANS[($index + $branch->id) % count(self::PLANS)],
                    'status' => match (true) {
                        $expiresAt->isPast() => 'expired',
                        $expiresAt->lte(Carbon::today()->addDays(7)) => 'expiring',
                        default => 'active',
                    },
                    'joined_at' => $joinedAt,
                    'expires_at' => $expiresAt,
                ];
            })->all();
        })->sortByDesc('joined_at')->values();
    }

    /**
     * Today's class schedule for the given branches.
     *
     * @param  Collection<int, Branch>  $branches
     * @return Collection<int, array{time: string, name: string, trainer: string, branch: string, booked: int, capacity: int}>
     */
    public static function classesFor(Collection $branches): Collection
    {
        $classes = [
            ['time' => '06:30', 'name' => 'Morning HIIT', 'trainer' => 'Rahul K.'],
            ['time' => '08:00', 'name' => 'Power Yoga', 'trainer' => 'Sneha M.'],
            ['time' => '17:30', 'name' => 'Strength Training', 'trainer' => 'Vikram S.'],
            ['time' => '19:00', 'name' => 'Zumba', 'trainer' => 'Pooja D.'],
        ];

        return $branches->flatMap(fn (Branch $branch): array => collect($classes)->map(fn (array $class, int $index): array => [
            ...$class,
            'branch' => $branch->name,
            'booked' => 8 + ($branch->id * 3 + $index * 5) % 13,
            'capacity' => 20,
        ])->all())->sortBy('time')->take(6)->values();
    }
}
