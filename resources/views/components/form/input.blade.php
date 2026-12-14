@props(['name', 'label', 'type' => 'text', 'required' => false, 'value' => null, 'hint' => null])

@php
    $hasError = $errors->has($name);
    $describedBy = collect([$hint ? "{$name}-hint" : null, $hasError ? "{$name}-error" : null])->filter()->implode(' ');
@endphp

<x-form.field :name="$name" :label="$label" :required="$required" :hint="$hint" :class="$attributes->get('class')">
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @required($required)
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except('class')->class([
            'w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400',
            'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' => $hasError,
            'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20' => ! $hasError,
        ]) }}
    >
</x-form.field>
