<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $receipt['title'] }} - {{ $receipt['number'] }}</title>
    <style>
        @page { margin: 28mm 22mm; }
        body { color: #1f2937; font: 12px/1.6 DejaVu Sans, sans-serif; }
        .brand { display: table; width: 100%; padding-bottom: 18px; border-bottom: 2px solid #166534; }
        .brand img { display: table-cell; width: 85px; height: 85px; object-fit: contain; vertical-align: middle; }
        .brand div { display: table-cell; padding-left: 15px; vertical-align: middle; }
        .brand strong { display: block; color: #14532d; font-size: 20px; }
        .brand span { color: #4b5563; font-size: 12px; }
        h1 { margin: 24px 0 4px; color: #14532d; font-size: 20px; }
        .number { color: #6b7280; }
        .meta { width: 100%; margin: 22px 0; }
        .meta td { padding: 4px 0; vertical-align: top; }
        .meta td:first-child { width: 145px; color: #6b7280; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .items th { background: #f0fdf4; color: #14532d; text-align: left; }
        .items th, .items td { padding: 9px 8px; border-bottom: 1px solid #e5e7eb; }
        .numeric { text-align: right !important; }
        .total { margin-top: 18px; padding: 12px; background: #f0fdf4; text-align: right; font-size: 16px; font-weight: bold; }
        .note { margin-top: 42px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
    @include('admin.receipts.partials.brand')
    <h1>{{ $receipt['title'] }}</h1>
    <div class="number">Nomor: {{ $receipt['number'] }}</div>

    <table class="meta">
        <tr><td>Nasabah</td><td>{{ $receipt['customer'] }}</td></tr>
        @if (! empty($receipt['phone']))
            <tr><td>No. HP</td><td>{{ $receipt['phone'] }}</td></tr>
        @endif
        <tr><td>Tanggal</td><td>{{ $receipt['date'] }}</td></tr>
        <tr><td>Status</td><td>{{ $receipt['status'] }}</td></tr>
        @if ($receipt['type'] === 'penarikan')
            <tr><td>Tujuan pencairan</td><td>{{ $receipt['destination_type'] }} — {{ $receipt['destination_number'] }}</td></tr>
        @else
            <tr><td>Petugas</td><td>{{ $receipt['officer'] }}</td></tr>
        @endif
    </table>

    @if ($receipt['type'] === 'setoran')
        <table class="items">
            <thead>
                <tr>
                    <th>Jenis sampah</th>
                    <th class="numeric">Berat (kg)</th>
                    <th class="numeric">Harga/kg</th>
                    <th class="numeric">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($receipt['items'] as $item)
                    <tr>
                        <td>{{ $item['name'] }}</td>
                        <td class="numeric">{{ number_format($item['weight'], 2, ',', '.') }}</td>
                        <td class="numeric">Rp{{ number_format($item['unit_price'], 0, ',', '.') }}</td>
                        <td class="numeric">Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="total">
            Total {{ number_format($receipt['total_weight'], 2, ',', '.') }} kg
            &nbsp; | &nbsp; Rp{{ number_format($receipt['amount'], 0, ',', '.') }}
        </div>
    @else
        <div class="total">Nominal disetujui: Rp{{ number_format($receipt['amount'], 0, ',', '.') }}</div>
    @endif

    <div class="note">Dokumen ini diterbitkan oleh Bank Sampah Rumah Hijau melalui Setor.in.</div>
</body>
</html>
