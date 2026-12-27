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
    @php
        $singular = ['holidays' => 'Event', 'notices' => 'Notice', 'rules' => 'Rule'][$kind];
        $eventTypes = ['public' => 'PUBLIC HOLIDAY', 'government' => 'GOVERNMENT HOLIDAY', 'gym' => 'GYM HOLIDAY'];
        $buttonClass = 'rounded-lg border bg-white px-3 py-1.5 text-sm font-medium disabled:cursor-not-allowed disabled:opacity-50';
        $yesNo = fn (bool $value): string => $value ? 'Yes' : 'No';
    @endphp
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <form id="bulk-form" method="POST" action="{{ route('gym.fitness-center.announcements.bulk', $kind) }}" novalidate class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected items?" disabled class="{{ $buttonClass }} border-rose-200 text-rose-600 hover:bg-rose-50">Delete</button>
            <button type="submit" name="action" value="deactivate" data-requires-selection disabled class="{{ $buttonClass }} border-slate-300 text-slate-700 hover:bg-slate-50">Deactivate</button>
            <button type="submit" name="action" value="activate" data-requires-selection disabled class="{{ $buttonClass }} border-slate-300 text-slate-700 hover:bg-slate-50">Activate</button>
            @if ($kind !== 'rules')
                <button type="submit" name="action" value="notify" data-requires-selection disabled class="{{ $buttonClass }} border-indigo-200 text-indigo-700 hover:bg-indigo-50">Send Notification</button>
            @endif
            <a href="#editor" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-500">Add {{ $kind === 'holidays' ? 'Holiday' : $singular }}</a>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                    <th scope="col" class="w-10 p-4"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                    @if ($kind === 'holidays')
                        <th scope="col" class="p-4">Date</th><th scope="col" class="p-4">Event title</th><th scope="col" class="p-4">Event Type</th><th scope="col" class="p-4">Wish Text</th><th scope="col" class="p-4">Declared Holiday</th><th scope="col" class="p-4">Send Wish</th><th scope="col" class="p-4">Active</th>
                    @else
                        <th scope="col" class="p-4">{{ $singular }} title</th><th scope="col" class="p-4">Fitness Center</th><th scope="col" class="p-4">Status</th>
                    @endif
                    <th scope="col" class="p-4">Action</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr>
                            <td class="p-4"><label class="sr-only" for="select-{{ $item->id }}">Select {{ $item->title }}</label><input id="select-{{ $item->id }}" type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            @if ($kind === 'holidays')
                                <td class="p-4 whitespace-nowrap">{{ $item->event_at?->format('d M Y h:i A') }}</td>
                                <td class="p-4 font-medium">{{ $item->title }}<span class="block text-xs font-normal text-slate-500">{{ $item->branch->name }}</span></td>
                                <td class="p-4">{{ $eventTypes[$item->event_type] ?? '' }}</td>
                                <td class="max-w-xs p-4 whitespace-pre-line">{{ $item->description ?: 'N.A.' }}</td>
                                <td class="p-4">{{ $yesNo($item->is_holiday) }}</td>
                                <td class="p-4">{{ $yesNo($item->send_wish) }}</td>
                                <td class="p-4"><x-admin.status-badge :status="$item->is_active ? 'active' : 'inactive'" /></td>
                            @else
                                <td class="p-4 font-medium">{{ $item->title }}@if ($kind === 'notices')<span class="block text-xs font-normal text-slate-500">{{ ucfirst($item->audience) }}</span>@endif</td>
                                <td class="p-4">{{ $item->branch->name }}</td>
                                <td class="p-4"><x-admin.status-badge :status="$item->is_active ? 'active' : 'inactive'" /></td>
                            @endif
                            <td class="p-4"><div class="flex items-center gap-3">
                                <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.announcements.index', ['kind' => $kind, 'edit' => $item->id]) }}#editor">Edit</a>
                                <form method="POST" action="{{ route('gym.fitness-center.announcements.destroy', ['kind' => $kind, 'announcement' => $item]) }}" data-center-delete>
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600">Delete</button>
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="p-10 text-center text-slate-500">No {{ strtolower($title) }} found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $items->links() }}
    <form id="editor" method="POST" action="{{ $editing ? route('gym.fitness-center.announcements.update', ['kind' => $kind, 'announcement' => $editing]) : route('gym.fitness-center.announcements.store', $kind) }}" class="flex flex-col gap-4">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-form.section :title="($editing ? 'Edit ' : 'Add ').($kind === 'holidays' ? 'Holiday' : ($kind === 'notices' ? 'Notice' : 'Rule'))" description="Fields marked * are required." icon="document">
            @include('gym.fitness-center.partials.branch')
            <x-form.input name="title" :label="$singular.' title'" :value="$editing?->title" maxlength="200" required />
            <x-form.select name="is_active" label="Status" :options="[1 => 'Active', 0 => 'Inactive']" :value="(int) ($editing?->is_active ?? true)" :placeholder="null" required />
            @if ($kind === 'rules')
                <input type="hidden" name="audience" value="customer">
            @else
                <x-form.select name="audience" label="Category" :options="$kind === 'notices' ? ['customer' => 'Customer', 'trainer' => 'Trainer'] : ['customer' => 'Customer']" :value="$editing?->audience ?? 'customer'" :placeholder="null" required />
            @endif
            @if ($kind === 'holidays')
                <x-form.input name="event_at" label="Date & Time" type="datetime-local" :value="$editing?->event_at?->format('Y-m-d\TH:i')" required />
                <x-form.select name="event_type" label="Type" :options="$eventTypes" :value="$editing?->event_type ?? 'gym'" required />
                <x-form.select name="is_holiday" label="Declare Holiday?" :options="[1 => 'Yes', 0 => 'No']" :value="(int) ($editing?->is_holiday ?? true)" :placeholder="null" required />
                <x-form.select name="send_wish" label="Send Wish?" :options="[1 => 'Yes', 0 => 'No']" :value="(int) ($editing?->send_wish ?? false)" :placeholder="null" hint="Saves the preference; automated delivery requires a messaging integration." required />
            @endif
            <x-form.textarea name="description" :label="$kind === 'holidays' ? 'Wish Text' : $singular.' Description'" :value="$editing?->description" :required="$kind !== 'holidays'" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>
        <div class="flex gap-3">
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
            @if ($editing)<a href="{{ route('gym.fitness-center.announcements.index', $kind) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel Edit</a>@endif
        </div>
    </form>
</x-layouts.admin>
