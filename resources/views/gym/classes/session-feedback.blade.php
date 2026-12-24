@php
    $ratings = array_map('intval', $filters['rating'] ?? []);
@endphp

<x-layouts.admin title="Session Requests & Feedbacks" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'Trainer Session Feedback Listing', 'note' => 'Personal training sessions recorded from '.$from->format('M j, Y').' to '.$to->format('M j, Y').'.'])
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white p-4">
        <h2 class="text-sm font-semibold text-slate-900">🏆 Top Trainers <span class="font-normal text-slate-500">highest-rated sessions in the selected dates</span></h2>
        <ol class="mt-3 flex flex-wrap gap-2">
            @forelse ($topTrainers as $row)
                <li class="rounded-lg border border-slate-200 px-3 py-2 text-sm"><span class="font-medium text-slate-900">{{ $row->trainer?->name ?? 'Former trainer' }}</span> <span class="text-amber-600">{{ round((float) $row->getAttribute('average'), 1) }}★</span> <span class="text-xs text-slate-500">({{ $row->getAttribute('total') }})</span></li>
            @empty
                <li class="text-sm text-slate-500">No rated sessions yet.</li>
            @endforelse
        </ol>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.session-feedback') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 lg:flex-row lg:flex-wrap lg:items-center">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search by Name or Mobile Number or Email" aria-label="Search" class="rounded-lg border border-slate-200 px-3 py-2 text-sm lg:w-64">
            <label class="text-xs text-slate-500" for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
            <label class="text-xs text-slate-500" for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
            <select name="trainer" aria-label="Trainer" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">All Trainers</option>
                @foreach ($trainers as $trainer)
                    <option value="{{ $trainer->id }}" @selected((int) ($filters['trainer'] ?? 0) === $trainer->id)>{{ $trainer->name }}</option>
                @endforeach
            </select>
            <fieldset class="flex items-center gap-2 text-sm text-slate-700">
                <legend class="sr-only">Rating</legend>
                <span class="text-xs text-slate-500">Rating</span>
                @foreach (range(5, 1) as $stars)
                    <label class="flex items-center gap-1"><input type="checkbox" name="rating[]" value="{{ $stars }}" @checked(in_array($stars, $ratings, true)) class="size-4 rounded accent-indigo-600"> {{ $stars }}★</label>
                @endforeach
            </fieldset>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Submit</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr><th scope="col" class="px-4 py-3">Customer</th><th scope="col" class="px-4 py-3">Trainer</th><th scope="col" class="px-4 py-3">Category</th><th scope="col" class="px-4 py-3">Started</th><th scope="col" class="px-4 py-3">Rating</th><th scope="col" class="px-4 py-3">Feedback</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sessions as $session)
                        <tr class="align-top">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $session->subscription?->member?->customer_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $session->trainer?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $session->service ?: ($session->activity ?: '—') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $session->recorded_at->format('M j, Y g:i A') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">@if ($session->rating)<span class="text-amber-600">{{ str_repeat('★', $session->rating) }}</span>@else<span class="text-xs text-slate-400">Not rated</span>@endif</td>
                            <td class="max-w-80 px-4 py-3 text-xs text-slate-600">{{ $session->feedback ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No sessions in these dates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sessions->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $sessions->links() }}</div>
        @endif
    </section>
</x-layouts.admin>
