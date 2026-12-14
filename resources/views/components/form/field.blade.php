@props(['name', 'label', 'required' => false, 'hint' => null, 'for' => null])

<div {{ $attributes->class(['flex flex-col gap-1.5']) }}>
    <label for="{{ $for ?? $name }}" class="text-sm font-medium text-slate-700">
        {{ $label }}
        @if ($required)
            <span class="text-rose-500" aria-hidden="true">*</span>
        @endif
    </label>

    {{ $slot }}

    @if ($hint)
        <p id="{{ $name }}-hint" class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
