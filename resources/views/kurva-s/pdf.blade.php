<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kurva S - {{ $proyek->nama_proyek }}</title>
    <style>
        @page { margin: 22px 24px; }
        body { color: #142D50; font-family: DejaVu Sans, sans-serif; font-size: 8px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 18px 0 8px; }
        .muted { color: #68758A; }
        .identity { border-collapse: collapse; margin: 10px 0 16px; width: 100%; }
        .identity td { border: 1px solid #D6DEE8; padding: 5px 7px; width: 25%; }
        .identity strong { color: #68758A; display: block; font-size: 7px; margin-bottom: 2px; }
        .chart { border: 1px solid #D6DEE8; padding: 8px; margin-bottom: 12px; text-align: center; }
        .chart svg { height: 150px; max-width: 100%; }
        table.data { border-collapse: collapse; font-size: 6px; table-layout: auto; width: 100%; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data th { background: #142D50; color: #fff; }
        table.data th, table.data td { border: 1px solid #91A1B6; padding: 3px 4px; }
        table.data td.num { text-align: right; white-space: nowrap; }
        .table-page + .table-page { page-break-before: always; }
        tr.group td { background: #EAF1FF; font-weight: bold; }
        tr.category td { background: #F5F7FA; font-weight: bold; }
        tr.total td { background: #142D50; color: #fff; font-weight: bold; }
        .legend { color: #43546A; font-size: 8px; margin: 4px 0 8px; }
        .break { page-break-before: always; }
    </style>
</head>
<body>
    <h1>Laporan Kurva S</h1>
    <div class="muted">{{ $proyek->nama_proyek }}</div>
    <table class="identity">
        <tr><td colspan="4"><strong>Nama Laporan</strong>{{ $curve['reportName'] ?: 'Belum tersedia' }}</td></tr>
        <tr>
            <td><strong>Client / Instansi</strong>{{ $proyek->klien?->nama_klien ?? 'Belum tersedia' }}</td>
            <td><strong>Kabupaten / Kota</strong>{{ $proyek->getAttribute('kabupaten_kota') ?? 'Belum tersedia' }}</td>
            <td><strong>Provinsi</strong>{{ $proyek->getAttribute('provinsi') ?? 'Belum tersedia' }}</td>
            <td><strong>Alamat / Lokasi</strong>{{ $proyek->lokasi ?: ($proyek->klien?->alamat ?? 'Belum tersedia') }}</td>
        </tr>
        <tr>
            <td><strong>Jenis Pekerjaan</strong>{{ $proyek->jenisPekerjaan?->nama_pekerjaan ?? 'Belum tersedia' }}</td>
            <td><strong>Periode Pekerjaan</strong>{{ $proyek->tanggal_mulai?->format('d/m/Y') ?? '—' }} – {{ $proyek->tanggal_selesai?->format('d/m/Y') ?? '—' }}</td>
            <td><strong>Nilai Kontrak</strong>{{ $proyek->nilai_kontrak === null ? 'Belum tersedia' : 'Rp '.number_format((float) $proyek->nilai_kontrak, 2, ',', '.') }}</td>
            <td><strong>Minggu Berjalan</strong>{{ $curve['currentWeek'] > 0 ? 'M'.$curve['currentWeek'] : 'Belum dimulai' }}</td>
        </tr>
    </table>

    <h2>Grafik Rencana Kumulatif, Realisasi Kumulatif, dan Deviasi</h2>
    <div class="legend"><span style="color:#2864D9">● Rencana Kumulatif</span> &nbsp; <span style="color:#16836D">● Realisasi Kumulatif</span> &nbsp; <span style="color:#D99018">┆ Minggu berjalan</span></div>
    <div class="chart">{!! $chartSvg !!}</div>

    <h2>Tabel Volume Bobot Progres</h2>
    @foreach (collect($curve['weeks'])->chunk(6) as $weekChunk)
        @php($weeksByMonth = $weekChunk->groupBy(fn ($week) => $week['start']?->format('Y-m') ?? ''))
        <div class="table-page">
            @if ($loop->iteration > 1)
                <h2>Kurva S — {{ $proyek->nama_proyek }} <span class="muted">({{ $weekChunk->first()['label'] ?? ('M' . ($weekChunk->first()['number'] ?? '')) }}–{{ $weekChunk->last()['label'] ?? ('M' . ($weekChunk->last()['number'] ?? '')) }})</span></h2>
            @endif
            <table class="data">
                <thead>
                    <tr>
                        <th rowspan="3">No.</th>
                        <th rowspan="3">Uraian Pekerjaan</th>
                        <th rowspan="3">Total Biaya (Rp)</th>
                        <th rowspan="3">Bobot (%)</th>
                        <th rowspan="3">Volume</th>
                        <th rowspan="3">Satuan</th>
                        @foreach ($weeksByMonth as $monthWeeks)
                            <th colspan="{{ count($monthWeeks) * 2 }}">{{ $monthWeeks->first()['start']?->translatedFormat('F Y') ?? '—' }}</th>
                        @endforeach
                        <th rowspan="3">Bobot Progres (%)</th>
                        <th rowspan="3">Volume Progres</th>
                        <th rowspan="3">Keterangan</th>
                    </tr>
                    <tr>
                        @foreach ($weekChunk as $week)
                            <th colspan="2">{{ $week['label'] ?? ('M' . ($week['number'] ?? $loop->iteration)) }}</th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach ($weekChunk as $week)
                            <th>Rencana</th><th>Realisasi</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @php($itemNumber = 0)
                    @foreach ($curve['rows'] as $row)
                        <tr class="{{ $row['type'] }}">
                            <td>{{ $row['type'] === 'item' ? ++$itemNumber : '' }}</td>
                            <td>{{ $row['label'] ?? '' }}</td>
                            <td class="num">{{ number_format($row['totalCost'], 2, ',', '.') }}</td>
                            <td class="num">{{ number_format($row['weight'], 2, ',', '.') }}%</td>
                            <td class="num">{{ $row['item']?->volume === null ? '—' : number_format((float) $row['item']->volume, 4, ',', '.') }}</td>
                            <td>{{ $row['item']?->satuan ?? '—' }}</td>
                            @foreach ($weekChunk as $week)
                                <td class="num">{{ number_format($row['weekly'][$week['number']]['planned'] ?? 0, 2, ',', '.') }}%</td>
                                <td class="num">{{ number_format($row['weekly'][$week['number']]['actual'] ?? 0, 2, ',', '.') }}%</td>
                            @endforeach
                            <td class="num">{{ number_format($row['weightedProgress'], 2, ',', '.') }}%</td>
                            <td class="num">{{ $row['volumeProgress'] === null ? '—' : number_format($row['volumeProgress'], 4, ',', '.').' '.($row['volumeUnit'] ?? '') }}</td>
                            <td>{{ $row['note'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                    <tr class="total">
                        <td colspan="2">TOTAL KESELURUHAN</td>
                        <td class="num">{{ number_format($curve['totalCost'], 2, ',', '.') }}</td>
                        <td class="num">{{ $curve['totalCost'] > 0 ? '100,00%' : '0,00%' }}</td>
                        <td colspan="2"></td>
                        @foreach ($weekChunk as $week)
                            <td class="num">{{ number_format($week['planned'] ?? 0, 2, ',', '.') }}%</td>
                            <td class="num">{{ number_format($week['actual'] ?? 0, 2, ',', '.') }}%</td>
                        @endforeach
                        <td class="num">{{ number_format($curve['actualProgress'], 2, ',', '.') }}%</td>
                        <td></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endforeach
</body>
</html>
