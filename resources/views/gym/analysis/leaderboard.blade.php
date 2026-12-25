@php
    $who = $type === 'trainer' ? 'Trainer' : 'Staff';
    $view = fn (string $name): string => isset($billRepIds[$name]) ? route('gym.analysis.billing', ['bill_rep' => $billRepIds[$name], 'from' => $from->toDateString(), 'to' => $to->toDateString()]) : '';
@endphp

<x-analysis.page title="Leaderboard" :branch="$selectedBranch" :hint="$who.' sales as bill rep, '.$from->format('F d, Y').' - '.$to->format('F d, Y').'.'">
    <x-slot:actions>
        @foreach (['staff' => 'Staff Sales Leaderboard', 'trainer' => 'Trainer Sales Leaderboard'] as $key => $label)
            <a href="{{ route('gym.analysis.leaderboard', ['type' => $key, 'month' => $month, 'year' => $year]) }}" @class(['rounded-lg px-4 py-2 text-sm font-medium', 'bg-indigo-600 text-white' => $type === $key, 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $type !== $key])>{{ $label }}</a>
        @endforeach
    </x-slot:actions>
    <x-slot:filters>
        <input type="hidden" name="type" value="{{ $type }}">
        <x-form.select name="month" label="Month" :options="\App\Support\StaffOptions::MONTHS" :value="$month" :placeholder="null" class="w-40" />
        @include('gym.analysis.partials.year')
    </x-slot:filters>

    <x-analysis.section title="Target analysis">
        <x-analysis.table
            :headers="[$who.' Name · Target Type', 'Sales Target', 'Target Achieved', 'Achieved (%)', 'Commission']"
            :rows="collect($targets)->mapWithKeys(fn ($row) => [$row['name'].' · '.$row['type'] => [$row['target'], $row['achieved'], $row['percent'].'%', $row['commission']]])->all()"
            :money="[0, 1, 3]"
            :empty="'No '.strtolower($who).' targets were set for this month.'"
        />
    </x-analysis.section>

    <x-analysis.section title="Leaderboard">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-2.5">Rank</th>
                        <th scope="col" class="px-5 py-2.5">{{ $who }} Name</th>
                        @foreach (['Sales Achieved', 'PT Renewal', 'PT New', 'Gym Renewal', 'Gym New'] as $header)
                            <th scope="col" class="px-5 py-2.5 text-right">{{ $header }}</th>
                        @endforeach
                        <th scope="col" class="px-5 py-2.5"><span class="sr-only">View</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($leaders as $name => $row)
                        <tr>
                            <td class="px-5 py-2.5 font-semibold text-slate-900 tabular-nums">{{ $loop->iteration }}</td>
                            <th scope="row" class="px-5 py-2.5 font-medium text-slate-900">{{ $name }}</th>
                            @foreach (['total', 'pt_renewal', 'pt_new', 'gym_renewal', 'gym_new'] as $key)
                                <td class="px-5 py-2.5 text-right text-slate-700 tabular-nums">₹{{ number_format($row[$key], 2) }}</td>
                            @endforeach
                            <td class="px-5 py-2.5 text-right">
                                @if ($view($name))
                                    <a href="{{ $view($name) }}" class="font-medium text-indigo-600 hover:text-indigo-500">View</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-slate-500">No {{ strtolower($who) }} sales this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-analysis.section>
</x-analysis.page>
