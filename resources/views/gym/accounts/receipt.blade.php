@php
    use App\Support\AccountOptions;
    $receiptNumber = 'REC-'.str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $receiptNumber }}</title>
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
                <h2 class="text-lg font-semibold">{{ $receipt->kind === 'refund' ? 'Refund Receipt' : 'Payment Receipt' }}</h2>
                <p class="text-sm text-slate-500">{{ $receiptNumber }} · {{ $receipt->paid_on->format('d M Y') }}</p>
            </div>
        </div>
        <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
            @foreach([
                'Customer Name' => $subscription->member?->customer_name,
                'Customer Id.' => 'CL-'.$subscription->enquiry_id,
                'Invoice No.' => $subscription->invoice_number,
                'Plan Name' => $subscription->plan_name,
                'Start Date' => $subscription->start_date?->format('d M Y'),
                'End Date' => $subscription->end_date?->format('d M Y'),
                'Mode' => AccountOptions::PAYMENT_MODES[$receipt->payment_mode] ?? $receipt->payment_mode,
                'Receipt added by' => $receipt->creator?->name,
                'Total Bill Amount' => number_format((float) $subscription->total_price, 2),
                'Receipt Paid Amount' => number_format((float) $receipt->amount, 2),
                'Total Balance Amount' => number_format((float) $subscription->balance, 2),
                'Note' => $receipt->note,
            ] as $label => $value)
                <dt class="text-slate-500">{{ $label }}</dt><dd class="font-medium">{{ $value ?: '—' }}</dd>
            @endforeach
        </dl>
        <p class="mt-16 text-sm">Authorized signature ____________________</p>
    </main>
</body>
</html>
