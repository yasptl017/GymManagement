<x-layouts.admin title="My Fitness Centers" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">My Fitness Centers</h1>
            <p class="mt-1 text-sm text-slate-500">View and manage your gym locations, contact information, opening hours and billing details.</p>
        </div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex items-end gap-2">
            <x-form.input name="search" label="Search centers" :value="request('search')" placeholder="Fitness center name" />
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
            <a href="{{ route('gym.fitness-center.centers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
        </form>
        @if (app(\App\Support\BranchContext::class)->canAddBranches() && app(\App\Support\BranchContext::class)->branchLimitReached())
        <span class="text-sm text-amber-700">Branch limit of your software plan reached ({{ app(\App\Support\BranchContext::class)->branchLimit() }}). Contact support to upgrade.</span>
        @elseif (app(\App\Support\BranchContext::class)->canAddBranches())
        <a href="{{ route('gym.fitness-center.centers.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add Fitness Center</a>
        @endif
    </div>
    @php($buttonClass = 'rounded-lg border bg-white px-3 py-1.5 text-sm font-medium disabled:cursor-not-allowed disabled:opacity-50')
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <form id="bulk-form" method="POST" action="{{ route('gym.fitness-center.centers.bulk') }}" novalidate class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="activate" data-requires-selection disabled class="{{ $buttonClass }} border-slate-300 text-slate-700 hover:bg-slate-50">Activate</button>
            <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected fitness centers?" disabled class="{{ $buttonClass }} border-rose-200 text-rose-600 hover:bg-rose-50">Deactivate</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                    <th scope="col" class="w-10 p-4"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                    <th scope="col" class="p-4">Fitness Center Name</th><th scope="col" class="p-4">Services</th><th scope="col" class="p-4">Status</th><th scope="col" class="p-4">Address</th><th scope="col" class="p-4">Attendance Link</th><th scope="col" class="p-4">Action</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($branches as $branch)
                        @php($categories = is_array($branch->profile['categories'] ?? null) ? $branch->profile['categories'] : [])
                        <tr>
                            <td class="p-4"><label class="sr-only" for="select-{{ $branch->id }}">Select {{ $branch->name }}</label><input id="select-{{ $branch->id }}" type="checkbox" name="ids[]" value="{{ $branch->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            <td class="p-4"><p class="font-semibold text-slate-900">{{ $branch->name }}</p>@if (! empty($branch->profile['tagline']))<p class="text-xs text-slate-500">{{ $branch->profile['tagline'] }}</p>@endif
                                @if ($branch->loginUser)<p class="mt-1 text-xs text-slate-500">Own login: {{ $branch->loginUser->email }}@if ($branch->login_on_switch) · login on switch @endif</p>@endif</td>
                            <td class="max-w-xs p-4 text-slate-600">{{ $categories ? implode(', ', $categories) : 'N.A.' }}</td>
                            <td class="p-4"><x-admin.status-badge :status="$branch->is_active ? 'active' : 'inactive'" /></td>
                            <td class="max-w-xs p-4 text-slate-600">{{ $branch->address ?: 'N.A.' }}@if ($branch->city)<br>{{ $branch->city }}@endif</td>
                            <td class="p-4 text-slate-500">N.A.</td>
                            <td class="p-4"><div class="flex gap-3">
                                <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.centers.show', $branch) }}">View</a>
                                <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.centers.edit', $branch) }}">Edit</a>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-12 text-center text-slate-500">No fitness centers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $branches->links() }}

    @if ($privateBranches->isNotEmpty())
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Private Branches</h2>
                <p class="mt-1 text-sm text-slate-500">These branches keep their data to themselves. Open one from the branch switcher and sign in with its login.</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($privateBranches as $privateBranch)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
                        <span class="font-medium text-slate-900">{{ $privateBranch->name }}@if ($privateBranch->city)<span class="font-normal text-slate-500"> · {{ $privateBranch->city }}</span>@endif</span>
                        <span class="text-slate-500">{{ $privateBranch->loginUser?->email }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.admin>
