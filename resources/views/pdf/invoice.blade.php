<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .header { margin-bottom: 30px; }
        .total-row { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h2>INVOICE</h2>
        <p><strong>Invoice Number:</strong> {{ $invoice->invoice_number }}</p>
        <p><strong>Date:</strong> {{ $invoice->generated_at->format('Y-m-d') }}</p>
        <p><strong>Due Date:</strong> {{ $invoice->due_date->format('Y-m-d') }}</p>
        <p><strong>Status:</strong> {{ $invoice->status->name }}</p>
    </div>

    <div class="customer-info" style="margin-bottom: 30px;">
        <h3>Bill To:</h3>
        <p><strong>Name:</strong> {{ $invoice->customer->name }}</p>
        <p><strong>Email:</strong> {{ $invoice->customer->email }}</p>
        <p><strong>Phone:</strong> {{ $invoice->customer->phone ?? 'N/A' }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>AWB / Description</th>
                <th>Charge</th>
                <th>RTO Charge</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->description }}<br><small>AWB: {{ $item->shipment_awb_snapshot }}</small></td>
                <td>{{ number_format($item->shipment_charge_snapshot, 2) }}</td>
                <td>{{ number_format($item->rto_charge_snapshot, 2) }}</td>
                <td>{{ number_format($item->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right total-row">Subtotal:</td>
                <td>{{ number_format($invoice->subtotal, 2) }}</td>
            </tr>
            <tr>
                <td colspan="4" class="text-right">GST:</td>
                <td>{{ number_format($invoice->gst_amount, 2) }}</td>
            </tr>
            <tr>
                <td colspan="4" class="text-right total-row">Total Amount:</td>
                <td class="total-row">{{ number_format($invoice->total_amount, 2) }} {{ $invoice->currency_code }}</td>
            </tr>
            <tr>
                <td colspan="4" class="text-right">Paid Amount:</td>
                <td>{{ number_format($invoice->paid_amount, 2) }}</td>
            </tr>
            <tr>
                <td colspan="4" class="text-right total-row">Balance Amount:</td>
                <td class="total-row">{{ number_format($invoice->balance_amount, 2) }} {{ $invoice->currency_code }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer" style="margin-top: 50px; text-align: center; font-size: 10px; color: #777;">
        <p>This is a computer-generated invoice and does not require a physical signature.</p>
    </div>
</body>
</html>
