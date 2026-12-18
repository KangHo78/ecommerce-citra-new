<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $transaction->invoice_no }}</title>
    {{-- Lampiran email (dompdf): tata letak tabel, tanpa flex/grid. Isi sama dengan invoices/print. --}}
    <style>
        @page { margin: 28px 32px; }
        * { font-family: DejaVu Sans, Arial, sans-serif; }
        body { color: #0f172a; font-size: 11px; }
        h1 { margin: 0; font-size: 22px; }
        h2 { font-size: 10px; margin: 18px 0 6px; color: #475569; text-transform: uppercase; letter-spacing: .04em; }
        p { margin: 2px 0; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        .layout td { vertical-align: top; padding: 0; }
        .lines { margin-top: 6px; }
        .lines th, .lines td, .sum td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .lines th { background: #f8fafc; color: #475569; }
        .right, .lines td.right, .lines th.right, .sum td.right { text-align: right; }
        .total { font-size: 14px; font-weight: bold; color: #2563eb; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 10px; background: #dbeafe; color: #1d4ed8; font-size: 9px; font-weight: bold; }
        .logo { height: 34px; }
        .store { font-size: 14px; font-weight: bold; }
    </style>
</head>
<body>
    <table class="layout">
        <tr>
            <td>
                <h1>Invoice</h1>
                <p>{{ $transaction->invoice_no }}</p>
                <p>{{ optional($transaction->created_at)->translatedFormat('d M Y H:i') }}</p>
            </td>
            <td class="right">
                @if ($logo)
                    <img src="{{ $logo }}" class="logo" alt="{{ $storeName }}"><br>
                @endif
                <span class="store">{{ $storeName }}</span>
                <p><span class="badge">{{ strtoupper($transaction->status) }}</span></p>
            </td>
        </tr>
    </table>

    <table class="layout">
        <tr>
            <td style="width: 50%">
                <h2>Customer</h2>
                <p><strong>{{ $transaction->user?->name ?? $transaction->manual_customer_name ?? '-' }}</strong></p>
                <p>{{ $transaction->user?->email ?? $transaction->manual_customer_email ?? '-' }}</p>
                <p>{{ $transaction->payment_method ?: '-' }}</p>
            </td>
            <td>
                <h2>Pengiriman</h2>
                <p><strong>{{ $transaction->shipping_recipient_name ?: '-' }}</strong></p>
                <p>{{ $transaction->shipping_phone ?: '-' }}</p>
                <p>{{ $transaction->shipping_address_line }}{{ $transaction->shipping_city ? ', '.$transaction->shipping_city : '' }}{{ $transaction->shipping_province ? ', '.$transaction->shipping_province : '' }}</p>
                <p>{{ $transaction->shipping_label ?: '-' }}{{ $transaction->tracking_number ? ' / Resi: '.$transaction->tracking_number : '' }}</p>
            </td>
        </tr>
    </table>

    <h2>Produk</h2>
    <table class="lines">
        <thead>
            <tr>
                <th>Produk</th>
                <th class="right">Qty</th>
                <th class="right">Harga</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->details as $detail)
                <tr>
                    <td>{{ $detail->product_name }}{{ $detail->variant_name ? ' ('.$detail->variant_name.')' : '' }}</td>
                    <td class="right">{{ $detail->quantity }}</td>
                    <td class="right">Rp {{ number_format($detail->price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="sum" style="margin-top: 8px">
        <col style="width: 70%"><col style="width: 30%">
        <tr>
            <td>Subtotal</td>
            <td class="right">Rp {{ number_format($transaction->subtotal_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Ongkos Kirim</td>
            <td class="right">Rp {{ number_format($transaction->shipping_cost, 0, ',', '.') }}</td>
        </tr>
        @if ((int) $transaction->discount_amount > 0)
            <tr>
                <td>Voucher {{ $transaction->coupon_code }}</td>
                <td class="right">- Rp {{ number_format($transaction->discount_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ((int) $transaction->tax_amount > 0)
            <tr>
                <td>{{ $transaction->tax_name ?: 'PPN' }} {{ number_format((float) $transaction->tax_rate, 2, ',', '.') }}%</td>
                <td class="right">Rp {{ number_format($transaction->tax_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr>
            <td><strong>Grand Total</strong></td>
            <td class="right total">Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</td>
        </tr>
    </table>
</body>
</html>
