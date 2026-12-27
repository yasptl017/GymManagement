@php
    use App\Support\MemberImporter;
@endphp

<x-layouts.admin title="Import Members" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">My Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Import Members</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Customer Import</h1>
        </div>
        <a href="{{ route('gym.members.import.errors') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            Incorrect Entries <span class="rounded-full bg-slate-100 px-1.5 text-xs tabular-nums">{{ $errorCount }}</span>
        </a>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Download Customer Import CSV Format</h2>
            <p class="mt-2 text-sm text-slate-600">Download the format, then fill in one customer per row:</p>
            <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-slate-600">
                <li>First and last name, email, mobile (10 digits) and gender (male, female or other).</li>
                <li>Date of birth and joining date as 2026-12-31 or 31-12-2026.</li>
                <li>To add a subscription, the membership plan code and start date. The end date and price are taken from the plan when left empty.</li>
                <li>The amount paid and the payment mode code (for example CH for cash). The paid amount is recorded as a receipt on the start date.</li>
            </ol>
            <p class="mt-3 text-xs text-slate-500">Columns: {{ implode(', ', MemberImporter::COLUMNS) }}. Up to {{ number_format(MemberImporter::MAX_ROWS) }} rows per file. Rows with a mobile number already in the branch are listed as incorrect entries.</p>
            <a href="{{ route('gym.members.import.template') }}" class="mt-4 inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Download CSV Format
            </a>

            @if ($plans->isNotEmpty())
                <h3 class="mt-6 text-sm font-semibold text-slate-900">Membership Plan Codes</h3>
                <ul class="mt-2 divide-y divide-slate-100 text-sm">
                    @foreach ($plans as $plan)
                        <li class="flex justify-between gap-3 py-1.5"><span class="text-slate-700">{{ $plan->name }} · {{ $plan->tenure_label }}</span><span class="font-mono text-slate-900">{{ $plan->code }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Upload Customer CSV</h2>
            <p class="mt-1 text-sm text-slate-500">Make sure every member and their subscription is in the file.</p>
            <form method="POST" action="{{ route('gym.members.import.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-4">
                @csrf
                <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$selectedBranch?->id ?? ($branches->count() === 1 ? $branches->first()->id : null)" required />
                <x-form.field name="file" label="Customer CSV" required>
                    <input id="file" name="file" type="file" accept=".csv,text/csv" required class="block w-full text-sm text-slate-700">
                </x-form.field>
                <div class="flex gap-2">
                    <a href="{{ route('gym.members.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Back</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">Import</button>
                </div>
            </form>
        </section>
    </div>
</x-layouts.admin>
