@php
    use App\Support\MembershipPlanOptions;

    $selectedPlans = array_map('intval', old('membership_plan_ids', []));
@endphp

<x-layouts.admin title="Create Combo Offer" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.combo-offers.index') }}" class="hover:text-slate-700">My Combo Offers</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Create</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Create Combo Offer</h1>
            <p class="mt-1 text-sm text-slate-500">Bundle two or more membership plans into one offer.</p>
        </div>
        <a href="{{ route('gym.combo-offers.index') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            Combo Offer List
        </a>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
        </div>
    @endif

    <form method="POST" action="{{ route('gym.combo-offers.store') }}" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf

        <x-form.section title="Combo Offer" description="Name the offer, then tick the membership plans it includes." icon="credit-card">
            <x-form.input name="name" label="Combo Offer Name" placeholder="Enter offer name" maxlength="200" required class="sm:col-span-2" />
            <x-form.available-at />
            <div class="flex flex-col gap-1.5">
                <label for="plan_category" class="text-sm font-medium text-slate-700">Select Plan Category</label>
                <select id="plan_category" data-filter-rows="combo-plans" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    <option value="">All Categories</option>
                    @foreach (MembershipPlanOptions::offered() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-slate-500">Narrows the plans shown below.</p>
            </div>
        </x-form.section>

        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Select Membership Plans <span class="text-rose-500" aria-hidden="true">*</span></h2>
                <p class="text-sm text-slate-500">Tick at least two plans.</p>
                <x-form.error name="membership_plan_ids" />
                <x-form.error name="membership_plan_ids.*" />
            </div>

            @if ($plans->isEmpty())
                <div class="flex flex-col items-center gap-2 px-6 py-12 text-center">
                    <p class="text-sm font-medium text-slate-900">No membership plans yet</p>
                    <p class="text-sm text-slate-500"><a href="{{ route('gym.membership-plans.create') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Add membership plans</a> first, then bundle them here.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="w-10 px-4 py-3">
                                    <input type="checkbox" data-check-all="membership_plan_ids[]" aria-label="Select all plans" class="size-4 rounded accent-indigo-600">
                                </th>
                                <th scope="col" class="px-4 py-3">Plan Name</th>
                                <th scope="col" class="px-4 py-3">Fitness Center</th>
                                <th scope="col" class="px-4 py-3">Services</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3">Tenure</th>
                                <th scope="col" class="px-4 py-3 text-right">Price</th>
                                <th scope="col" class="px-4 py-3 text-right">Discount Price</th>
                                <th scope="col" class="px-4 py-3 text-right">Selling Price</th>
                                <th scope="col" class="px-4 py-3">Created By</th>
                            </tr>
                        </thead>
                        <tbody id="combo-plans" class="divide-y divide-slate-100">
                            @foreach ($plans as $plan)
                                <tr data-categories="{{ implode(' ', $plan->categories ?? []) }}" class="has-checked:bg-indigo-50/60 hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <input type="checkbox" id="plan-{{ $plan->id }}" name="membership_plan_ids[]" value="{{ $plan->id }}" @checked(in_array($plan->id, $selectedPlans, true)) class="size-4 rounded accent-indigo-600">
                                    </td>
                                    <td class="px-4 py-3"><label for="plan-{{ $plan->id }}" class="cursor-pointer font-medium text-slate-900">{{ $plan->name }}</label></td>
                                    <td class="px-4 py-3 text-slate-600">{{ $gym->name }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ implode(', ', $plan->category_labels) }}</td>
                                    <td class="px-4 py-3">
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $plan->show_in_app,
                                            'bg-slate-100 text-slate-600' => ! $plan->show_in_app,
                                        ])>{{ $plan->show_in_app ? 'Shown in app' : 'Hidden in app' }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $plan->tenure_label }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap text-slate-600 tabular-nums">₹{{ number_format($plan->price, 2) }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap text-slate-600 tabular-nums">{{ $plan->discounted_price !== null ? '₹'.number_format($plan->discounted_price, 2) : '—' }}</td>
                                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-slate-900 tabular-nums">₹{{ number_format($plan->total_price, 2) }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $plan->creator?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ route('gym.combo-offers.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Submit</button>
        </div>
    </form>
</x-layouts.admin>
