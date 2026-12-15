{{-- A pill with a toggle switch. Expects $name, $value, $label, $checked; optional $type (checkbox|radio) and $meta. --}}
<label class="group inline-flex cursor-pointer items-center gap-2.5 rounded-full border border-slate-200 bg-white py-1.5 pr-4 pl-1.5 text-sm text-slate-700 transition-colors has-checked:border-indigo-200 has-checked:bg-indigo-50 has-checked:text-indigo-800 has-focus-visible:ring-2 has-focus-visible:ring-indigo-500/40">
    <input type="{{ $type ?? 'checkbox' }}" name="{{ $name }}" value="{{ $value }}" @checked($checked) class="peer sr-only">
    <span aria-hidden="true" class="relative h-5 w-9 shrink-0 rounded-full bg-slate-300 transition-colors peer-checked:bg-indigo-600 after:absolute after:top-0.5 after:left-0.5 after:size-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-4"></span>
    <span class="font-medium">{{ $label }}</span>
    @isset($meta)
        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-500 group-has-checked:bg-white">
            <x-admin.icon name="clock" class="size-3" /> {{ $meta }}
        </span>
    @endisset
</label>
