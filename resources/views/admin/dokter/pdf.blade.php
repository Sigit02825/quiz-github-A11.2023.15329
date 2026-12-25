<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Dokter</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h2 { font-size: 16px; margin: 0 0 4px; }
        .sub { color: #64748b; font-size: 10px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background: #e2e8f0; font-weight: bold; }
        tr:nth-child(even) td { background: #f8fafc; }
    </style>
</head>

<body>
    <h2>Data Dokter — Poliklinik</h2>
    <div class="sub">Dicetak pada {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Dokter</th>
                <th>Email</th>
                <th>No. KTP</th>
                <th>No. HP</th>
                <th>Alamat</th>
                <th>Poli</th>
            </tr>
        </thead>
        <tbody>
            @forelse($dokters as $index => $dokter)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $dokter->nama }}</td>
                <td>{{ $dokter->email }}</td>
                <td>{{ $dokter->no_ktp ?? '-' }}</td>
                <td>{{ $dokter->no_hp ?? '-' }}</td>
                <td>{{ $dokter->alamat ?? '-' }}</td>
                <td>{{ $dokter->poli->nama_poli ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align:center;">Belum ada data dokter</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
