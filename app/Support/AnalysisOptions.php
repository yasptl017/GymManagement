<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The Analysis menu's pages, the staff menu each one is granted by, and their shared date choices.
 */
class AnalysisOptions
{
    /**
     * Route slug (gym.analysis.{slug}) => page title, which is also its staff menu name.
     *
     * @var array<string, string>
     */
    public const array PAGES = [
        'traffic' => 'Traffic Analysis',
        'members' => 'Members Analysis',
        'stages' => 'Enquiry FollowUp Stage Analysis',
        'collection' => 'Collection Analysis',
        'subscriptions' => 'Subscriptions Analysis',
        'follow-ups' => 'Follow up Analysis',
        'conversion' => 'Conversion Analysis',
        'staff-conversion' => 'Enquiry Conversion Report',
        'expenses' => 'Expense Analysis',
        'profit-loss' => 'Profit & Loss Analysis',
        'billing' => 'Billing Analysis',
        'sales-leaderboard' => 'Sales Leaderboard',
        'daily-collection' => 'Daily Collection Analysis',
        'pt' => 'PT Analysis',
        'leaderboard' => 'Leaderboard',
        'revenue-forecast' => 'Revenue Forecast',
        'weight-loss' => 'Weight Loss Analysis',
        'lead-sources' => 'Lead Source Analysis',
        'collection-report' => 'Collection Report',
    ];

    /**
     * Pages with a CSV download => the staff CSV permission it needs.
     *
     * @var array<string, string>
     */
    public const array CSV = [
        'weight-loss' => 'weight_loss_analysis',
        'lead-sources' => 'lead_source_analysis',
        'daily-collection' => 'collection_register',
        'collection-report' => 'collection_register',
    ];

    /**
     * The Collection Report's downloads.
     *
     * @var array<string, string>
     */
    public const array COLLECTION_REPORTS = [
        'collection' => 'Excel Collection report',
        'sales' => 'Excel Sales report',
        'receipts' => 'Updated receipts data',
    ];

    /** The Collection Report's longest date range, in months. */
    public const int REPORT_MONTHS = 3;

    /**
     * The years offered by the year pickers, newest first.
     *
     * @return list<int>
     */
    public static function years(): array
    {
        return range(now()->year, now()->year - 5);
    }

    /**
     * A chosen year, or this year.
     */
    public static function year(Request $request): int
    {
        $year = $request->integer('year', now()->year);

        return in_array($year, self::years(), true) ? $year : now()->year;
    }

    /**
     * Validation rules of a "This v/s That" comparison, with or without a client rep per side.
     *
     * @return array<string, list<string>>
     */
    public static function sideRules(bool $withRep = false): array
    {
        return collect(['this', 'that'])->flatMap(fn (string $side): array => [
            "{$side}_from" => ['nullable', 'date_format:Y-m-d'],
            "{$side}_to" => ['nullable', 'date_format:Y-m-d', "after_or_equal:{$side}_from"],
            ...($withRep ? ["{$side}_rep" => ['nullable', 'string', 'max:20']] : []),
        ])->all();
    }

    /**
     * Both sides of a "This v/s That" comparison: by default this one covers the last $months months and that one the months before.
     *
     * @param  array<string, mixed>  $input
     * @return array{this: array{from: Carbon, to: Carbon, rep: ?string}, that: array{from: Carbon, to: Carbon, rep: ?string}}
     */
    public static function sides(array $input, int $months): array
    {
        $defaults = [
            'this' => [today()->subMonthsNoOverflow($months)->addDay(), today()],
            'that' => [today()->subMonthsNoOverflow($months * 2)->addDay(), today()->subMonthsNoOverflow($months)],
        ];

        return collect($defaults)->map(fn (array $range, string $side): array => [
            'from' => isset($input["{$side}_from"]) ? Carbon::parse($input["{$side}_from"]) : $range[0],
            'to' => isset($input["{$side}_to"]) ? Carbon::parse($input["{$side}_to"]) : $range[1],
            'rep' => $input["{$side}_rep"] ?? null,
        ])->all();
    }
}
