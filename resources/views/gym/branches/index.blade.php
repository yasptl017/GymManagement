<x-layouts.admin title="Branches" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Branches</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Branches</h1>
            <p class="mt-1 text-sm text-slate-500">All locations of {{ $gym->name }}.</p>
        </div>
        <div class="flex flex-wrap gap-2">
        <a href="{{ route('gym.branches.analysis') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50">
            <x-admin.icon name="chart" class="size-4" /> Branch Analysis
        </a>
        @if (app(\App\Support\BranchContext::class)->canAddBranches() && app(\App\Support\BranchContext::class)->branchLimitReached())
        <span class="text-sm text-amber-700">Branch limit of your software plan reached ({{ app(\App\Support\BranchContext::class)->branchLimit() }}). Contact support to upgrade.</span>
        @elseif (app(\App\Support\BranchContext::class)->canAddBranches())
        <a href="{{ route('gym.fitness-center.centers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add branch
        </a>
        @endif
        </div>
    </x-slot:header>

    @if ($branches->isEmpty())
        <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <x-admin.icon name="building" class="size-10 text-slate-300" />
            <p class="text-sm font-medium text-slate-900">No branches yet</p>
            <p class="text-sm text-slate-500">Add your first location to get started.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($branches as $item)
                @php($branch = $item['branch'])
                <article @class([
                    'flex flex-col gap-4 rounded-xl border bg-white p-5',
                    'border-indigo-300 ring-2 ring-indigo-500/20' => $selectedBranch?->is($branch),
                    'border-slate-200' => ! $selectedBranch?->is($branch),
                ])>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                <x-admin.icon name="building" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate font-semibold text-slate-900">{{ $branch->name }}</h2>
                                <p class="truncate text-xs text-slate-500">{{ $branch->address }}, {{ $branch->city }}</p>
                            </div>
                        </div>
                        <x-admin.status-badge :status="$branch->is_active ? 'active' : 'closed'" />
                    </div>

                    <dl class="grid grid-cols-3 gap-3 rounded-lg bg-slate-50 p-3 text-center">
                        <div>
                            <dt class="text-xs text-slate-500">Members</dt>
                            <dd class="text-lg font-semibold text-slate-900 tabular-nums">{{ number_format($item['members']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Trainers</dt>
                            <dd class="text-lg font-semibold text-slate-900 tabular-nums">{{ $item['trainers'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Today</dt>
                            <dd class="text-lg font-semibold text-slate-900 tabular-nums">{{ $item['check_ins'] }}</dd>
                        </div>
                    </dl>

                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm text-slate-500">{{ $branch->phone }}</span>
                        @if ($selectedBranch?->is($branch))
                            <span class="text-sm font-medium text-indigo-600">Current branch</span>
                        @else
                            <form method="POST" action="{{ route('gym.current-branch.update') }}">
                                @csrf
                                @method('PUT')
                                <button type="submit" name="branch_id" value="{{ $branch->id }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                    Switch to branch
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-layouts.admin>
