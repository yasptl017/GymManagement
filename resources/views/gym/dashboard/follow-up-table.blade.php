{{-- Follow-ups of the dashboard. Needs $rows, $expected (bool: show the expected payment columns) and $empty. --}}
@php
    use App\Support\EnquiryOptions;
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
            <tr>
                <th scope="col" class="px-4 py-3">Type</th>
                <th scope="col" class="px-4 py-3">Name &amp; Number</th>
                @unless ($expected)
                    <th scope="col" class="px-4 py-3">Follow up Date</th>
                @endunless
                <th scope="col" class="px-4 py-3">Assign/Schedule by</th>
                <th scope="col" class="px-4 py-3">To Do</th>
                @if ($expected)
                    <th scope="col" class="px-4 py-3">Expected Date</th>
                    <th scope="col" class="px-4 py-3 text-right">Expected Amount</th>
                @else
                    <th scope="col" class="px-4 py-3">Convertibility</th>
                @endif
                <th scope="col" class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 align-top">
            @forelse ($rows as $followUp)
                <tr>
                    <td class="px-4 py-3 text-slate-700">{{ EnquiryOptions::label('followup_type', $followUp->type) ?? $followUp->type }}</td>
                    <td class="px-4 py-3"><p class="font-medium text-slate-900">{{ $followUp->enquiry->customer_name }}</p><p class="text-xs text-slate-500">{{ $followUp->enquiry->contact_number ?? 'Number not shared' }}</p></td>
                    @unless ($expected)
                        <td @class(['px-4 py-3 whitespace-nowrap', 'text-rose-600' => $followUp->next_followup_date->isPast() && ! $followUp->next_followup_date->isToday(), 'text-slate-600' => ! $followUp->next_followup_date->isPast() || $followUp->next_followup_date->isToday()])>{{ $followUp->next_followup_date->format('M j, Y') }}</td>
                    @endunless
                    <td class="px-4 py-3 text-xs text-slate-600"><p>{{ $followUp->assignee?->name ?? 'Unassigned' }}</p><p class="text-slate-400">by {{ $followUp->creator?->name ?? 'System' }}</p></td>
                    <td class="max-w-72 px-4 py-3 text-xs text-slate-600">{{ Str::limit($followUp->comment, 90) }}</td>
                    @if ($expected)
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ ($followUp->expected_date ?? $followUp->next_followup_date)->format('M j, Y') }}</td>
                        <td class="px-4 py-3 text-right font-medium whitespace-nowrap text-slate-900 tabular-nums">₹{{ number_format((float) $followUp->expected_amount, 2) }}</td>
                    @else
                        <td class="px-4 py-3"><x-admin.status-badge :status="$followUp->convertibility">{{ EnquiryOptions::label('convertibility', $followUp->convertibility) }}</x-admin.status-badge></td>
                    @endif
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <button type="button" data-follow-up-for="{{ route('gym.enquiries.follow-ups.store', $followUp->enquiry) }}" data-follow-up-id="{{ $followUp->enquiry->id }}" data-follow-up-name="{{ $followUp->enquiry->customer_name }}" class="rounded-lg border border-indigo-200 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Actions</button>
                        <a href="{{ route('gym.enquiries.follow-ups.index', $followUp->enquiry) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">See history</a>
                        @if ($followUp->enquiry->whatsapp_url)
                            <a href="{{ $followUp->enquiry->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-emerald-200 px-2.5 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-50">WhatsApp</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">{{ $empty }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
