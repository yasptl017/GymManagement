@props(['name'])

@error($name)
    <p id="{{ $name }}-error" {{ $attributes->class(['text-xs text-rose-600']) }}>{{ $message }}</p>
@enderror
