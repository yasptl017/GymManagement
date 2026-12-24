@php
    use App\Support\ClassOptions;

    $input = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
@endphp

<x-layouts.admin title="Classes Capacity Info" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'Classes Capacity Info', 'note' => 'Booked places in each class on '.$date->format('l, F j, Y').'.'])
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.capacity') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 lg:flex-row lg:items-center">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by Class Name or Batch ID" aria-label="Search" class="{{ $input }} lg:w-72">
            <label class="sr-only" for="trainer">Conducted By</label>
            <select id="trainer" name="trainer" class="{{ $input }}">
                <option value="">Select Trainer</option>
                @foreach ($trainers as $trainer)
                    <option value="{{ $trainer->id }}" @selected((int) ($filters['trainer'] ?? 0) === $trainer->id)>{{ $trainer->name }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="date">Select Date</label>
            <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" class="{{ $input }}">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Submit</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Class Name</th>
                        <th scope="col" class="px-4 py-3">Conducted By</th>
                        <th scope="col" class="px-4 py-3">Start Time</th>
                        <th scope="col" class="px-4 py-3">End Time</th>
                        <th scope="col" class="px-4 py-3">Days</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Booked/Total Limit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($batches as $batch)
                        @php($isFull = $batch->capacity !== null && $batch->booked_count >= $batch->capacity)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><p class="font-medium text-slate-900">{{ $batch->name }}</p><p class="text-xs text-slate-500">{{ $batch->code }}</p></td>
                            <td class="px-4 py-3 text-slate-700">{{ $batch->trainers->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ \Illuminate\Support\Carbon::parse($batch->start_time)->format('h:i A') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $batch->end_time ? \Illuminate\Support\Carbon::parse($batch->end_time)->format('h:i A') : '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ ClassOptions::daysLabel($batch->working_days) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums"><span @class(['font-medium', 'text-rose-600' => $isFull, 'text-slate-900' => ! $isFull])>{{ $batch->booked_count }}/{{ $batch->capacity ?? '∞' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No classes on this day.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex justify-between border-t border-slate-200 px-5 py-3 text-sm">
            <a href="{{ route('gym.classes.capacity', [...$filters, 'date' => $date->copy()->subDay()->toDateString()]) }}" class="font-medium text-indigo-600 hover:text-indigo-500">&larr; Back</a>
            <a href="{{ route('gym.classes.capacity', [...$filters, 'date' => $date->copy()->addDay()->toDateString()]) }}" class="font-medium text-indigo-600 hover:text-indigo-500">Next &rarr;</a>
        </div>
    </section>
</x-layouts.admin>
