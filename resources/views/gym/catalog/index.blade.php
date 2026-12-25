@php
    use App\Support\AccountOptions;
    use App\Support\CatalogOptions;
    $filters = $definition['filters'] ?? [];
    $buttonClass = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50';
    $hasPublic = isset($definition['fields']['is_public']);
    $badge = fn (string $text): string => match ($text) {
        'Active', 'Yes', 'Public', 'Paid', 'Credit', 'Collected', 'Delivered', 'Confirmed' => 'bg-emerald-50 text-emerald-700',
        'Inactive', 'No', 'Declined', 'Cancelled', 'Failed', 'Debit' => 'bg-rose-50 text-rose-700',
        'Pending' => 'bg-amber-50 text-amber-700',
        default => '',
    };
@endphp
<x-layouts.admin :title="$definition['heading']" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3"><h1 class="text-2xl font-semibold text-slate-900">{{ $definition['heading'] }}</h1><x-admin.branch-scope :branch="$selectedBranch" /></div>
        <div class="flex flex-wrap gap-3">
            @if(($definition['csv'] ?? false) && $items->total() > 0)<a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="{{ $buttonClass }}">Export to CSV</a>@endif
            <a href="{{ route('gym.catalog.create', $kind) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add {{ $definition['singular'] }}</a>
        </div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    @if($tabs !== [])
        <nav class="flex flex-wrap gap-2" aria-label="{{ $definition['heading'] }} tabs">
            @foreach($tabs as $key => $label)
                <a href="{{ route('gym.catalog.index', ['kind' => $kind, 'tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif @class(['rounded-lg px-4 py-2 text-sm font-medium', 'bg-indigo-600 text-white' => $tab === $key, 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $tab !== $key])>{{ $label }}{{ ($definition['tabs'] ?? '') === 'dates' || ($definition['tabs'] ?? '') === 'active' ? ' '.$definition['singular'].' List' : '' }}</a>
            @endforeach
        </nav>
    @endif
    @if($summary)
        <dl class="grid gap-3 sm:grid-cols-3 xl:grid-cols-5">
            @foreach(['Total Amount' => Number::format($summary['total'], 2), 'Pending Amount' => Number::format($summary['pending'], 2), 'Paid Amount' => Number::format($summary['received'], 2), 'Total Order Count' => $summary['orders'], 'Total Ordered Items' => $summary['items']] as $label => $figure)
                <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1 text-lg font-semibold tabular-nums text-slate-900">{{ $figure }}</dd></div>
            @endforeach
        </dl>
    @endif
    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            @if($tab)<input type="hidden" name="tab" value="{{ $tab }}">@endif
            <x-form.input name="search" label="Search" :value="request('search')" placeholder="Search" class="min-w-48 flex-1" />
            @if(in_array('body_part', $filters, true))<x-form.select name="body_part" label="Body Part" :options="CatalogOptions::BODY_PARTS" :value="request('body_part')" placeholder="Select Body part" />@endif
            @if(in_array('parent_id', $filters, true))
                @php($parentField = collect($definition['fields'])->firstWhere('type', 'parent'))
                <x-form.select name="parent_id" :label="$parentField['label']" :options="$parents[collect($definition['fields'])->search($parentField)] ?? []" :value="request('parent_id')" placeholder="All" />
            @endif
            @if(in_array('period', $filters, true))
                <x-form.select name="period" label="Period" :options="collect(AccountOptions::PERIODS)->mapWithKeys(fn (string $label, string $key): array => [$key => AccountOptions::periodLabel($key)])->all()" :value="request('period', 'All_Data')" :placeholder="null" />
                <div data-show-if="period=Custom" @class(['flex flex-wrap items-end gap-3', 'hidden' => request('period') !== 'Custom'])>
                    <x-form.input name="from" label="From" type="date" :value="request('from')" />
                    <x-form.input name="to" label="To" type="date" :value="request('to')" />
                </div>
            @endif
            @if(in_array('payment_type', $filters, true))<x-form.select name="payment_type" label="Payment Type" :options="CatalogOptions::PAYMENT_TYPES" :value="request('payment_type')" placeholder="Select Payment Type" />@endif
            @if(in_array('payment_status', $filters, true))<x-form.select name="payment_status" label="Payment Status" :options="CatalogOptions::PAYMENT_STATUSES" :value="request('payment_status')" placeholder="Select Payment Status" />@endif
            @if(in_array('status', $filters, true))<x-form.select name="status" label="Order Status" :options="CatalogOptions::ORDER_STATUSES" :value="request('status')" placeholder="Select Order Status" />@endif
            @if(in_array('created_by', $filters, true))<x-form.select name="created_by" label="Client Rep" :options="$employees" :value="request('created_by')" placeholder="Client Rep" />@endif
            <button class="{{ $buttonClass }}">Search</button><a href="{{ route('gym.catalog.index', $kind) }}" class="py-2 text-sm text-indigo-600">Clear</a>
        </form>
        @if(isset($definition['import']))
            <form method="POST" action="{{ route('gym.catalog.import', $kind) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 border-t border-slate-200 p-4">
                @csrf
                <x-form.select name="branch_id" label="Fitness Center" :options="$branchNames" :value="$selectedBranch?->id" :placeholder="null" required />
                <x-form.field name="file" label="Import Recipe (CSV)" hint="Header row: {{ implode(', ', $definition['import']) }}."><input id="file" type="file" name="file" accept=".csv,text/csv" required class="w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-indigo-600"></x-form.field>
                <button class="{{ $buttonClass }}">Import Recipe</button>
            </form>
        @endif
        <form id="bulk-form" method="POST" action="{{ route('gym.catalog.bulk', $kind) }}" class="flex flex-wrap items-center gap-3 border-t border-slate-200 px-4 py-3">
            @csrf
            <span data-selected-count class="text-sm text-slate-500">0 selected</span>
            @foreach(array_reverse($definition['actions'], true) as $action => $label)
                @if($action === 'delete')
                    <button name="action" value="delete" data-confirm="Delete the selected items? This cannot be undone." class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-600">{{ $label }}</button>
                @else
                    <button name="action" value="{{ $action }}" data-confirm="{{ $label }} the selected items?" class="{{ $buttonClass }}">{{ $label }}</button>
                @endif
            @endforeach
        </form>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                <th scope="col" class="px-4 py-3"><input type="checkbox" data-select-all aria-label="Select all items" class="size-4 accent-indigo-600"></th>
                @foreach(array_keys($definition['columns']) as $heading)<th scope="col" class="whitespace-nowrap px-4 py-3">{{ $heading }}</th>@endforeach
                <th scope="col" class="px-4 py-3">Action</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr>
                        <td class="px-4 py-4"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-form" data-select-row aria-label="Select {{ $item->name }}" class="size-4 accent-indigo-600"></td>
                        @foreach($definition['columns'] as $key)
                            @php($text = CatalogOptions::cell($item, $key, $branchNames))
                            <td @class(['px-4 py-4', 'font-medium text-slate-900' => $key === 'name', 'tabular-nums' => in_array($key, ['amount', 'balance', 'received_amount'], true)])>
                                @if($key === 'is_public')
                                    <form method="POST" action="{{ route('gym.catalog.bulk', $kind) }}">@csrf<input type="hidden" name="ids[]" value="{{ $item->id }}"><button name="action" value="{{ $item->is_public ? 'private' : 'public' }}" class="font-medium text-indigo-600">{{ $item->is_public ? 'Remove Public' : 'Make Public' }}</button></form>
                                @elseif($key === 'media_url' && $text !== 'N.A.')
                                    <a href="{{ $text }}" target="_blank" rel="noopener noreferrer" class="font-medium text-indigo-600">View Media</a>
                                @elseif($key === 'image' && $item->image_path)
                                    <img src="{{ route('gym.catalog.image', [$kind, $item]) }}" alt="" class="size-10 rounded object-cover">
                                @elseif($badge($text) !== '')
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $badge($text) }}">{{ $text }}</span>
                                @else
                                    {{ Str::limit($text, 80) }}
                                @endif
                            </td>
                        @endforeach
                        <td class="px-4 py-4"><div class="flex gap-3 whitespace-nowrap">
                            <a href="{{ route('gym.catalog.edit', [$kind, $item]) }}" class="font-medium text-indigo-600">Edit</a>
                            @if($definition['print'] ?? false)<a href="{{ route('gym.catalog.print', [$kind, $item]) }}" target="_blank" rel="noopener" class="font-medium text-indigo-600">Download PDF</a>@endif
                            <form method="POST" action="{{ route('gym.catalog.destroy', [$kind, $item]) }}">@csrf @method('DELETE')<button data-confirm="Delete this {{ strtolower($definition['singular']) }}? This cannot be undone." class="font-medium text-rose-600">Delete</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($definition['columns']) + 2 }}" class="px-6 py-14 text-center text-slate-500">No {{ strtolower(Str::plural($definition['singular'])) }} found.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-200 p-4">{{ $items->links() }}</div>
    </section>
    @if($general)
        <section class="rounded-xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-200 p-4 text-base font-semibold text-slate-900">General Exercise List</h2>
            <div class="overflow-x-auto"><table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>@foreach(['#', 'Exercise Image', 'Exercise Name', 'Exercise Type', 'Body Part.', 'Action'] as $heading)<th scope="col" class="px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($general as $exercise)
                        <tr>
                            <td class="px-4 py-4 tabular-nums">{{ $exercise->id }}</td>
                            <td class="px-4 py-4">@if($exercise->image_path)<img src="{{ route('gym.catalog.image', ['exercises', $exercise]) }}" alt="" class="size-10 rounded object-cover">@else<span class="text-slate-400">—</span>@endif</td>
                            <td class="px-4 py-4 font-medium">{{ $exercise->name }}</td>
                            <td class="px-4 py-4">{{ CatalogOptions::cell($exercise, 'exercise_type') }}</td>
                            <td class="px-4 py-4">{{ CatalogOptions::cell($exercise, 'body_part') }}</td>
                            <td class="px-4 py-4">@if($exercise->data['video_url'] ?? null)<a href="{{ $exercise->data['video_url'] }}" target="_blank" rel="noopener noreferrer" class="font-medium text-indigo-600">View</a>@else — @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">No general exercises yet.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <div class="border-t border-slate-200 p-4">{{ $general->links() }}</div>
        </section>
    @endif
</x-layouts.admin>
