<x-layouts.admin title="Import Membership Plans" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.membership-plans.index') }}" class="hover:text-slate-700">Membership Plans</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Import</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Membership Import</h1>
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Download Membership Import CSV Format</h2>
            <p class="mt-2 text-sm text-slate-600">Download the format, then fill in one membership plan per row:</p>
            <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-slate-600">
                @foreach ($columns as $column => $description)
                    <li><span class="font-mono text-slate-900">{{ $column }}</span>: {{ $description }}</li>
                @endforeach
            </ol>
            <p class="mt-3 text-xs text-slate-500">Fill in the total PT sessions column if the plan is personal training, or leave it blank. Up to {{ number_format(\App\Http\Controllers\Gym\MembershipPlanImportController::MAX_ROWS) }} rows per file.</p>
            <a href="{{ route('gym.membership-plans.import.template') }}" class="mt-4 inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Download CSV Format
            </a>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Upload CSV</h2>
            <form method="POST" action="{{ route('gym.membership-plans.import.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-4">
                @csrf
                <x-form.field name="upload_csv" label="Membership plans CSV" required>
                    <input id="upload_csv" name="upload_csv" type="file" accept=".csv,text/csv" required class="block w-full text-sm text-slate-700">
                </x-form.field>
                <div class="flex gap-2">
                    <a href="{{ route('gym.membership-plans.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Back</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">Import</button>
                </div>
            </form>

            @if ($rejected !== [])
                <h3 class="mt-6 text-sm font-semibold text-rose-700">Rejected rows</h3>
                <ul class="mt-2 divide-y divide-slate-100 text-sm">
                    @foreach ($rejected as $row)
                        <li class="py-1.5"><span class="font-medium text-slate-900">Row {{ $row['line'] }}{{ $row['name'] !== '' ? ' · '.$row['name'] : '' }}</span>: <span class="text-slate-600">{{ implode(' ', $row['errors']) }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.admin>
