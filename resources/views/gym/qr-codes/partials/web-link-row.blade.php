@php
    $cell = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
    $prefix = "links[{$index}]";
@endphp

<tr data-web-link-row>
    <td class="px-3 py-2 align-top">
        <input type="checkbox" name="{{ $prefix }}[selected]" value="1" data-select-row aria-label="Select {{ $link['name'] ?: 'new link' }}" class="mt-2 size-4 rounded border-slate-300">
    </td>
    <td class="min-w-44 px-3 py-2 align-top">
        <label class="sr-only" for="link-{{ $index }}-name">Name</label>
        <input id="link-{{ $index }}-name" type="text" name="{{ $prefix }}[name]" value="{{ $link['name'] ?? '' }}" maxlength="100" required class="{{ $cell }}">
        <x-form.error :name="'links.'.$index.'.name'" class="mt-1" />
    </td>
    <td class="min-w-44 px-3 py-2 align-top">
        <label class="sr-only" for="link-{{ $index }}-type">Select Link Id</label>
        <select id="link-{{ $index }}-type" name="{{ $prefix }}[type]" class="{{ $cell }}">
            @foreach ($types as $value => $label)
                <option value="{{ $value }}" @selected(($link['type'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td class="min-w-40 px-3 py-2 align-top">
        <label class="sr-only" for="link-{{ $index }}-icon">Select Icon</label>
        <select id="link-{{ $index }}-icon" name="{{ $prefix }}[icon]" class="{{ $cell }}">
            @foreach ($icons as $value => $label)
                <option value="{{ $value }}" @selected(($link['icon'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td class="min-w-56 px-3 py-2 align-top">
        <label class="sr-only" for="link-{{ $index }}-url">Add Link Id</label>
        <input id="link-{{ $index }}-url" type="url" name="{{ $prefix }}[url]" value="{{ $link['url'] ?? '' }}" maxlength="2048" placeholder="https://" class="{{ $cell }}">
        <x-form.error :name="'links.'.$index.'.url'" class="mt-1" />
    </td>
    <td class="min-w-40 px-3 py-2 align-top">
        <label class="sr-only" for="link-{{ $index }}-visibility">Visibility</label>
        <select id="link-{{ $index }}-visibility" name="{{ $prefix }}[visibility]" class="{{ $cell }}">
            @foreach ($visibility as $value => $label)
                <option value="{{ $value }}" @selected(($link['visibility'] ?? 'BOTH') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td class="px-3 py-2 align-top whitespace-nowrap">
        <button type="button" data-web-link-move="up" class="rounded-md border border-slate-200 px-1.5 py-1 text-xs text-slate-600 hover:bg-slate-100" aria-label="Move up">↑</button>
        <button type="button" data-web-link-move="down" class="rounded-md border border-slate-200 px-1.5 py-1 text-xs text-slate-600 hover:bg-slate-100" aria-label="Move down">↓</button>
    </td>
</tr>
