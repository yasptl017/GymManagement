@php
    $input = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
@endphp

<x-layouts.admin title="Program Attendance" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'Program Attendance Listing', 'note' => 'Clients who joined a program from '.$from->format('M j, Y').' to '.$to->format('M j, Y').'.'])
        <a href="{{ route('gym.classes.programs.attendance.index', [...request()->query(), 'export' => 1]) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="document" class="size-4" /> Export to CSV
        </a>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <section class="rounded-xl border border-slate-200 bg-white p-4">
        <h2 class="text-sm font-semibold text-slate-900">Mark Attendance</h2>
        <form method="POST" action="{{ route('gym.classes.programs.attendance.store') }}" class="mt-3 flex flex-col gap-3 lg:flex-row lg:items-end">
            @csrf
            <div class="flex flex-1 flex-col gap-1.5">
                <label for="attend-program" class="text-xs font-medium text-slate-600">Program</label>
                <select id="attend-program" name="program_id" class="{{ $input }}" required>
                    <option value="">Select The Program</option>
                    @foreach ($programs->whereNull('deactivated_at') as $program)
                        <option value="{{ $program->id }}" @selected((int) old('program_id', $filters['program'] ?? 0) === $program->id)>{{ $program->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-1 flex-col gap-1.5">
                <label for="attend-member" class="text-xs font-medium text-slate-600">Member Code</label>
                <input id="attend-member" type="text" name="member_code" value="{{ old('member_code') }}" placeholder="e.g. ENQ-000042" maxlength="32" class="{{ $input }}" required>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="attend-at" class="text-xs font-medium text-slate-600">Attended At</label>
                <input id="attend-at" type="datetime-local" name="attended_at" value="{{ old('attended_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $input }}" required>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Mark Present</button>
        </form>
        <div class="mt-2">@include('gym.lookups.partials.buttons', ['membersOnly' => true])</div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.programs.attendance.index') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 lg:flex-row lg:flex-wrap lg:items-center">
            <label class="text-xs text-slate-500" for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $input }}">
            <label class="text-xs text-slate-500" for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $input }}">
            <label class="sr-only" for="program">Program</label>
            <select id="program" name="program" class="{{ $input }}">
                <option value="">All Programs</option>
                @foreach ($programs as $program)
                    <option value="{{ $program->id }}" @selected((int) ($filters['program'] ?? 0) === $program->id)>{{ $program->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Submit</button>
            <span class="text-sm text-slate-600 lg:ml-auto">Total : <span class="font-semibold text-slate-900">{{ $attendances->total() }}</span></span>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr><th scope="col" class="px-4 py-3">Customer Name</th><th scope="col" class="px-4 py-3">Mobile</th><th scope="col" class="px-4 py-3">Program</th><th scope="col" class="px-4 py-3">Attended At</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attendances as $attendance)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $attendance->member->customer_name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $attendance->member->contact_number ?? 'Number not shared' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $attendance->program->name }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $attendance->attended_at->format('M j, Y g:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-12 text-center text-sm text-slate-500">No program attendance in these dates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($attendances->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $attendances->links() }}</div>
        @endif
    </section>

    @include('gym.lookups.partials.dialog')
</x-layouts.admin>
