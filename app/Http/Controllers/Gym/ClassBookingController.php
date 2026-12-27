<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\ClassBookings;
use App\Support\ClassOptions;
use App\Support\MembershipPlanOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassBookingController extends Controller
{
    /**
     * Class Bookings: the day's bookings, with a form to book a member and buttons to check in or cancel.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'batch' => ['nullable', 'integer'],
            'trainer' => ['nullable', 'integer'],
            'category' => ['nullable', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $date = Carbon::parse($filters['date'] ?? today());
        $search = trim($filters['search'] ?? '');

        $bookings = $this->bookingsInScope($branchContext)
            ->kept()
            ->whereIn('status', ClassBooking::PLACE_STATUSES)
            ->whereDate('class_date', $date)
            ->when($filters['batch'] ?? null, fn (Builder $query, int $batch) => $query->where('batch_id', $batch))
            ->when($filters['trainer'] ?? null, fn (Builder $query, int $trainer) => $query->whereHas('batch.trainers', fn (Builder $query) => $query->whereKey($trainer)))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->whereHas('batch', fn (Builder $query) => $query->whereJsonContains('categories', $category)))
            ->when($search !== '', fn (Builder $query) => $query->whereHas('member', fn (Builder $query) => $this->searchMember($query, $search)))
            ->with(['batch', 'member', 'booker'])
            ->orderBy('batch_id')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('gym.classes.bookings', [
            'bookings' => $bookings,
            'filters' => $filters,
            'date' => $date,
            'search' => $search,
            'batches' => $this->batchesInScope($branchContext)->active()->orderBy('start_time')->get(),
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Book a member, found by their client code, into a batch's class.
     */
    public function store(Request $request, BranchContext $branchContext, ClassBookings $classBookings): RedirectResponse
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', Rule::in($this->batchesInScope($branchContext)->pluck('id')->all())],
            'class_date' => ['required', 'date'],
            'member_code' => ['required', 'string', 'max:32'],
        ], ['batch_id.in' => 'Choose one of your batches.']);

        $memberId = Enquiry::idFromCode($validated['member_code']);
        $member = $memberId === null ? null : Enquiry::query()
            ->whereIn('branch_id', $branchContext->branches()->pluck('id'))
            ->active()
            ->find($memberId);

        if ($member === null) {
            return back()->withInput()->withErrors(['member_code' => 'No active client has this code. Use "Lookup member code" to find it.']);
        }

        $booking = $classBookings->book(Batch::findOrFail($validated['batch_id']), $member, Carbon::parse($validated['class_date']), $request->user());

        $message = $booking->status === 'pending'
            ? "The class is full: {$member->customer_name} is on the Class Waiting List."
            : "{$member->customer_name} booked into {$booking->batch->name}.";

        if ($request->boolean('from_calendar')) {
            return back()->with('status', $message);
        }

        return redirect()->route('gym.classes.bookings.index', ['date' => $booking->class_date->toDateString(), 'batch' => $booking->batch_id])->with('status', $message);
    }

    /**
     * The Class Waiting List: booking requests by date and status.
     */
    public function waiting(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in(['all', ...array_keys(ClassOptions::REQUEST_STATUSES)])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? 'pending';
        $search = trim($filters['search'] ?? '');

        $bookings = $this->bookingsInScope($branchContext)
            ->kept()
            ->when($status === 'all', fn (Builder $query) => $query->whereIn('status', array_keys(ClassOptions::REQUEST_STATUSES)), fn (Builder $query) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('class_date', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('class_date', '<=', $to))
            ->when($search !== '', fn (Builder $query) => $query->whereHas('member', fn (Builder $query) => $this->searchMember($query, $search)))
            ->with(['batch', 'member'])
            ->orderBy('class_date')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('gym.classes.waiting-list', [
            'bookings' => $bookings,
            'filters' => $filters,
            'status' => $status,
            'search' => $search,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Check in, cancel, delete, approve or reject the ticked bookings.
     */
    public function bulk(Request $request, BranchContext $branchContext, ClassBookings $classBookings): RedirectResponse
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'action' => ['required', Rule::in(['check_in', 'cancel', 'delete', 'approve', 'reject'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one booking first.']);

        $bookings = $this->bookingsInScope($branchContext)->kept()->whereKey($validated['ids'])->get();
        $done = 0;
        $full = 0;

        foreach ($bookings as $booking) {
            $changed = match ($validated['action']) {
                'check_in' => in_array($booking->status, ClassBooking::PLACE_STATUSES, true) && $booking->checked_in_at === null
                    && $booking->forceFill(['checked_in_at' => now(), 'check_in_source' => 'live'])->save(),
                'cancel' => in_array($booking->status, [...ClassBooking::PLACE_STATUSES, 'pending'], true)
                    && $booking->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_source' => ClassOptions::PANEL_SOURCE])->save(),
                'delete' => $booking->forceFill(['deleted_at' => now(), 'delete_source' => ClassOptions::PANEL_SOURCE])->save(),
                'approve' => $booking->status === 'pending' && $classBookings->approve($booking),
                'reject' => $booking->status === 'pending' && $booking->forceFill(['status' => 'rejected'])->save(),
            };
            $done += $changed ? 1 : 0;

            if ($validated['action'] === 'approve' && $booking->status === 'pending') {
                $full++;
            }
        }

        $verb = ['check_in' => 'checked in', 'cancel' => 'cancelled', 'delete' => 'deleted', 'approve' => 'approved', 'reject' => 'rejected'][$validated['action']];

        $message = $done.' '.Str::plural('booking', $done).' '.$verb.'.';

        return back()->with('status', $full > 0 ? $message.' '.$full.' still waiting: their class is full.' : $message);
    }

    /**
     * @param  Builder<Enquiry>  $query
     */
    private function searchMember(Builder $query, string $search): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('customer_first_name', 'like', "%{$search}%")
            ->orWhere('customer_last_name', 'like', "%{$search}%")
            ->orWhere('mobile', 'like', "%{$search}%")
            ->orWhere('customer_email', 'like', "%{$search}%"));
    }

    /**
     * @return Builder<ClassBooking>
     */
    private function bookingsInScope(BranchContext $branchContext): Builder
    {
        return ClassBooking::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'));
    }

    /**
     * @return Builder<Batch>
     */
    private function batchesInScope(BranchContext $branchContext): Builder
    {
        return Batch::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'));
    }
}
