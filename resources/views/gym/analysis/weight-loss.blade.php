@php
    $kg = fn ($value): string => $value === null ? '—' : number_format((float) $value, 2).' kg';
    $percent = fn ($value): string => $value === null ? '—' : number_format((float) $value, 2).'%';
    $change = fn (?float $value, string $unit): string => $value === null ? '—' : ($value > 0 ? '+' : '').number_format($value, 2).$unit;
@endphp

<x-analysis.page title="Weight Loss Analysis" :branch="$selectedBranch" hint="Clients measured in the date range, with their first and latest measurement in it.">
    <x-slot:actions>
        <a href="{{ route('gym.analysis.weight-loss', [...request()->query(), 'export' => 1]) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Export CSV
            </a>
    </x-slot:actions>

    <x-analysis.section title="Add measurement" hint="Record a client's weight or body fat. Find the client ID (e.g. ENQ-000042) on their profile.">
        <form method="POST" action="{{ route('gym.analysis.weight-loss.store') }}" class="flex flex-wrap items-end gap-3 p-5">
            @csrf
            <x-form.input name="client_code" label="Client ID" required class="w-44" placeholder="ENQ-000042" />
            <x-form.input name="measured_on" label="Date" type="date" :value="today()->toDateString()" required class="w-44" />
            <x-form.input name="weight_kg" label="Weight (kg)" type="number" step="0.01" min="1" max="500" class="w-36" />
            <x-form.input name="body_fat" label="Body Fat (%)" type="number" step="0.01" min="1" max="80" class="w-36" />
            <x-form.input name="note" label="Note" class="min-w-56 flex-1" maxlength="500" />
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-xs hover:bg-indigo-500">
                <x-admin.icon name="plus" class="size-4" /> Save
            </button>
        </form>
    </x-analysis.section>

    <section class="rounded-xl border border-slate-200 bg-white">
        @include('gym.members.partials.client-filters', [
            'route' => 'gym.analysis.weight-loss',
            'fields' => ['source_promotion', 'employment_status', 'convertibility', 'client_rep', 'batch', 'gender', 'client_type', 'assigned_trainer'],
        ])

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-2.5">Client</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Measurements</th>
                        <th scope="col" class="px-5 py-2.5 text-right">First</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Latest</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Weight Change</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Body Fat</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Body Fat Change</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($clients as $row)
                        <tr>
                            <td class="px-5 py-3">
                                <a href="{{ route('gym.enquiries.edit', $row['client']) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $row['name'] }}</a>
                                <p class="text-xs text-slate-500">{{ $row['client']->code }} · {{ $row['client']->mobile }}</p>
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ $row['count'] }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ $kg($row['first_weight']) }}<p class="text-xs text-slate-500">{{ $row['first_on']?->format('d M Y') }}</p></td>
                            <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ $kg($row['last_weight']) }}<p class="text-xs text-slate-500">{{ $row['last_on']?->format('d M Y') }}</p></td>
                            <td @class(['px-5 py-3 text-right font-medium whitespace-nowrap tabular-nums', 'text-emerald-700' => ($row['weight_change'] ?? 0) < 0, 'text-rose-700' => ($row['weight_change'] ?? 0) > 0])>{{ $change($row['weight_change'], ' kg') }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ $percent($row['first_fat']) }} → {{ $percent($row['last_fat']) }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ $change($row['fat_change'], '%') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-500">No clients were measured in this date range.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($clients->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $clients->links() }}</div>
        @endif
    </section>
</x-analysis.page>
