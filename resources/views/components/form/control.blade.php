@props(['name', 'type' => 'text', 'value' => null])

@php
    $hasError = $errors->has($name);
@endphp

<input
    id="{{ $attributes->get('id', $name) }}"
    name="{{ $name }}"
    type="{{ $type }}"
    value="{{ old($name, $value) }}"
    @if ($hasError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
    {{ $attributes->except('id')->class([
        'w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400',
        'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' => $hasError,
        'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20' => ! $hasError,
    ]) }}
>
