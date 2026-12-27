@php
    use App\Support\EnquiryOptions;

    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $trainerOptions = $trainers->mapWithKeys(fn ($trainer) => [$trainer->id => $trainer->name])->all();
    $currentUserId = auth()->id();
@endphp

<x-layouts.admin title="Client DataBase" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Client DataBase</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Clients List</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Every enquiry and member in one place.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('gym.members.clients.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Export to CSV
            </a>
            <a href="{{ route('gym.members.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                <x-admin.icon name="plus" class="size-4" /> Add Member
            </a>
        </div>
    </x-slot:header>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('gym.enquiries.index') }}" class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-1.5 text-sm font-medium text-indigo-700 ring-1 ring-indigo-600/20 ring-inset hover:opacity-80">
            Total Enquiries <span class="rounded-full bg-white/70 px-1.5 text-xs tabular-nums">{{ $totalEnquiries }}</span>
        </a>
        <a href="{{ route('gym.members.index') }}" class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700 ring-1 ring-emerald-600/20 ring-inset hover:opacity-80">
            Total Members <span class="rounded-full bg-white/70 px-1.5 text-xs tabular-nums">{{ $totalMembers }}</span>
        </a>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white">
        @include('gym.members.partials.client-filters', [
            'route' => 'gym.members.clients',
            'fields' => ['source_promotion', 'employment_status', 'convertibility', 'client_rep', 'batch', 'gender', 'client_type', 'assigned_trainer', 'age_band'],
        ])

        {{-- Bulk actions --}}
        <form id="bulk-form" method="POST" action="{{ route('gym.enquiries.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <input type="hidden" name="subject" value="client">
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="button" data-whatsapp-open data-requires-selection disabled class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-sm font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50"><x-admin.icon name="chat" class="size-4" /> Send Customized WhatsApp</button>
            <button type="button" data-dialog-open="sms-dialog" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Send SMS</button>
            <button type="button" data-dialog-open="notification-dialog" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Send Notification</button>
            <button type="button" data-dialog-open="transfer-clients-dialog" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Transfer Client</button>
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected clients?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete</button>
        </form>

        @if ($clients->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="users" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No clients found</p>
                <p class="text-sm text-slate-500">Try a different search, date range or filter.</p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3">
                                <label class="sr-only" for="select-all">Select all</label>
                                <input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600">
                            </th>
                            <th scope="col" class="px-3 py-3">Client Code</th>
                            <th scope="col" class="px-3 py-3">Date of Entry</th>
                            <th scope="col" class="px-3 py-3">Name &amp; Number</th>
                            <th scope="col" class="px-3 py-3">Type</th>
                            <th scope="col" class="px-3 py-3">Handled By</th>
                            <th scope="col" class="px-3 py-3">Source of Promotion</th>
                            <th scope="col" class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($clients as $client)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <label class="sr-only" for="select-{{ $client->id }}">Select {{ $client->customer_name }}</label>
                                    <input id="select-{{ $client->id }}" type="checkbox" name="ids[]" value="{{ $client->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                                </td>
                                <td class="px-3 py-3"><x-admin.copy-code :code="$client->code" /></td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $client->enquiry_date->format('M j, Y') }}</td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $client) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $client->customer_name }}</a>
                                    <p class="text-xs whitespace-nowrap text-slate-500">{{ $client->contact_number ?? 'Number not shared' }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $client->is_member, 'bg-indigo-50 text-indigo-700' => ! $client->is_member])>{{ $client->is_member ? 'Member' : 'Enquiry' }}</span>
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ $client->clientRep?->name ?? 'Not Assigned' }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ EnquiryOptions::label('source_promotion', $client->source_promotion) }}</td>
                                <td class="px-3 py-3 text-right">
                                    @include('gym.members.partials.row-actions', ['client' => $client])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 lg:hidden">
                @foreach ($clients as $client)
                    <li class="flex gap-3 p-4">
                        <div class="pt-0.5">
                            <label class="sr-only" for="select-card-{{ $client->id }}">Select {{ $client->customer_name }}</label>
                            <input id="select-card-{{ $client->id }}" type="checkbox" name="ids[]" value="{{ $client->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $client) }}" class="block truncate font-medium text-slate-900">{{ $client->customer_name }}</a>
                                    <p class="text-xs text-slate-500">{{ $client->contact_number ?? 'Number not shared' }}</p>
                                    <x-admin.copy-code :code="$client->code" class="mt-1" />
                                </div>
                                @include('gym.members.partials.row-actions', ['client' => $client])
                            </div>
                            <dl class="grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                                <div><dt class="text-slate-400">Type</dt><dd class="text-slate-700">{{ $client->is_member ? 'Member' : 'Enquiry' }}</dd></div>
                                <div><dt class="text-slate-400">Entered</dt><dd class="text-slate-700">{{ $client->enquiry_date->format('M j, Y') }}</dd></div>
                                <div><dt class="text-slate-400">Handled by</dt><dd class="truncate text-slate-700">{{ $client->clientRep?->name ?? 'Not Assigned' }}</dd></div>
                                <div><dt class="text-slate-400">Source</dt><dd class="truncate text-slate-700">{{ EnquiryOptions::label('source_promotion', $client->source_promotion) }}</dd></div>
                            </dl>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($clients->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $clients->links() }}
                </div>
            @endif
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $clients->total() }} {{ Str::plural('client', $clients->total()) }}
        </div>
    </section>

    @include('gym.enquiries.partials.follow-up-dialog')
    <dialog id="transfer-clients-dialog" @if ($errors->hasAny(['transfer_from', 'transfer_to'])) data-open-on-load @endif aria-labelledby="transfer-clients-title" class="m-auto w-full max-w-md rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
        <form method="POST" action="{{ route('gym.members.clients.transfer') }}">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 id="transfer-clients-title" class="text-base font-semibold text-slate-900">Transfer Client</h2>
                <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close"><x-admin.icon name="x" class="size-5" /></button>
            </div>
            <div class="flex flex-col gap-4 p-5">
                <p class="text-sm text-slate-500">Every client of the first client rep{{ $selectedBranch ? ' at '.$selectedBranch->name : '' }} moves to the second.</p>
                <x-form.select name="transfer_from" label="Select Staff from" :options="$employees->pluck('name', 'id')->all()" placeholder="Select staff" required />
                <x-form.select name="transfer_to" label="Select Staff to" :options="$employees->pluck('name', 'id')->all()" placeholder="Select staff" required />
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" data-confirm="Transfer all clients of this client rep?" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Transfer</button>
            </div>
        </form>
    </dialog>

    @include('gym.enquiries.partials.message-dialogs')
    @include('gym.enquiries.partials.whatsapp-dialog')
</x-layouts.admin>
