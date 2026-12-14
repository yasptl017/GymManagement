@props(['name', 'label', 'options' => [], 'required' => false, 'value' => null, 'hint' => null, 'placeholder' => 'Select...'])

@php
    $hasError = $errors->has($name);
    $selected = (string) old($name, $value);
@endphp

<x-form.field :name="$name" :label="$label" :required="$required" :hint="$hint" :class="$attributes->get('class')">
    <select
        id="{{ $name }}"
        name="{{ $name }}"
        @required($required)
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->except('class')->class([
            'w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 focus:ring-2 focus:outline-none',
            'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' => $hasError,
            'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20' => ! $hasError,
        ]) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</x-form.field>
