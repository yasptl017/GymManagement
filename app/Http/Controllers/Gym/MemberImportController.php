<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\MemberImportError;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\MemberImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import Members from a CSV file, and the Incorrect Entries left over from imports.
 */
class MemberImportController extends Controller
{
    public function create(BranchContext $context): View
    {
        $gym = $context->gymOrFail();

        return view('gym.members.import', [
            'branches' => $context->branches(),
            'plans' => $context->availableIn($gym->membershipPlans())->active()->orderBy('name')->get(),
            'selectedBranch' => $context->selected(),
            'errorCount' => $this->entries($context)->count(),
        ]);
    }

    /**
     * Download Customer Import CSV Format: the header and one example row.
     */
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, MemberImporter::COLUMNS);
            fputcsv($output, MemberImporter::EXAMPLE);
            fclose($output);
        }, 'customer-import-format.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request, BranchContext $context): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
            'branch_id' => ['required', 'integer', Rule::in($context->branches()->pluck('id')->all())],
        ]);
        $branch = $context->branches()->firstWhere('id', $request->integer('branch_id'));

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        ['header' => $header, 'missing' => $missing] = MemberImporter::header($handle);
        if ($missing !== []) {
            fclose($handle);

            return back()->withErrors(['file' => 'The CSV header must include: '.implode(', ', $missing).'. Download the CSV format to see every column.']);
        }

        $result = MemberImporter::import($handle, $header, $branch, $request->user());
        fclose($handle);

        $message = "{$result['imported']} ".str('member')->plural($result['imported'])." imported with {$result['subscriptions']} ".str('subscription')->plural($result['subscriptions']).'.';
        if ($result['rejected'] > 0) {
            return redirect()->route('gym.members.import.errors')->with('status', $message." {$result['rejected']} ".str('row')->plural($result['rejected']).' could not be imported and are listed below.');
        }

        return redirect()->route('gym.members.index')->with('status', $message);
    }

    /**
     * Incorrect Entries: rows that could not be imported, with the reasons.
     */
    public function errors(BranchContext $context): View
    {
        return view('gym.members.import-errors', [
            'entries' => $this->entries($context)->with(['branch:id,name', 'uploader:id,name'])->latest()->orderBy('line')->paginate(25),
            'columns' => MemberImporter::COLUMNS,
            'selectedBranch' => $context->selected(),
        ]);
    }

    /**
     * Download the incorrect entries as a CSV to fix and upload again.
     */
    public function exportErrors(BranchContext $context): StreamedResponse
    {
        $entries = $this->entries($context)->orderBy('id');

        return response()->streamDownload(function () use ($entries): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, [...MemberImporter::COLUMNS, 'errors']);
            foreach ($entries->lazy(200) as $entry) {
                fputcsv($output, array_map(Csv::safeCell(...), [...array_map(fn (string $column): ?string => $entry->row[$column] ?? null, MemberImporter::COLUMNS), implode(' ', $entry->errors)]));
            }
            fclose($output);
        }, 'incorrect-entries.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroyErrors(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['ids' => ['nullable', 'array', 'max:500'], 'ids.*' => ['integer']]);
        $deleted = $this->entries($context)->when(! empty($data['ids']), fn (Builder $query) => $query->whereKey($data['ids']))->delete();

        return redirect()->route('gym.members.import.errors')->with('status', "{$deleted} incorrect ".str('entry')->plural($deleted).' removed.');
    }

    /**
     * Incorrect entries of the branches in scope.
     *
     * @return Builder<MemberImportError>
     */
    private function entries(BranchContext $context): Builder
    {
        return MemberImportError::query()->whereIn('branch_id', $context->inScope()->pluck('id'));
    }
}
