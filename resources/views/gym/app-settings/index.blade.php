@php
    use App\Support\AppSettingOptions;
    $headings = match($kind) {
        'gallery' => ['Image', 'Fitness Center Name', 'Action'],
        'banners' => ['Banner Name', 'No. of Order', 'Status', 'Category', 'Date', 'Action'],
        'services' => ['#', 'Name / Custom Name', 'Navigate To', 'Show in App', 'Banner', 'Action'],
        default => ['Icon', 'Item Name', 'No. of Order', 'Colour', 'Status', 'Date', 'Action'],
    };
    $selectable = $kind !== 'services';
    $buttonClass = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50';
@endphp
<x-layouts.admin :title="$definition[1]" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header><div class="flex flex-wrap items-center gap-3"><h1 class="text-2xl font-semibold text-slate-900">{{ $definition[1] }}</h1>@if($kind !== 'services')<x-admin.branch-scope :branch="$selectedBranch" />@endif</div>@if($kind !== 'services')<a href="{{ route('gym.app-settings.content.create', $kind) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Add {{ $definition[0] }}</a>@endif</x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <section class="rounded-xl border border-slate-200 bg-white">
        @if($kind === 'services')
            <div class="space-y-1 border-b border-slate-200 p-4 text-sm text-slate-600">
                <p>Services are the categories of the fitness center. Add or change them in <a href="{{ $serviceBranch ? route('gym.fitness-center.centers.edit', $serviceBranch) : route('gym.fitness-center.centers.index') }}" class="font-medium text-indigo-600">the fitness center's basic information</a>.</p>
                <p class="text-xs text-slate-500">Note: To use this feature, make sure your app version is 4.0.7 (27.04.26) or later. Also, ensure that the "Open the Services Listing Page" option is enabled in <a href="{{ route('gym.app-settings.settings.edit', 'permissions') }}" class="font-medium text-indigo-600">App On/Off Settings</a>.</p>
            </div>
        @endif
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            @if($kind === 'services')<x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$serviceBranch?->id" :placeholder="null" data-submit-unless="" />@endif
            <x-form.input name="search" label="Search" :value="request('search')" :placeholder="$kind === 'services' ? 'Search by name or custom name…' : 'Search'" class="min-w-48 flex-1" />
            @if($kind === 'banners')<x-form.select name="category" label="Category" :options="AppSettingOptions::CATEGORIES" :value="request('category')" />@endif
            <button class="{{ $buttonClass }}">Search</button><a href="{{ route('gym.app-settings.content.index', $kind === 'services' ? ['kind' => $kind, 'branch_id' => $serviceBranch?->id] : $kind) }}" class="py-2 text-sm text-indigo-600">Clear</a>
            @if($kind === 'services')<p class="ml-auto py-2 text-sm text-slate-500">{{ $items->total() }} {{ Str::plural('service', $items->total()) }} found</p>@endif
        </form>
        @if($selectable)
        <form id="bulk-form" method="POST" action="{{ route('gym.app-settings.content.bulk', $kind) }}" class="flex flex-wrap items-center gap-3 border-t border-slate-200 px-4 py-3">
            @csrf
            <span data-selected-count class="text-sm text-slate-500">0 selected</span>
            @if($kind !== 'gallery')
                <button name="action" value="activate" class="{{ $buttonClass }}">Activate</button>
                <button name="action" value="deactivate" data-confirm="Deactivate the selected items?" class="{{ $buttonClass }}">Deactivate</button>
            @endif
            <button name="action" value="delete" data-confirm="Delete the selected items? This cannot be undone." class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-600">Delete</button>
        </form>
        @endif
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>@if($selectable)<th scope="col" class="px-4 py-3"><input type="checkbox" data-select-all aria-label="Select all items" class="size-4 accent-indigo-600"></th>@endif @foreach($headings as $heading)<th scope="col" class="whitespace-nowrap px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr>
                        @if($selectable)<td class="px-4 py-4"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-form" data-select-row aria-label="Select {{ $item->name }}" class="size-4 accent-indigo-600"></td>@endif
                        @if($kind === 'gallery')
                            <td class="px-4 py-4">@include('gym.app-settings.thumbnail')</td><td class="px-4 py-4">{{ $item->branch->name }}</td>
                        @elseif($kind === 'services')
                            <td class="px-4 py-4"><span class="inline-flex min-w-7 justify-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums">{{ $item->ordering }}</span></td>
                            <td class="px-4 py-4 font-medium">{{ $item->name }}@if($item->data['custom_name'] ?? null)<p class="text-xs font-normal text-slate-500">{{ $item->data['custom_name'] }}</p>@endif</td>
                            <td class="px-4 py-4">{{ ['CLASS_LISTING' => 'Class Listing', 'MEMBERSHIP' => 'Membership Plans'][$item->data['destination'] ?? ''] ?? '—' }}</td>
                            <td class="px-4 py-4"><form method="POST" action="{{ route('gym.app-settings.content.bulk', $kind) }}">@csrf<input type="hidden" name="ids[]" value="{{ $item->id }}"><button name="action" value="{{ $item->is_active ? 'deactivate' : 'activate' }}" role="switch" aria-checked="{{ $item->is_active ? 'true' : 'false' }}" aria-label="Show {{ $item->name }} in App" @class(['relative inline-flex h-6 w-11 items-center rounded-full transition', 'bg-emerald-500' => $item->is_active, 'bg-slate-300' => ! $item->is_active])><span @class(['inline-block size-5 rounded-full bg-white shadow transition', 'translate-x-5' => $item->is_active, 'translate-x-0.5' => ! $item->is_active])></span></button></form></td>
                            <td class="px-4 py-4">@include('gym.app-settings.thumbnail')</td>
                        @else
                            @if($kind === 'banners')
                                <td class="px-4 py-4"><div class="flex items-center gap-3">@include('gym.app-settings.thumbnail')<span class="font-medium">{{ $item->name }}</span></div></td>
                            @else
                                <td class="px-4 py-4">@if($item->data['icon'] ?? null)<img src="{{ asset('images/app-icons/'.basename($item->data['icon'])) }}" alt="" class="size-9 object-contain">@else<span class="text-slate-400">—</span>@endif</td>
                                <td class="px-4 py-4 font-medium">{{ $item->name }}</td>
                            @endif
                            <td class="px-4 py-4 tabular-nums">{{ $item->ordering }}</td>
                            @if($kind !== 'banners')<td class="px-4 py-4"><span class="inline-flex items-center gap-2"><span class="size-4 rounded border border-slate-200" style="background-color: {{ preg_match('/^#[0-9a-fA-F]{6}$/', $item->data['color'] ?? '') ? $item->data['color'] : '#6366f1' }}"></span>{{ $item->data['color'] ?? '—' }}</span></td>@endif
                            <td class="px-4 py-4"><span @class(['rounded-full px-2.5 py-1 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $item->is_active, 'bg-slate-100 text-slate-500' => ! $item->is_active])>{{ $item->is_active ? 'Active' : 'Deactivated' }}</span></td>
                            @if($kind === 'banners')<td class="px-4 py-4">{{ implode(', ', $item->data['categories'] ?? []) ?: '—' }}</td>@endif
                            <td class="whitespace-nowrap px-4 py-4 text-slate-500">{{ $item->created_at->format('M d, Y') }}</td>
                        @endif
                        <td class="px-4 py-4"><div class="flex gap-3"><a href="{{ route('gym.app-settings.content.edit', [$kind, $item]) }}" class="font-medium text-indigo-600">Edit</a><form method="POST" action="{{ route('gym.app-settings.content.destroy', [$kind, $item]) }}">@csrf @method('DELETE')<button data-confirm="{{ $kind === 'services' ? 'Remove '.$item->name.' from this fitness center? The global category will not be deleted. Any custom image, banner, or name set here will be lost. This cannot be undone.' : 'Delete this '.strtolower($definition[0]).'?' }}" class="font-medium text-rose-600">{{ $kind === 'services' ? 'Remove' : 'Delete' }}</button></form></div></td>
                    </tr>
                @empty<tr><td colspan="{{ count($headings) + ($selectable ? 1 : 0) }}" class="px-6 py-14 text-center text-slate-500">{{ $kind === 'services' ? ($serviceBranch ? 'No services found. Add categories to this fitness center to list them here.' : 'Add a fitness center before managing services.') : 'No '.strtolower($definition[0]).' items found.' }}</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-200 p-4">{{ $items->links() }}</div>
    </section>
</x-layouts.admin>
