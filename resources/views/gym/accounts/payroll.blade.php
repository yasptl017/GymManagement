@php
    $title = $calculator ? 'Payroll Calculator' : 'Payroll Register';
    $button = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50';
    $headings = ['Present Days', 'Absent Days', $calculator ? 'Late Mark Days' : 'Late Mark Counts', 'Paid Leaves', 'Total Holidays', 'Basic salary', 'PT Commission Earned', 'Sales Commission Earned', 'Bonus Incentive', 'Deduction against Leave', 'Payable Salary'];
@endphp
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold text-slate-900">{{ $title }}</h1>
            <x-admin.branch-scope :branch="$selectedBranch" />
        </div>
        @if($calculator)
            <button type="button" data-dialog-open="payroll-settings" class="{{ $button }}">Payroll Settings</button>
        @else
            <a href="{{ route('gym.accounts.payroll.index', [...request()->query(), 'export' => 'csv']) }}" class="{{ $button }}">Export to CSV</a>
        @endif
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    @if($calculator)
        <nav class="flex gap-2" aria-label="Employee type">
            @foreach(['staff' => 'Staff', 'trainer' => 'Trainer'] as $value => $label)
                <a href="{{ route('gym.accounts.payroll.calculator', ['type' => $value, 'from' => $from, 'to' => $to]) }}" @if($type === $value) aria-current="page" @endif @class(['rounded-lg px-5 py-2 text-sm font-semibold', 'bg-indigo-600 text-white' => $type === $value, 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $type !== $value])>{{ $label }}</a>
            @endforeach
        </nav>
    @endif

    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
        @if($calculator)
            <input type="hidden" name="type" value="{{ $type }}">
        @endif
        <x-form.input name="from" label="From" type="date" :value="$from" />
        <x-form.input name="to" label="To" type="date" :value="$to" />
        <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ $calculator ? 'Calculate' : 'Search' }}</button>
        @if($calculator)
            <p class="w-full text-xs text-slate-500">Select dates within one calendar month.</p>
        @endif
    </form>

    @if($calculator)
        <form method="POST" id="payroll-form" action="{{ route('gym.accounts.payroll.calculate') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="from" value="{{ $from }}">
            <input type="hidden" name="to" value="{{ $to }}">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="flex flex-wrap items-end gap-3">
                <x-form.select name="branch_id" label="Payroll Branch" :options="$branches->pluck('name', 'id')->all()" :value="$selectedBranch?->id ?? $branches->first()?->id" :placeholder="null" required />
                <button name="command" value="calculate" class="{{ $button }}">Recalculate</button>
                <button name="command" value="save" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Selected Payroll</button>
            </div>
    @endif

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        @if($calculator)
                            <th scope="col" class="p-3"><input type="checkbox" data-select-all aria-label="Select all employees" class="size-4 accent-indigo-600"></th>
                        @else
                            <th scope="col" class="whitespace-nowrap p-3">From/To Date</th>
                        @endif
                        <th scope="col" class="whitespace-nowrap p-3">Name of Employee</th>
                        <th scope="col" class="whitespace-nowrap p-3">Paid Days</th>
                        @if(! $calculator)
                            <th scope="col" class="whitespace-nowrap p-3">Paid Date</th>
                        @endif
                        @foreach($headings as $heading)
                            <th scope="col" class="whitespace-nowrap p-3">{{ $heading }}</th>
                        @endforeach
                        @if(! $calculator)
                            <th scope="col" class="p-3">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($calculator ? $rows : $payrolls as $entry)
                        @php($row = $calculator ? $entry : $entry->calculation)
                        <tr>
                            @if($calculator)
                                <td class="p-3"><input type="checkbox" name="ids[]" value="{{ $row['user_id'] }}" data-select-row aria-label="Select {{ $row['name'] }}" class="size-4 accent-indigo-600"></td>
                            @else
                                <td class="whitespace-nowrap p-3">{{ $entry->from_date->format('d M Y') }} / {{ $entry->to_date->format('d M Y') }}</td>
                            @endif
                            <td class="whitespace-nowrap p-3 font-medium">{{ $row['name'] }}</td>
                            <td class="p-3 tabular-nums">{{ $row['paid_days'] }}</td>
                            @if(! $calculator)
                                <td class="whitespace-nowrap p-3">{{ $entry->paid_on?->format('d M Y') ?? 'Unpaid' }}</td>
                            @endif
                            @foreach(['present', 'absent', 'late', 'paid_leaves', 'holidays'] as $key)
                                <td class="p-3 tabular-nums">{{ $row[$key] }}</td>
                            @endforeach
                            <td class="p-3">
                                @if($calculator)
                                    <input aria-label="Basic salary for {{ $row['name'] }}" name="rows[{{ $row['user_id'] }}][basic]" type="number" min="0" step="0.01" value="{{ $row['basic'] }}" class="w-28 rounded-lg border border-slate-300 px-2 py-1">
                                @else
                                    {{ number_format($row['base_salary'], 2) }}
                                @endif
                            </td>
                            <td class="p-3 tabular-nums">{{ number_format($row['pt_commission'], 2) }}</td>
                            <td class="p-3 tabular-nums">{{ number_format($row['sales_commission'], 2) }}</td>
                            <td class="p-3">
                                @if($calculator)
                                    <input aria-label="Bonus for {{ $row['name'] }}" name="rows[{{ $row['user_id'] }}][bonus]" type="number" min="0" step="0.01" value="{{ $row['bonus'] }}" class="w-24 rounded-lg border border-slate-300 px-2 py-1">
                                @else
                                    {{ number_format($row['bonus'], 2) }}
                                @endif
                            </td>
                            <td class="p-3 tabular-nums">{{ number_format($row['deduction'], 2) }}</td>
                            <td class="p-3 font-semibold tabular-nums">{{ number_format($row['payable'], 2) }}</td>
                            @if(! $calculator)
                                <td class="p-3">
                                    @if(! $entry->paid_on)
                                        <div class="flex gap-3 whitespace-nowrap">
                                            <button type="button" data-dialog-open="payroll-paid-{{ $entry->id }}" class="font-medium text-indigo-600">Mark Paid</button>
                                            <form method="POST" action="{{ route('gym.accounts.payroll.destroy', $entry) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button data-confirm="Delete this unpaid payroll?" class="font-medium text-rose-600">Delete</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-emerald-700">Paid</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="17" class="p-12 text-center text-slate-500">No payroll records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(! $calculator)
            <div class="border-t border-slate-200 p-4">{{ $payrolls->links() }}</div>
        @endif
    </section>

    @if($calculator)
        </form>
        <p class="text-xs text-slate-500">Monthly salary is prorated by calendar days. Attendance uses each day's first check-in. Approved paid leave, scheduled days off, holidays and configured late penalties are included. Commission follows the saved Staff/Trainer Target levels.</p>

        <dialog id="payroll-settings" class="fixed inset-0 m-auto w-full max-w-xl rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('gym.accounts.payroll.settings') }}">
                @csrf
                @method('PUT')
                <div class="flex items-center justify-between border-b border-slate-200 p-5">
                    <h2 class="text-lg font-semibold">Payroll Settings</h2>
                    <button type="button" data-dialog-close aria-label="Close" class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <div class="space-y-4 p-5">
                    <p class="text-sm text-slate-500">Grace Period is on Checked In time.</p>
                    <x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$selectedBranch?->id ?? $branches->first()?->id" :placeholder="null" required />
                    <x-form.input name="trainer_grace" label="Trainer Checked in Grace Period (minutes)" type="number" min="0" max="180" :value="$selectedBranch?->profile['payroll']['trainer_grace'] ?? 0" required />
                    <x-form.input name="staff_grace" label="Staff Checked in Grace Period (minutes)" type="number" min="0" max="180" :value="$selectedBranch?->profile['payroll']['staff_grace'] ?? 0" required />
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 p-5">
                    <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Close</button>
                    <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Submit</button>
                </div>
            </form>
        </dialog>
    @else
        @foreach($payrolls->whereNull('paid_on') as $entry)
            <dialog id="payroll-paid-{{ $entry->id }}" class="fixed inset-0 m-auto w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('gym.accounts.payroll.paid', $entry) }}" class="space-y-4">
                    @csrf
                    <h2 class="font-semibold">Record Salary Payment — {{ $entry->user->name }}</h2>
                    <x-form.input name="paid_on" label="Paid Date" type="date" :value="today()->toDateString()" required />
                    <p class="text-sm text-slate-500">This records the salary payment and adds it to Expense List.</p>
                    <div class="flex justify-end gap-3">
                        <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Close</button>
                        <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white">Mark Paid</button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endif
</x-layouts.admin>
