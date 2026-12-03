@php
    $money = fn ($amount) => '$' . number_format((float) $amount, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $transaction->invoiceNumber() }} · InventoryHub</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: #0f172a; font-family: Poppins, Arial, sans-serif; font-size: 14px; }
        .toolbar { max-width: 820px; margin: 24px auto 0; display: flex; justify-content: flex-end; gap: 8px; padding: 0 16px; }
        .btn { border: 0; border-radius: 8px; padding: 9px 16px; font: inherit; font-weight: 500; cursor: pointer; text-decoration: none; }
        .btn-primary { background: #4f46e5; color: #fff; }
        .btn-light { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
        .page { max-width: 820px; margin: 16px auto 40px; background: #fff; border-radius: 16px; padding: 40px; box-shadow: 0 4px 24px rgba(15, 23, 42, .08); }
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; border-bottom: 2px solid #e2e8f0; padding-bottom: 24px; }
        .head img { height: 40px; }
        .title { text-align: right; }
        .title h1 { margin: 0; font-size: 26px; color: #4f46e5; letter-spacing: -.02em; }
        .muted { color: #64748b; }
        .meta { display: flex; justify-content: space-between; gap: 24px; margin: 24px 0; }
        .meta h3 { margin: 0 0 6px; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: #64748b; }
        .meta p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .05em; color: #64748b; background: #f8fafc; padding: 10px 12px; border-bottom: 1px solid #e2e8f0; }
        td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .attr { font-size: 12px; color: #64748b; }
        .totals { margin-left: auto; width: 320px; margin-top: 16px; }
        .totals td { border: 0; padding: 6px 12px; }
        .totals .grand td { border-top: 2px solid #e2e8f0; font-weight: 600; font-size: 16px; }
        .badge { display: inline-block; border-radius: 999px; padding: 3px 12px; font-size: 12px; font-weight: 600; }
        .badge-paid { background: #d1fae5; color: #047857; }
        .badge-due { background: #ffe4e6; color: #be123c; }
        h2 { font-size: 15px; margin: 32px 0 8px; }
        .foot { margin-top: 32px; padding-top: 16px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #94a3b8; text-align: center; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .page { box-shadow: none; margin: 0; padding: 0; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a class="btn btn-light" href="{{ url('/admin/transactions') }}">Back to purchases</a>
        <button class="btn btn-primary" type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <main class="page">
        <div class="head">
            <img src="{{ asset('images/logo.svg') }}" alt="InventoryHub">
            <div class="title">
                <h1>Purchase Invoice</h1>
                <p class="muted">{{ $transaction->invoiceNumber() }}</p>
                @if ($transaction->isFullyPaid())
                    <span class="badge badge-paid">Paid</span>
                @else
                    <span class="badge badge-due">Due {{ $money($transaction->dueAmount()) }}</span>
                @endif
            </div>
        </div>

        <div class="meta">
            <div>
                <h3>Supplier</h3>
                <p><strong>{{ $transaction->supplier?->name }}</strong></p>
                <p class="muted">{{ $transaction->supplier?->email }}</p>
            </div>
            <div style="text-align: right">
                <h3>Purchase date</h3>
                <p>{{ \Illuminate\Support\Carbon::parse($transaction->transact_at)->format('d M Y, H:i') }}</p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th class="num">Qty</th>
                    <th class="num">Unit price</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaction->productTransactions as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            {{ $row->product?->name }}
                            @php
                                $attributes = $row->attributeValueProductTransactions
                                    ->map(fn ($item) => $item->attributeValue?->value_name)
                                    ->filter();
                            @endphp
                            @if ($attributes->isNotEmpty())
                                <div class="attr">{{ $attributes->join(', ') }}</div>
                            @endif
                        </td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $row->quantity, 2), '0'), '.') }} {{ $row->product?->unitType?->name }}</td>
                        <td class="num">{{ $money($row->unit_price) }}</td>
                        <td class="num">{{ $money($row->quantity * $row->unit_price) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No products recorded.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Subtotal</td><td class="num">{{ $money($transaction->subtotal()) }}</td></tr>
            <tr><td>Delivery cost</td><td class="num">{{ $money($transaction->delivery_cost) }}</td></tr>
            <tr><td>Discount</td><td class="num">− {{ $money($transaction->discount) }}</td></tr>
            <tr class="grand"><td>Grand total</td><td class="num">{{ $money($transaction->total) }}</td></tr>
            <tr><td>Paid</td><td class="num">{{ $money($transaction->paidAmount()) }}</td></tr>
            <tr><td><strong>Balance due</strong></td><td class="num"><strong>{{ $money($transaction->dueAmount()) }}</strong></td></tr>
        </table>

        @if ($transaction->payments->isNotEmpty())
            <h2>Payments</h2>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Account</th>
                        <th>Method</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaction->payments as $payment)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d M Y') }}</td>
                            <td>{{ $payment->account?->name }}</td>
                            <td>{{ $payment->paymentMethod?->name }}</td>
                            <td class="num">{{ $money($payment->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p class="foot">Generated by InventoryHub on {{ now()->format('d M Y, H:i') }}</p>
    </main>
</body>
</html>
