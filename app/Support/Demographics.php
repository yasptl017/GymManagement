<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Gender, age group and workout level counts for the analysis pages.
 *
 * Works on light rows with gender, date_of_birth and fitness_level, one row per client or per visit.
 */
class Demographics
{
    /** @var array<int, string> */
    public const array LEVELS = [1 => 'Beginner', 2 => 'Intermediate', 3 => 'Advanced'];

    /** @var list<string> */
    public const array GENDERS = ['male', 'female', 'other'];

    /**
     * @param  Collection<int, object|array<string, mixed>>  $rows
     */
    public function __construct(private readonly Collection $rows) {}

    /**
     * Rows per gender.
     *
     * @return array{male: int, female: int, other: int}
     */
    public function genders(): array
    {
        return $this->countGenders($this->rows);
    }

    /**
     * Rows per age group, split by gender.
     *
     * @return array<string, array{total: int, male: int, female: int, other: int}>
     */
    public function ageGroups(): array
    {
        return collect(EnquiryOptions::for('age_band'))->mapWithKeys(function (string $label, string $band): array {
            [$lower, $upper] = array_map('intval', explode('-', $band));
            $rows = $this->rows->filter(function (mixed $row) use ($lower, $upper): bool {
                $birth = data_get($row, 'date_of_birth');

                if ($birth === null) {
                    return false;
                }

                $age = Carbon::parse($birth)->age;

                return $age >= $lower && $age <= $upper;
            });

            return [$label => ['total' => $rows->count(), ...$this->countGenders($rows)]];
        })->all();
    }

    /**
     * Rows per workout level, split by gender.
     *
     * @return array<string, array{total: int, male: int, female: int, other: int}>
     */
    public function levels(): array
    {
        return collect(self::LEVELS)->mapWithKeys(function (string $label, int $level): array {
            $rows = $this->rows->filter(fn (mixed $row): bool => (int) data_get($row, 'fitness_level') === $level);

            return [$label => ['total' => $rows->count(), ...$this->countGenders($rows)]];
        })->all();
    }

    /**
     * @param  Collection<int, object|array<string, mixed>>  $rows
     * @return array{male: int, female: int, other: int}
     */
    private function countGenders(Collection $rows): array
    {
        $counts = $rows->countBy(fn (mixed $row): string => (string) data_get($row, 'gender'));

        return ['male' => (int) $counts->get('male', 0), 'female' => (int) $counts->get('female', 0), 'other' => (int) $counts->get('other', 0)];
    }
}
