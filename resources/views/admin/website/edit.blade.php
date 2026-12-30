@php
    $wideTypes = ['textarea', 'lines', 'image'];
    $items = old('items', $content['items'] ?? []);
    $itemsDefinition = $definition['items'] ?? null;
@endphp
<x-layouts.admin :title="'Website · '.$definition['label']">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><x-admin.icon name="chevron-right" class="size-3" /><a href="{{ route('admin.website.index') }}">Website</a><x-admin.icon name="chevron-right" class="size-3" /><span class="text-slate-700">{{ $definition['label'] }}</span></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $definition['label'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $definition['description'] }}</p>
        </div>
        <a href="{{ route('website.home').(isset($definition['anchor']) ? '#'.$definition['anchor'] : '') }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">View on Website</a>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <form method="POST" action="{{ route('admin.website.update', $key) }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf @method('PUT')

        @if ($definition['fields'])
            <section class="rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-base font-semibold text-slate-900">Content</h2></div>
                <div class="grid gap-x-5 gap-y-4 p-5 sm:grid-cols-2">
                    @foreach ($definition['fields'] as $name => $field)
                        @include('admin.website.partials.field', ['name' => $name, 'key' => $name, 'value' => $content[$name] ?? null, 'wide' => in_array($field['type'], $wideTypes, true)])
                    @endforeach
                </div>
            </section>
        @endif

        @if ($itemsDefinition)
            <section class="rounded-xl border border-slate-200 bg-white" data-repeater data-max="{{ $itemsDefinition['max'] }}" data-next="{{ count($items) }}">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ str($itemsDefinition['label'])->plural() }}</h2>
                        <p class="text-sm text-slate-500">Up to {{ $itemsDefinition['max'] }}. Use the arrows to change the order.</p>
                    </div>
                    <button type="button" data-repeater-add class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                        <x-admin.icon name="plus" class="size-4" /> Add {{ $itemsDefinition['label'] }}
                    </button>
                </div>
                @error('items')<p class="px-5 pt-4 text-sm text-rose-600">{{ $message }}</p>@enderror
                <div class="flex flex-col gap-4 p-5" data-repeater-list>
                    @foreach ($items as $index => $item)
                        @include('admin.website.partials.item', ['index' => $index, 'item' => $item])
                    @endforeach
                </div>
                <template>
                    @include('admin.website.partials.item', ['index' => '__INDEX__', 'item' => []])
                </template>
            </section>
        @endif

        <div class="flex flex-wrap gap-3">
            <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save {{ $definition['label'] }}</button>
            <a href="{{ route('admin.website.index') }}" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Website</a>
        </div>
    </form>
</x-layouts.admin>
