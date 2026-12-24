@php
    use App\Support\AppSettingOptions;
    $headings = match($kind) {
        'gallery' => ['Image', 'Fitness Center Name', 'Action'],
        'banners' => ['Banner Name', 'No. of Order', 'Status', 'Category', 'Date', 'Action'],
        'services' => ['#', 'Name / Custom Name', 'Navigate To', 'Show in App', 'Banner', 'Action'],
        default => ['Item Name', 'No. of Order', 'Colour', 'Status', 'Date', 'Action'],
    };
    $buttonClass = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50';
@endphp
<x-layouts.admin :title="$definition[1]" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header><div class="flex flex-wrap items-center gap-3"><h1 class="text-2xl font-semibold text-slate-900">{{ $definition[1] }}</h1><x-admin.branch-scope :branch="$selectedBranch" /></div><a href="{{ route('gym.app-settings.content.create', $kind) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Create {{ $definition[0] }}</a></x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            <x-form.input name="search" label="Search" :value="request('search')" :placeholder="$kind === 'services' ? 'Search by name or custom name?' : 'Search'" class="min-w-48 flex-1" />
            @if($kind === 'banners')<x-form.select name="category" label="Category" :options="AppSettingOptions::CATEGORIES" :value="request('category')" />@endif
            <button class="{{ $buttonClass }}">Search</button><a href="{{ route('gym.app-settings.content.index', $kind) }}" class="py-2 text-sm text-indigo-600">Clear</a>
        </form>
        <form id="bulk-form" method="POST" action="{{ route('gym.app-settings.content.bulk', $kind) }}" class="flex flex-wrap items-center gap-3 border-t border-slate-200 px-4 py-3">
            @csrf
            <span data-selected-count class="text-sm text-slate-500">0 selected</span>
            @if($kind !== 'gallery')
                <button name="action" value="activate" class="{{ $buttonClass }}">Activate</button>
                <button name="action" value="deactivate" data-confirm="Deactivate the selected items?" class="{{ $buttonClass }}">Deactivate</button>
            @endif
            <button name="action" value="delete" data-confirm="Delete the selected items? This cannot be undone." class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-600">Delete</button>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th scope="col" class="px-4 py-3"><input type="checkbox" data-select-all aria-label="Select all items" class="size-4 accent-indigo-600"></th>@foreach($headings as $heading)<th scope="col" class="whitespace-nowrap px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr>
                        <td class="px-4 py-4"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-form" data-select-row aria-label="Select {{ $item->name }}" class="size-4 accent-indigo-600"></td>
                        @if($kind === 'gallery')
                            <td class="px-4 py-4">@include('gym.app-settings.thumbnail')</td><td class="px-4 py-4">{{ $item->branch->name }}</td>
                        @elseif($kind === 'services')
                            <td class="px-4 py-4">{{ $items->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-4 font-medium">{{ $item->name }}@if($item->data['custom_name'] ?? null)<p class="text-xs font-normal text-slate-500">{{ $item->data['custom_name'] }}</p>@endif</td>
                            <td class="px-4 py-4">{{ ['CLASS_LISTING' => 'Class Listing', 'MEMBERSHIP' => 'Membership Plans'][$item->data['destination'] ?? ''] ?? '?' }}</td>
                            <td class="px-4 py-4">{{ $item->is_active ? 'Yes' : 'No' }}</td>
                            <td class="px-4 py-4">@include('gym.app-settings.thumbnail')</td>
                        @else
                            <td class="px-4 py-4"><div class="flex items-center gap-3">@if($kind === 'banners')@include('gym.app-settings.thumbnail')@elseif($item->data['icon'] ?? null)<img src="{{ asset('images/app-icons/'.basename($item->data['icon'])) }}" alt="" class="size-9 object-contain">@endif<span class="font-medium">{{ $item->name }}</span></div></td>
                            <td class="px-4 py-4 tabular-nums">{{ $item->ordering }}</td>
                            @if($kind !== 'banners')<td class="px-4 py-4"><span class="inline-flex items-center gap-2"><span class="size-4 rounded border border-slate-200" style="background-color: {{ preg_match('/^#[0-9a-fA-F]{6}$/', $item->data['color'] ?? '') ? $item->data['color'] : '#6366f1' }}"></span>{{ $item->data['color'] ?? '?' }}</span></td>@endif
                            <td class="px-4 py-4"><span @class(['rounded-full px-2.5 py-1 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $item->is_active, 'bg-slate-100 text-slate-500' => ! $item->is_active])>{{ $item->is_active ? 'Active' : 'Inactive' }}</span></td>
                            @if($kind === 'banners')<td class="px-4 py-4">{{ implode(', ', $item->data['categories'] ?? []) ?: '?' }}</td>@endif
                            <td class="whitespace-nowrap px-4 py-4 text-slate-500">{{ $item->created_at->format('d M Y') }}</td>
                        @endif
                        <td class="px-4 py-4"><div class="flex gap-3"><a href="{{ route('gym.app-settings.content.edit', [$kind, $item]) }}" class="font-medium text-indigo-600">Edit</a><form method="POST" action="{{ route('gym.app-settings.content.destroy', [$kind, $item]) }}">@csrf @method('DELETE')<button data-confirm="Delete this {{ strtolower($definition[0]) }}?" class="font-medium text-rose-600">Delete</button></form></div></td>
                    </tr>
                @empty<tr><td colspan="{{ count($headings) + 1 }}" class="px-6 py-14 text-center text-slate-500">No {{ strtolower($definition[0]) }} items found.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-200 p-4">{{ $items->links() }}</div>
    </section>
</x-layouts.admin>
