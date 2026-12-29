<div class="relative" data-dropdown>
    <button
        type="button"
        data-dropdown-trigger
        aria-expanded="false"
        aria-haspopup="true"
        class="flex max-w-44 items-center gap-2 rounded-lg border border-slate-200 bg-white py-1.5 pr-2 pl-2.5 text-left shadow-xs transition-colors hover:border-slate-300 hover:bg-slate-50 sm:max-w-60"
    >
        <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-indigo-50 text-indigo-600">
            <x-admin.icon name="building" class="size-4" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="hidden text-[11px] leading-none text-slate-500 sm:block">Branch</span>
            <span class="block truncate text-sm font-medium text-slate-900">{{ $selected?->name ?? 'All branches' }}</span>
        </span>
        <x-admin.icon name="chevron-down" class="size-4 text-slate-400" />
    </button>

    <div data-dropdown-menu class="absolute left-0 mt-2 hidden w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
        <p class="px-3 py-2 text-xs font-semibold tracking-wider text-slate-400 uppercase">Switch branch</p>

        <form method="POST" action="{{ route('gym.current-branch.update') }}" class="flex flex-col gap-0.5">
            @csrf
            @method('PUT')

            <button
                type="submit"
                name="branch_id"
                value=""
                @class([
                    'flex w-full items-center gap-3 rounded-md px-3 py-2 text-left text-sm',
                    'bg-indigo-50 text-indigo-700' => $selected === null,
                    'text-slate-700 hover:bg-slate-100' => $selected !== null,
                ])
            >
                <x-admin.icon name="building" class="size-4 opacity-70" />
                <span class="flex-1">
                    <span class="block font-medium">All branches</span>
                    <span class="block text-xs text-slate-500">{{ $branches->count() }} {{ Str::plural('location', $branches->count()) }}</span>
                </span>
                @if ($selected === null)
                    <span class="size-2 rounded-full bg-indigo-600"></span>
                @endif
            </button>

            @foreach ($branches->reject(fn ($branch) => $loginTargets->contains('id', $branch->id)) as $branch)
                <button
                    type="submit"
                    name="branch_id"
                    value="{{ $branch->id }}"
                    @class([
                        'flex w-full items-center gap-3 rounded-md px-3 py-2 text-left text-sm',
                        'bg-indigo-50 text-indigo-700' => $selected?->is($branch),
                        'text-slate-700 hover:bg-slate-100' => ! $selected?->is($branch),
                    ])
                >
                    <x-admin.icon name="home" class="size-4 opacity-70" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium">{{ $branch->name }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ $branch->city }}@unless ($branch->is_active) · Closed @endunless</span>
                    </span>
                    @if ($selected?->is($branch))
                        <span class="size-2 rounded-full bg-indigo-600"></span>
                    @endif
                </button>
            @endforeach

            @if ($loginTargets->isNotEmpty())
                <p class="mt-1 border-t border-slate-100 px-3 pt-2.5 pb-1 text-xs font-semibold tracking-wider text-slate-400 uppercase">Separate login</p>
                @foreach ($loginTargets as $branch)
                    <button
                        type="submit"
                        name="branch_id"
                        value="{{ $branch->id }}"
                        data-confirm="You will be signed out. Sign in with the {{ $branch->name }} login to open it."
                        class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-100"
                    >
                        <x-admin.icon name="lock" class="size-4 opacity-70" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ $branch->name }}</span>
                            <span class="block truncate text-xs text-slate-500">Sign in to switch</span>
                        </span>
                    </button>
                @endforeach
            @endif
        </form>

        <a href="{{ route('gym.branches.index') }}" class="mt-1 flex items-center gap-2 border-t border-slate-100 px-3 pt-2.5 pb-1.5 text-sm font-medium text-indigo-600 hover:text-indigo-500">
            <x-admin.icon name="settings" class="size-4" /> Manage branches
        </a>
    </div>
</div>
