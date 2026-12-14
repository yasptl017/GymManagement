{{-- Enquiry lookup results, loaded into the lookup popup. --}}
@if ($enquiries->isEmpty())
    <p class="px-5 py-10 text-center text-sm text-slate-500">{{ $search === '' ? 'No enquiries yet.' : "No enquiries match \"{$search}\"." }}</p>
@else
    <ul class="divide-y divide-slate-100">
        @foreach ($enquiries as $enquiry)
            <li class="flex items-center justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-slate-900">{{ $enquiry->customer_name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $enquiry->contact_number ?? 'Number not shared' }} · {{ $enquiry->branch->name }} · {{ \App\Support\EnquiryOptions::label('status', $enquiry->status) }}</p>
                </div>
                <x-admin.copy-code :code="$enquiry->code" class="shrink-0" />
            </li>
        @endforeach
    </ul>
    @if ($total > $limit)
        <p class="border-t border-slate-100 px-5 py-2.5 text-xs text-slate-500">Showing {{ $limit }} of {{ $total }}. Type a name, mobile number or code to narrow down.</p>
    @endif
@endif
