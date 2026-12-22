<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $transaction->transaction_code }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            background: #f1f5f9;
            margin: 0;
            padding: 20px;
            color: #0f172a;
        }
        .receipt-wrapper {
            width: {{ $setting->receipt_paper_width === '58mm' ? '58mm' : '80mm' }};
            margin: 0 auto;
            background: #fff;
            padding: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            font-size: {{ $setting->receipt_paper_width === '58mm' ? '11px' : '12px' }};
        }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .line { border-top: 1px dashed #334155; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; gap: 8px; }
        .actions { max-width: 340px; margin: 0 auto 16px; display: flex; gap: 8px; justify-content: center; font-family: sans-serif; }
        .btn { padding: 8px 14px; border-radius: 8px; border: 0; cursor: pointer; font-size: 12px; font-weight: 600; text-decoration: none; }
        .btn-primary { background: #5D3A1A; color: #fff; }
        .btn-outline { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
        @if (request()->boolean('modal'))
            * { box-sizing: border-box; }
            html, body { background: #fff; margin: 0; padding: 0; }
            body { padding: 16px 20px; }
            .receipt-wrapper { box-shadow: none; padding: 0; width: 100%; max-width: {{ $setting->receipt_paper_width === '58mm' ? '58mm' : '80mm' }}; margin: 0 auto; }
        @endif
        @media print {
            body { background: #fff; padding: 0; }
            .actions { display: none; }
            .receipt-wrapper { box-shadow: none; margin: 0; width: 100%; }
        }
    </style>
</head>
<body>
    @unless (request()->boolean('modal'))
        <div class="actions">
            <button onclick="window.print()" class="btn btn-primary">Cetak Struk (LAN/Wi-Fi / Print)</button>
            <a href="{{ route('pos.index') }}" class="btn btn-outline">&larr; Kembali ke POS</a>
        </div>
    @endunless

    <div class="receipt-wrapper">
        <div class="center" style="margin-bottom: 6px;">
            <img src="{{ asset('images/logo-bu-ais.jpg') }}" alt="Logo Bu Ais" style="height: 48px; width: auto; object-fit: contain; filter: grayscale(100%) contrast(140%);">
        </div>
        <div class="center bold">{{ $setting->nama_perusahaan }}</div>
        @if ($setting->alamat_perusahaan)
            <div class="center">{{ $setting->alamat_perusahaan }}</div>
        @endif
        @if ($setting->no_telp_perusahaan)
            <div class="center">Telp: {{ $setting->no_telp_perusahaan }}</div>
        @endif

        <div class="line"></div>
        <div class="row"><span>No:</span><span>{{ $transaction->transaction_code }}</span></div>
        <div class="row"><span>Tgl:</span><span>{{ $transaction->created_at->format('d/m/Y H:i') }}</span></div>
        <div class="row"><span>Kasir:</span><span>{{ $transaction->cashier?->username }}</span></div>
        @if ($transaction->status === 'void')
            <div class="center bold" style="margin-top:4px; color:#b91c1c;">*** TRANSAKSI VOID ***</div>
        @endif
        <div class="line"></div>

        @foreach ($transaction->items as $item)
            <div>{{ $item->menu_name_snapshot }}</div>
            <div class="row">
                <span>{{ $item->quantity }} x {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                <span>{{ number_format($item->subtotal, 0, ',', '.') }}</span>
            </div>
        @endforeach

        <div class="line"></div>
        <div class="row"><span>Subtotal</span><span>{{ number_format($transaction->subtotal, 0, ',', '.') }}</span></div>
        @if ((float) $transaction->pb1_rate_snapshot > 0 || (float) $transaction->pb1_amount > 0)
            <div class="row"><span>PB1 ({{ number_format($transaction->pb1_rate_snapshot, 0) }}%)</span><span>{{ number_format($transaction->pb1_amount, 0, ',', '.') }}</span></div>
        @endif
        <div class="row bold"><span>TOTAL</span><span>Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</span></div>
        <div class="line"></div>
        <div class="row"><span>Metode</span><span>{{ $transaction->payment_method_name_snapshot }}</span></div>
        @if ($transaction->cash_received !== null)
            <div class="row"><span>Dibayar</span><span>{{ number_format($transaction->cash_received, 0, ',', '.') }}</span></div>
            <div class="row"><span>Kembalian</span><span>{{ number_format($transaction->change_amount, 0, ',', '.') }}</span></div>
        @endif
        @if ($transaction->payment_reference)
            <div class="row"><span>Ref</span><span>{{ $transaction->payment_reference }}</span></div>
        @endif
        @if ($setting->wifi_username || $setting->wifi_password)
            <div class="line"></div>
            <div class="center bold">Info Wi-Fi</div>
            @if ($setting->wifi_username)
                <div class="row"><span>Username</span><span>{{ $setting->wifi_username }}</span></div>
            @endif
            @if ($setting->wifi_password)
                <div class="row"><span>Password</span><span>{{ $setting->wifi_password }}</span></div>
            @endif
        @endif
        <div class="line"></div>
        <div class="center">{{ $setting->receipt_footer ?: 'Terima kasih atas kunjungan Anda!' }}</div>
    </div>
</body>
</html>
