<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\AccountSession;
use App\Models\Batch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\ClassOptions;
use App\Support\Csv;
use App\Support\MembershipPlanOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The read-only pages of Batches & Classes: capacity, calendar and the class registers.
 */
class ClassReportController extends Controller
{
    /**
     * Registers listing class bookings, keyed by route action.
     *
     * @var array<string, array{title: string, note: ?string, extra: array<string, string>}>
     */
    public const array REGISTERS = [
        'attendance' => ['title' => 'Class Attendance Listing', 'note' => null, 'extra' => ['By Plan Name' => 'plan_name', 'Booking On' => 'created_at']],
        'cancelled' => ['title' => 'Cancel Class History', 'note' => 'Past 30 days cancelled history is shown by default.', 'extra' => ['Booking On' => 'created_at', 'Cancelled On' => 'cancelled_at', 'Cancel Source' => 'cancel_source']],
        'deleted' => ['title' => 'Deleted Class History', 'note' => 'Past 30 days deleted history is shown by default.', 'extra' => ['Booking On' => 'created_at', 'Deleted On' => 'deleted_at', 'Delete Source' => 'delete_source']],
    ];

    /**
     * Classes Capacity Info: each batch running on a date with its booked places.
     */
    public function capacity(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'trainer' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $date = Carbon::parse($filters['date'] ?? today());
        $search = trim($filters['search'] ?? '');
        $batchId = preg_match('/^BT-?0*(\d+)$/i', $search, $match) === 1 ? (int) $match[1] : null;

        $batches = $this->batches($branchContext)
            ->runningOn($date)
            ->when($filters['trainer'] ?? null, fn (Builder $query, int $trainer) => $query->whereHas('trainers', fn (Builder $query) => $query->whereKey($trainer)))
            ->when($search !== '', fn (Builder $query) => $batchId ? $query->whereKey($batchId) : $query->where('name', 'like', "%{$search}%"))
            ->with('trainers:id,name')
            ->withCount(['bookings as booked_count' => fn (Builder $query) => $query->holdingPlace()->whereDate('class_date', $date)])
            ->orderBy('start_time')
            ->get();

        return view('gym.classes.capacity', [
            'batches' => $batches,
            'date' => $date,
            'filters' => $filters,
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Classes Calender: the week's classes, day by day, with booked places.
     */
    public function calendar(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate(['week' => ['nullable', 'date'], 'trainer' => ['nullable', 'integer']]);
        $start = Carbon::parse($filters['week'] ?? today())->startOfWeek();
        $days = collect(range(0, 6))->map(fn (int $offset): Carbon => $start->copy()->addDays($offset));

        $batches = $this->batches($branchContext)
            ->when($filters['trainer'] ?? null, fn (Builder $query, int $trainer) => $query->whereHas('trainers', fn (Builder $query) => $query->whereKey($trainer)))
            ->with('trainers:id,name')
            ->orderBy('start_time')
            ->get();

        $booked = ClassBooking::query()->holdingPlace()
            ->whereIn('batch_id', $batches->pluck('id'))
            ->whereBetween('class_date', [$start->toDateString(), $start->copy()->endOfWeek()->toDateString()])
            ->selectRaw('batch_id, class_date, count(*) as total')
            ->groupBy('batch_id', 'class_date')
            ->get()
            ->mapWithKeys(fn (ClassBooking $row): array => [$row->batch_id.'|'.$row->class_date->toDateString() => (int) $row->getAttribute('total')]);

        $bookings = ClassBooking::query()->holdingPlace()
            ->whereIn('batch_id', $batches->pluck('id'))
            ->whereBetween('class_date', [$start->toDateString(), $start->copy()->endOfWeek()->toDateString()])
            ->with('member:id,customer_first_name,customer_last_name')
            ->get()
            ->groupBy(fn (ClassBooking $booking): string => $booking->batch_id.'|'.$booking->class_date->toDateString());

        $enrolled = Enquiry::query()->whereIn('batch_id', $batches->pluck('id'))->active()
            ->selectRaw('batch_id, count(*) as total')->groupBy('batch_id')->pluck('total', 'batch_id');

        return view('gym.classes.calendar', [
            'days' => $days,
            'batches' => $batches,
            'booked' => $booked,
            'bookings' => $bookings,
            'enrolled' => $enrolled,
            'start' => $start,
            'filters' => $filters,
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Batchwise Attendance List: class check-ins in a date range, by batch, service and check-in type.
     */
    public function batchAttendance(Request $request, BranchContext $branchContext): View|StreamedResponse
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'batch' => ['nullable', 'string', 'max:20'],
            'category' => ['nullable', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'source' => ['nullable', Rule::in(array_keys(ClassOptions::CHECK_IN_SOURCES))],
            'search' => ['nullable', 'string', 'max:100'],
            'export' => ['nullable', 'boolean'],
        ]);
        $from = Carbon::parse($filters['from'] ?? today());
        $to = Carbon::parse($filters['to'] ?? today());
        $search = trim($filters['search'] ?? '');

        $query = $this->bookings($branchContext)
            ->kept()
            ->whereNotNull('checked_in_at')
            ->whereDate('checked_in_at', '>=', $from)
            ->whereDate('checked_in_at', '<=', $to)
            ->when($filters['batch'] ?? null, fn (Builder $query, string $batch) => $batch === 'none'
                ? $query->whereHas('member', fn (Builder $query) => $query->whereNull('batch_id'))
                : $query->where('batch_id', (int) $batch))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->whereHas('batch', fn (Builder $query) => $query->whereJsonContains('categories', $category)))
            ->when($filters['source'] ?? null, fn (Builder $query, string $source) => $query->where('check_in_source', $source))
            ->when($search !== '', fn (Builder $query) => $query->whereHas('member', fn (Builder $query) => $query
                ->where('customer_first_name', 'like', "%{$search}%")->orWhere('customer_last_name', 'like', "%{$search}%")))
            ->with(['batch', 'member'])
            ->latest('checked_in_at');

        $columns = ['Customer Name' => fn (ClassBooking $b) => $b->member->customer_name, 'Mobile' => fn (ClassBooking $b) => $b->member->contact_number, 'Batch' => fn (ClassBooking $b) => $b->batch->name, 'Class Date' => fn (ClassBooking $b) => $b->class_date->toDateString(), 'Checked In' => fn (ClassBooking $b) => $b->checked_in_at->format('Y-m-d H:i'), 'Type' => fn (ClassBooking $b) => ClassOptions::CHECK_IN_SOURCES[$b->check_in_source] ?? '—'];

        if ($request->boolean('export')) {
            return $this->csv('batchwise-attendance', $query, $columns);
        }

        return view('gym.classes.batch-attendance', [
            'bookings' => $query->paginate(25)->withQueryString(),
            'columns' => $columns,
            'filters' => $filters,
            'from' => $from,
            'to' => $to,
            'batches' => $this->batches($branchContext)->orderBy('name')->get(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * The Class Attendance, Cancelled Class and Deleted Class registers.
     */
    public function register(Request $request, BranchContext $branchContext, string $register): View|StreamedResponse
    {
        $branchContext->gymOrFail();
        abort_unless(isset(self::REGISTERS[$register]), 404);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'batch' => ['nullable', 'integer'],
            'category' => ['nullable', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'search' => ['nullable', 'string', 'max:100'],
            'export' => ['nullable', 'boolean'],
        ]);
        $dateColumn = ['attendance' => 'class_date', 'cancelled' => 'cancelled_at', 'deleted' => 'deleted_at'][$register];
        $from = Carbon::parse($filters['from'] ?? ($register === 'attendance' ? today() : today()->subDays(30)));
        $to = Carbon::parse($filters['to'] ?? today());
        $search = trim($filters['search'] ?? '');

        $query = $this->bookings($branchContext)
            ->when($register === 'attendance', fn (Builder $query) => $query->kept()->whereIn('status', ClassBooking::PLACE_STATUSES))
            ->when($register === 'cancelled', fn (Builder $query) => $query->kept()->where('status', 'cancelled'))
            ->when($register === 'deleted', fn (Builder $query) => $query->whereNotNull('deleted_at'))
            ->whereDate($dateColumn, '>=', $from)
            ->whereDate($dateColumn, '<=', $to)
            ->when($filters['batch'] ?? null, fn (Builder $query, int $batch) => $query->where('batch_id', $batch))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->whereHas('batch', fn (Builder $query) => $query->whereJsonContains('categories', $category)))
            ->when($search !== '', fn (Builder $query) => $query->whereHas('member', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('customer_first_name', 'like', "%{$search}%")->orWhere('customer_last_name', 'like', "%{$search}%")
                ->orWhere('mobile', 'like', "%{$search}%")->orWhere('customer_email', 'like', "%{$search}%"))))
            ->with(['batch.trainers:id,name', 'member'])
            ->latest($dateColumn)
            ->latest('id');

        $columns = [
            'Customer Name' => fn (ClassBooking $b) => $b->member->customer_name,
            'Class Name' => fn (ClassBooking $b) => $b->batch->name,
            'Class Date-Time' => fn (ClassBooking $b) => $b->class_date->format('M j, Y').' '.$b->batch->time_label,
            'Service Categories' => fn (ClassBooking $b) => collect($b->batch->categories)->map(fn (string $c) => MembershipPlanOptions::categories()[$c] ?? $c)->implode(', '),
            'Trainers' => fn (ClassBooking $b) => $b->batch->trainers->pluck('name')->implode(', ') ?: '—',
            'Days' => fn (ClassBooking $b) => ClassOptions::daysLabel($b->batch->working_days),
            ...collect(self::REGISTERS[$register]['extra'])->map(fn (string $field) => function (ClassBooking $b) use ($field): string {
                $value = $b->getAttribute($field);

                return $value instanceof Carbon ? $value->format('M j, Y g:i A') : (string) ($value ?? '—');
            })->all(),
        ];

        if ($request->boolean('export')) {
            return $this->csv('class-'.$register.'-register', $query, $columns);
        }

        return view('gym.classes.register', [
            'register' => $register,
            'definition' => self::REGISTERS[$register],
            'bookings' => $query->paginate(25)->withQueryString(),
            'columns' => $columns,
            'filters' => $filters,
            'from' => $from,
            'to' => $to,
            'batches' => $this->batches($branchContext)->orderBy('name')->get(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Class Feedbacks: members' ratings of their classes, optionally averaged per class.
     */
    public function feedback(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'batch' => ['nullable', 'integer'],
            'category' => ['nullable', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'rating' => ['nullable', 'array'],
            'rating.*' => ['integer', 'between:1,5'],
            'group' => ['nullable', 'boolean'],
        ]);
        $from = Carbon::parse($filters['from'] ?? today()->subDays(30));
        $to = Carbon::parse($filters['to'] ?? today());

        $feedback = $this->bookings($branchContext)
            ->kept()
            ->whereNotNull('rating')
            ->whereDate('feedback_at', '>=', $from)
            ->whereDate('feedback_at', '<=', $to)
            ->when($filters['batch'] ?? null, fn (Builder $query, int $batch) => $query->where('batch_id', $batch))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->whereHas('batch', fn (Builder $query) => $query->whereJsonContains('categories', $category)))
            ->when($filters['rating'] ?? [], fn (Builder $query, array $ratings) => $query->whereIn('rating', $ratings))
            ->with(['batch', 'member'])
            ->latest('feedback_at')
            ->get();

        return view('gym.classes.feedback', [
            'feedback' => $feedback,
            'grouped' => $request->boolean('group') ? $feedback->groupBy('batch_id')->map(fn ($rows) => ['batch' => $rows->first()->batch, 'count' => $rows->count(), 'average' => round($rows->avg('rating'), 1)])->sortByDesc('average') : null,
            'filters' => $filters,
            'from' => $from,
            'to' => $to,
            'batches' => $this->batches($branchContext)->orderBy('name')->get(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Session Requests & Feedbacks: personal training sessions with the member's rating, and the top-rated trainers.
     */
    public function sessionFeedback(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'trainer' => ['nullable', 'integer'],
            'rating' => ['nullable', 'array'],
            'rating.*' => ['integer', 'between:1,5'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $from = Carbon::parse($filters['from'] ?? today()->subDays(30));
        $to = Carbon::parse($filters['to'] ?? today());
        $search = trim($filters['search'] ?? '');

        $sessions = AccountSession::query()
            ->whereIn('branch_id', $branchContext->inScope()->pluck('id'))
            ->whereNull('deleted_at')
            ->where('attended', true)
            ->whereDate('recorded_at', '>=', $from)
            ->whereDate('recorded_at', '<=', $to)
            ->when($filters['trainer'] ?? null, fn (Builder $query, int $trainer) => $query->where('trainer_id', $trainer))
            ->when($filters['rating'] ?? [], fn (Builder $query, array $ratings) => $query->whereIn('rating', $ratings))
            ->when($search !== '', fn (Builder $query) => $query->whereHas('subscription.member', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('customer_first_name', 'like', "%{$search}%")->orWhere('customer_last_name', 'like', "%{$search}%")
                ->orWhere('mobile', 'like', "%{$search}%")->orWhere('customer_email', 'like', "%{$search}%"))))
            ->with(['subscription.member', 'trainer'])
            ->latest('recorded_at');

        $topTrainers = (clone $sessions)->reorder()->whereNotNull('rating')->whereNotNull('trainer_id')
            ->selectRaw('trainer_id, avg(rating) as average, count(*) as total')
            ->groupBy('trainer_id')
            ->orderByDesc('average')
            ->limit(5)
            ->with('trainer:id,name')
            ->get();

        return view('gym.classes.session-feedback', [
            'sessions' => $sessions->paginate(25)->withQueryString(),
            'topTrainers' => $topTrainers,
            'filters' => $filters,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * @param  Builder<ClassBooking>  $query
     * @param  array<string, callable(ClassBooking): mixed>  $columns
     */
    private function csv(string $name, Builder $query, array $columns): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $columns): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, array_keys($columns));

            foreach ($query->lazy(200) as $booking) {
                fputcsv($output, array_map(fn (callable $cell) => Csv::safeCell((string) $cell($booking)), array_values($columns)));
            }

            fclose($output);
        }, $name.'-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return Builder<Batch>
     */
    private function batches(BranchContext $branchContext): Builder
    {
        return Batch::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'))->active();
    }

    /**
     * @return Builder<ClassBooking>
     */
    private function bookings(BranchContext $branchContext): Builder
    {
        return ClassBooking::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'));
    }
}
