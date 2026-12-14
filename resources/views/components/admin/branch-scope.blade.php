@props(['branch'])

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700']) }}>
    <x-admin.icon name="building" class="size-3.5" />
    {{ $branch?->name ?? 'All branches' }}
</span>
