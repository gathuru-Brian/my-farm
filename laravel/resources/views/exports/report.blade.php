<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { color: #173026; font: 9px DejaVu Sans, sans-serif; }
        h1 { color: #173f2a; font-size: 18px; margin-bottom: 4px; }
        p { color: #64746a; margin-top: 0; }
        table { border-collapse: collapse; margin-top: 16px; width: 100%; }
        th, td { border: 1px solid #dce7df; padding: 6px; text-align: left; }
        th { background: #edf4ee; }
        .right { text-align: right; }
        .notice { margin-top: 16px; }
    </style>
</head>
<body>
    <h1>Modern Farms {{ ucfirst($role) }} Report</h1>
    <p>{{ $user->full_name }} · {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }} · KES</p>
    <table>
        <thead>
        <tr>
            <th>Date</th><th>Order</th><th>Customer</th><th>Items</th><th class="right">Subtotal</th>
            <th>Delivery</th><th class="right">Fee</th><th>Quote accepted</th><th class="right">Amount due*</th><th>Payment</th><th>Status</th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                <td>{{ $row['date'] }}</td><td>#{{ $row['order_id'] }}</td><td>{{ $row['customer'] }}</td>
                <td>{{ $row['items'] }}</td><td class="right">{{ number_format($row['subtotal'], 2) }}</td>
                <td>{{ ucfirst($row['delivery_mode']) }}</td>
                <td class="right">{{ $row['delivery_fee'] === null ? 'Pending' : number_format($row['delivery_fee'], 2) }}</td>
                <td>{{ $row['delivery_quote_accepted'] }}</td>
                <td class="right">{{ number_format($row['total'], 2) }}</td>
                <td>{{ str_replace('_', ' ', ucfirst($row['payment_status'])) }}</td><td>{{ ucfirst($row['order_status']) }}</td>
            </tr>
        @empty
            <tr><td colspan="11">No orders found for this period.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="notice">*Amount due includes the producer's delivery quote when available. It excludes delivery until the quote is provided and accepted. VAT has not been calculated pending verified Kenyan tax classifications and rates. This report is not a tax invoice.</p>
</body>
</html>
