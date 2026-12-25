<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Obat</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h2 { font-size: 16px; margin: 0 0 4px; }
        .sub { color: #64748b; font-size: 10px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background: #e2e8f0; font-weight: bold; }
        tr:nth-child(even) td { background: #f8fafc; }
        .num { text-align: right; }
    </style>
</head>

<body>
    <h2>Data Obat — Poliklinik</h2>
    <div class="sub">Dicetak pada {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Obat</th>
                <th>Kemasan</th>
                <th class="num">Stok</th>
                <th class="num">Harga</th>
            </tr>
        </thead>
        <tbody>
            @forelse($obats as $index => $obat)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $obat->nama_obat }}</td>
                <td>{{ $obat->kemasan ?? '-' }}</td>
                <td class="num">{{ $obat->stok }}</td>
                <td class="num">Rp {{ number_format($obat->harga, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align:center;">Belum ada data obat</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
