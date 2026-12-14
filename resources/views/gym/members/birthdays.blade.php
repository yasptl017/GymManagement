@php
    use App\Support\EnquiryOptions;
    use App\Support\MemberBirthdayFilter;

    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $trainerOptions = $trainers->mapWithKeys(fn ($trainer) => [$trainer->id => $trainer->name])->all();
    $bulkButton = 'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50';
@endphp

<x-layouts.admin title="Member Birthday" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Member Birthday</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Members Birthday <span class="text-base font-normal text-slate-500">Listing</span></h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Members whose birthday falls between {{ $filter->rangeLabel() }}.</p>
        </div>
        <a href="{{ route('gym.members.birthdays.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="document" class="size-4" /> Export to CSV
        </a>
    </x-slot:header>

    {{-- Filters --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.members.birthdays') }}" class="flex flex-col gap-4 p-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <x-form.input name="search" label="Search" :value="$filter->get('search')" placeholder="Mobile number or email address" />
                <x-form.select name="member_status" label="Members Status" :options="MemberBirthdayFilter::MEMBER_STATUSES" :value="$filter->get('member_status')" placeholder="All Members" />
                <x-form.select name="client_rep" label="Client Rep" :options="$employeeOptions" :value="$filter->get('client_rep')" placeholder="All Staff" />
                <x-form.select name="assigned_trainer" label="Assigned Trainer" :options="$trainerOptions" :value="$filter->get('assigned_trainer')" placeholder="All Trainers" />
                <x-form.select name="convertibility" label="Lead Type" :options="EnquiryOptions::for('convertibility')" :value="$filter->get('convertibility')" placeholder="All Convertibility" />
                <x-form.select name="gender" label="Gender" :options="EnquiryOptions::for('gender')" :value="$filter->get('gender')" placeholder="All" />
                <x-form.select name="source_promotion" label="Source of Promotion" :options="EnquiryOptions::for('source_promotion')" :value="$filter->get('source_promotion')" placeholder="All" />
                <fieldset class="flex flex-col gap-1.5">
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Birth Date</legend>
                    <div class="flex items-center gap-2">
                        <label for="from" class="sr-only">From</label>
                        <input id="from" type="date" name="from" value="{{ $filter->from()->toDateString() }}" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                        <span class="text-xs text-slate-400">to</span>
                        <label for="to" class="sr-only">To</label>
                        <input id="to" type="date" name="to" value="{{ $filter->to()->toDateString() }}" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    </div>
                    <x-form.error name="to" />
                </fieldset>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs text-slate-500">Only the day and month of the birth date range count, so a birthday matches in any year.</p>
                <div class="flex gap-2">
                    @if ($filter->isFiltered())
                        <a href="{{ route('gym.members.birthdays') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                    @endif
                    <button type="submit" class="rounded-lg bg-slate-900 px-6 py-2 text-sm font-semibold text-white hover:bg-slate-700">Submit</button>
                </div>
            </div>
        </form>
    </section>

    {{-- Members --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <form id="bulk-form" method="POST" action="{{ route('gym.enquiries.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-4 py-3">
            @csrf
            <input type="hidden" name="subject" value="member">
            <span class="rounded-lg bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700">Total Members: <span class="tabular-nums">{{ $members->total() }}</span></span>
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="button" data-whatsapp-open data-whatsapp-noun="member,members" data-requires-selection disabled class="{{ $bulkButton }} text-emerald-700">
                <x-admin.icon name="chat" class="size-4" /> Send Birthday Wishes
            </button>
            <button type="button" data-dialog-open="sms-dialog" data-requires-selection disabled class="{{ $bulkButton }}">Send SMS</button>
            <button type="button" data-dialog-open="notification-dialog" data-requires-selection disabled class="{{ $bulkButton }}">Send Notification</button>
            <button type="submit" name="action" value="reactivate" data-requires-selection data-confirm="Are you sure you want to activate the selected members?" disabled class="{{ $bulkButton }}">Activate</button>
            <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected members?" disabled class="{{ $bulkButton }}">Deactivate</button>
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected members? Their follow ups are deleted too. This cannot be undone." disabled class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">
                <x-admin.icon name="trash" class="size-4" /> Delete
            </button>
            <x-form.error name="ids" class="w-full" />
        </form>

        @if ($members->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="users" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No birthdays between {{ $filter->rangeLabel() }}</p>
                <p class="text-sm text-slate-500">Members show up here when their Date of Birth is filled in on Add Member, Quick Member or Add Enquiry.</p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto xl:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3">
                                <label class="sr-only" for="select-all">Select all</label>
                                <input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600">
                            </th>
                            <th scope="col" class="px-3 py-3">Member Name &amp; Number</th>
                            <th scope="col" class="px-3 py-3">Member Code</th>
                            <th scope="col" class="px-3 py-3">Gender</th>
                            <th scope="col" class="px-3 py-3">Added By</th>
                            <th scope="col" class="px-3 py-3">Birthday Date</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                            <th scope="col" class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($members as $member)
                            @php($isBirthdayToday = $member->date_of_birth->isBirthday(today()))
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <label class="sr-only" for="select-{{ $member->id }}">Select {{ $member->customer_name }}</label>
                                    <input id="select-{{ $member->id }}" type="checkbox" name="ids[]" value="{{ $member->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                                </td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $member) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $member->customer_name }}</a>
                                    <p class="text-xs whitespace-nowrap text-slate-500">{{ $member->contact_number ?? 'Number not shared' }}</p>
                                    <p class="text-xs text-slate-400">{{ $member->branch->name }}</p>
                                </td>
                                <td class="px-3 py-3"><x-admin.copy-code :code="$member->code" /></td>
                                <td class="px-3 py-3 text-slate-700">{{ EnquiryOptions::label('gender', $member->gender) ?? '—' }}</td>
                                <td class="px-3 py-3 text-slate-700">{{ $member->creator?->name ?? 'System Generated' }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <p class="text-slate-700">{{ $member->date_of_birth->format('M d, Y') }}</p>
                                    @if ($isBirthdayToday)
                                        <span class="mt-1 inline-block rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Birthday today</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <x-admin.status-badge :status="$member->deactivated_at === null ? 'active' : 'closed'">{{ $member->deactivated_at === null ? 'Active' : 'Inactive' }}</x-admin.status-badge>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-1.5 xl:justify-end">
                                        @include('gym.follow-ups.partials.row-actions', ['enquiry' => $member])
                                        <a href="{{ route('gym.enquiries.edit', $member) }}" class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-700" title="Edit">
                                            <x-admin.icon name="document" class="size-4" />
                                            <span class="sr-only">Edit {{ $member->customer_name }}</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 xl:hidden">
                @foreach ($members as $member)
                    <li class="flex gap-3 p-4">
                        <div class="pt-0.5">
                            <label class="sr-only" for="select-card-{{ $member->id }}">Select {{ $member->customer_name }}</label>
                            <input id="select-card-{{ $member->id }}" type="checkbox" name="ids[]" value="{{ $member->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $member) }}" class="block truncate font-medium text-slate-900">{{ $member->customer_name }}</a>
                                    <p class="text-xs text-slate-500">{{ $member->contact_number ?? 'Number not shared' }}</p>
                                </div>
                                <x-admin.copy-code :code="$member->code" class="shrink-0" />
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-600">
                                <span>Born {{ $member->date_of_birth->format('M d, Y') }}</span>
                                @if ($member->date_of_birth->isBirthday(today()))
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 font-medium text-amber-700">Birthday today</span>
                                @endif
                                <x-admin.status-badge :status="$member->deactivated_at === null ? 'active' : 'closed'">{{ $member->deactivated_at === null ? 'Active' : 'Inactive' }}</x-admin.status-badge>
                            </div>
                            <p class="text-xs text-slate-500">{{ EnquiryOptions::label('gender', $member->gender) ?? 'Gender not shared' }} · Added by {{ $member->creator?->name ?? 'System Generated' }}</p>
                            @include('gym.follow-ups.partials.row-actions', ['enquiry' => $member])
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($members->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $members->links() }}
                </div>
            @endif
        @endif
    </section>

    {{-- SMS and app notifications: no provider is connected yet. --}}
    @foreach (['sms-dialog' => ['Send SMS', 'SMS Body', 'The SMS is sent only to numbers that are not on DND. Keep it short.'], 'notification-dialog' => ['Send Notification', 'Notification Body', 'Members get the notification only if they have installed your app.']] as $dialogId => [$dialogTitle, $bodyLabel, $dialogHint])
        <dialog id="{{ $dialogId }}" class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">{{ $dialogTitle }}</h2>
                <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
                    <x-admin.icon name="x" />
                </button>
            </div>
            <div class="flex flex-col gap-4 p-5">
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ $dialogTitle }} is not connected yet. Use Send Birthday Wishes for WhatsApp in the meantime.</p>
                @if ($dialogId === 'notification-dialog')
                    <div class="flex flex-col gap-1.5">
                        <label for="notification_title" class="text-sm font-medium text-slate-700">Notification title</label>
                        <input id="notification_title" type="text" maxlength="60" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none" placeholder="Short and clear">
                    </div>
                @endif
                <div class="flex flex-col gap-1.5">
                    <label for="{{ $dialogId }}-body" class="text-sm font-medium text-slate-700">{{ $bodyLabel }}</label>
                    <textarea id="{{ $dialogId }}-body" rows="4" maxlength="160" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"></textarea>
                    <p class="text-xs text-slate-500">{{ $dialogHint }} Up to 160 characters.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="button" disabled class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">{{ $dialogTitle }}</button>
            </div>
        </dialog>
    @endforeach

    @include('gym.enquiries.partials.follow-up-dialog')
    @include('gym.enquiries.partials.whatsapp-dialog')
</x-layouts.admin>
