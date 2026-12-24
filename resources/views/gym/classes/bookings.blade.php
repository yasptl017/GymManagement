@php
    use App\Support\MembershipPlanOptions;

    $input = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
    $runningBatches = $batches->filter(fn ($batch) => $batch->runsOn($date));
@endphp

<x-layouts.admin title="Class Bookings" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'Class Bookings', 'note' => 'Book members into a class, check them in or cancel the booking.'])
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    {{-- Mark customer attendance --}}
    <section class="rounded-xl border border-slate-200 bg-white p-4">
        <h2 class="mb-3 text-sm font-semibold text-slate-900">Book a Member</h2>
        <form method="POST" action="{{ route('gym.classes.bookings.store') }}" class="flex flex-col gap-3 lg:flex-row lg:items-end">
            @csrf
            <div class="flex flex-col gap-1.5">
                <label for="book-date" class="text-xs font-medium text-slate-600">Class Date</label>
                <input id="book-date" type="date" name="class_date" value="{{ old('class_date', $date->toDateString()) }}" class="{{ $input }}" required>
            </div>
            <div class="flex flex-1 flex-col gap-1.5">
                <label for="book-batch" class="text-xs font-medium text-slate-600">Batch</label>
                <select id="book-batch" name="batch_id" class="{{ $input }}" required>
                    <option value="">Select The Batch</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected((int) old('batch_id', $filters['batch'] ?? 0) === $batch->id)>{{ $batch->name }} · {{ $batch->time_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-1 flex-col gap-1.5">
                <label for="book-member" class="text-xs font-medium text-slate-600">Member Code</label>
                <input id="book-member" type="text" name="member_code" value="{{ old('member_code') }}" placeholder="e.g. ENQ-000042" maxlength="32" class="{{ $input }}" required>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Book Class</button>
        </form>
        <div class="mt-2">@include('gym.lookups.partials.buttons', ['membersOnly' => true])</div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.bookings.index') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 lg:flex-row lg:flex-wrap lg:items-center">
            <label for="date" class="sr-only">Date</label>
            <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" class="{{ $input }}">
            <label for="batch" class="sr-only">Batch</label>
            <select id="batch" name="batch" class="{{ $input }}">
                <option value="">All Batches</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" @selected((int) ($filters['batch'] ?? 0) === $batch->id)>{{ $batch->name }}</option>
                @endforeach
            </select>
            <label for="trainer" class="sr-only">Trainer</label>
            <select id="trainer" name="trainer" class="{{ $input }}">
                <option value="">Select Trainer</option>
                @foreach ($trainers as $trainer)
                    <option value="{{ $trainer->id }}" @selected((int) ($filters['trainer'] ?? 0) === $trainer->id)>{{ $trainer->name }}</option>
                @endforeach
            </select>
            <label for="category" class="sr-only">Category</label>
            <select id="category" name="category" class="{{ $input }}">
                <option value="">Select Category</option>
                @foreach (MembershipPlanOptions::categories() as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label for="search" class="sr-only">Search</label>
            <input id="search" type="search" name="search" value="{{ $search }}" placeholder="Search for Name, Mobile number or Email..." class="{{ $input }} lg:w-72">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Submit</button>
        </form>

        <form id="bulk-form" method="POST" action="{{ route('gym.classes.bookings.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected · {{ $runningBatches->count() }} {{ Str::plural('class', $runningBatches->count()) }} on {{ $date->format('l, M j') }}</span>
            <button type="submit" name="action" value="check_in" data-requires-selection disabled class="rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-sm font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50">Check In</button>
            <button type="submit" name="action" value="cancel" data-requires-selection data-confirm="Cancel the selected bookings?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Cancel Booking</button>
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Delete the selected bookings?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                        <th scope="col" class="px-3 py-3">Customer</th>
                        <th scope="col" class="px-3 py-3">Class</th>
                        <th scope="col" class="px-3 py-3">Time</th>
                        <th scope="col" class="px-3 py-3">Booking Token</th>
                        <th scope="col" class="px-3 py-3">Booked By</th>
                        <th scope="col" class="px-3 py-3">Check In</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookings as $booking)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><label class="sr-only" for="select-{{ $booking->id }}">Select {{ $booking->member->customer_name }}</label><input id="select-{{ $booking->id }}" type="checkbox" name="ids[]" value="{{ $booking->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            <td class="px-3 py-3"><p class="font-medium text-slate-900">{{ $booking->member->customer_name }}</p><p class="text-xs text-slate-500">{{ $booking->member->code }} · {{ $booking->member->contact_number ?? 'Number not shared' }}</p></td>
                            <td class="px-3 py-3 text-slate-700">{{ $booking->batch->name }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $booking->batch->time_label }}</td>
                            <td class="px-3 py-3 font-mono text-xs text-slate-600">{{ $booking->token }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $booking->booker?->name ?? '—' }}</td>
                            <td class="px-3 py-3">
                                @if ($booking->checked_in_at)
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">{{ $booking->checked_in_at->format('g:i A') }}</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Not yet</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No Customer Found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $bookings->links() }}</div>
        @endif
    </section>

    @include('gym.lookups.partials.dialog')
</x-layouts.admin>
