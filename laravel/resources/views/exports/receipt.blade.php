<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 30px 34px; }
        body { color: #24352b; font: 11px DejaVu Sans, sans-serif; line-height: 1.55; }
        h1 { color: #fff; font-size: 21px; letter-spacing: .2px; margin: 0 0 3px; }
        p { margin: 5px 0; }
        .muted { color: #d7e5d9; font-size: 10px; }
        .header { background: #173f2a; border-bottom: 4px solid #d99a3b; color: #fff; padding: 18px 20px; }
        .header td { border: 0; padding: 0; vertical-align: middle; }
        .header table { margin: 0; }
        .meta { color: #fff; text-align: right; }
        .meta strong { font-size: 12px; }
        .summary { background: #f5f8f4; border: 1px solid #dfe8df; margin-top: 18px; padding: 13px 16px; }
        .summary p { margin: 4px 0; }
        .summary strong { color: #315940; }
        table { border-collapse: collapse; width: 100%; }
        .items { margin-top: 19px; }
        th, td { border-bottom: 1px solid #e3eae3; padding: 10px 9px; text-align: left; }
        th { background: #eaf1e9; color: #244b34; font-size: 10px; text-transform: uppercase; letter-spacing: .35px; }
        .items tbody tr:nth-child(even) { background: #fafcf9; }
        .amount { text-align: right; white-space: nowrap; }
        .totals { background: #f8faf7; border: 1px solid #e3eae3; margin: 18px 0 0 auto; width: 58%; }
        .totals td { border: 0; padding: 7px 10px; }
        .totals tr:last-child td { border-top: 1px solid #b9cbbd; }
        .grand { color: #173f2a; font-size: 14px; font-weight: bold; }
        .notice { background: #fff8e9; border: 1px solid #ecd7a8; color: #60491e; margin-top: 20px; padding: 11px 13px; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <h1>Modern Farms</h1>
                    <p class="muted">Order receipt · Not a tax invoice</p>
                </td>
                <td class="meta">
                    <strong>Order #{{ $order->id }}</strong><br>
                    {{ $order->created_at?->format('d M Y, H:i') }}
                </td>
            </tr>
        </table>
    </div>

    <div class="summary">
        <p><strong>{{ $is_producer_copy ? 'Customer' : 'Name' }}:</strong> {{ $recipient }}</p>
        <p><strong>{{ $is_producer_copy ? 'Producer' : 'Farm' }}:</strong> {{ $is_producer_copy ? ($order->farm?->farm_name ?? 'Farm') : ($producer?->full_name ?? $order->farm?->farm_name ?? 'Producer') }}</p>
        <p><strong>Order status:</strong> {{ ucfirst($order->status) }} · <strong>Payment:</strong> {{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</p>
        <p><strong>Delivery:</strong> {{ ucfirst($order->delivery_mode) }} to {{ $order->delivery_address }}</p>
        @if($order->manual_payment_reference)
            <p><strong>M-Pesa reference:</strong> {{ $order->manual_payment_reference }}</p>
        @endif
    </div>

    <table class="items">
        <thead><tr><th>Product</th><th>Quantity</th><th class="amount">Amount (KES)</th></tr></thead>
        <tbody>
        @foreach($items as $item)
            <tr>
                <td>{{ $item->product?->name ?? 'Product unavailable' }}</td>
                <td>{{ number_format((float) $item->quantity, 2) }} {{ $item->product?->unit }}</td>
                <td class="amount">{{ number_format((float) $item->subtotal, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Products subtotal</td><td class="amount">KES {{ number_format($subtotal, 2) }}</td></tr>
        <tr><td>Delivery fee ({{ ucfirst($order->delivery_mode) }})</td><td class="amount">{{ $delivery_fee === null ? 'Quote pending' : 'KES '.number_format($delivery_fee, 2) }}</td></tr>
        <tr><td>Delivery quote</td><td class="amount">{{ $delivery_fee === null ? 'Not quoted' : ($order->delivery_fee_accepted_at ? 'Accepted' : 'Not accepted') }}</td></tr>
        <tr><td>VAT</td><td class="amount">Not calculated</td></tr>
        <tr class="grand"><td>Total{{ $delivery_fee === null ? ' before delivery quote' : '' }}</td><td class="amount">KES {{ number_format($total, 2) }}</td></tr>
    </table>

    <div class="notice">
        Kenyan VAT classifications and rates are awaiting verification. VAT has not been calculated or added. This document is an order receipt, not a tax invoice.
        @if($order->payment_status !== 'paid')
            Payment is not yet confirmed by the producer; this receipt is not proof of payment.
        @endif
    </div>
</body>
</html>
