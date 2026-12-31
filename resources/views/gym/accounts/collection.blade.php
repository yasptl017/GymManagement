@php
    $from = request('from', today()->toDateString());
    $to = request('to', today()->toDateString());
    $reports = ['receipts' => 'Click Here to Generate a Excel Collection report', 'sales' => 'Click Here to Generate a Excel Sales report', 'updated' => 'Download updated receipts data'];
    $targets = ['receipts' => 'receipt-register', 'sales' => 'subscriptions-register', 'updated' => 'receipt-register-log'];
    $range = ['from' => $from, 'to' => $to, 'period' => 'Custom'];
@endphp
<x-layouts.admin title="Collection Report" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold text-slate-900">Collection Report</h1>
            <x-admin.branch-scope :branch="$selectedBranch" />
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <p class="mb-6 text-sm text-slate-600">To generate a report, select the CSV report and date below, click Submit, and then click on the Generate Report button.</p>
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <x-form.select name="report" label="Select CSV Report" :options="$reports" :value="request('report')" placeholder="Select CSV Report" required class="min-w-80" />
            <x-form.input name="from" label="From" type="date" :value="$from" required />
            <x-form.input name="to" label="To" type="date" :value="$to" required />
            <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Submit</button>
        </form>

        @if(request()->filled('report') && ! $errors->any())
            @if (app(\App\Support\StaffAccess::class)->canExportRegister($targets[request('report')]))<a class="mt-6 inline-flex rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-500" href="{{ route('gym.accounts.registers.index', ['register' => $targets[request('report')], ...$range, 'export' => 'csv']) }}">Generate Report</a>@endif
        @endif

        <div class="mt-6 flex flex-col gap-2 border-t border-slate-100 pt-5 text-sm">
            @if (app(\App\Support\StaffAccess::class)->canExportRegister('receipt-register'))<a class="font-medium text-indigo-600 hover:underline" target="_blank" rel="noopener" href="{{ route('gym.accounts.registers.index', ['register' => 'receipt-register', ...$range, 'export' => 'print']) }}">Click Here to Generate a Collection report in PDF</a>@endif
            @if (app(\App\Support\StaffAccess::class)->canExportRegister('subscriptions-register'))<a class="font-medium text-indigo-600 hover:underline" target="_blank" rel="noopener" href="{{ route('gym.accounts.registers.index', ['register' => 'subscriptions-register', ...$range, 'export' => 'print']) }}">Click Here to Generate a Sales report in PDF</a>@endif
        </div>
        <p class="mt-5 text-xs font-medium text-slate-500">Download upto 3 months data at one go.</p>
    </section>
</x-layouts.admin>
