@props(['name', 'label', 'required' => false, 'value' => null, 'hint' => null, 'rows' => 3])

@php
    $hasError = $errors->has($name);
@endphp

<x-form.field :name="$name" :label="$label" :required="$required" :hint="$hint" :class="$attributes->get('class')">
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->except('class')->class([
            'w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:outline-none',
            'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' => $hasError,
            'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20' => ! $hasError,
        ]) }}
    >{{ old($name, $value) }}</textarea>
</x-form.field>
