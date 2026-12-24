@php
    use App\Support\AccountOptions;
    $button = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50';
@endphp
<x-layouts.admin title="Expense Listing" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold text-slate-900">Expense Listing</h1>
            <x-admin.branch-scope :branch="$selectedBranch" />
        </div>
        <div class="flex gap-2">
            <a href="{{ route('gym.accounts.expenses.index', [...request()->query(), 'export' => 'csv']) }}" class="{{ $button }}">Export to CSV</a>
            <button type="button" data-dialog-open="expense-new" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add Expense</button>
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            <x-form.input name="search" label="Search" :value="request('search')" placeholder="Search By Expense title, Vendor Name" class="min-w-64 flex-1" />
            <x-form.input name="from" label="From" type="date" :value="request('from')" />
            <x-form.input name="to" label="To" type="date" :value="request('to')" />
            <x-form.select name="category" label="Expense Category" :options="AccountOptions::CATEGORIES" :value="request('category')" placeholder="All Categories" />
            <button class="{{ $button }}">Search</button>
            <a href="{{ route('gym.accounts.expenses.index') }}" class="py-2 text-sm text-indigo-600">Clear</a>
        </form>
        <div class="flex flex-wrap items-center justify-between gap-3 border-y border-slate-200 px-4 py-3">
            <p class="text-sm">Total Expense : <strong>{{ number_format($total, 2) }}</strong></p>
            <form id="bulk-form" method="POST" action="{{ route('gym.accounts.expenses.bulk') }}" class="flex items-center gap-3">
                @csrf
                <span data-selected-count class="text-sm text-slate-500">0 selected</span>
                <button data-requires-selection data-confirm="Are you sure you want to delete selected expense?" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-600">Delete</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="p-3"><input type="checkbox" data-select-all aria-label="Select all expenses" class="size-4 accent-indigo-600"></th>
                        @foreach(['Expense Date', 'Expense title', 'Vendor Name', 'Category', 'GST No.', 'Payment Type', 'Payment Price', 'GST Price', 'Final Price', 'Note', 'Action'] as $heading)
                            <th scope="col" class="whitespace-nowrap p-3">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        <tr>
                            <td class="p-3"><input type="checkbox" data-select-row form="bulk-form" name="ids[]" value="{{ $item->id }}" aria-label="Select {{ $item->title }}" class="size-4 accent-indigo-600"></td>
                            @foreach([
                                $item->expense_date->format('d-m-Y'),
                                $item->title,
                                $item->vendor?->name,
                                AccountOptions::CATEGORIES[$item->category] ?? $item->category,
                                $item->gst_number,
                                AccountOptions::EXPENSE_PAYMENT_MODES[$item->payment_mode] ?? AccountOptions::PAYMENT_MODES[$item->payment_mode] ?? $item->payment_mode,
                                $item->principal,
                                $item->tax,
                                $item->total,
                                $item->note,
                            ] as $cell)
                                <td class="p-3">{{ $cell ?: '—' }}</td>
                            @endforeach
                            <td class="p-3">
                                <div class="flex gap-3 whitespace-nowrap">
                                    <button type="button" data-dialog-open="expense-{{ $item->id }}" class="font-medium text-indigo-600">Edit</button>
                                    <a href="{{ route('gym.accounts.expenses.show', $item) }}" target="_blank" rel="noopener" class="font-medium text-indigo-600">Print Voucher</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="p-12 text-center text-slate-500">No expenses found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $items->links() }}</div>
    </section>

    @include('gym.accounts.expense-form', ['expense' => null])
    @foreach($items as $expense)
        @include('gym.accounts.expense-form')
    @endforeach
</x-layouts.admin>
