@php
    use App\Support\ClientFilter;
    use App\Support\EnquiryOptions;

    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $trainerOptions = $trainers->mapWithKeys(fn ($trainer) => [$trainer->id => $trainer->name])->all();
    $currentUserId = auth()->id();
    $isDeactivatedView = $filter->showsDeactivated();
    $subscriptionTone = ['Live' => 'active', 'Pending' => 'pending', 'Inactive' => 'expired', 'No Subscription' => 'closed'];
@endphp

<x-layouts.admin title="My Members" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Members</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $isDeactivatedView ? 'Deactivated Members' : 'My Members Listing' }}</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('gym.members.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Export to CSV
            </a>
            <a href="{{ route('gym.members.import.errors') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                Incorrect Entries <span class="rounded-full bg-slate-100 px-1.5 text-xs tabular-nums">{{ $importErrorCount }}</span>
            </a>
            <a href="{{ route('gym.members.import.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Import Members
            </a>
            <a href="{{ route('gym.members.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                <x-admin.icon name="plus" class="size-4" /> Add Member
            </a>
        </div>
    </x-slot:header>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('gym.members.index') }}" class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700 ring-1 ring-emerald-600/20 ring-inset hover:opacity-80">
            Total Members <span class="rounded-full bg-white/70 px-1.5 text-xs tabular-nums">{{ $totalMembers }}</span>
        </a>
        @foreach (['live' => 'Total Active', 'inactive' => 'Inactive', 'without' => 'No Subscription', 'pending' => 'Pending'] as $status => $statusLabel)
            <a href="{{ route('gym.members.index', ['member_status' => $status]) }}" @class([
                'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-medium ring-1 ring-inset hover:opacity-80',
                'bg-indigo-600 text-white ring-indigo-600' => $filter->get('member_status') === $status,
                'bg-white text-slate-700 ring-slate-200' => $filter->get('member_status') !== $status,
            ])>
                {{ $statusLabel }} <span class="rounded-full bg-slate-100 px-1.5 text-xs text-slate-700 tabular-nums">{{ $statusCounts[$status] }}</span>
            </a>
        @endforeach
        <a href="{{ route('gym.analysis.members') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View Analysis</a>
        <span class="mx-1 hidden h-5 w-px bg-slate-200 sm:block"></span>
        @if ($isDeactivatedView)
            <a href="{{ route('gym.members.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">&larr; Back to active members</a>
        @else
            <a href="{{ route('gym.members.index', ['view' => 'deactivated']) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">Deactivated Members</a>
        @endif
    </div>

    <section class="rounded-xl border border-slate-200 bg-white">
        @include('gym.members.partials.client-filters', [
            'route' => 'gym.members.index',
            'fields' => ['source_promotion', 'gender', 'convertibility', 'client_rep', 'assigned_trainer', 'member_status', 'service', 'plan', 'age_band', 'level', 'segment'],
        ])

        {{-- Bulk actions --}}
        <form id="bulk-form" method="POST" action="{{ route('gym.enquiries.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <input type="hidden" name="subject" value="member">
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="button" data-whatsapp-open data-requires-selection disabled class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-sm font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50"><x-admin.icon name="chat" class="size-4" /> Send Customized WhatsApp</button>
            <button type="button" data-dialog-open="sms-dialog" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Send SMS</button>
            <button type="button" data-dialog-open="notification-dialog" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Send Notification</button>
            <button type="button" data-dialog-open="email-dialog" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Send Email</button>
            @if ($isDeactivatedView)
                <button type="submit" name="action" value="reactivate" data-requires-selection data-confirm="Are you sure you want to activate the selected members?" disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Activate</button>
            @else
                <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected members?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Deactivate</button>
            @endif
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected members?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete</button>
        </form>

        @if ($members->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="users" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No members found</p>
                <p class="text-sm text-slate-500">A client becomes a member when their enquiry is closed or a subscription is added for them.</p>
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
                            <th scope="col" class="px-3 py-3">Member Name &amp; Number</th>
                            <th scope="col" class="px-3 py-3">Member Code</th>
                            <th scope="col" class="px-3 py-3">Gender</th>
                            <th scope="col" class="px-3 py-3">Added By</th>
                            <th scope="col" class="px-3 py-3">Checkin Status</th>
                            <th scope="col" class="px-3 py-3">App Access</th>
                            <th scope="col" class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($members as $member)
                            @php($subscriptionStatus = ClientFilter::subscriptionStatusLabel($member->latestSubscription))
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <label class="sr-only" for="select-{{ $member->id }}">Select {{ $member->customer_name }}</label>
                                    <input id="select-{{ $member->id }}" type="checkbox" name="ids[]" value="{{ $member->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                                </td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('gym.members.show', $member) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $member->customer_name }}</a>
                                    <p class="text-xs whitespace-nowrap text-slate-500">{{ $member->contact_number ?? 'Number not shared' }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <x-admin.status-badge :status="$subscriptionTone[$subscriptionStatus]">{{ $subscriptionStatus }}</x-admin.status-badge>
                                        @if ($member->latestSubscription)
                                            <span class="text-xs text-slate-500">{{ $member->latestSubscription->plan_name }} · ends {{ $member->latestSubscription->end_date->format('M j, Y') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3"><x-admin.copy-code :code="$member->code" /></td>
                                <td class="px-3 py-3 text-slate-600">{{ EnquiryOptions::label('gender', $member->gender) }}</td>
                                <td class="px-3 py-3 text-slate-700">{{ $member->creator?->name ?? '—' }}</td>
                                <td class="px-3 py-3">
                                    <span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $member->is_training, 'bg-slate-100 text-slate-600' => ! $member->is_training])>{{ $member->is_training ? 'Training' : 'Not Training' }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <x-admin.status-badge :status="$member->deactivated_at ? 'closed' : 'active'">{{ $member->deactivated_at ? 'Deactivated' : 'Active' }}</x-admin.status-badge>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    @include('gym.members.partials.row-actions', ['client' => $member])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 lg:hidden">
                @foreach ($members as $member)
                    @php($subscriptionStatus = ClientFilter::subscriptionStatusLabel($member->latestSubscription))
                    <li class="flex gap-3 p-4">
                        <div class="pt-0.5">
                            <label class="sr-only" for="select-card-{{ $member->id }}">Select {{ $member->customer_name }}</label>
                            <input id="select-card-{{ $member->id }}" type="checkbox" name="ids[]" value="{{ $member->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('gym.members.show', $member) }}" class="block truncate font-medium text-slate-900">{{ $member->customer_name }}</a>
                                    <p class="text-xs text-slate-500">{{ $member->contact_number ?? 'Number not shared' }}</p>
                                    <x-admin.copy-code :code="$member->code" class="mt-1" />
                                </div>
                                @include('gym.members.partials.row-actions', ['client' => $member])
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-admin.status-badge :status="$subscriptionTone[$subscriptionStatus]">{{ $subscriptionStatus }}</x-admin.status-badge>
                                <span class="text-xs text-slate-500">{{ $member->is_training ? 'Training' : 'Not Training' }}</span>
                            </div>
                            <dl class="grid grid-cols-2 gap-2 text-xs">
                                <div><dt class="text-slate-400">Gender</dt><dd class="text-slate-700">{{ EnquiryOptions::label('gender', $member->gender) }}</dd></div>
                                <div><dt class="text-slate-400">Added by</dt><dd class="truncate text-slate-700">{{ $member->creator?->name ?? '—' }}</dd></div>
                            </dl>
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

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $members->total() }} {{ Str::plural('member', $members->total()) }}
        </div>
    </section>

    @include('gym.enquiries.partials.follow-up-dialog')
    @include('gym.enquiries.partials.message-dialogs')
    @include('gym.enquiries.partials.whatsapp-dialog')
</x-layouts.admin>
