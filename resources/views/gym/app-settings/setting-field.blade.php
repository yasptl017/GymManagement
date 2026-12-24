@if($field['type'] === 'boolean')
    <fieldset aria-label="{{ $field['label'] }}" class="flex flex-wrap gap-4">
        @foreach([1 => 'Yes', 0 => 'No'] as $value => $label)
            <label class="inline-flex items-center gap-2"><input type="radio" name="{{ $name }}" value="{{ $value }}" @checked((int) $current($name, $field['default'] ?? false) === $value) class="accent-indigo-600">{{ $label }}</label>
        @endforeach
    </fieldset>
@elseif($field['type'] === 'select')
    <select name="{{ $name }}" aria-label="{{ $field['label'] }}" class="w-full max-w-sm rounded-lg border border-slate-300 px-3 py-2">
        @foreach($field['options'] as $value => $label)<option value="{{ $value }}" @selected($current($name, array_key_first($field['options'])) === $value)>{{ $label }}</option>@endforeach
    </select>
@elseif($field['type'] === 'file')
    @if($values[$name] ?? null)<img src="{{ route('gym.app-settings.settings.image', ['page' => $page, 'field' => $name, 'branch_id' => $branch->id]) }}" alt="{{ $field['label'] }}" class="mb-3 h-24 max-w-full rounded-lg object-contain">@endif
    <input type="file" name="{{ $name }}" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="{{ $field['label'] }}" class="w-full text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-600">
    <p class="mt-1 text-xs text-slate-400">JPG, PNG, WebP or GIF. Maximum 5 MB. Leave empty to keep the current image.</p>
@elseif($field['type'] === 'textarea')
    <textarea name="{{ $name }}" rows="8" maxlength="20000" aria-label="{{ $field['label'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">{{ $current($name) }}</textarea>
@else
    <input name="{{ $name }}" type="{{ $field['type'] }}" value="{{ $current($name) }}" placeholder="{{ $field['placeholder'] ?? '' }}" aria-label="{{ $field['label'] }}" class="w-full max-w-lg rounded-lg border border-slate-300 px-3 py-2">
@endif
@if(($field['hint'] ?? null) && in_array($field['type'], ['select', 'textarea'], true))<p class="mt-2 text-xs text-slate-500">{{ $field['hint'] }}</p>@endif
<x-form.error :name="$name" />
