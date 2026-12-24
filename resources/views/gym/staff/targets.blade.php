@php
    use App\Support\StaffOptions;

    $value = fn (string $key, mixed $default = null): mixed => old($key, $default);
    $levels = old('levels', $editing?->levels ?? []);
    $months = array_map('intval', (array) old('months', $editing ? [$editing->month] : [(int) now()->month]));
    $year = (int) now()->year;
    $amount = fn (?string $target): string => $target === null ? '—' : number_format((float) $target, 2);
    $buttonClass = 'rounded-lg border bg-white px-3 py-1.5 text-sm font-medium disabled:cursor-not-allowed disabled:opacity-50';
@endphp

<x-layouts.admin title="Staff/Trainer Target Info" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Staff/Trainer Target</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Staff/Trainer Target Info</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
        </div>
        <a href="#editor" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add Target
        </a>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <form method="GET" action="{{ route('gym.staff.targets.index') }}" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Search by Name or ID" />
        <x-form.select name="employee" label="Staff/Trainer" :options="$employees->pluck('name', 'id')->all()" :value="$filters['employee'] ?? null" placeholder="Select Staff/Trainer" />
        <x-form.select name="month" label="Month" :options="array_map('strtoupper', StaffOptions::MONTHS)" :value="$filters['month'] ?? null" placeholder="All Months" />
        <x-form.select name="for_year" label="Year" :options="array_combine($years = range($year - 2, $year + 1), $years)" :value="$filters['for_year'] ?? null" placeholder="All Years" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
        <a href="{{ route('gym.staff.targets.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
    </form>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <form id="bulk-form" method="POST" action="{{ route('gym.staff.targets.bulk') }}" novalidate class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected targets?" disabled class="{{ $buttonClass }} border-rose-200 text-rose-600 hover:bg-rose-50">Delete</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                        <th scope="col" class="px-3 py-3">Staff/Trainer Name</th>
                        @for ($level = 1; $level <= 5; $level++)
                            <th scope="col" class="px-3 py-3 text-right">Target {{ $level }}</th>
                        @endfor
                        <th scope="col" class="px-3 py-3">Target Month/Year</th>
                        <th scope="col" class="px-3 py-3">Assigned Date</th>
                        <th scope="col" class="px-3 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($targets as $target)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><label class="sr-only" for="select-{{ $target->id }}">Select target</label><input id="select-{{ $target->id }}" type="checkbox" name="ids[]" value="{{ $target->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            <td class="px-3 py-3">
                                <p class="font-medium text-slate-900">{{ $target->user->name }}</p>
                                <p class="text-xs text-slate-500">{{ StaffOptions::TARGET_TYPES[$target->target_type] ?? $target->target_type }} · {{ StaffOptions::COMMISSION_TYPES[$target->commission_type] ?? '' }}@if ($selectedBranch === null) · {{ $target->branch->name }}@endif</p>
                            </td>
                            @for ($level = 0; $level < 5; $level++)
                                <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums">
                                    {{ $amount($target->levels[$level]['target'] ?? null) }}
                                    @if (isset($target->levels[$level]) && (float) $target->levels[$level]['commission'] > 0)
                                        <span class="block text-xs text-slate-500">{{ $target->commission_type === 'PC' ? rtrim(rtrim($target->levels[$level]['commission'], '0'), '.').'%' : number_format((float) $target->levels[$level]['commission'], 2) }}</span>
                                    @endif
                                </td>
                            @endfor
                            <td class="px-3 py-3 whitespace-nowrap">{{ StaffOptions::MONTHS[$target->month] }} {{ $target->year }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $target->created_at->format('j M Y') }}</td>
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-3">
                                    <a class="font-medium text-indigo-600" href="{{ route('gym.staff.targets.index', ['edit' => $target->id]) }}#editor">Edit</a>
                                    <form method="POST" action="{{ route('gym.staff.targets.destroy', $target) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-rose-600" data-confirm="Are you sure you want to delete this target?">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-6 py-12 text-center text-slate-500">No targets assigned yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($targets->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $targets->links() }}</div>
        @endif
    </section>

    <form id="editor" method="POST" action="{{ $editing ? route('gym.staff.targets.update', $editing) : route('gym.staff.targets.store') }}" class="flex scroll-mt-24 flex-col gap-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <x-form.section :title="$editing ? 'Edit Target' : 'Assign Target'" description="Assign Target to Staff/Trainer. Enter the target amounts in ascending order." icon="chart">
            @include('gym.fitness-center.partials.branch')
            <x-form.select name="user_id" label="Select Staff/Trainer" :options="$employees->pluck('name', 'id')->all()" :value="$editing?->user_id" placeholder="Select Staff/Trainer" required />
            <x-form.select name="year" label="Target Year" :options="array_combine($years, $years)" :value="$editing?->year ?? $year" :placeholder="null" required />
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Target Month <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (StaffOptions::MONTHS as $number => $monthName)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700">
                            <input type="{{ $editing ? 'radio' : 'checkbox' }}" name="months[]" value="{{ $number }}" @checked(in_array($number, $months, true)) class="accent-indigo-600">
                            {{ Str::substr($monthName, 0, 3) }}
                        </label>
                    @endforeach
                </div>
                @if (! $editing)
                    <p class="text-xs text-slate-500">Tick several months to assign the same target to each of them.</p>
                @endif
                <x-form.error name="months" />
            </fieldset>
            <x-form.select name="target_type" label="Target Type" :options="StaffOptions::TARGET_TYPES" :value="$editing?->target_type" placeholder="Select Target Type" required />
            <x-form.select name="commission_type" label="Commission Type" :options="StaffOptions::COMMISSION_TYPES" :value="$editing?->commission_type" placeholder="Select Commission Type" required />
            <div class="grid grid-cols-1 gap-x-5 gap-y-3 sm:col-span-2 sm:grid-cols-2 xl:col-span-3">
                @for ($level = 0; $level < 5; $level++)
                    <x-form.field :name="'levels.'.$level.'.target'" :label="'Target '.($level + 1)" :for="'target-'.$level" :required="$level === 0">
                        <div class="flex gap-2">
                            <input id="target-{{ $level }}" type="number" min="0.01" step="0.01" name="levels[{{ $level }}][target]" value="{{ $levels[$level]['target'] ?? '' }}" placeholder="Target {{ $level + 1 }}" @required($level === 0) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            <label for="commission-{{ $level }}" class="sr-only">Commission for target {{ $level + 1 }}</label>
                            <input id="commission-{{ $level }}" type="number" min="0" step="0.01" name="levels[{{ $level }}][commission]" value="{{ $levels[$level]['commission'] ?? '' }}" placeholder="Commission e.g. 123" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                        </div>
                    </x-form.field>
                @endfor
            </div>
        </x-form.section>
        <div class="flex gap-3">
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ $editing ? 'Save Target' : 'Add Target' }}</button>
            @if ($editing)
                <a href="{{ route('gym.staff.targets.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel Edit</a>
            @endif
        </div>
    </form>
</x-layouts.admin>
