{{--
    A phone number with its country code joined in one box: [ +91 | 9876543210 ].
    Extra attributes (placeholder, data-*, disabled, required) go on the number input.
--}}
@props(['name', 'codeName', 'value' => null, 'codeValue' => null, 'codeLabel' => 'Country code'])

@php
    $hasError = $errors->has($name) || $errors->has($codeName);
    $describedBy = collect([$errors->has($name) ? "{$name}-error" : null, $errors->has($codeName) ? "{$codeName}-error" : null])->filter()->implode(' ');
@endphp

<div @class([
    'flex w-full overflow-hidden rounded-lg border bg-white focus-within:ring-2 has-disabled:bg-slate-100',
    'border-rose-300 focus-within:border-rose-500 focus-within:ring-rose-500/20' => $hasError,
    'border-slate-300 focus-within:border-indigo-500 focus-within:ring-indigo-500/20' => ! $hasError,
])>
    <input
        id="{{ $codeName }}"
        name="{{ $codeName }}"
        value="{{ old($codeName, $codeValue ?? '+91') }}"
        maxlength="5"
        inputmode="tel"
        autocomplete="tel-country-code"
        aria-label="{{ $codeLabel }}"
        @if ($errors->has($codeName)) aria-invalid="true" aria-describedby="{{ $codeName }}-error" @endif
        class="w-16 shrink-0 border-r border-slate-200 bg-slate-50 px-2 py-2 text-center text-sm font-medium text-slate-700 focus:bg-white focus:outline-none"
    >
    <input
        id="{{ $attributes->get('id', $name) }}"
        name="{{ $name }}"
        type="tel"
        value="{{ old($name, $value) }}"
        inputmode="numeric"
        autocomplete="tel-national"
        @if ($hasError && $describedBy !== '') aria-invalid="true" aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except('id')->class('min-w-0 flex-1 bg-transparent px-3 py-2 text-sm tracking-wide text-slate-900 tabular-nums placeholder:tracking-normal placeholder:text-slate-400 focus:outline-none disabled:cursor-not-allowed disabled:text-slate-400') }}
    >
</div>
