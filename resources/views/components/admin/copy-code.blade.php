@props(['code'])

{{-- A member or enquiry code with a copy button on its right. --}}
<span {{ $attributes->class('inline-flex items-center gap-1.5 whitespace-nowrap') }}>
    <span class="font-mono text-xs font-medium text-slate-900">{{ $code }}</span>
    <button type="button" data-copy="{{ $code }}" class="inline-flex items-center gap-1 rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100" aria-label="Copy code {{ $code }}">
        <x-admin.icon name="copy" class="size-3" />
        <span data-copy-label>Copy</span>
    </button>
</span>
