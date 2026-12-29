@props(['record' => null])

@php
    $branchContext = app(\App\Support\BranchContext::class);
    $loginBranch = $branchContext->loginBranch();
    $branches = $branchContext->branches();
    $current = old('available_branch_id', $record?->branch_id ?? ($record === null ? $branchContext->selected()?->id : null));
@endphp

@if ($loginBranch)
    <p {{ $attributes->class('rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600 sm:col-span-2 xl:col-span-3') }}>
        Kept for <span class="font-medium text-slate-900">{{ $loginBranch->name }}</span> only. Other branches do not see it.
    </p>
@elseif ($branches->count() > 1)
    <x-form.select
        name="available_branch_id"
        label="Available At"
        :options="$branches->pluck('name', 'id')->all()"
        :value="$current"
        placeholder="All branches"
        hint="All branches: every branch can use it and only you can change it. One branch: only that branch sees it, and its own login can change it."
        {{ $attributes }}
    />
@endif
