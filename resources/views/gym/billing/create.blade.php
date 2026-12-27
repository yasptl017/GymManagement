@php
    use App\Support\AccountOptions;
    use App\Support\EnquiryOptions;

    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $clientType = old('client_type', $values['client_type']);
    $planOptions = $plans->mapWithKeys(fn ($plan) => [$plan->id => $plan->name.' · '.$plan->tenure_label.' · ₹'.number_format($plan->total_price, 2)])->all();
    $batchOptions = $batches->mapWithKeys(fn ($batch) => [$batch->id => $batch->name.' · '.$batch->time_label.' · '.$batch->branch->name])->all();
    $choiceClass = 'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700';
@endphp

<x-layouts.admin title="Quick Billing" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Quick Billing</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Quick Billing</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Step 1: member details and membership. Step 2 is the bill summary. Fields marked <span class="text-rose-500">*</span> are required.</p>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
        </div>
    @endif

    @if ($plans->isEmpty())
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
            You have no active membership plans. <a href="{{ route('gym.membership-plans.create') }}" class="font-medium underline">Create a membership plan</a> first.
        </div>
    @endif

    @if ($planNotice ?? null)
        <div class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800" role="status">{{ $planNotice }}</div>
    @endif

    <form method="POST" action="{{ route('gym.billing.store') }}" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf

        <x-form.section title="Select A Client" description="Search the client you want to assign the membership, or add a new member." icon="users">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="sr-only">Client</legend>
                <div class="flex flex-wrap gap-2">
                    <label class="{{ $choiceClass }}"><input type="radio" name="client_type" value="existing" @checked($clientType === 'existing') class="accent-indigo-600"> Existing client</label>
                    <label class="{{ $choiceClass }}"><input type="radio" name="client_type" value="new" @checked($clientType === 'new') class="accent-indigo-600"> Add New Member</label>
                </div>
            </fieldset>

            <div data-show-if="client_type=existing" @class(['flex flex-col gap-2 sm:col-span-2', 'hidden' => $clientType !== 'existing'])>
                <x-form.input name="member_code" label="Member Code" :value="$values['member_code'] ?? null" placeholder="e.g. ENQ-000042" maxlength="32" required />
                @include('gym.lookups.partials.buttons')
            </div>
        </x-form.section>

        <div data-show-if="client_type=new" @class(['hidden' => $clientType !== 'new'])>
            <x-form.section title="Add New Member" description="Fill in basic information for documentation purpose." icon="user">
                <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$values['branch_id'] ?? null" required />
                <x-form.input name="member_name" label="Member Name" placeholder="e.g. Aarav Shah" maxlength="200" data-letters-only required />
                <x-form.input name="customer_email" label="Member Email" type="email" placeholder="e.g. abc@gmail.com" maxlength="200" />

                @include('gym.members.partials.mobile-fields')

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Gender <span class="text-rose-500" aria-hidden="true">*</span></legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (EnquiryOptions::only('gender', ['male', 'female']) as $value => $label)
                            <label class="{{ $choiceClass }}"><input type="radio" name="gender" value="{{ $value }}" @checked(old('gender') === $value) class="accent-indigo-600"> {{ $label }}</label>
                        @endforeach
                    </div>
                    <x-form.error name="gender" />
                </fieldset>

                <x-form.select name="client_rep_id" label="Client Rep" :options="$employeeOptions" :value="$values['client_rep_id'] ?? null" :placeholder="null" required />
                <x-form.input name="date_of_birth" label="Date of Birth" type="date" :max="today()->subDay()->toDateString()" />
                <x-form.select name="source_promotion" label="Source Promotion" :options="EnquiryOptions::for('source_promotion')" :value="$values['source_promotion'] ?? null" :placeholder="null" required />
            </x-form.section>
        </div>

        <x-form.section title="Assign Membership" description="Select the membership plan you want to assign. Leave the price and end date empty to use the plan's own." icon="credit-card">
            <x-form.select name="membership_plan_id" label="Select Membership" :options="$planOptions" :value="$values['membership_plan_id'] ?? null" placeholder="Select Membership" required class="sm:col-span-2" />
            <x-form.input name="start_date" label="Start Date" type="date" :value="$values['start_date']" required />
            <x-form.input name="end_date" label="End Date" type="date" hint="Worked out from the plan's tenure when left empty." />
            <x-form.input name="selling_price" label="Selling Price (₹)" type="number" step="0.01" min="0" hint="Defaults to the plan's price." />
            <x-form.input name="tax_amount" label="GST included (₹)" type="number" step="0.01" min="0" hint="The CGST + SGST part of the selling price." />
        </x-form.section>

        <x-form.section title="Payment" description="What the member paid now. Anything left becomes their balance." icon="document">
            <x-form.input name="received_amount" label="Received Amount (₹)" type="number" step="0.01" min="0" />
            <x-form.select name="payment_mode" label="Payment Method" :options="AccountOptions::PAYMENT_MODES" :value="$values['payment_mode']" :placeholder="null" />
            <x-form.input name="balance_due_date" label="Next Balance Due Date" type="date" :min="today()->toDateString()" />
            <x-form.input name="invoice_date" label="Invoice Date" type="date" :value="$values['invoice_date']" :max="today()->toDateString()" required />
            <x-form.input name="receipt_date" label="Receipt Date" type="date" :value="$values['receipt_date']" :max="today()->toDateString()" />
            <x-form.select name="bill_rep_id" label="Bill Rep" :options="$employeeOptions" :value="$values['bill_rep_id']" :placeholder="null" required />
            <x-form.input name="note" label="Notes" maxlength="500" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>

        <x-form.section title="Training" description="Optional: the trainer, sessions and fixed batch for this membership." icon="dumbbell">
            <x-form.select name="trainer_id" label="Assign Trainer" :options="$trainers->pluck('name', 'id')->all()" placeholder="Select Trainer" />
            <x-form.input name="sessions" label="Total Sessions" type="number" min="0" max="9999" hint="Defaults to the plan's session count." data-digits-only />
            <x-form.select name="batch_id" label="Select A Batch" :options="$batchOptions" placeholder="No fixed batch" />
        </x-form.section>

        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ route('gym.dashboard') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Continue</button>
        </div>
    </form>

    @include('gym.lookups.partials.dialog')
</x-layouts.admin>
