<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\TrainerLeaveRequest;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TrainerLeaveRequestController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'trainer' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(TrainerLeaveRequest::STATUSES))],
            'type' => ['nullable', Rule::in(array_keys(TrainerLeaveRequest::TYPES))],
            'mode' => ['nullable', Rule::in(array_keys(TrainerLeaveRequest::MODES))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
        $filters = array_replace(array_fill_keys(['search', 'trainer', 'status', 'type', 'mode', 'from', 'to'], ''), $filters);
        $search = trim($filters['search'] ?? '');
        $filters['search'] = $search;

        $leaves = $this->scoped($context)->with(['trainer.trainerProfile', 'branch'])
            ->when($search !== '', fn (Builder $query) => $query->whereHas('trainer', fn (Builder $trainer) => $trainer
                ->where(function (Builder $person) use ($search): void {
                    $person->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhereHas('trainerProfile', fn (Builder $profile) => $profile->where('mobile', 'like', '%'.$search.'%'));
                })))
            ->when($filters['trainer'], fn (Builder $query, $trainer) => $query->where('trainer_id', $trainer))
            ->when($filters['status'], fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['type'], fn (Builder $query, $type) => $query->where('leave_type', $type))
            ->when($filters['mode'], fn (Builder $query, $mode) => $query->where('mode', $mode))
            ->when($filters['from'], fn (Builder $query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'], fn (Builder $query, $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('gym.leave-requests.index', [
            'leaves' => $leaves,
            'filters' => $filters,
            'selectedBranch' => $context->selected(),
            'trainers' => User::query()->where('gym_id', $context->gymOrFail()->id)->where('role', UserRole::Trainer)
                ->whereHas('trainerProfile', fn (Builder $query) => $query->whereIn('branch_id', $context->inScope()->pluck('id')))
                ->with('trainerProfile')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve_paid', 'approve_unpaid', 'reject'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', Rule::exists('trainer_leave_requests', 'id')
                ->where('gym_id', $context->gymOrFail()->id)->whereIn('branch_id', $context->inScope()->pluck('id')->all())],
        ], [
            'ids.required' => 'Select at least one leave request first.',
            'ids.*.exists' => 'Select leave requests from the current gym and branch.',
        ]);

        $count = DB::transaction(function () use ($data, $context, $request): int {
            $leaves = $this->scoped($context)->whereKey($data['ids'])->lockForUpdate()->get();

            if ($leaves->count() !== count($data['ids']) || $leaves->contains(fn (TrainerLeaveRequest $leave): bool => ! $leave->canReview())) {
                throw ValidationException::withMessages(['ids' => 'Only pending requests that have not been cancelled can be reviewed. Refresh the list and select them again.']);
            }

            $type = match ($data['action']) {
                'approve_paid' => 'paid',
                'approve_unpaid' => 'unpaid',
                default => null,
            };

            $this->scoped($context)->whereKey($leaves->modelKeys())->update([
                'status' => $data['action'] === 'reject' ? 'rejected' : 'approved',
                'leave_type' => $type,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return $leaves->count();
        });

        $verb = match ($data['action']) {
            'approve_paid' => 'approved as paid',
            'approve_unpaid' => 'approved as unpaid',
            'reject' => 'rejected',
        };

        return back()->with('status', $count.' leave '.Str::plural('request', $count).' '.$verb.'.');
    }

    /** @return Builder<TrainerLeaveRequest> */
    private function scoped(BranchContext $context): Builder
    {
        return TrainerLeaveRequest::query()->where('gym_id', $context->gymOrFail()->id)
            ->whereIn('branch_id', $context->inScope()->pluck('id'));
    }
}
