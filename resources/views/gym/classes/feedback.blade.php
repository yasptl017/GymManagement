@php
    use App\Support\MembershipPlanOptions;

    $ratings = array_map('intval', $filters['rating'] ?? []);
@endphp

<x-layouts.admin title="Class Feedbacks" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'Class Feedback Listing', 'note' => 'Ratings members gave their classes in the member app.'])
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.feedback') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 lg:flex-row lg:flex-wrap lg:items-center">
            <label class="text-xs text-slate-500" for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
            <label class="text-xs text-slate-500" for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
            <select name="batch" aria-label="Batch" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">All Batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" @selected((int) ($filters['batch'] ?? 0) === $batch->id)>{{ $batch->name }}</option>
                @endforeach
            </select>
            <select name="category" aria-label="Category" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">All Category</option>
                @foreach (MembershipPlanOptions::categories() as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <fieldset class="flex items-center gap-2 text-sm text-slate-700">
                <legend class="sr-only">Rating</legend>
                <span class="text-xs text-slate-500">Rating</span>
                @foreach (range(5, 1) as $stars)
                    <label class="flex items-center gap-1"><input type="checkbox" name="rating[]" value="{{ $stars }}" @checked(in_array($stars, $ratings, true)) class="size-4 rounded accent-indigo-600"> {{ $stars }}★</label>
                @endforeach
            </fieldset>
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="group" value="1" @checked($grouped !== null) class="size-4 rounded accent-indigo-600"> Group by Class</label>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Submit</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    @if ($grouped !== null)
                        <tr><th scope="col" class="px-4 py-3">Class Name</th><th scope="col" class="px-4 py-3 text-right">Feedbacks</th><th scope="col" class="px-4 py-3 text-right">Average Rating</th></tr>
                    @else
                        <tr><th scope="col" class="px-4 py-3">Customer</th><th scope="col" class="px-4 py-3">Class Name</th><th scope="col" class="px-4 py-3">Category</th><th scope="col" class="px-4 py-3">Rating</th><th scope="col" class="px-4 py-3">Experience &amp; Suggestions</th><th scope="col" class="px-4 py-3">Submitted At</th></tr>
                    @endif
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @if ($grouped !== null)
                        @forelse ($grouped as $row)
                            <tr><td class="px-4 py-3 font-medium text-slate-900">{{ $row['batch']->name }}</td><td class="px-4 py-3 text-right tabular-nums">{{ $row['count'] }}</td><td class="px-4 py-3 text-right tabular-nums">{{ $row['average'] }}★</td></tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-12 text-center text-sm text-slate-500">No feedback in these dates.</td></tr>
                        @endforelse
                    @else
                        @forelse ($feedback as $booking)
                            <tr class="align-top">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $booking->member->customer_name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $booking->batch->name }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ collect($booking->batch->categories)->map(fn ($c) => MembershipPlanOptions::categories()[$c] ?? $c)->implode(', ') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-amber-600">{{ str_repeat('★', $booking->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $booking->rating) }}</span></td>
                                <td class="max-w-80 px-4 py-3 text-xs text-slate-600">{{ $booking->feedback ?: '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $booking->feedback_at?->format('M j, Y g:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No feedback in these dates.</td></tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.admin>
