<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveAppointmentRequest;
use App\Models\Appointment;
use App\Support\AppointmentOptions;
use App\Support\BranchContext;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    /**
     * The calendar views it can show.
     *
     * @var list<string>
     */
    public const array VIEWS = ['month', 'week', 'day', 'list'];

    /**
     * The appointment calendar, with a popup for the clicked day or the appointment being edited.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $this->filters($request, $branchContext);
        $from = $this->parse($request->query('from'), 'Y-m-d');
        $to = $this->parse($request->query('to'), 'Y-m-d');

        if ($from !== null) {
            $to = $to === null || $to->lt($from) ? $from->copy() : $to;
        }

        $view = $from !== null ? 'list' : (in_array($request->query('view'), self::VIEWS, true) ? $request->query('view') : 'month');
        $date = $from?->copy() ?? $this->parse($request->query('date'), 'Y-m-d') ?? today();

        [$rangeStart, $rangeEnd] = match ($view) {
            'month' => [$monthStart = $date->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY), $monthStart->copy()->addDays(41)],
            'week' => [$date->copy()->startOfWeek(Carbon::SUNDAY), $date->copy()->endOfWeek(Carbon::SATURDAY)],
            'day' => [$date->copy(), $date->copy()],
            'list' => [$from ?? $date->copy()->startOfMonth(), $to ?? $date->copy()->endOfMonth()],
        };

        $appointments = $this->scoped($branchContext)
            ->whereDate('appointment_date', '>=', $rangeStart->toDateString())
            ->whereDate('appointment_date', '<=', $rangeEnd->toDateString())
            ->when($filters['staff'], fn ($query, $staff) => $query->where('handled_by_id', $staff))
            ->when($filters['purpose'], fn ($query, $purpose) => $query->where('purpose', $purpose))
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn (Appointment $appointment): string => $appointment->appointment_date->toDateString());

        $editing = $request->filled('edit') ? $this->findInGym($request->integer('edit'), $branchContext) : null;
        $popupDay = $editing?->appointment_date->copy() ?? $this->parse($request->query('day'), 'Y-m-d');

        return view('gym.appointments.index', [
            'view' => $view,
            'date' => $date,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'days' => collect($rangeStart->daysUntil($rangeEnd)),
            'appointmentsByDate' => $appointments,
            'filters' => $filters,
            'state' => array_filter([
                'view' => $view === 'month' ? null : $view,
                'date' => $date->isSameDay(today()) ? null : $date->toDateString(),
                'from' => $from?->toDateString(),
                'to' => $to?->toDateString(),
                ...$filters,
            ]),
            'popupDay' => $popupDay,
            'popupAppointments' => $popupDay === null ? collect() : $this->scoped($branchContext)
                ->whereDate('appointment_date', $popupDay)
                ->orderBy('start_time')
                ->get(),
            'editing' => $editing,
            'branches' => $branchContext->inScope(),
            'selectedBranch' => $branchContext->selected(),
            'employees' => $branchContext->employees(),
        ]);
    }

    /**
     * Schedule a new appointment.
     */
    public function store(SaveAppointmentRequest $request): RedirectResponse
    {
        $appointment = new Appointment($request->appointmentAttributes());
        $appointment->branch_id = $request->integer('branch_id');
        $appointment->enquiry_id = $request->enquiry()?->id;
        $appointment->created_by = $request->user()->id;
        $appointment->save();

        return $this->backToDay($appointment, 'Appointment scheduled for '.$appointment->appointment_date->format('d M Y').', '.$appointment->time_range.'.');
    }

    /**
     * Save changes to an appointment.
     */
    public function update(SaveAppointmentRequest $request, Appointment $appointment, BranchContext $branchContext): RedirectResponse
    {
        $this->ensureInGym($appointment, $branchContext);

        $appointment->fill($request->appointmentAttributes());
        $appointment->branch_id = $request->integer('branch_id');
        $appointment->enquiry_id = $request->enquiry()?->id;
        $appointment->save();

        return $this->backToDay($appointment, 'Appointment updated.');
    }

    /**
     * Delete an appointment.
     */
    public function destroy(Appointment $appointment, BranchContext $branchContext): RedirectResponse
    {
        $this->ensureInGym($appointment, $branchContext);

        $appointment->delete();

        return $this->backToDay($appointment, 'Appointment deleted.');
    }

    private function backToDay(Appointment $appointment, string $message): RedirectResponse
    {
        return redirect()
            ->route('gym.appointments.index', ['date' => $appointment->appointment_date->toDateString()])
            ->with('status', $message);
    }

    /**
     * Appointments at the branches being viewed, with what the calendar shows about them.
     *
     * @return Builder<Appointment>
     */
    private function scoped(BranchContext $branchContext): Builder
    {
        return Appointment::query()
            ->whereIn('branch_id', $branchContext->inScope()->pluck('id'))
            ->with(['enquiry', 'handledBy:id,name', 'branch:id,name']);
    }

    /**
     * The staff, purpose and status filters, ignoring values that are not on offer.
     *
     * @return array{staff: int|null, purpose: string|null, status: string|null}
     */
    private function filters(Request $request, BranchContext $branchContext): array
    {
        $staff = $request->integer('staff');
        $purpose = $request->string('purpose')->toString();
        $status = $request->string('status')->toString();

        return [
            'staff' => $branchContext->employees()->contains('id', $staff) ? $staff : null,
            'purpose' => in_array($purpose, AppointmentOptions::keys('purpose'), true) ? $purpose : null,
            'status' => in_array($status, AppointmentOptions::keys('status'), true) ? $status : null,
        ];
    }

    private function findInGym(int $id, BranchContext $branchContext): Appointment
    {
        return Appointment::query()
            ->whereIn('branch_id', $branchContext->branches()->pluck('id'))
            ->findOrFail($id);
    }

    private function ensureInGym(Appointment $appointment, BranchContext $branchContext): void
    {
        $branchContext->gymOrFail();

        abort_unless($branchContext->branches()->contains('id', $appointment->branch_id), 404);
    }

    /**
     * A date from the query string, or null when it is missing or malformed.
     */
    private function parse(mixed $value, string $format): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!'.$format, $value);
        } catch (InvalidFormatException) {
            return null;
        }

        return $date->format($format) === $value ? $date : null;
    }
}
