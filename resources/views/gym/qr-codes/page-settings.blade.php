@php
    $rows = old('links', $links);
@endphp

<x-layouts.admin title="Page Settings" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.qr-codes.index', ['branch_id' => $branch->id]) }}" class="hover:text-slate-700">QR Codes &amp; Links</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Page Settings</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Self Service Page Settings</h1>
            <p class="mt-1 text-sm text-slate-500">The buttons visitors of {{ $branch->name }} see after scanning the Self Service QR code, in this order. Buttons for paid users only are not shown on the web page.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($branches->count() > 1)
                <form method="GET" action="{{ route('gym.qr-codes.page-settings.edit') }}" class="flex items-center gap-2">
                    <label for="branch_id" class="sr-only">Fitness center</label>
                    <select id="branch_id" name="branch_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($branches as $item)
                            <option value="{{ $item->id }}" @selected($item->is($branch))>{{ $item->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Show</button>
                </form>
            @endif
            <a href="{{ route('site.self-service', $branch->publicCode()) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-admin.icon name="eye" class="size-4" /> Preview
            </a>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ route('gym.qr-codes.page-settings.update', ['branch_id' => $branch->id]) }}" class="rounded-xl border border-slate-200 bg-white" data-web-links>
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="border-b border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-10 px-3 py-3"><span class="sr-only">Select</span><input type="checkbox" data-select-all aria-label="Select all links" class="size-4 rounded border-slate-300"></th>
                        <th scope="col" class="px-3 py-3">Name</th>
                        <th scope="col" class="px-3 py-3">Select Link Id</th>
                        <th scope="col" class="px-3 py-3">Select Icon</th>
                        <th scope="col" class="px-3 py-3">Add Link Id</th>
                        <th scope="col" class="px-3 py-3">Visibility</th>
                        <th scope="col" class="w-20 px-3 py-3"><span class="sr-only">Order</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" data-web-link-rows>
                    @foreach ($rows as $index => $link)
                        @include('gym.qr-codes.partials.web-link-row', ['index' => $index, 'link' => $link])
                    @endforeach
                </tbody>
            </table>
        </div>

        <template data-web-link-template>
            @include('gym.qr-codes.partials.web-link-row', ['index' => '__INDEX__', 'link' => ['name' => '', 'type' => 'WEB', 'icon' => array_key_first($icons), 'url' => '', 'visibility' => 'BOTH']])
        </template>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-4">
            <button type="button" data-web-link-add class="inline-flex items-center gap-1.5 text-sm font-medium text-indigo-600 hover:text-indigo-500">
                <x-admin.icon name="plus" class="size-4" /> Add New Links
            </button>
            <div class="flex gap-2">
                <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Delete the selected links?" class="rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:opacity-40">Delete</button>
                <button type="submit" name="action" value="save" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
