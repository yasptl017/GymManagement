{{-- Page header of a Batches & Classes page. Needs $heading and $selectedBranch; $note is optional. --}}
<div>
    <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
        <x-admin.icon name="chevron-right" class="size-3" />
        <span>Batches &amp; Classes</span>
        <x-admin.icon name="chevron-right" class="size-3" />
        <span class="text-slate-700">{{ $heading }}</span>
    </nav>
    <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $heading }}</h1>
        <x-admin.branch-scope :branch="$selectedBranch" />
    </div>
    @isset($note)
        <p class="mt-1 text-sm text-slate-500">{{ $note }}</p>
    @endisset
</div>
