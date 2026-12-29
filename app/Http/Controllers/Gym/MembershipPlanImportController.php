<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Support\BranchContext;
use App\Support\MembershipPlanOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Membership IMPORT: add many membership plans at once from a CSV sheet.
 */
class MembershipPlanImportController extends Controller
{
    /** @var array<string, string> CSV column => what it holds */
    public const array COLUMNS = [
        'plan_name' => 'Membership Plan Name (mandatory)',
        'plan_price' => 'Membership Plan Price (mandatory)',
        'tenure' => 'Tenure, a number (mandatory)',
        'tenure_unit' => 'Months, Days or Years (mandatory)',
        'discounted_price' => 'Discounted price (optional)',
        'services' => 'Services, separated by | (mandatory), e.g. Weight Training|Cardio',
        'total_pt_sessions' => 'Total PT sessions, for personal training plans (optional)',
        'description' => 'Description (optional)',
    ];

    public const int MAX_ROWS = 500;

    public function create(BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        return view('gym.membership-plans.import', ['columns' => self::COLUMNS, 'rejected' => session('plan_import_rejected', [])]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, array_keys(self::COLUMNS));
            fputcsv($output, ['3 MONTH', '5000', '3', 'Months', '4500', 'Weight Training|Cardio', '', 'Gym floor access for three months']);
            fclose($output);
        }, 'membership-plans-import-format.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $request->validate(['upload_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $gym = $branchContext->gymOrFail();
        $handle = fopen($request->file('upload_csv')->getRealPath(), 'r');
        $header = array_map(fn (?string $cell): string => Str::snake(strtolower(trim((string) $cell, " \u{FEFF}"))), fgetcsv($handle, escape: '') ?: []);
        if (array_diff(['plan_name', 'plan_price', 'tenure', 'tenure_unit', 'services'], $header) !== []) {
            fclose($handle);

            return back()->withErrors(['upload_csv' => 'The sheet does not match the import format. Download the CSV format and fill it in.']);
        }

        $services = [];
        foreach (MembershipPlanOptions::categories() as $key => $label) {
            foreach ([$key, $label, trim(Str::before($label, '/'))] as $name) {
                $services[strtolower($name)] ??= $key;
            }
        }
        $units = ['month' => 'month', 'months' => 'month', 'day' => 'day', 'days' => 'day', 'year' => 'year', 'years' => 'year'];
        $plans = [];
        $rejected = [];
        $line = 1;
        while (($cells = fgetcsv($handle, escape: '')) !== false && $line <= self::MAX_ROWS) {
            $line++;
            if (array_filter($cells, fn (?string $cell): bool => trim((string) $cell) !== '') === []) {
                continue;
            }
            $row = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), null));
            $categories = collect(explode('|', (string) ($row['services'] ?? '')))->map(fn (string $name): ?string => $services[strtolower(trim($name))] ?? null);
            $data = [
                'name' => trim((string) $row['plan_name']),
                'price' => trim((string) $row['plan_price']),
                'tenure' => trim((string) $row['tenure']),
                'tenure_unit' => $units[strtolower(trim((string) $row['tenure_unit']))] ?? null,
                'discounted_price' => trim((string) ($row['discounted_price'] ?? '')) ?: null,
                'categories' => $categories->contains(null) ? null : $categories->unique()->values()->all(),
                'session_count' => trim((string) ($row['total_pt_sessions'] ?? '')) ?: 0,
                'description' => trim((string) ($row['description'] ?? '')) ?: null,
            ];
            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
                'tenure' => ['required', 'integer', 'min:1', 'max:3650'],
                'tenure_unit' => ['required', Rule::in(MembershipPlanOptions::keys('tenure_unit'))],
                'discounted_price' => ['nullable', 'numeric', 'min:0', 'lte:price'],
                'categories' => ['required', 'array', 'min:1'],
                'session_count' => ['integer', 'min:0', 'max:9999'],
                'description' => ['nullable', 'string', 'max:5000'],
            ], ['categories.required' => 'Use the service names of your fitness center, separated by |.']);
            if ($validator->fails()) {
                $rejected[] = ['line' => $line, 'name' => $data['name'], 'errors' => $validator->errors()->all()];

                continue;
            }
            $plans[] = $validator->validated();
        }
        fclose($handle);

        $branchId = $branchContext->loginBranch()?->id;
        DB::transaction(function () use ($plans, $gym, $request, $branchId): void {
            foreach ($plans as $attributes) {
                $plan = $gym->membershipPlans()->make([...$attributes, 'show_in_app' => true, 'is_free_trial' => false, 'is_one_time' => false]);
                $plan->branch_id = $branchId;
                $plan->created_by = $request->user()->id;
                $plan->save();
            }
        });

        return redirect()->route('gym.membership-plans.import.create')
            ->with('status', count($plans).' '.Str::plural('plan', count($plans)).' imported'.($rejected === [] ? '.' : ', '.count($rejected).' rejected.'))
            ->with('plan_import_rejected', $rejected);
    }
}
