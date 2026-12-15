{{-- A Yes / No radio pair. Expects $name, $label and $values; old input may be "1"/"0" or a boolean. --}}
@php
    $isYes = filter_var(old($name, $values[$name] ?? false), FILTER_VALIDATE_BOOLEAN);
@endphp

<fieldset class="flex flex-col gap-1.5">
    <legend class="mb-1.5 text-sm font-medium text-slate-700">{{ $label }}</legend>
    <div class="flex flex-wrap gap-2">
        @foreach (['1' => 'Yes', '0' => 'No'] as $optionValue => $optionLabel)
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700">
                <input type="radio" name="{{ $name }}" value="{{ $optionValue }}" @checked($isYes === ((string) $optionValue === '1')) class="accent-indigo-600">
                {{ $optionLabel }}
            </label>
        @endforeach
    </div>
    <x-form.error :name="$name" />
</fieldset>
