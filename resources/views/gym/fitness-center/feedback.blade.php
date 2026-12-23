<x-layouts.admin title="Feedback" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Feedback</h1>
            <p class="mt-1 text-sm text-slate-500">Review member feedback and export it for follow-up.</p>
        </div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <x-admin.branch-scope :branch="$selectedBranch" />
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" :value="request('search')" placeholder="Customer or feedback" />
        <x-form.input name="from" label="From Date" type="date" :value="request('from')" />
        <x-form.input name="to" label="To Date" type="date" :value="request('to')" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.feedback.index') }}">Reset</a>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.feedback.export', request()->only(['search', 'from', 'to'])) }}">Export CSV</a>
    </form>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="p-4">Feedback No.</th><th class="p-4">Customer Name</th><th class="p-4">Fitness Center</th><th class="p-4">Date & Time</th><th class="p-4">Customer Email</th><th class="p-4">Feedback</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr><td class="p-4">#{{ $item->id }}</td><td class="p-4 font-medium">{{ $item->customer_name }}</td><td class="p-4">{{ $item->branch->name }}</td><td class="p-4">{{ $item->submitted_at->format('d M Y H:i') }}</td><td class="p-4">{{ $item->customer_email ?? 'N.A.' }}</td><td class="max-w-md p-4 whitespace-pre-line">{{ $item->feedback }}</td></tr>
                @empty
                    <tr><td colspan="6" class="p-10 text-center text-slate-500">No feedback found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
    <form method="POST" action="{{ route('gym.fitness-center.feedback.store') }}" class="flex flex-col gap-4">
        @csrf
        <x-form.section title="Record Feedback" description="Record feedback received at the front desk." icon="chat">
            @include('gym.fitness-center.partials.branch', ['editing' => null])
            <x-form.input name="customer_name" label="Customer Name" required />
            <x-form.input name="customer_email" label="Customer Email" type="email" />
            <x-form.input name="submitted_at" label="Date & Time" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
            <x-form.textarea name="feedback" label="Feedback" required class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>
        <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Record Feedback</button></div>
    </form>
</x-layouts.admin>
