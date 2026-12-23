<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">Create and maintain announcements for your fitness centers.</p>
        </div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <x-admin.branch-scope :branch="$selectedBranch" />
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" :value="request('search')" placeholder="Title" />
        <x-form.select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="request('status')" placeholder="All statuses" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.announcements.index', $kind) }}">Reset</a>
    </form>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                <th class="p-4">Title</th><th class="p-4">Fitness Center</th><th class="p-4">Description</th>
                @if ($kind === 'holidays')<th class="p-4">Date & Type</th><th class="p-4">Holiday / Wish</th>@endif
                <th class="p-4">Status</th><th class="p-4">Action</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr>
                        <td class="p-4 font-medium">{{ $item->title }}<span class="block text-xs font-normal text-slate-500">{{ ucfirst($item->audience) }}</span></td>
                        <td class="p-4">{{ $item->branch->name }}</td><td class="max-w-sm p-4 whitespace-pre-line">{{ $item->description }}</td>
                        @if ($kind === 'holidays')
                            <td class="p-4">{{ $item->event_at?->format('d M Y H:i') }}<span class="block text-xs">{{ ucfirst($item->event_type) }} holiday</span></td>
                            <td class="p-4">{{ $item->is_holiday ? 'Closed' : 'Open' }} / {{ $item->send_wish ? 'Wish enabled' : 'No wish' }}</td>
                        @endif
                        <td class="p-4"><x-admin.status-badge :status="$item->is_active ? 'active' : 'inactive'" /></td>
                        <td class="p-4"><div class="flex items-center gap-3">
                            <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.announcements.index', ['kind' => $kind, 'edit' => $item->id]) }}#editor">Edit</a>
                            <form method="POST" action="{{ route('gym.fitness-center.announcements.destroy', ['kind' => $kind, 'announcement' => $item]) }}" data-center-delete>
                                @csrf @method('DELETE')
                                <button class="text-rose-600">Delete</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-10 text-center text-slate-500">No {{ strtolower($title) }} found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
    <form id="editor" method="POST" action="{{ $editing ? route('gym.fitness-center.announcements.update', ['kind' => $kind, 'announcement' => $editing]) : route('gym.fitness-center.announcements.store', $kind) }}" class="flex flex-col gap-4">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-form.section :title="($editing ? 'Edit ' : 'Add ').($kind === 'holidays' ? 'Holiday' : ($kind === 'notices' ? 'Notice' : 'Rule'))" description="Fields marked * are required." icon="document">
            @include('gym.fitness-center.partials.branch')
            <x-form.input name="title" label="Title" :value="$editing?->title" maxlength="200" required />
            <x-form.select name="is_active" label="Status" :options="[1 => 'Active', 0 => 'Inactive']" :value="(int) ($editing?->is_active ?? true)" :placeholder="null" required />
            <x-form.select name="audience" label="Category" :options="$kind === 'notices' ? ['customer' => 'Customer', 'trainer' => 'Trainer'] : ['customer' => 'Customer']" :value="$editing?->audience ?? 'customer'" :placeholder="null" required />
            @if ($kind === 'holidays')
                <x-form.input name="event_at" label="Date & Time" type="datetime-local" :value="$editing?->event_at?->format('Y-m-d\TH:i')" required />
                <x-form.select name="event_type" label="Holiday Type" :options="['public' => 'Public Holiday', 'government' => 'Government Holiday', 'gym' => 'Gym Holiday']" :value="$editing?->event_type ?? 'gym'" required />
                <x-form.select name="is_holiday" label="Declare Holiday?" :options="[1 => 'Yes', 0 => 'No']" :value="(int) ($editing?->is_holiday ?? true)" :placeholder="null" required />
                <x-form.select name="send_wish" label="Send Wish?" :options="[1 => 'Yes', 0 => 'No']" :value="(int) ($editing?->send_wish ?? false)" :placeholder="null" hint="Saves the preference; automated delivery requires a messaging integration." required />
            @endif
            <x-form.textarea name="description" :label="$kind === 'holidays' ? 'Wish Text' : 'Description'" :value="$editing?->description" :required="$kind !== 'holidays'" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>
        <div class="flex gap-3">
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
            @if ($editing)<a href="{{ route('gym.fitness-center.announcements.index', $kind) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel Edit</a>@endif
        </div>
    </form>
</x-layouts.admin>
