@php
    use App\Support\AccountOptions;
    $tax = $subscription->account_data['tax_amount'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $subscription->invoice_number }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white p-8 text-slate-900">
    <main class="mx-auto max-w-3xl">
        <button data-accounts-print class="mb-6 rounded-lg bg-indigo-600 px-5 py-2 text-sm text-white print:hidden">Print / Save PDF</button>
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h1 class="text-2xl font-semibold">{{ $subscription->branch->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $subscription->branch->address }}</p>
            </div>
            <div class="text-right">
                <h2 class="text-lg font-semibold">Invoice</h2>
                <p class="text-sm text-slate-500">{{ $subscription->invoice_number }} · {{ $subscription->invoice_date?->format('d M Y') }}</p>
            </div>
        </div>
        <p class="mt-6 text-sm"><span class="text-slate-500">Billed to:</span> <strong>{{ $subscription->member?->customer_name }}</strong> (CL-{{ $subscription->enquiry_id }})</p>
        <table class="mt-6 w-full border-collapse text-left text-sm">
            <thead><tr class="border-b border-slate-300"><th class="py-2">Plan Name</th><th class="py-2">Start Date</th><th class="py-2">End Date</th><th class="py-2 text-right">Amount</th></tr></thead>
            <tbody>
                <tr class="border-b border-slate-200">
                    <td class="py-2">{{ $subscription->plan_name }}</td>
                    <td class="py-2">{{ $subscription->start_date?->format('d M Y') }}</td>
                    <td class="py-2">{{ $subscription->end_date?->format('d M Y') }}</td>
                    <td class="py-2 text-right">{{ number_format((float) $subscription->total_price - (float) ($tax ?? 0), 2) }}</td>
                </tr>
            </tbody>
        </table>
        <dl class="ml-auto mt-4 grid max-w-xs grid-cols-2 gap-2 text-sm">
            <dt class="text-slate-500">GST</dt><dd class="text-right">{{ $tax === null ? '—' : number_format((float) $tax, 2) }}</dd>
            <dt class="text-slate-500">Total Sale Amount</dt><dd class="text-right font-semibold">{{ number_format((float) $subscription->total_price, 2) }}</dd>
            <dt class="text-slate-500">Paid</dt><dd class="text-right">{{ number_format((float) $subscription->paid_amount, 2) }}</dd>
            <dt class="text-slate-500">Balance</dt><dd class="text-right">{{ number_format((float) $subscription->balance, 2) }}</dd>
        </dl>
        @if($receipts->isNotEmpty())
            <h3 class="mt-8 text-sm font-semibold">Receipts</h3>
            <ul class="mt-2 divide-y divide-slate-100 text-sm">
                @foreach($receipts as $receipt)
                    <li class="flex justify-between py-2"><span>REC-{{ str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT) }} · {{ $receipt->paid_on->format('d M Y') }} · {{ AccountOptions::PAYMENT_MODES[$receipt->payment_mode] ?? $receipt->payment_mode }}</span><span>{{ number_format((float) $receipt->amount, 2) }}</span></li>
                @endforeach
            </ul>
        @endif
        <p class="mt-16 text-sm">Authorized signature ____________________</p>
    </main>
</body>
</html>
