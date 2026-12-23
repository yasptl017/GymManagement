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
        <a href="{{ route('gym.fitness-center.centers.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add Fitness Center</a>
    </div>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                <th class="p-4">Fitness Center Name</th><th class="p-4">Services</th><th class="p-4">Status</th><th class="p-4">Address</th><th class="p-4">Action</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($branches as $branch)
                    <tr>
                        <td class="p-4"><p class="font-semibold text-slate-900">{{ $branch->name }}</p><p class="text-xs text-slate-500">{{ $branch->phone }}</p></td>
                        <td class="max-w-xs p-4 text-slate-600">{{ $branch->profile['services'] ?? '?' }}</td>
                        <td class="p-4"><x-admin.status-badge :status="$branch->is_active ? 'active' : 'inactive'" /></td>
                        <td class="p-4 text-slate-600">{{ $branch->address }}<br>{{ $branch->city }}</td>
                        <td class="p-4"><div class="flex gap-3">
                            <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.centers.show', $branch) }}">View</a>
                            <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.centers.edit', $branch) }}">Edit</a>
                            <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.settings.edit', ['page' => 'settings', 'branch_id' => $branch->id]) }}">Settings</a>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-12 text-center text-slate-500">No fitness centers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $branches->links() }}
</x-layouts.admin>
