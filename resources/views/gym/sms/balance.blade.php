<x-layouts.admin title="Balance & Recharge" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Balance & Recharge</h1>
            <p class="mt-1 text-sm text-slate-500">SMS credits of your own MSG91 account, used for DLT-approved SMS.</p>
        </div>
        <a href="{{ route('gym.sms.settings') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">SMS Settings</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <div class="grid gap-4 md:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-medium text-slate-500">SMS Credits Remaining</h2>
            @if ($balance !== null)
                <p class="mt-2 text-3xl font-semibold tabular-nums text-slate-900">{{ Number::format($balance) }}</p>
            @elseif ($error)
                <p class="mt-2 text-sm text-rose-600" role="alert">{{ $error }}</p>
            @else
                <p class="mt-2 text-sm text-slate-500">Add your MSG91 auth key in <a href="{{ route('gym.sms.settings') }}" class="font-medium text-indigo-600">SMS Settings</a> to see your balance.</p>
            @endif
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-medium text-slate-500">Sent in the last 30 days</h2>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-slate-900">{{ $stats['recent']['total'] }}</p>
            <p class="text-xs text-slate-500">{{ $stats['recent']['success'] }} sent · {{ $stats['recent']['failed'] }} failed</p>
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-medium text-slate-500">Recharge</h2>
            <p class="mt-2 text-sm text-slate-600">Buy SMS credits on your MSG91 account, then note the payment in Recharge History.</p>
            <div class="mt-3 flex flex-wrap gap-3">
                <a href="https://control.msg91.com" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Recharge on MSG91</a>
                <a href="{{ route('gym.catalog.index', 'sms-recharges') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Recharge History</a>
            </div>
        </section>
    </div>
</x-layouts.admin>
