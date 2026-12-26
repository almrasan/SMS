<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Receipt</title>@include('reports.style')</head>
<body>
    <div class="footer">Generated {{ now()->format('Y-m-d H:i') }}</div>
    <h1>Payment receipt{{ $payment->reversed_at ? ' (REVERSED)' : '' }}</h1>
    <p>{{ $payment->invoice->student->user->name }} · {{ $payment->invoice->student->student_number }}</p>
    <table>
        <tbody>
            <tr><th>Receipt</th><td>{{ $payment->receipt_number }}</td></tr>
            <tr><th>Payment date</th><td>{{ $payment->paid_on->format('Y-m-d') }}</td></tr>
            <tr><th>Amount</th><td>LKR {{ number_format((float) $payment->amount, 2) }}</td></tr>
            <tr><th>Method</th><td>{{ ucfirst(str_replace('-', ' ', $payment->method)) }}{{ $payment->reference ? " ({$payment->reference})" : '' }}</td></tr>
            <tr><th>Invoice</th><td>{{ $payment->invoice->invoice_number }} · {{ $payment->invoice->description }}</td></tr>
            <tr><th>Semester</th><td>{{ $payment->invoice->semester->academicYear->name }} · {{ $payment->invoice->semester->name }}</td></tr>
            @if ($payment->reversed_at)
                <tr><th>Reversed</th><td>{{ $payment->reversed_at->format('Y-m-d') }}: {{ $payment->reversal_reason }}</td></tr>
            @endif
        </tbody>
    </table>
</body>
</html>
