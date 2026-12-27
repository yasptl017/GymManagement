@php
    use App\Support\EnquiryOptions;

    $tabs = ['' => ['All', $counts['total']], 'active' => ['Active', $counts['active']], 'inactive' => ['Inactive', $counts['inactive']]];
    $timeErrors = $errors->hasAny(['checked_in_at', 'checked_out_at']);
    $buttonClass = 'rounded-lg border bg-white px-3 py-1.5 text-sm font-medium disabled:cursor-not-allowed disabled:opacity-50';
    $checkInStatus = fn ($profile): ?string => isset($checkedIn[$profile->user_id])
        ? 'In the gym since '.\Illuminate\Support\Carbon::parse($checkedIn[$profile->user_id])->format('j M, g:i A')
        : null;
    $migrateOptions = collect($trainers->items())->filter(fn ($profile) => $profile->isActive())->mapWithKeys(fn ($profile) => [$profile->user_id => $profile->user->name])->all();
@endphp

<x-layouts.admin title="My Trainers" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">My Trainers</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">My Trainers</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
        </div>
        <a href="{{ route('gym.trainers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add Trainer
        </a>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white">
        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1">
                @foreach ($tabs as $value => [$label, $count])
                    <a
                        href="{{ route('gym.trainers.index', array_filter(['status' => $value, 'search' => $search])) }}"
                        @class([
                            'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors',
                            'bg-white text-slate-900 shadow-sm' => $status === $value,
                            'text-slate-500 hover:text-slate-900' => $status !== $value,
                        ])
                    >{{ $label }} <span class="ml-0.5 text-xs text-slate-400 tabular-nums">{{ $count }}</span></a>
                @endforeach
            </div>

            <form action="{{ route('gym.trainers.index') }}" method="GET" class="relative sm:w-80">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <label for="trainer-search" class="sr-only">Search trainers</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input
                    id="trainer-search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by name, mobile number or email"
                    class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
            </form>
        </div>

        {{-- Bulk actions --}}
        <form id="bulk-form" method="POST" action="{{ route('gym.trainers.bulk') }}" novalidate class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="check_in" data-requires-selection disabled class="{{ $buttonClass }} border-indigo-200 text-indigo-700 hover:bg-indigo-50">Check In</button>
            <button type="submit" name="action" value="check_out" data-requires-selection disabled class="{{ $buttonClass }} border-indigo-200 text-indigo-700 hover:bg-indigo-50">Check Out</button>
            <button type="button" data-dialog-open="add-time-dialog" data-requires-selection disabled class="{{ $buttonClass }} inline-flex items-center gap-1.5 border-emerald-200 text-emerald-700 hover:bg-emerald-50">
                <x-admin.icon name="calendar" class="size-4" /> Add Time
            </button>
            <button type="submit" name="action" value="activate" data-requires-selection disabled class="{{ $buttonClass }} border-slate-300 text-slate-700 hover:bg-slate-50">Activate</button>
            <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected trainers?" disabled class="{{ $buttonClass }} border-rose-200 text-rose-600 hover:bg-rose-50">Deactivate</button>
            <button type="submit" name="action" value="star" data-requires-selection disabled class="{{ $buttonClass }} border-amber-200 text-amber-700 hover:bg-amber-50">Star Trainer</button>
            <button type="submit" name="action" value="unstar" data-requires-selection disabled class="{{ $buttonClass }} border-slate-300 text-slate-700 hover:bg-slate-50">Remove Star</button>
            <button type="button" data-dialog-open="migrate-dialog" data-requires-selection disabled class="{{ $buttonClass }} border-rose-200 text-rose-600 hover:bg-rose-50">Delete &amp; Migrate</button>
            @if (count($copyBranches) > 1)
                <button type="button" data-dialog-open="copy-dialog" data-requires-selection disabled class="{{ $buttonClass }} border-slate-300 text-slate-700 hover:bg-slate-50">Copy To Branch</button>
            @endif
            @if ($canImport)
                <a href="{{ route('gym.trainers.import') }}" class="{{ $buttonClass }} border-slate-300 text-slate-700 hover:bg-slate-50">Import Trainer</a>
            @endif

            @if (count($copyBranches) > 1)
                <dialog id="copy-dialog" @if ($errors->has('copy_branches') || $errors->has('copy_branches.*')) data-open-on-load @endif aria-labelledby="copy-title" class="m-auto w-full max-w-md rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <h2 id="copy-title" class="text-base font-semibold text-slate-900">Copy Trainer(s) To Branch</h2>
                        <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close"><x-admin.icon name="x" class="size-5" /></button>
                    </div>
                    <fieldset class="flex flex-col gap-2 p-5">
                        <legend class="mb-2 text-sm text-slate-500">Copy the <span data-selected-count>0</span> selected trainer(s) to one or more branches. They keep their own branch and also appear at these.</legend>
                        @foreach ($copyBranches as $branchId => $branchName)
                            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="copy_branches[]" value="{{ $branchId }}" class="size-4 rounded border-slate-300 accent-indigo-600"> {{ $branchName }}</label>
                        @endforeach
                        @error('copy_branches')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    </fieldset>
                    <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                        <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                        <button type="submit" name="action" value="copy" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Copy</button>
                    </div>
                </dialog>
            @endif

            <dialog id="migrate-dialog" @if ($errors->has('migrate_to')) data-open-on-load @endif aria-labelledby="migrate-title" class="m-auto w-full max-w-md rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 id="migrate-title" class="text-base font-semibold text-slate-900">Delete Trainer</h2>
                    <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close"><x-admin.icon name="x" class="size-5" /></button>
                </div>
                <div class="flex flex-col gap-4 p-5">
                    <p class="text-sm text-slate-500">The <span data-selected-count>0</span> selected trainer(s) leave your list and app. Their members, batches, programs, plans and subscriptions move to the trainer you pick; attendance and payroll history stay.</p>
                    <x-form.select name="migrate_to" label="Migrate to" :options="$migrateOptions" placeholder="Select trainer" required />
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                    <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="submit" name="action" value="delete_migrate" data-confirm="Delete the selected trainers and migrate their clients?" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500">Delete &amp; Migrate</button>
                </div>
            </dialog>

            {{-- Manual check in --}}
            <dialog id="add-time-dialog" @if ($timeErrors) data-open-on-load @endif aria-labelledby="add-time-title" class="m-auto w-full max-w-md rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 id="add-time-title" class="text-base font-semibold text-slate-900">Trainer Manual Check In</h2>
                    <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close">
                        <x-admin.icon name="x" class="size-5" />
                    </button>
                </div>
                <div class="flex flex-col gap-4 p-5">
                    <p class="text-sm text-slate-500">Add a check in and check out time for the <span data-selected-count>0</span> selected trainer(s).</p>
                    <x-form.input name="checked_in_at" label="Check in date and time" type="datetime-local" :max="now()->format('Y-m-d\TH:i')" required />
                    <x-form.input name="checked_out_at" label="Check out date and time" type="datetime-local" :max="now()->format('Y-m-d\TH:i')" required />
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                    <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="submit" name="action" value="add_time" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Confirm</button>
                </div>
            </dialog>
        </form>

        @if ($trainers->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="dumbbell" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No trainers found</p>
                <p class="text-sm text-slate-500">
                    @if ($search !== '' || $status !== '')
                        Try a different search, filter or branch.
                    @else
                        Add a trainer to get started.
                    @endif
                </p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto xl:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3">
                                <label class="sr-only" for="select-all">Select all</label>
                                <input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600">
                            </th>
                            <th scope="col" class="px-3 py-3">Trainer Name</th>
                            <th scope="col" class="px-3 py-3">Trainer Type</th>
                            <th scope="col" class="px-3 py-3">Check-in Status</th>
                            <th scope="col" class="px-3 py-3">Email</th>
                            <th scope="col" class="px-3 py-3">Phone No.</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                            <th scope="col" class="px-3 py-3">Star Trainer</th>
                            <th scope="col" class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($trainers as $profile)
                            @php($trainer = $profile->user)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <label class="sr-only" for="select-{{ $trainer->id }}">Select {{ $trainer->name }}</label>
                                    <input id="select-{{ $trainer->id }}" type="checkbox" name="ids[]" value="{{ $trainer->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        @include('gym.trainers.partials.avatar', ['size' => 'size-10 text-sm'])
                                        <div class="min-w-0">
                                            <a href="{{ route('gym.trainers.show', $trainer) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $trainer->name }}</a>
                                            <p class="text-xs text-slate-500">{{ EnquiryOptions::label('gender', $profile->gender) }}@if ($selectedBranch === null && $profile->branch) · {{ $profile->branch->name }}@endif</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <p class="text-slate-700">{{ $profile->employee_type_label }}</p>
                                    <x-admin.copy-code :code="$profile->code" class="mt-1" />
                                </td>
                                <td class="px-3 py-3 text-xs">
                                    @if ($since = $checkInStatus($profile))
                                        <span class="inline-flex items-center gap-1.5 font-medium text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span> {{ $since }}</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-slate-500"><x-admin.icon name="clock" class="size-3.5" /> Not present at the moment</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-slate-600">{{ $trainer->email }}</td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $profile->phone }}</td>
                                <td class="px-3 py-3">
                                    <span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $profile->isActive(), 'bg-rose-50 text-rose-700' => ! $profile->isActive()])>{{ $profile->isActive() ? 'Active' : 'Inactive' }}</span>
                                </td>
                                <td class="px-3 py-3">@if ($profile->is_star)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">★ Star</span>@else<span class="text-slate-400">—</span>@endif</td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-1.5">
                                        <a href="{{ route('gym.trainers.edit', $trainer) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"><x-admin.icon name="pencil" class="size-3.5" /> Edit</a>
                                        <a href="{{ route('gym.trainers.show', $trainer) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"><x-admin.icon name="eye" class="size-3.5" /> View</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 xl:hidden">
                @foreach ($trainers as $profile)
                    @php($trainer = $profile->user)
                    <li class="flex gap-3 p-4">
                        <div class="pt-2.5">
                            <label class="sr-only" for="select-card-{{ $trainer->id }}">Select {{ $trainer->name }}</label>
                            <input id="select-card-{{ $trainer->id }}" type="checkbox" name="ids[]" value="{{ $trainer->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                        </div>
                        @include('gym.trainers.partials.avatar', ['size' => 'size-10 text-sm'])
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('gym.trainers.show', $trainer) }}" class="truncate font-medium text-slate-900">{{ $trainer->name }}</a>
                                <span @class(['shrink-0 rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $profile->isActive(), 'bg-rose-50 text-rose-700' => ! $profile->isActive()])>{{ $profile->isActive() ? 'Active' : 'Inactive' }}</span>
                            </div>
                            <p class="text-xs text-slate-500">{{ $profile->employee_type_label }} · {{ $profile->code }} · {{ $profile->phone }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $trainer->email }}</p>
                            <p class="text-xs {{ $checkInStatus($profile) ? 'font-medium text-emerald-700' : 'text-slate-500' }}">{{ $checkInStatus($profile) ?? 'Not present at the moment' }}</p>
                            <div class="mt-1 flex gap-1.5">
                                <a href="{{ route('gym.trainers.edit', $trainer) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700">Edit</a>
                                <a href="{{ route('gym.trainers.show', $trainer) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700">View</a>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($trainers->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $trainers->links() }}
                </div>
            @endif
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            Total Trainers: {{ $counts['total'] }} · Active: {{ $counts['active'] }} · Inactive: {{ $counts['inactive'] }}
        </div>
    </section>
</x-layouts.admin>
