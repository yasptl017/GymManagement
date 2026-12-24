@php
    use App\Support\ClassOptions;

    $input = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
    $tone = ['pending' => 'pending', 'approved' => 'active', 'rejected' => 'expired'];
@endphp

<x-layouts.admin title="Class Waiting List" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'WaitingList', 'note' => 'Bookings made when a class was full wait here until you approve them.'])
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.waiting-list') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 lg:flex-row lg:flex-wrap lg:items-center">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search by Name or Mobile Number or Email" aria-label="Search" class="{{ $input }} lg:w-72">
            <label class="text-xs text-slate-500" for="from">Start Date</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $input }}">
            <label class="text-xs text-slate-500" for="to">End Date</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $input }}">
            <label class="sr-only" for="status">Booking Status</label>
            <select id="status" name="status" class="{{ $input }}">
                <option value="all" @selected($status === 'all')>All Status</option>
                @foreach (ClassOptions::REQUEST_STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Submit</button>
        </form>

        <form id="bulk-form" method="POST" action="{{ route('gym.classes.bookings.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="approve" data-requires-selection disabled class="rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-sm font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50">Approve</button>
            <button type="submit" name="action" value="reject" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Reject</button>
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected class bookings?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                        <th scope="col" class="px-3 py-3">Customer Name</th>
                        <th scope="col" class="px-3 py-3">Batch ID</th>
                        <th scope="col" class="px-3 py-3">Request Date</th>
                        <th scope="col" class="px-3 py-3">Class Booking Date</th>
                        <th scope="col" class="px-3 py-3">Class Start Time</th>
                        <th scope="col" class="px-3 py-3">Class End Time</th>
                        <th scope="col" class="px-3 py-3">Booking Status</th>
                        <th scope="col" class="px-3 py-3">Booking Token</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookings as $booking)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><label class="sr-only" for="select-{{ $booking->id }}">Select {{ $booking->member->customer_name }}</label><input id="select-{{ $booking->id }}" type="checkbox" name="ids[]" value="{{ $booking->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            <td class="px-3 py-3"><p class="font-medium text-slate-900">{{ $booking->member->customer_name }}</p><p class="text-xs text-slate-500">{{ $booking->member->contact_number ?? 'Number not shared' }}</p></td>
                            <td class="px-3 py-3 text-slate-700">{{ $booking->batch->code }}<p class="text-xs text-slate-500">{{ $booking->batch->name }}</p></td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $booking->created_at->format('M j, Y') }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $booking->class_date->format('M j, Y') }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ \Illuminate\Support\Carbon::parse($booking->batch->start_time)->format('h:i A') }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $booking->batch->end_time ? \Illuminate\Support\Carbon::parse($booking->batch->end_time)->format('h:i A') : '—' }}</td>
                            <td class="px-3 py-3"><x-admin.status-badge :status="$tone[$booking->status] ?? 'closed'">{{ ClassOptions::REQUEST_STATUSES[$booking->status] ?? ucfirst($booking->status) }}</x-admin.status-badge></td>
                            <td class="px-3 py-3 font-mono text-xs text-slate-600">{{ $booking->token }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-12 text-center text-sm text-slate-500">No booking requests.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $bookings->links() }}</div>
        @endif
    </section>
</x-layouts.admin>
