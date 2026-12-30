{{-- One repeated item (feature, FAQ, testimonial...) in the website editor. Expects $index, $item and $itemsDefinition. --}}
<div class="rounded-lg border border-slate-200 bg-slate-50/60" data-repeater-item>
    <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-4 py-2">
        <span class="text-sm font-semibold text-slate-700">{{ $itemsDefinition['label'] }}</span>
        <div class="flex items-center gap-1">
            <button type="button" data-repeater-move="up" class="rounded-md px-2 py-1 text-slate-500 hover:bg-white hover:text-slate-800" aria-label="Move up">↑</button>
            <button type="button" data-repeater-move="down" class="rounded-md px-2 py-1 text-slate-500 hover:bg-white hover:text-slate-800" aria-label="Move down">↓</button>
            <button type="button" data-repeater-remove class="rounded-md px-2 py-1 text-sm font-medium text-rose-600 hover:bg-rose-50">Remove</button>
        </div>
    </div>
    <div class="grid gap-x-4 gap-y-3 p-4 sm:grid-cols-2">
        @foreach ($itemsDefinition['fields'] as $name => $field)
            @include('admin.website.partials.field', [
                'name' => "items[{$index}][{$name}]",
                'key' => "items.{$index}.{$name}",
                'value' => $item[$name] ?? null,
                'wide' => in_array($field['type'], ['textarea', 'lines'], true),
            ])
        @endforeach
    </div>
</div>
