@php
    $access = app(\App\Support\StaffAccess::class);
    $types = ['trainer_attendance' => ['Trainer Attendance', 'trainers.view'], 'staff_attendance' => ['Staff Attendance', 'staff.view'], 'multi_gym_attendance' => ['Other Branch Members Attendance', 'members.view']];
    $inputClass = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';
@endphp
<x-layouts.admin title="Report Insights" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold text-slate-900">Report Insights</h1>
            <x-admin.branch-scope :branch="$selectedBranch" />
        </div>
    </x-slot:header>
    @include('gym.attendance-reports.errors')
    @if ($insights)
        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($insights as $label => $count)
                <div @class(['rounded-xl border bg-white px-5 py-4', 'border-rose-200' => str_starts_with($label, 'Missed') && $count > 0, 'border-slate-200' => ! (str_starts_with($label, 'Missed') && $count > 0)])>
                    <dt class="text-sm text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $count }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="-mt-3 text-xs text-slate-500">{{ $filter->get('all_data') ? 'All records' : $filter->from()->format('j M Y').' – '.$filter->to()->format('j M Y') }}. Missed means the visit started before today and was never checked out.</p>
    @endif
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <form method="GET" action="{{ route('gym.attendance-reports.team') }}" class="flex flex-wrap items-end gap-4">
            <div class="flex flex-col gap-2">
                <label for="report" class="text-sm font-medium">Report :</label>
                <select id="report" name="report" class="{{ $inputClass }}" data-attendance-report-type>
                    <option value="">Select the Options</option>
                    @foreach($types as $value => [$label, $permission])
                        @if(! $access->isStaff() || $access->has($permission))
                            <option value="{{ $value }}" @selected($filter->get('report') === $value)>{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            @if($filter->get('report'))
                <div class="flex flex-col gap-2">
                    <label for="entity" class="text-sm font-medium">{{ $filter->get('report') === 'multi_gym_attendance' ? 'Member' : 'Employee' }}</label>
                    <select id="entity" name="entity" class="{{ $inputClass }}"><option value="">All</option>
                        @foreach($entities as $id => $name)<option value="{{ $id }}" @selected((string)$filter->get('entity') === (string)$id)>{{ $name }}</option>@endforeach
                    </select>
                </div>
            @endif
            <button name="all_data" value="1" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500" title="Show every record, ignoring the dates">Import</button>
            <span class="py-2 text-sm font-medium text-emerald-700">OR</span>
            <div class="flex flex-col gap-2"><label for="from" class="text-sm font-medium">From</label><input class="{{ $inputClass }}" type="date" id="from" name="from" value="{{ $filter->get('from') }}"></div>
            <div class="flex flex-col gap-2"><label for="to" class="text-sm font-medium">To</label><input class="{{ $inputClass }}" type="date" id="to" name="to" value="{{ $filter->get('to') }}"></div>
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Apply</button>
            @if($attendances)
                <a href="{{ route('gym.attendance-reports.team-export', request()->query()) }}" class="{{ $inputClass }}">Export to CSV</a>
            @endif
            <a href="{{ route('gym.attendance-reports.team') }}" class="py-2 text-sm text-indigo-600">clear filter</a>
        </form>
    </section>
    @if($attendances && $filter->get('report') === 'multi_gym_attendance')
        <div class="flex flex-wrap gap-4">
            <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm">Total {{ $types[$filter->get('report')][0] }} : <strong>{{ $total }}</strong></div>
            <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm">Missed {{ $types[$filter->get('report')][0] }} : <strong>{{ $missed }}</strong><span class="ml-2 text-xs text-slate-500">Missing checkout before today</span></div>
        </div>
    @endif
    @if($attendances)
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                        @foreach(['Name', 'Fitness center', 'Checkin time', 'Checkout time'] as $heading)<th scope="col" class="px-5 py-3">{{ $heading }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attendances as $attendance)
                            <tr>
                                <td class="px-5 py-4 font-medium">{{ match($filter->get('report')) {'trainer_attendance' => $attendance->trainer?->name, 'staff_attendance' => $attendance->user?->name, default => $attendance->member?->customer_name} }}</td>
                                <td class="px-5 py-4">{{ $attendance->branch?->name }}</td>
                                <td class="px-5 py-4">{{ $attendance->checked_in_at?->format('d M Y, h:i A') }}</td>
                                <td class="px-5 py-4">{{ $attendance->checked_out_at?->format('d M Y, h:i A') ?? '—' }}</td>
                            </tr>
                        @empty<tr><td colspan="4" class="px-5 py-12 text-center text-slate-500">No attendance found for these filters.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 p-4">{{ $attendances->links() }}</div>
        </section>
    @endif
</x-layouts.admin>
