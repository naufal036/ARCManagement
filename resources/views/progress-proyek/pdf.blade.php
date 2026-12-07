<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kurva S {{ $proyek->nama_proyek }}</title>
    <style>
        @page { margin: 24px; }
        body { color: #172B4D; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        h1, h2 { margin: 0 0 8px; }
        h1 { font-size: 18px; } h2 { font-size: 13px; margin-top: 18px; }
        .muted { color: #64748B; } .summary { width: 100%; margin: 12px 0; }
        .summary td, th, td { border: 1px solid #D7E0EA; padding: 6px; text-align: left; }
        .summary td { width: 20%; } table { border-collapse: collapse; width: 100%; }
        th { background: #F1F5F9; } thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>Progress Mingguan &amp; Kurva S</h1>
    <p class="muted">{{ $proyek->nama_proyek }} · {{ $proyek->kode_proyek }} · Dibuat {{ now()->format('d M Y H:i') }}</p>
    <table class="summary"><tr>
        <td><strong>Klien</strong><br>{{ $proyek->klien?->nama_klien ?? '-' }}</td>
        <td><strong>Periode</strong><br>{{ $proyek->tanggal_mulai?->format('d M Y') }} – {{ $proyek->tanggal_selesai?->format('d M Y') }}</td>
        <td><strong>Rencana</strong><br>{{ number_format((float) ($sCurve['plannedProgress'] ?? 0), 2) }}%</td>
        <td><strong>Aktual</strong><br>{{ number_format((float) ($sCurve['actualProgress'] ?? 0), 2) }}%</td>
        <td><strong>Deviasi</strong><br>{{ number_format((float) ($sCurve['deviation'] ?? 0), 2) }}%</td>
    </tr></table>
    <h2>Data Kurva S</h2>
    <table><thead><tr><th>Minggu</th><th>Rencana Mingguan</th><th>Rencana Kumulatif</th><th>Realisasi Mingguan</th><th>Realisasi Kumulatif</th><th>Deviasi Kumulatif</th></tr></thead><tbody>
        @foreach ($sCurve['weeklyRows'] as $week)
            <tr><td>Minggu {{ $week['number'] }}</td><td>{{ number_format($week['plannedWeekly'], 2) }}%</td><td>{{ number_format($week['planned'], 2) }}%</td><td>{{ number_format($week['actualWeekly'], 2) }}%</td><td>{{ number_format($week['actual'], 2) }}%</td><td>{{ number_format($week['deviation'], 2) }}%</td></tr>
        @endforeach
    </tbody></table>
    <p class="muted">Catatan: baseline rencana dihitung dari jadwal proyek apabila rencana mingguan belum diisi.</p>
</body>
</html>
