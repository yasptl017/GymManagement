@php
    use App\Models\TrainerLeaveRequest;

    $inputClass = 'w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
    $actionClass = 'rounded-lg border bg-white px-3 py-1.5 text-sm font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-50';
@endphp

<x-layouts.admin title="Trainer Leave Requests" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Leave Requests</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Trainer Leave Requests <span class="text-base font-normal text-slate-500">Listing</span></h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Review trainer leave and approve requests as paid or unpaid.</p>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white">
        <form action="{{ route('gym.leave-requests.index') }}" method="GET" class="flex flex-col gap-4 p-4">
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="leave-search" class="text-sm font-medium text-slate-700">Search</label>
                    <div class="relative">
                        <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                        <input id="leave-search" type="search" name="search" value="{{ $filters['search'] }}" maxlength="150" placeholder="Search by name, mobile number or email address" class="{{ $inputClass }} pl-9">
                    </div>
                </div>
                <fieldset class="min-w-0">
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Created Date</legend>
                    <div class="flex items-center gap-2">
                        <label for="leave-from" class="sr-only">Created from</label>
                        <input id="leave-from" type="date" name="from" value="{{ $filters['from'] }}" class="{{ $inputClass }}">
                        <span class="text-xs text-slate-400">to</span>
                        <label for="leave-to" class="sr-only">Created to</label>
                        <input id="leave-to" type="date" name="to" value="{{ $filters['to'] }}" class="{{ $inputClass }}">
                    </div>
                    <x-form.error name="from" />
                    <x-form.error name="to" />
                </fieldset>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto] xl:items-end">
                <div class="flex flex-col gap-1.5">
                    <label for="leave-trainer" class="text-sm font-medium text-slate-700">Select Trainer</label>
                    <select id="leave-trainer" name="trainer" class="{{ $inputClass }}">
                        <option value="">All Trainers</option>
                        @foreach ($trainers as $trainer)
                            <option value="{{ $trainer->id }}" @selected((string) $filters['trainer'] === (string) $trainer->id)>{{ $trainer->name }} ({{ $trainer->trainerProfile->code }})</option>
                        @endforeach
                    </select>
                </div>
                @foreach (['status' => ['Leave Status', TrainerLeaveRequest::STATUSES], 'type' => ['Leave Type', TrainerLeaveRequest::TYPES], 'mode' => ['Leave Mode', TrainerLeaveRequest::MODES]] as $field => [$label, $options])
                    <div class="flex flex-col gap-1.5">
                        <label for="leave-{{ $field }}" class="text-sm font-medium text-slate-700">{{ $label }}</label>
                        <select id="leave-{{ $field }}" name="{{ $field }}" class="{{ $inputClass }}">
                            <option value="">All</option>
                            @foreach ($options as $value => $text)
                                <option value="{{ $value }}" @selected($filters[$field] === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
                    @if (array_filter($filters))
                        <a href="{{ route('gym.leave-requests.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form id="leave-review-form" method="POST" action="{{ route('gym.leave-requests.update') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3">
            @csrf
            @method('PATCH')
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="approve_paid" data-requires-selection disabled data-confirm="Approve the selected leave requests as paid?" class="{{ $actionClass }} border-emerald-200 text-emerald-700 hover:bg-emerald-50">Approve as Paid</button>
            <button type="submit" name="action" value="approve_unpaid" data-requires-selection disabled data-confirm="Approve the selected leave requests as unpaid?" class="{{ $actionClass }} border-slate-300 text-slate-700 hover:bg-slate-100">Approve as Unpaid</button>
            <button type="submit" name="action" value="reject" data-requires-selection disabled data-confirm="Reject the selected leave requests?" class="{{ $actionClass }} border-rose-200 text-rose-600 hover:bg-rose-50">Reject</button>
        </form>

        @if ($leaves->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="calendar" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No leave requests found</p>
                <p class="text-sm text-slate-500">{{ array_filter($filters) ? 'Try a different search, filter or branch.' : 'There are no trainer leave requests for the selected branch scope.' }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3"><input type="checkbox" data-select-all aria-label="Select all pending leave requests" class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                            @foreach (['Trainer Name', 'Leave Start Date', 'Leave End Date', 'Leave Days', 'Requested Date', 'Leave Mode', 'Leave Type', 'Leave Status', 'Reason', 'Cancelled'] as $heading)
                                <th scope="col" class="px-3 py-3 whitespace-nowrap">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($leaves as $leave)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-4">
                                    @if ($leave->canReview())
                                        <input type="checkbox" name="ids[]" value="{{ $leave->id }}" form="leave-review-form" data-select-row aria-label="Select {{ $leave->trainer->name }} leave starting {{ $leave->start_date->format('j M Y') }}" class="size-4 rounded border-slate-300 accent-indigo-600">
                                    @else
                                        <input type="checkbox" disabled aria-label="{{ $leave->cancelled_at ? 'Cancelled' : 'Reviewed' }} request cannot be selected" class="size-4 rounded border-slate-300 opacity-40">
                                    @endif
                                </td>
                                <td class="min-w-52 px-3 py-4">
                                    <a href="{{ route('gym.trainers.show', $leave->trainer) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $leave->trainer->name }}</a>
                                    <p class="mt-1 text-xs text-slate-500">{{ $leave->trainer->email }}</p>
                                    <p class="mt-1 text-xs whitespace-nowrap text-slate-500">{{ $leave->trainer->trainerProfile?->phone }}</p>
                                    @if ($selectedBranch === null)<p class="mt-1 text-xs text-slate-500">{{ $leave->branch->name }}</p>@endif
                                </td>
                                <td class="px-3 py-4 whitespace-nowrap text-slate-600">{{ $leave->start_date->format('d M Y') }}</td>
                                <td class="px-3 py-4 whitespace-nowrap text-slate-600">{{ $leave->end_date->format('d M Y') }}</td>
                                <td class="px-3 py-4 font-medium text-slate-700 tabular-nums">{{ $leave->leave_days }}</td>
                                <td class="px-3 py-4 whitespace-nowrap text-slate-600"><p>{{ $leave->created_at->format('d M Y') }}</p><p class="mt-1 text-xs text-slate-400">{{ $leave->created_at->format('g:i A') }}</p></td>
                                <td class="px-3 py-4 whitespace-nowrap text-slate-600">{{ TrainerLeaveRequest::MODES[$leave->mode] }}</td>
                                <td class="px-3 py-4 whitespace-nowrap text-slate-600">{{ TrainerLeaveRequest::TYPES[$leave->leave_type] ?? 'Not assigned' }}</td>
                                <td class="px-3 py-4">
                                    <span @class(['rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap', 'bg-amber-50 text-amber-700' => $leave->status === 'pending', 'bg-emerald-50 text-emerald-700' => $leave->status === 'approved', 'bg-rose-50 text-rose-700' => $leave->status === 'rejected'])>{{ TrainerLeaveRequest::STATUSES[$leave->status] }}</span>
                                </td>
                                <td class="min-w-60 max-w-sm px-3 py-4 whitespace-pre-line break-words text-slate-600">{{ $leave->reason }}</td>
                                <td class="px-3 py-4"><span @class(['text-sm', 'font-medium text-rose-600' => $leave->cancelled_at, 'text-slate-500' => ! $leave->cancelled_at])>{{ $leave->cancelled_at ? 'Yes' : 'No' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="flex flex-col gap-3 border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            <p>Total Leave Requests: {{ $leaves->total() }}</p>
            @if ($leaves->hasPages()){{ $leaves->links() }}@endif
        </div>
    </section>
</x-layouts.admin>
