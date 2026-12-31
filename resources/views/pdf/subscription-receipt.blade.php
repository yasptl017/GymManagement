@php
    $money = fn (float $amount): string => 'Rs. '.number_format($amount, 2, '.', '');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt {{ $receiptNumber }}</title>
    <style>
        @page { margin: 28px 30px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #111827; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .muted { color: #374151; }
        .bold { font-weight: bold; }
        .center { text-align: center; }
        .right { text-align: right; }
        .rule { border: 0; border-top: 2px solid #111827; margin: 12px 0; }
        .header td { vertical-align: middle; }
        .gym-name { font-size: 24px; font-weight: bold; margin: 0 0 4px; }
        .header p { margin: 2px 0; line-height: 1.45; }
        .photo { margin-top: 10px; }
        .photo img { width: 100%; border-radius: 4px; }
        .billed p { margin: 3px 0; }
        .billed .title { font-size: 13px; font-weight: bold; margin: 0; }
        .billed .name { font-size: 13px; font-weight: bold; margin: 0 0 4px; }
        .meta td { padding: 2px 0; }
        .meta td.label { font-weight: bold; width: 125px; }
        .items th { text-align: center; padding: 3px 4px; font-size: 11px; }
        .items td { text-align: center; padding: 3px 4px; }
        .items th:first-child, .items td:first-child { text-align: left; }
        .box { border: 2px solid #111827; margin-top: 14px; }
        .box > tbody > tr > td { padding: 4px; }
        .bar { background: #c4c4c4; font-weight: bold; text-align: center; padding: 6px; margin-bottom: 8px; font-size: 12px; }
        .grid { border: 2px solid #111827; }
        .grid th, .grid td { border: 2px solid #111827; padding: 9px 6px; text-align: center; }
        .grid th { font-weight: bold; }
        .totals { border: 2px solid #111827; margin-top: 30px; }
        .totals td { border: 2px solid #111827; padding: 10px 6px; text-align: center; }
        .totals td.label { font-weight: bold; }
        .words { background: #c4c4c4; font-weight: bold; padding: 8px 14px; margin-top: 12px; font-size: 12px; }
        .signature { margin-top: 14px; text-align: right; font-size: 14px; font-weight: bold; }
        .signature p { margin: 0 0 16px; }
        .terms h2 { font-size: 18px; margin: 10px 0 6px; }
        .terms p { margin: 0 0 8px; font-size: 10px; }
        .toolbar { display: none; }
        @media screen {
            body.page { max-width: 820px; margin: 24px auto; padding: 0 16px; }
            .toolbar { display: block; margin-bottom: 16px; }
            .toolbar a, .toolbar button { display: inline-block; margin-right: 8px; padding: 8px 18px; border-radius: 8px; border: 1px solid #4f46e5; font: 600 13px Arial, sans-serif; cursor: pointer; text-decoration: none; }
            .toolbar a { background: #4f46e5; color: #fff; }
            .toolbar button { background: #fff; color: #4f46e5; }
        }
    </style>
</head>
<body @isset($pdfUrl) class="page" @endisset>
    @isset($pdfUrl)
        <div class="toolbar">
            <a href="{{ $pdfUrl }}">Download PDF</a>
            <button type="button" onclick="window.print()">Print</button>
        </div>
    @endisset
    <table class="header">
        <tr>
            <td style="width: 28%;">
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $gymName }}" style="max-width: 170px; max-height: 80px;">
                @endif
            </td>
            <td class="center">
                <p class="gym-name">{{ $gymName }}</p>
                @if ($branchName !== $gymName)
                    <p class="bold">{{ $branchName }}</p>
                @endif
                @if ($address !== '')
                    <p class="muted">{{ $address }}</p>
                @endif
                @if ($phone)
                    <p><span class="bold">Phone</span>: {{ $phone }}</p>
                @endif
                @if ($email)
                    <p><span class="bold">Email</span>: {{ $email }}</p>
                @endif
                @if ($gstNumber)
                    <p><span class="bold">GSTIN</span>: {{ $gstNumber }}</p>
                @endif
            </td>
            <td style="width: 12%;"></td>
        </tr>
    </table>

    @if ($photo)
        <div class="photo"><img src="{{ $photo }}" alt="{{ $branchName }}"></div>
    @endif

    <hr class="rule">

    <table class="billed">
        <tr>
            <td style="width: 60%;">
                <p class="title">Billed To (Member):</p>
                <p class="name">{{ $member->customer_name }}</p>
                @if ($memberPhone !== '')
                    <p><span class="bold">Phone</span> : {{ $memberPhone }}</p>
                @endif
                <p><span class="bold">Member Code</span> : {{ $memberCode }}</p>
                @if ($member->customer_email)
                    <p style="margin-top: 12px;"><span class="bold">Email</span> :</p>
                    <p>{{ $member->customer_email }}</p>
                @endif
            </td>
            <td style="width: 40%; padding-top: 18px;">
                <table class="meta">
                    <tr><td class="label">Receipt Number :</td><td>{{ $receiptNumber }}</td></tr>
                    @if ($transactionNumber)
                        <tr><td class="label">Transaction No. :</td><td>{{ $transactionNumber }}</td></tr>
                    @endif
                    <tr><td class="label">Receipt Date :</td><td>{{ $receiptDate }}</td></tr>
                    @if ($receiptTime)
                        <tr><td class="label">Receipt Time :</td><td>{{ $receiptTime }}</td></tr>
                    @endif
                    <tr><td class="label">Payment Status :</td><td>{{ $status }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <hr class="rule">

    <table class="items">
        <thead>
            <tr>
                <th>Qty</th>
                <th>Membership</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>MRP</th>
                <th>Net Price</th>
                <th>Discount</th>
                @if ($tax > 0)
                    <th>GST</th>
                @endif
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $subscription->plan_name }}</td>
                <td>{{ $subscription->start_date?->format('d-m-Y') }}</td>
                <td>{{ $subscription->end_date?->format('d-m-Y') }}</td>
                <td>{{ number_format($mrp, 2, '.', '') }}</td>
                <td>{{ $money($netPrice) }}</td>
                <td>{{ $money($discount) }}</td>
                @if ($tax > 0)
                    <td>{{ $money($tax) }}</td>
                @endif
                <td>{{ $money($total) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="box">
        <tr>
            <td style="width: 78%; border-right: 2px solid #111827;">
                <div class="bar">Payment Details</div>
                <table class="grid">
                    <thead>
                        <tr>
                            <th>Payment Date</th>
                            <th>Receipt No.</th>
                            <th>Membership</th>
                            <th>Mode Of Payment</th>
                            <th>Net Amount</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td>{{ $payment['date'] }}</td>
                                <td>{{ $payment['number'] }}</td>
                                <td>{{ $subscription->plan_name }}</td>
                                <td>{{ $payment['mode'] }}</td>
                                <td>{{ $money($payment['net']) }}</td>
                                <td>{{ $money($payment['amount']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No payment received yet.</td></tr>
                        @endforelse
                        <tr>
                            <td colspan="4" class="bold">Total</td>
                            <td>{{ $money($payments->sum('net')) }}</td>
                            <td>{{ $money($payments->sum('amount')) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="width: 22%;">
                <table class="totals">
                    <tr><td class="label">Total</td><td>{{ $money($total) }}</td></tr>
                    <tr><td class="label">Paid</td><td>{{ $money($paid) }}</td></tr>
                    @if ($writtenOff > 0)
                        <tr><td class="label">Written Off</td><td>{{ $money($writtenOff) }}</td></tr>
                    @endif
                    <tr><td class="label">Balance</td><td>{{ $money($balance) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="words">Total Amount In Words : {{ $amountInWords }}</div>

    <div class="signature">
        <p>Collected by &amp; Signature</p>
        <p style="margin-right: 50px;">{{ $collectedBy }}</p>
    </div>

    @if ($terms !== [])
        <div class="terms">
            <h2>Terms &amp; Conditions:</h2>
            @foreach ($terms as $number => $term)
                <p>{{ $number + 1 }}. {{ $term }}</p>
            @endforeach
        </div>
    @endif
</body>
</html>
