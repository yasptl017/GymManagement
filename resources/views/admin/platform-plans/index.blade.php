@php($dialogClass = 'fixed inset-0 m-auto max-h-[90dvh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50')
<x-layouts.admin title="Software Plans">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><x-admin.icon name="chevron-right" class="size-3" /><span class="text-slate-700">Software Plans</span></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Software plans</h1>
            <p class="mt-1 text-sm text-slate-500">What gyms pay to use the software. Branch limits stop a gym adding more branches; member limits are shown to you for follow-up.</p>
        </div>
        <button type="button" data-dialog-open="plan-new" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add Plan</button>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($plans as $plan)
            <section @class(['flex flex-col gap-3 rounded-xl border bg-white p-5', 'border-slate-200' => $plan->is_active, 'border-dashed border-slate-300 opacity-75' => ! $plan->is_active])>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">{{ $plan->name }}</h2>
                        <p class="text-sm text-slate-500">{{ $plan->durationLabel() }}</p>
                    </div>
                    <x-admin.status-badge :status="$plan->is_active ? 'active' : 'closed'">{{ $plan->is_active ? 'On sale' : 'Off' }}</x-admin.status-badge>
                </div>
                <p class="text-2xl font-semibold text-slate-900 tabular-nums">₹{{ number_format($plan->price, 2) }}</p>
                @if ($plan->description)<p class="text-sm text-slate-600">{{ $plan->description }}</p>@endif
                <ul class="text-sm text-slate-600">
                    <li>{{ $plan->max_branches ?? 'Unlimited' }} {{ Str::plural('branch', $plan->max_branches ?? 2) }}</li>
                    <li>{{ $plan->max_members ? number_format($plan->max_members) : 'Unlimited' }} members</li>
                </ul>
                <p class="text-xs text-slate-500">{{ $plan->running_count }} {{ Str::plural('gym', $plan->running_count) }} running · ₹{{ number_format((float) $plan->revenue, 2) }} earned</p>
                <div class="mt-auto flex gap-3 border-t border-slate-100 pt-3 text-sm">
                    <button type="button" data-dialog-open="plan-{{ $plan->id }}" class="font-medium text-indigo-600">Edit</button>
                    @if ($plan->running_count === 0 && (float) $plan->revenue === 0.0)
                        <form method="POST" action="{{ route('admin.platform-plans.destroy', $plan) }}">@csrf @method('DELETE')<button data-confirm="Delete the {{ $plan->name }} plan?" class="font-medium text-rose-600">Delete</button></form>
                    @endif
                </div>
            </section>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500 md:col-span-2 xl:col-span-3">No plans yet. Add the plans you sell, e.g. Starter (1 branch) and Pro (5 branches).</p>
        @endforelse
    </div>

    @foreach ([null, ...$plans] as $plan)
        <dialog id="plan-{{ $plan?->id ?? 'new' }}" class="{{ $dialogClass }}" @if ($errors->any() && old('plan_dialog') === 'plan-'.($plan?->id ?? 'new')) data-open-on-load @endif>
            <form method="POST" action="{{ $plan ? route('admin.platform-plans.update', $plan) : route('admin.platform-plans.store') }}">
                @csrf
                @if ($plan) @method('PUT') @endif
                <input type="hidden" name="plan_dialog" value="plan-{{ $plan?->id ?? 'new' }}">
                <div class="flex items-center justify-between border-b border-slate-200 p-5">
                    <h2 class="text-lg font-semibold">{{ $plan ? 'Edit '.$plan->name : 'Add Plan' }}</h2>
                    <button type="button" data-dialog-close aria-label="Close" class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <x-form.input name="name" label="Plan Name" :value="$plan?->name" maxlength="100" required />
                    <x-form.input name="price" label="Price (₹)" type="number" step="0.01" min="0" :value="$plan?->price" required />
                    <x-form.select name="duration_months" label="Billing Period" :options="\App\Models\PlatformPlan::DURATIONS" :value="$plan?->duration_months ?? 12" :placeholder="null" required />
                    <x-form.input name="max_branches" label="Max Branches" type="number" min="1" :value="$plan?->max_branches" hint="Empty for unlimited." />
                    <x-form.input name="max_members" label="Max Members" type="number" min="1" :value="$plan?->max_members" hint="Empty for unlimited." />
                    <label class="flex items-center gap-2 self-end text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($plan?->is_active ?? true) class="size-4 rounded border-slate-300 accent-indigo-600"> On sale</label>
                    <x-form.textarea name="description" label="Description" :value="$plan?->description" rows="3" maxlength="2000" class="sm:col-span-2" />
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 p-5">
                    <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Cancel</button>
                    <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Plan</button>
                </div>
            </form>
        </dialog>
    @endforeach
</x-layouts.admin>
