<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $receipt['title'] }} - {{ $receipt['number'] }}</title>
    <style>
        @page {
            size: {{ $paperWidthMm }}mm auto;
            margin: 3mm;
        }

        * { box-sizing: border-box; }
        body {
            width: {{ $paperWidthMm - 6 }}mm;
            margin: 0 auto;
            color: #111;
            font: 10px/1.4 Arial, sans-serif;
        }
        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin-bottom: 8px;
            text-align: left;
        }
        .brand img { width: 15mm; height: 15mm; object-fit: contain; }
        .brand strong, .brand span { display: block; }
        .brand strong { font-size: 11px; }
        .brand span { font-size: 9px; }
        h1 { margin: 0 0 7px; text-align: center; font-size: 12px; }
        .center { text-align: center; }
        .rule { margin: 7px 0; border-top: 1px dashed #222; }
        .line { display: flex; justify-content: space-between; gap: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 2px 0; text-align: left; vertical-align: top; }
        th:last-child, td:last-child { text-align: right; }
        .total { font-weight: bold; font-size: 11px; }
        .actions { margin: 16px auto; text-align: center; }
        button { padding: 8px 14px; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    @include('admin.receipts.partials.brand')
    <h1>{{ $receipt['title'] }}</h1>
    <div class="center">{{ $receipt['number'] }}</div>
    <div class="line"><span>Tanggal</span><span>{{ $receipt['date'] }}</span></div>
    <div class="line"><span>Nasabah</span><span>{{ $receipt['customer'] }}</span></div>
    @if (! empty($receipt['phone']))
        <div class="line"><span>No. HP</span><span>{{ $receipt['phone'] }}</span></div>
    @endif
    <div class="rule"></div>

    @if ($receipt['type'] === 'setoran')
        <table>
            <thead>
                <tr><th>Jenis / rincian</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($receipt['items'] as $item)
                    <tr>
                        <td>
                            {{ $item['name'] }}<br>
                            {{ number_format($item['weight'], 2, ',', '.') }} kg x
                            Rp{{ number_format($item['unit_price'], 0, ',', '.') }}
                        </td>
                        <td>Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="rule"></div>
        <div class="line"><span>Total berat</span><span>{{ number_format($receipt['total_weight'], 2, ',', '.') }} kg</span></div>
        <div class="line total"><span>Nilai setoran</span><span>Rp{{ number_format($receipt['amount'], 0, ',', '.') }}</span></div>
        <div class="line"><span>Petugas</span><span>{{ $receipt['officer'] }}</span></div>
    @else
        <div class="line"><span>Tujuan</span><span>{{ $receipt['destination_type'] }}</span></div>
        <div class="line"><span>No. rekening</span><span>{{ $receipt['destination_number'] }}</span></div>
        <div class="line"><span>Status</span><span>{{ $receipt['status'] }}</span></div>
        <div class="rule"></div>
        <div class="line total"><span>Nominal disetujui</span><span>Rp{{ number_format($receipt['amount'], 0, ',', '.') }}</span></div>
    @endif

    <div class="rule"></div>
    <div class="center">Terima kasih telah mendukung lingkungan yang lebih bersih.</div>
    <div class="actions"><button type="button" onclick="window.print()">Cetak struk</button></div>
</body>
</html>
