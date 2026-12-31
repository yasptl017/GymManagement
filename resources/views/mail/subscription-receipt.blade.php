<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #0f172a;">
    <p>Dear {{ $subscription->member->customer_name }},</p>
    <p>Thanks for subscribing to <strong>{{ $subscription->plan_name }}</strong> at {{ $subscription->branch->name }}.</p>
    <table cellpadding="6" style="border-collapse: collapse;">
        <tr><td>Invoice</td><td>{{ $subscription->invoice_number }}</td></tr>
        <tr><td>Membership</td><td>{{ $subscription->start_date->format('d M Y') }} – {{ $subscription->end_date->format('d M Y') }}</td></tr>
        <tr><td>Total Billing Amount</td><td>{{ number_format((float) $subscription->total_price, 2) }}</td></tr>
        <tr><td>Paid Amount</td><td>{{ number_format((float) $subscription->paid_amount, 2) }}</td></tr>
        <tr><td>Balance Amount</td><td>{{ $subscription->balance }}</td></tr>
    </table>
    <p>Your receipt is attached as a PDF. You can also <a href="{{ $invoiceUrl }}">view it online</a>.</p>
    <p>Feel free to contact us in case of any queries.</p>
</body>
</html>
