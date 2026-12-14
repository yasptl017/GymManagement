@php
    use App\Support\EnquiryOptions;

    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $details = [
        'Mobile' => $enquiry->contact_number ?? 'Not shared',
        'Email' => $enquiry->customer_email ?? '—',
        'Branch' => $enquiry->branch->name,
        'Enquiry date' => $enquiry->enquiry_date->format('M j, Y'),
        'Handled by' => $enquiry->clientRep?->name ?? 'Not Assigned',
        'Assigned trainer' => $enquiry->assignedTrainer?->name ?? '—',
        'Source of enquiry' => EnquiryOptions::label('source_enquiry', $enquiry->source_enquiry),
        'Source of promotion' => EnquiryOptions::label('source_promotion', $enquiry->source_promotion),
        'Followup stage' => EnquiryOptions::label('followup_stage', $enquiry->followup_stage) ?? '—',
        'Trial booked' => $enquiry->has_trial_booked ? 'Yes' : 'No',
    ];
@endphp

<x-layouts.admin :title="'Follow ups · '.$enquiry->customer_name" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.enquiries.index') }}" class="hover:text-slate-700">Enquiries</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $enquiry->code }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $enquiry->customer_name }}</h1>
                <x-admin.status-badge :status="$enquiry->status" />
                @if ($enquiry->deactivated_at)
                    <x-admin.status-badge status="closed">Deactivated</x-admin.status-badge>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-500">Follow up history</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($enquiry->whatsapp_url)
                <a href="{{ $enquiry->whatsapp_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">
                    <x-admin.icon name="chat" class="size-4" /> WhatsApp
                </a>
                <button type="button" data-whatsapp-open data-whatsapp-id="{{ $enquiry->id }}" data-whatsapp-name="{{ $enquiry->customer_name }}" class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-white px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-50">
                    <x-admin.icon name="document" class="size-4" /> WhatsApp Template
                </button>
            @endif
            <a href="{{ route('gym.enquiries.edit', $enquiry) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Edit enquiry
            </a>
        </div>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="flex flex-col gap-6 xl:col-span-2">
            {{-- Add follow up --}}
            <form method="POST" action="{{ route('gym.enquiries.follow-ups.store', $enquiry) }}" novalidate>
                @csrf
                <x-form.section title="Add Follow up" description="Log the latest contact and plan the next one." icon="clock">
                    @include('gym.enquiries.partials.follow-up-fields', [
                        'typeOptions' => EnquiryOptions::for('followup_type'),
                        'values' => [
                            'followup_type' => 'enquiry',
                            'followup_assigned_to_id' => $currentUserId,
                            'followup_response' => 'follow_up_again',
                            'followup_contact_type' => 'phone',
                        ],
                    ])
                    <div class="flex justify-end sm:col-span-2 xl:col-span-3">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add Follow up</button>
                    </div>
                </x-form.section>
            </form>

            {{-- History --}}
            <section class="rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-900">History</h2>
                    <p class="text-sm text-slate-500">{{ $followUps->count() }} {{ Str::plural('follow up', $followUps->count()) }}, newest first.</p>
                </div>
                <ol class="flex flex-col gap-0 p-5">
                    @forelse ($followUps as $followUp)
                        <li class="relative flex gap-4 pb-6 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute top-8 bottom-0 left-4 w-px bg-slate-200" aria-hidden="true"></span>
                            @endunless
                            <span class="relative flex size-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 ring-4 ring-white">
                                <x-admin.icon name="clock" class="size-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-medium text-slate-900">{{ EnquiryOptions::label('followup_type', $followUp->type) }}</p>
                                    <x-admin.status-badge :status="$followUp->convertibility" />
                                    <span class="text-xs text-slate-400">{{ $followUp->created_at->format('M j, Y g:i a') }}</span>
                                </div>
                                <p class="mt-1 text-sm text-slate-700">{{ $followUp->comment }}</p>
                                <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs sm:grid-cols-4">
                                    <div><dt class="text-slate-400">Response</dt><dd class="text-slate-700">{{ EnquiryOptions::label('response', $followUp->response) }}</dd></div>
                                    <div><dt class="text-slate-400">Contact</dt><dd class="text-slate-700">{{ EnquiryOptions::label('contact_type', $followUp->contact_type) }}</dd></div>
                                    <div><dt class="text-slate-400">Assigned to</dt><dd class="text-slate-700">{{ $followUp->assignee?->name ?? '—' }}</dd></div>
                                    <div><dt class="text-slate-400">Next follow up</dt><dd class="text-slate-700">{{ $followUp->next_followup_date->format('M j, Y') }}</dd></div>
                                    @if ($followUp->convertibility === 'expected')
                                        <div><dt class="text-slate-400">Expected date</dt><dd class="text-slate-700">{{ $followUp->expected_date?->format('M j, Y') }}</dd></div>
                                        <div><dt class="text-slate-400">Expected amount</dt><dd class="text-slate-700">₹{{ number_format((float) $followUp->expected_amount, 2) }}</dd></div>
                                    @endif
                                </dl>
                                <p class="mt-1 text-xs text-slate-400">Logged by {{ $followUp->creator?->name ?? 'unknown' }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-500">No follow up created for this client yet.</li>
                    @endforelse
                </ol>
            </section>
        </div>

        {{-- Enquiry details --}}
        <aside class="flex flex-col gap-4">
            <section class="rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-900">Enquiry details</h2>
                    <button type="button" data-copy="{{ $enquiry->code }}" class="rounded border border-slate-200 px-1.5 py-0.5 font-mono text-xs text-slate-600 hover:bg-slate-100">{{ $enquiry->code }}</button>
                </div>
                <dl class="divide-y divide-slate-100">
                    @foreach ($details as $label => $value)
                        <div class="flex justify-between gap-4 px-5 py-2.5 text-sm">
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="text-right font-medium text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
            @if ($enquiry->remarks)
                <section class="rounded-xl border border-slate-200 bg-white px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">Remarks</h2>
                    <p class="mt-1 text-sm whitespace-pre-line text-slate-600">{{ $enquiry->remarks }}</p>
                </section>
            @endif
        </aside>
    </div>

    @include('gym.enquiries.partials.whatsapp-dialog')
</x-layouts.admin>
