@php
    use App\Support\CouponOptions;

    $coupon ??= null;
    $values ??= [];
    $title = $coupon ? 'Edit Coupon' : 'Create Coupon';
    $type = old('type', $values['type'] ?? 'flat');
    $discountTypes = [...CouponOptions::FLAT_TYPES, ...CouponOptions::PERCENTAGE_TYPES];
    $countOptions = array_combine(range(1, CouponOptions::MAX_INSTALLMENTS), range(1, CouponOptions::MAX_INSTALLMENTS));
@endphp

<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.coupons.index') }}" class="hover:text-slate-700">My Coupons</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $coupon?->code ?? 'Add' }}</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">Discounts and payment installments for your members. Fields marked <span class="text-rose-500">*</span> are required.</p>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
        </div>
    @endif

    <form method="POST" action="{{ $coupon ? route('gym.coupons.update', $coupon) : route('gym.coupons.store') }}" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf
        @if ($coupon)
            @method('PUT')
        @endif

        {{-- Coupon --}}
        <x-form.section title="Coupon" description="Name the coupon and choose the discount it gives." icon="credit-card">
            <x-form.input name="name" :value="$values['name'] ?? null" label="Coupon Name" placeholder="e.g. 30% Off for first 100 memberships" maxlength="200" required class="sm:col-span-2" />
            <x-form.available-at :record="$coupon" />
            <x-form.input name="code" :value="$values['code'] ?? null" label="Coupon Code" placeholder="e.g. 40FIRST100" maxlength="32" hint="Letters, numbers, dashes and underscores. Saved in capitals." required class="uppercase" />
            <x-form.select name="type" label="Coupon Type" :options="CouponOptions::for('type')" :value="$type" :placeholder="null" required />
            <div data-show-if="type={{ implode('|', $discountTypes) }}" @class(['hidden' => ! in_array($type, $discountTypes, true)])>
                <x-form.input name="discount" :value="$values['discount'] ?? null" label="Coupon Discount" type="number" step="0.01" min="0" placeholder="e.g. 40" hint="₹ for a flat value, % for a percentage discount." required />
            </div>
        </x-form.section>

        {{-- Terms & validations --}}
        <x-form.section title="Terms & Validations" description="Mention the validations for your coupon." icon="document">
            <div class="grid grid-cols-1 items-start gap-4 sm:col-span-2 xl:col-span-3 xl:grid-cols-[1fr_auto_1fr]">
                <x-form.select name="fitness_service" :value="$values['fitness_service'] ?? null" label="Select Fitness Service" :options="\App\Support\MembershipPlanOptions::offered()" placeholder="Select Service" />
                <span class="text-center text-xs font-semibold text-slate-400 uppercase xl:pt-9">or</span>
                <x-form.select name="membership_plan_id" :value="$values['membership_plan_id'] ?? null" label="Select Membership" :options="$membershipPlans" placeholder="Select Membership" />
            </div>

            <div class="flex flex-col gap-2">
                <x-form.input name="member_code" :value="$values['member_code'] ?? null" label="Member Id" placeholder="Enter Member Code" maxlength="32" hint="Leave empty to let any member use the coupon." />
                @include('gym.lookups.partials.buttons', ['membersOnly' => true])
            </div>
            <x-form.select name="member_type" :value="$values['member_type'] ?? null" label="Who can use this coupon?" :options="CouponOptions::for('member_type')" placeholder="Select Member Type" required />

            <x-form.input name="starts_on" :value="$values['starts_on'] ?? null" label="Coupon Start Date" type="date" />
            <x-form.input name="expires_on" :value="$values['expires_on'] ?? null" label="Coupon Expiry" type="date" />

            <x-form.input name="max_redemptions" :value="$values['max_redemptions'] ?? null" label="Max Redemptions" type="number" min="1" placeholder="Unlimited" data-digits-only />
            <x-form.input name="max_redemptions_per_member" :value="$values['max_redemptions_per_member'] ?? null" label="Max Redemptions Per Customer" type="number" min="1" placeholder="Unlimited" data-digits-only />

            <x-form.input name="min_order" :value="$values['min_order'] ?? null" label="Min Order (₹)" type="number" step="0.01" min="0" placeholder="in Rupees" />
            <x-form.input name="max_order" :value="$values['max_order'] ?? null" label="Max Order (₹)" type="number" step="0.01" min="0" placeholder="in Rupees" />
            <x-form.input name="max_discount" :value="$values['max_discount'] ?? null" label="Max Discount Upto (₹)" type="number" step="0.01" min="0" placeholder="in Rupees" />

            <x-form.textarea name="terms_and_conditions" :value="$values['terms_and_conditions'] ?? null" label="Terms & Conditions" rows="4" placeholder="e.g. Valid for new members only." class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>

        {{-- Installments --}}
        <x-form.section title="Payment Installments" description="Shown when the Coupon Type includes Payment Installments." icon="clock">
            <div data-show-if="type={{ implode('|', CouponOptions::INSTALLMENT_TYPES) }}" @class(['grid grid-cols-1 gap-x-5 gap-y-4 sm:col-span-2 sm:grid-cols-2 xl:col-span-3 xl:grid-cols-4', 'hidden' => ! in_array($type, CouponOptions::INSTALLMENT_TYPES, true)])>
                <x-form.select name="installment_count" :value="$values['installment_count'] ?? null" label="No. of Installments" :options="$countOptions" :placeholder="null" required />
                <x-form.select name="installment_interval" :value="$values['installment_interval'] ?? null" label="Intervals" :options="$countOptions" :placeholder="null" required />
                <x-form.select name="installment_period" :value="$values['installment_period'] ?? null" label="Duration" :options="CouponOptions::for('installment_period')" :placeholder="null" required />
                <x-form.input name="interest_rate" label="Interest Rate (% p.a.)" type="number" step="any" min="0" max="100" :value="$values['interest_rate'] ?? 0" required />
            </div>
            <p data-show-if="!type={{ implode('|', CouponOptions::INSTALLMENT_TYPES) }}" @class(['rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-800 sm:col-span-2 xl:col-span-3', 'hidden' => in_array($type, CouponOptions::INSTALLMENT_TYPES, true)])>
                To use the installment facility, choose a Coupon Type with Payment Installments above.
            </p>
        </x-form.section>

        {{-- Actions --}}
        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ route('gym.coupons.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            @if ($coupon)
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            @else
                <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
                <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
            @endif
        </div>
    </form>

    @include('gym.lookups.partials.dialog')
</x-layouts.admin>
