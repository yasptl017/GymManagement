{{-- One website content field. Expects $field (definition), $name (input name), $key (dot key for old() and errors), $value and $wide. --}}
@php
    $id = 'f-'.str_replace(['.', '_'], '-', $key);
    $old = old($key, is_array($value) ? implode("\n", $value) : $value);
    $hasError = $errors->has($key);
    $inputClass = 'w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:outline-none '.($hasError ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20');
    $required = ($field['required'] ?? false) && ! str_contains($key, '__INDEX__');
@endphp
<div @class(['flex flex-col gap-1.5', 'sm:col-span-2' => $wide])>
    <label for="{{ $id }}" class="text-sm font-medium text-slate-700">{{ $field['label'] }}@if ($field['required'] ?? false) <span class="text-rose-500">*</span>@endif</label>
    @switch($field['type'])
        @case('textarea')
        @case('lines')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $field['type'] === 'lines' ? 4 : 3 }}" @if ($field['type'] === 'textarea') maxlength="{{ $field['max'] ?? 1000 }}" @endif @required($required) class="{{ $inputClass }}">{{ $old }}</textarea>
            @break
        @case('icon')
            <select id="{{ $id }}" name="{{ $name }}" class="{{ $inputClass }}">
                @foreach ($icons as $icon)
                    <option value="{{ $icon }}" @selected($old === $icon)>{{ str($icon)->replace('-', ' ')->title() }}</option>
                @endforeach
            </select>
            @break
        @case('plan')
            <select id="{{ $id }}" name="{{ $name }}" class="{{ $inputClass }}">
                <option value="">Automatic (the middle plan when there are 3 or more)</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected((string) $old === (string) $plan->id)>{{ $plan->name }}{{ $plan->is_active ? '' : ' (not on sale)' }}</option>
                @endforeach
            </select>
            @break
        @case('image')
            @php($url = \App\Support\WebsiteContent::imageUrl($value))
            @if ($url)
                <div class="flex items-center gap-3">
                    <img src="{{ $url }}" alt="" class="h-16 w-24 rounded-lg border border-slate-200 object-cover">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_images[]" value="{{ $name }}" class="size-4 rounded border-slate-300 accent-rose-600"> Remove image</label>
                </div>
            @endif
            <input id="{{ $id }}" name="{{ $name }}" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
            @break
        @default
            <input id="{{ $id }}" name="{{ $name }}" type="{{ $field['type'] === 'url' ? 'url' : ($field['type'] === 'email' ? 'email' : 'text') }}" value="{{ $old }}" maxlength="{{ $field['max'] ?? 255 }}" @required($required) class="{{ $inputClass }}">
    @endswitch
    @if ($field['hint'] ?? null)
        <p class="text-xs text-slate-500">{{ $field['hint'] }}</p>
    @endif
    @if ($field['type'] === 'image')
        <p class="text-xs text-slate-500">JPG, PNG or WebP, up to 4 MB.</p>
    @endif
    @error($key)
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
