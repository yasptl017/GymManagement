@php
    use App\Support\EnquiryOptions;

    $tabs = ['' => 'All', ...EnquiryOptions::for('convertibility')];
@endphp

<x-layouts.admin title="Enquiries" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Enquiries</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Enquiries</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
        </div>
        <a href="{{ route('gym.enquiries.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add enquiry
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1">
                @foreach ($tabs as $value => $label)
                    <a
                        href="{{ route('gym.enquiries.index', array_filter(['convertibility' => $value, 'status' => $status, 'search' => $search])) }}"
                        @class([
                            'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors',
                            'bg-white text-slate-900 shadow-sm' => $convertibility === $value,
                            'text-slate-500 hover:text-slate-900' => $convertibility !== $value,
                        ])
                    >{{ $label }}</a>
                @endforeach
            </div>

            <form action="{{ route('gym.enquiries.index') }}" method="GET" class="flex flex-col gap-2 sm:flex-row">
                @if ($convertibility !== '')
                    <input type="hidden" name="convertibility" value="{{ $convertibility }}">
                @endif
                <label for="enquiry-status" class="sr-only">Status</label>
                <select id="enquiry-status" name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    <option value="">Any status</option>
                    @foreach (EnquiryOptions::for('status') as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="relative sm:w-72">
                    <label for="enquiry-search" class="sr-only">Search enquiries</label>
                    <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input
                        id="enquiry-search"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Name, mobile or email"
                        class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    >
                </div>
            </form>
        </div>

        @if ($enquiries->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="chat" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No enquiries found</p>
                <p class="text-sm text-slate-500">
                    @if ($search !== '' || $convertibility !== '' || $status !== '')
                        Try a different search or filter.
                    @else
                        New leads you add will show up here.
                    @endif
                </p>
                <a href="{{ route('gym.enquiries.create') }}" class="mt-2 text-sm font-medium text-indigo-600 hover:text-indigo-500">Add an enquiry</a>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Customer</th>
                            <th scope="col" class="px-5 py-3">Mobile</th>
                            <th scope="col" class="px-5 py-3">Branch</th>
                            <th scope="col" class="px-5 py-3">Source</th>
                            <th scope="col" class="px-5 py-3">Lead</th>
                            <th scope="col" class="px-5 py-3">Next follow up</th>
                            <th scope="col" class="px-5 py-3">Enquiry date</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($enquiries as $enquiry)
                            @php($followUp = $enquiry->latestFollowUp)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $enquiry->customer_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $enquiry->customer_email ?? EnquiryOptions::label('gender', $enquiry->gender) }}</p>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">{{ $enquiry->mobile ?? 'Not shared' }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $enquiry->branch->name }}</td>
                                <td class="px-5 py-3.5 text-slate-600">
                                    <p>{{ EnquiryOptions::label('source_enquiry', $enquiry->source_enquiry) }}</p>
                                    <p class="text-xs text-slate-400">{{ EnquiryOptions::label('source_promotion', $enquiry->source_promotion) }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($followUp)
                                        <x-admin.status-badge :status="$followUp->convertibility" />
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if ($followUp)
                                        <p @class(['font-medium', 'text-rose-600' => $followUp->next_followup_date->isPast() && ! $followUp->next_followup_date->isToday(), 'text-slate-900' => ! $followUp->next_followup_date->isPast() || $followUp->next_followup_date->isToday()])>
                                            {{ $followUp->next_followup_date->isToday() ? 'Today' : $followUp->next_followup_date->format('M j, Y') }}
                                        </p>
                                        <p class="text-xs text-slate-500">{{ EnquiryOptions::label('contact_type', $followUp->contact_type) }} · {{ $followUp->assigned_to }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">{{ $enquiry->enquiry_date->format('M j, Y') }}</td>
                                <td class="px-5 py-3.5"><x-admin.status-badge :status="$enquiry->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 lg:hidden">
                @foreach ($enquiries as $enquiry)
                    @php($followUp = $enquiry->latestFollowUp)
                    <li class="flex flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-900">{{ $enquiry->customer_name }}</p>
                                <p class="text-xs text-slate-500">{{ $enquiry->mobile ?? 'Mobile not shared' }} · {{ $enquiry->branch->name }}</p>
                            </div>
                            <div class="flex shrink-0 gap-1.5">
                                @if ($followUp)
                                    <x-admin.status-badge :status="$followUp->convertibility" />
                                @endif
                                <x-admin.status-badge :status="$enquiry->status" />
                            </div>
                        </div>
                        <dl class="grid grid-cols-3 gap-2 text-xs">
                            <div><dt class="text-slate-400">Source</dt><dd class="truncate text-slate-700">{{ EnquiryOptions::label('source_enquiry', $enquiry->source_enquiry) }}</dd></div>
                            <div><dt class="text-slate-400">Enquired</dt><dd class="text-slate-700">{{ $enquiry->enquiry_date->format('M j') }}</dd></div>
                            <div><dt class="text-slate-400">Follow up</dt><dd class="text-slate-700">{{ $followUp?->next_followup_date->format('M j') ?? '-' }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>

            @if ($enquiries->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $enquiries->links() }}
                </div>
            @endif
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $enquiries->total() }} {{ Str::plural('enquiry', $enquiries->total()) }}
        </div>
    </section>
</x-layouts.admin>
