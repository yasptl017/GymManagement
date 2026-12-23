<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveCenterFeedbackRequest;
use App\Models\CenterFeedback;
use App\Support\BranchContext;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CenterFeedbackController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        return view('gym.fitness-center.feedback', [
            'items' => $this->query($request, $context)->paginate(20)->withQueryString(),
            'branches' => $context->branches(), 'selectedBranch' => $context->selected(),
        ]);
    }

    public function store(SaveCenterFeedbackRequest $request, BranchContext $context): RedirectResponse
    {
        $feedback = new CenterFeedback($request->safe()->except('branch_id'));
        $feedback->branch()->associate($context->gymOrFail()->branches()->findOrFail($request->integer('branch_id')));
        $feedback->save();

        return redirect()->route('gym.fitness-center.feedback.index')->with('status', 'Feedback recorded.');
    }

    public function export(Request $request, BranchContext $context): StreamedResponse
    {
        $query = $this->query($request, $context);

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Feedback No.', 'Fitness Center', 'Customer Name', 'Date & Time', 'Customer Email', 'Feedback'], escape: '');
            foreach ($query->lazy(200) as $item) {
                fputcsv($stream, array_map(Csv::safeCell(...), [$item->id, $item->branch->name, $item->customer_name, $item->submitted_at->format('Y-m-d H:i'), $item->customer_email, $item->feedback]), escape: '');
            }
            fclose($stream);
        }, 'fitness-center-feedback.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return Builder<CenterFeedback> */
    private function query(Request $request, BranchContext $context): Builder
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);

        return CenterFeedback::query()->with('branch')->whereIn('branch_id', $context->inScope()->pluck('id'))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('customer_name', 'like', '%'.$search.'%')->orWhere('feedback', 'like', '%'.$search.'%')))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('submitted_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('submitted_at', '<=', $to))
            ->orderByDesc('submitted_at')->orderByDesc('id');
    }
}
