<x-app-layout>
    @php
        $weeklyMetrics = [
            ['label' => 'Rencana (%)', 'key' => 'plannedWeekly', 'field' => 'planned_percentage', 'color' => 'text-[#2864D9]', 'minimum' => 0, 'maximum' => 100, 'editable' => true],
            ['label' => 'Akumulasi Rencana (%)', 'key' => 'planned', 'field' => null, 'color' => 'text-[#2864D9]', 'minimum' => 0, 'maximum' => 100, 'editable' => false],
            ['label' => 'Realisasi (%)', 'key' => 'actualWeekly', 'field' => 'weekly_realization', 'color' => 'text-[#16836D]', 'minimum' => 0, 'maximum' => 100, 'editable' => true],
            ['label' => 'Akumulasi Realisasi (%)', 'key' => 'actual', 'field' => null, 'color' => 'text-[#16836D]', 'minimum' => 0, 'maximum' => 100, 'editable' => false],
            ['label' => 'Deviasi Mingguan (%)', 'key' => 'weeklyDeviation', 'field' => null, 'color' => 'text-[#43546A]', 'minimum' => -100, 'maximum' => 100, 'editable' => false],
            ['label' => 'Akumulasi Deviasi (%)', 'key' => 'deviation', 'field' => null, 'color' => 'text-[#43546A]', 'minimum' => -100, 'maximum' => 100, 'editable' => false],
        ];
    @endphp

    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$selectedProject" active-tab="progress" />

        @foreach ([
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
    ] as $key => $classes)
            @if (session($key))
                <div role="status" class="rounded-xl border px-4 py-3 text-sm {{ $classes }}">{{ session($key) }}
                </div>
            @endif
        @endforeach

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (!$workflowAvailable)
            <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Workflow draft dan validasi belum aktif pada database ini. Data laporan yang ada tetap dapat dibaca.
            </div>
        @endif

        <section class="flex flex-col gap-3 border-b border-[#D9CBC2] pb-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="arc-eyebrow">Pengendalian proyek</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#112250]">Kurva S Proyek</h1>
                <p class="mt-1 text-sm text-[#3C5070]">Rencana, realisasi, kumulatif, dan deviasi proyek dalam satu sumber data mingguan.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('create', \App\Models\ProgressProyek::class)
                    <a href="{{ route('progress-proyek.create', ['project_id' => $selectedProject->id, 'week_number' => $sCurve['totalWeeks'] + 1]) }}"
                        class="arc-button arc-button--primary">Tambah Progress</a>
                @endcan
                @if ($sCurve['hasWorkItems'])
                    <a href="{{ route('kurva-s.show', $selectedProject) }}"
                        class="arc-button arc-button--secondary">Kelola Kurva S per Uraian</a>
                @endif
                <a href="{{ route('project-selection.index', 'progress-perencanaan') }}"
                    class="arc-button arc-button--ghost">Ganti proyek</a>
            </div>
        </section>

        <section class="arc-panel p-5 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="arc-eyebrow">Analisis performa</p>
                    <h2 class="mt-1 text-xl font-bold text-[#112250]">Grafik Kurva S</h2>
                    <p class="mt-1 max-w-3xl text-sm text-[#3C5070]">{{ $sCurve['baselineLabel'] }}</p>
                </div>
                <a href="{{ route('progress-proyek.export-pdf', $selectedProject) }}"
                    class="arc-button arc-button--secondary">Unduh PDF Kurva S</a>
            </div>

            <div class="relative mt-5 h-[300px] w-full sm:h-[360px]">
                @if (count($sCurve['labels']) > 0)
                    <canvas id="progress-s-curve" aria-label="Kurva S rencana dan realisasi" role="img"></canvas>
                @else
                    <div
                        class="flex h-full items-center justify-center rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] px-6 text-center text-sm text-[#68758A]">
                        Tanggal mulai proyek belum tersedia sehingga periode mingguan belum dapat dihitung.</div>
                @endif
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-[#3C5070]">
                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-[#2864D9]"></span>Akumulasi rencana</span>
                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-[#16836D]"></span>Akumulasi realisasi</span>
                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full border-2 border-dashed border-[#D99018]"></span>Minggu berjalan</span>
            </div>
            <div class="mt-5 grid gap-3 border-t border-[#D9CBC2] pt-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Minggu berjalan', $sCurve['currentWeek'] > 0 ? $sCurve['currentWeek'].' / '.$sCurve['totalWeeks'] : 'Belum mulai', null],
                    ['Rencana kumulatif', $sCurve['plannedProgress'] === null ? '—' : number_format($sCurve['plannedProgress'], 2).'%', 'plannedProgress'],
                    ['Realisasi kumulatif', number_format($sCurve['actualProgress'], 2).'%', 'actualProgress'],
                    ['Deviasi kumulatif', $sCurve['deviation'] === null ? '—' : (($sCurve['deviation'] >= 0 ? '+' : '').number_format($sCurve['deviation'], 2).'%'), 'deviation'],
                ] as [$label, $value, $kpiKey])
                    <div class="rounded-lg border border-[#D9CBC2] bg-[#F5F0E9] px-3 py-2.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-[#3C5070]">{{ $label }}</p>
                        <p @if ($kpiKey) data-curve-kpi="{{ $kpiKey }}" @endif class="mt-1 text-base font-bold text-[#112250]">{{ $value }}</p>
                    </div>
                @endforeach
            </div>
            @if ($sCurve['projectionDate'])
                <p class="mt-4 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800">Proyeksi
                    selesai berdasarkan laju realisasi aktual:
                    <strong>{{ $sCurve['projectionDate']->format('d M Y') }}</strong>. Proyeksi ini bukan target
                    kontraktual.</p>
            @endif
        </section>

        <section class="arc-panel overflow-hidden">
            <div
                class="flex flex-col gap-3 border-b border-[#E2E7EF] p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div>
                    <p class="arc-eyebrow">Sumber data mingguan</p>
                    <h2 class="mt-1 text-xl font-bold text-[#142D50]">Rencana &amp; Realisasi Per Minggu</h2>
                    <p class="mt-1 text-sm text-[#68758A]">Isi rencana dan realisasi per minggu. Akumulasi dan deviasi dihitung otomatis dari nilai mingguan yang tersimpan.</p>
                    <span id="weekly-save-status" class="mt-2 inline-flex min-h-5 items-center text-xs text-[#3C5070]" role="status" aria-live="polite"></span>
                </div>
                @can('create', \App\Models\ProgressProyek::class)
                    @if ($sCurve['hasWorkItems'])
                        <a href="{{ route('kurva-s.show', $selectedProject) }}"
                            class="arc-button arc-button--primary">Input per Uraian Pekerjaan</a>
                    @elseif ($sCurve['weeklyFieldsAvailable'])
                        <form method="POST" action="{{ route('progress-proyek.weekly.store') }}"
                            onsubmit="return confirm('Tambahkan periode Minggu {{ $sCurve['totalWeeks'] + 1 }}?')">
                            @csrf
                            <input type="hidden" name="proyek_id" value="{{ $selectedProject->id }}">
                            <input type="hidden" name="week_number" value="{{ $sCurve['totalWeeks'] + 1 }}">
                            <input type="hidden" name="initialize_week" value="1">
                            <button class="arc-button arc-button--primary" type="submit">+ Tambah Kolom</button>
                        </form>
                    @else
                        <span
                            class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-800">Input
                            mingguan tersedia setelah migration diterapkan.</span>
                    @endif
                @endcan
            </div>

            @if ($sCurve['weeklyFieldsAvailable'])
                <div class="arc-table-scroll max-h-[34rem] max-w-full overflow-auto" tabindex="0" aria-label="Tabel mingguan. Geser horizontal untuk melihat seluruh periode.">
                    <table id="weekly-progress-table" class="arc-table min-w-[1100px] border-separate border-spacing-0">
                        <thead>
                            <tr>
                                <th class="sticky left-0 top-0 z-[3] min-w-56 bg-[#F5F0E9]">Indikator</th>
                                @foreach ($sCurve['weeklyRows'] as $week)
                                    <th class="sticky top-0 z-[2] min-w-36 bg-[#F5F0E9] text-center">M-{{ $week['number'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($weeklyMetrics as $metric)
                                <tr>
                                    <th scope="row" class="sticky left-0 z-[1] whitespace-nowrap bg-[#FFFCF8] text-left font-semibold normal-case tracking-normal text-[#3C5070]">{{ $metric['label'] }}</th>
                                    @foreach ($sCurve['weeklyRows'] as $week)
                                        @php
                                            $report = $week['report'];
                                            $canEditWeek = $report ? auth()->user()->can('update', $report) : auth()->user()->can('create', \App\Models\ProgressProyek::class);
                                            $formAction = $report ? route('progress-proyek.weekly.update', $report) : route('progress-proyek.weekly.store');
                                            $displayValue = (float) $week[$metric['key']];
                                            $inputValue = number_format($displayValue, 2, '.', '');
                                        @endphp
                                        <td class="min-w-[8.5rem] px-3 py-2.5 text-center align-middle">
                                            @if ($metric['editable'])
                                                <form method="POST" action="{{ $formAction }}" class="weekly-matrix-form flex items-center justify-center gap-1.5" data-week-number="{{ $week['number'] }}" @if (! $canEditWeek) data-readonly="true" @endif>
                                                    @csrf
                                                    @if ($report)
                                                        @method('PATCH')
                                                    @else
                                                        <input type="hidden" name="proyek_id" value="{{ $selectedProject->id }}">
                                                    @endif
                                                    <input type="hidden" name="week_number" value="{{ $week['number'] }}">
                                                    <input
                                                        type="number"
                                                        name="{{ $metric['field'] }}"
                                                        value="{{ $inputValue }}"
                                                        min="{{ $metric['minimum'] }}"
                                                        max="{{ $metric['maximum'] }}"
                                                        step="0.01"
                                                        aria-label="{{ $metric['label'] }} minggu {{ $week['number'] }}"
                                                        data-progress-field="{{ $metric['field'] }}"
                                                        data-curve-value="{{ $metric['key'] }}"
                                                        data-week-number="{{ $week['number'] }}"
                                                        class="h-9 w-24 rounded-lg border border-[#D9CBC2] px-2.5 py-1 text-right text-xs font-semibold tabular-nums transition focus:border-[#112250] focus:ring-2 focus:ring-[#E0C58F]/60 {{ $metric['color'] }} {{ $canEditWeek ? 'bg-[#FFFCF8]' : 'cursor-not-allowed bg-[#F5F0E9]/80' }}"
                                                        @readonly(! $canEditWeek)
                                                    >
                                                    <span class="text-xs font-medium text-[#68758A]">%</span>
                                                </form>
                                            @else
                                                <span
                                                    data-curve-value="{{ $metric['key'] }}"
                                                    data-week-number="{{ $week['number'] }}"
                                                    class="inline-flex h-9 w-24 items-center justify-end rounded-lg bg-[#F5F0E9]/70 px-2.5 text-right text-xs font-semibold tabular-nums {{ $metric['color'] }}"
                                                >{{ $inputValue }}%</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-6 text-sm text-[#68758A]">Kolom minggu belum tersedia karena migration input mingguan
                    belum diterapkan. Laporan lama tetap tersimpan dan ditampilkan di bawah.</div>
            @endif
        </section>

        <section class="arc-panel overflow-hidden">
            <div class="border-b border-[#E2E7EF] p-5 sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="arc-eyebrow">Riwayat laporan</p>
                        <h2 class="mt-1 text-xl font-bold text-[#142D50]">Laporan Progress Mingguan</h2>
                        <p class="mt-1 text-sm text-[#68758A]">Nilai rencana, realisasi, kumulatif, dan deviasi di
                            tabel ini terhubung ke input minggu yang sama.</p>
                    </div>
                    <form method="GET" action="{{ route('progress-proyek.index') }}"
                        class="grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
                        <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">
                        <input name="search" value="{{ $filters['search'] ?? '' }}"
                            placeholder="Cari uraian / pelapor" aria-label="Cari uraian atau pelapor"
                            class="min-h-10 rounded-xl border-[#E2E7EF] text-sm">
                        <select name="status_validasi" aria-label="Filter status validasi"
                            class="min-h-10 rounded-xl border-[#E2E7EF] text-sm">
                            <option value="">Semua status</option>
                            @foreach (['draft' => 'Draft', 'submitted' => 'Diajukan', 'approved' => 'Disetujui', 'revision_required' => 'Perlu perbaikan'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status_validasi'] ?? '') === $value)>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <input type="date" name="period_from" value="{{ $filters['period_from'] ?? '' }}"
                            aria-label="Tanggal mulai" class="min-h-10 rounded-xl border-[#E2E7EF] text-sm">
                        <input type="date" name="period_to" value="{{ $filters['period_to'] ?? '' }}"
                            aria-label="Tanggal akhir" class="min-h-10 rounded-xl border-[#E2E7EF] text-sm">
                        <div class="flex gap-2">
                            <button class="arc-button arc-button--secondary min-h-10 px-3"
                                type="submit">Filter</button>
                            <a href="{{ route('progress-proyek.index', ['project_id' => $selectedProject->id]) }}"
                                class="arc-button arc-button--ghost min-h-10 px-3">Atur ulang</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="arc-table-scroll max-w-full overflow-x-auto" tabindex="0"
                aria-label="Tabel laporan progress mingguan. Geser horizontal untuk melihat seluruh kolom.">
                <table id="weekly-report-table" class="arc-table min-w-[1180px]">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Minggu</th>
                            <th>Periode</th>
                            <th>Rencana (%)</th>
                            <th>Realisasi (%)</th>
                            <th>Kumulatif (%)</th>
                            <th>Deviasi (%)</th>
                            <th>Pelapor</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($progressProyek as $progress)
                            @php
                                $status = $progress->status_validasi ?? 'draft';
                                $statusLabel =
                                    [
                                        'draft' => 'Draft',
                                        'submitted' => 'Diajukan',
                                        'approved' => 'Disetujui',
                                        'revision_required' => 'Perlu perbaikan',
                                    ][$status] ?? 'Draft';
                                $weekNumber = $progress->weekly_number;
                            @endphp
                            <tr>
                                <td>{{ $progressProyek->firstItem() + $loop->index }}</td>
                                <td class="whitespace-nowrap">Minggu {{ $weekNumber ?? '—' }}<span
                                        class="mt-1 block text-[10px] text-[#94A3B8]">{{ $statusLabel }}</span></td>
                                <td class="whitespace-nowrap">{{ $progress->weekly_start?->format('d M Y') }} —
                                    {{ $progress->weekly_end?->format('d M Y') }}</td>
                                <td>
                                    @if (auth()->user()->can('update', $progress))
                                        <form method="POST" action="{{ route('progress-proyek.weekly.update', $progress) }}" class="flex items-center gap-1">
                                            @csrf @method('PATCH')
                                            <input type="number" name="planned_percentage"
                                                value="{{ $progress->weekly_planned === null ? '' : number_format($progress->weekly_planned, 2, '.', '') }}"
                                                min="0" max="100" step="0.01"
                                                aria-label="Rencana minggu {{ $weekNumber }}"
                                                data-progress-field="planned_percentage"
                                                data-week-number="{{ $weekNumber }}"
                                                class="w-24 rounded-lg border-[#D7E0EA] px-2 py-1 text-xs">
                                            <button type="submit" title="Simpan rencana"
                                                aria-label="Simpan rencana minggu {{ $weekNumber }}"
                                                class="rounded p-1 text-[#2864D9] hover:bg-[#EAF1FF]">✓</button>
                                        </form>
                                    @else
                                        {{ $progress->weekly_planned === null ? '—' : number_format($progress->weekly_planned, 2) . '%' }}
                                    @endif
                                </td>
                                <td>
                                    @if (auth()->user()->can('update', $progress))
                                        <form method="POST" action="{{ route('progress-proyek.weekly.update', $progress) }}" class="flex items-center gap-1">
                                            @csrf @method('PATCH')
                                            <input type="number" name="weekly_realization"
                                                value="{{ number_format($progress->weekly_actual, 2, '.', '') }}"
                                                min="0" max="100" step="0.01"
                                                aria-label="Realisasi minggu {{ $weekNumber }}"
                                                data-progress-field="weekly_realization"
                                                data-week-number="{{ $weekNumber }}"
                                                class="w-24 rounded-lg border-[#D7E0EA] px-2 py-1 text-xs">
                                            <button type="submit" title="Simpan realisasi"
                                                aria-label="Simpan realisasi minggu {{ $weekNumber }}"
                                                class="rounded p-1 text-[#16836D] hover:bg-emerald-50">✓</button>
                                        </form>
                                    @else
                                        {{ number_format($progress->weekly_actual, 2) }}%
                                    @endif
                                </td>
                                <td>
                                    <span data-curve-value="actual" data-week-number="{{ $weekNumber }}" class="font-semibold">{{ number_format($progress->weekly_cumulative, 2) }}%</span>
                                </td>
                                <td>
                                    <span data-curve-value="deviation" data-week-number="{{ $weekNumber }}" class="font-semibold {{ $progress->weekly_deviation < 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ number_format($progress->weekly_deviation, 2) }}%</span>
                                </td>
                                <td class="whitespace-nowrap">{{ $progress->user?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap">
                                    <div class="flex items-center gap-1">
                                        @can('view', $progress)
                                            <a href="{{ route('progress-proyek.show', $progress) }}" title="Detail"
                                                aria-label="Detail minggu {{ $weekNumber }}"
                                                class="rounded-lg p-2 text-[#2864D9] hover:bg-[#EAF1FF]">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                    stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                            </a>
                                        @endcan
                                        @can('update', $progress)
                                            <a href="{{ route('progress-proyek.edit', $progress) }}" title="Edit"
                                                aria-label="Edit minggu {{ $weekNumber }}"
                                                class="rounded-lg p-2 text-[#43546A] hover:bg-[#F1F5F9]">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                    stroke-linejoin="round" aria-hidden="true">
                                                    <path d="m14 5 5 5M4 20l4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Z" />
                                                </svg>
                                            </a>
                                        @endcan
                                        @can('delete', $progress)
                                            <form method="POST"
                                                action="{{ route('progress-proyek.destroy', $progress) }}"
                                                onsubmit="return confirm('Hapus laporan minggu ini?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" title="Hapus"
                                                    aria-label="Hapus minggu {{ $weekNumber }}"
                                                    class="rounded-lg p-2 text-red-600 hover:bg-red-50">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                        stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-10 text-center text-sm text-[#68758A]">Belum ada laporan
                                    mingguan. Isi nilai rencana atau realisasi pada tabel utama untuk mulai mencatat
                                    minggu proyek.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($progressProyek->hasPages())
                <div class="border-t border-[#E2E7EF] px-5 py-4">{{ $progressProyek->links() }}</div>
            @endif
        </section>
    </div>

    @if (count($sCurve['labels']) > 0)
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                const canvas = document.getElementById('progress-s-curve');
                if (!canvas || !window.Chart) {
                    return;
                }

                const labels = @js($sCurve['labels']);
                let plannedWeekly = @js($sCurve['plannedWeekly']);
                let actualWeekly = @js($sCurve['actualWeekly']);
                const currentWeek = @js($sCurve['currentWeek']);
                const clampPercent = value => Math.min(100, Math.max(0, Number(value) || 0));
                const clampDeviation = value => Math.min(100, Math.max(-100, Number(value) || 0));

                const buildCumulative = weeklyValues => {
                    let total = 0;

                    return weeklyValues.map(value => {
                        total = clampPercent(total + Number(value || 0));
                        return total;
                    });
                };

                const plannedCumulative = buildCumulative(plannedWeekly);
                const actualCumulative = buildCumulative(actualWeekly);
                const chart = new window.Chart(canvas, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [{
                                label: 'Akumulasi rencana',
                                data: plannedCumulative,
                                borderColor: '#2864D9',
                                backgroundColor: 'rgba(40,100,217,.06)',
                                borderWidth: 2.5,
                                pointRadius: 3,
                                pointHoverRadius: 5,
                                tension: .25,
                                fill: false
                            },
                            {
                                label: 'Akumulasi realisasi',
                                data: actualCumulative,
                                borderColor: '#16836D',
                                backgroundColor: '#16836D',
                                borderWidth: 2.5,
                                pointRadius: 3,
                                pointHoverRadius: 5,
                                tension: .25,
                                fill: false
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, color: '#3C5070', padding: 18 } },
                            tooltip: {
                                callbacks: {
                                    title: items => labels[items[0]?.dataIndex] || '',
                                    label: context => {
                                        const index = context.dataIndex;
                                        const plan = chart.data.datasets[0].data[index] ?? 0;
                                        const actual = chart.data.datasets[1].data[index] ?? 0;
                                        const deviation = clampDeviation(actual - plan);
                                        return [
                                            `Rencana: ${Number(plan).toFixed(2)}%`,
                                            `Realisasi: ${Number(actual).toFixed(2)}%`,
                                            `Deviasi: ${Number(deviation).toFixed(2)}%`,
                                        ];
                                    },
                                },
                            },
                        },
                        scales: {
                            y: {
                                min: 0,
                                max: 100,
                                ticks: {
                                    callback: value => `${value}%`,
                                    color: '#68758A'
                                },
                                grid: {
                                    color: '#E2E7EF'
                                }
                            },
                            x: {
                                ticks: {
                                    autoSkip: true,
                                    maxTicksLimit: 16,
                                    color: '#68758A'
                                },
                                grid: {
                                    color: '#F1F5F9'
                                }
                            },
                        },
                    },
                    plugins: [{
                        id: 'currentWeekMarker',
                        afterDraw(chartInstance) {
                            if (!currentWeek || !chartInstance.chartArea) {
                                return;
                            }
                            const x = chartInstance.scales.x.getPixelForValue(Math.min(currentWeek - 1,
                                labels.length - 1));
                            const context = chartInstance.ctx;
                            context.save();
                            context.setLineDash([6, 5]);
                            context.strokeStyle = '#D99018';
                            context.lineWidth = 1.5;
                            context.beginPath();
                            context.moveTo(x, chartInstance.chartArea.top);
                            context.lineTo(x, chartInstance.chartArea.bottom);
                            context.stroke();
                            context.restore();
                        },
                    }],
                });

                const updateCalculatedValues = () => {
                    const planned = buildCumulative(plannedWeekly);
                    const actual = buildCumulative(actualWeekly);
                    const weeklyDeviation = plannedWeekly.map((value, index) => clampDeviation(Number(actualWeekly[index] || 0) - Number(value || 0)));
                    const cumulativeDeviation = planned.map((value, index) => clampDeviation(actual[index] - value));

                    document.querySelectorAll('[data-curve-value]').forEach(output => {
                        const index = Number(output.dataset.weekNumber) - 1;
                        if (index < 0 || index >= labels.length) {
                            return;
                        }
                        const values = {
                            plannedWeekly: plannedWeekly[index],
                            planned: planned[index],
                            actualWeekly: actualWeekly[index],
                            actual: actual[index],
                            weeklyDeviation: weeklyDeviation[index],
                            deviation: cumulativeDeviation[index],
                        };
                        const value = values[output.dataset.curveValue];
                        if (! Number.isFinite(Number(value))) {
                            return;
                        }
                        if (output.tagName === 'INPUT') {
                            if (output !== document.activeElement) {
                                output.value = Number(value).toFixed(2);
                            }
                        } else {
                            output.textContent = `${Number(value).toFixed(2)}%`;
                        }
                    });

                    chart.data.datasets[0].data = planned;
                    chart.data.datasets[1].data = actual;
                    chart.update('none');
                };

                const saveStatus = document.getElementById('weekly-save-status');
                const setSaveStatus = (message, tone = 'text-[#3C5070]') => {
                    if (!saveStatus) return;
                    saveStatus.textContent = message;
                    saveStatus.className = 'mt-2 inline-flex min-h-5 items-center text-xs ' + tone;
                };

                const applyServerCurve = curve => {
                    plannedWeekly = curve.plannedWeekly;
                    actualWeekly = curve.actualWeekly;

                    curve.weeklyRows.forEach(row => {
                        if (row.updateUrl) {
                            document.querySelectorAll(`.weekly-matrix-form[data-week-number="${row.number}"]`).forEach(form => {
                                form.action = row.updateUrl;
                                if (!form.querySelector('input[name="_method"]')) {
                                    const methodInput = document.createElement('input');
                                    methodInput.type = 'hidden';
                                    methodInput.name = '_method';
                                    methodInput.value = 'PATCH';
                                    form.appendChild(methodInput);
                                }
                                form.querySelector('input[name="proyek_id"]')?.remove();
                            });
                        }
                    });

                    document.querySelectorAll('[data-progress-field]').forEach(input => {
                        const row = curve.weeklyRows.find(week => Number(week.number) === Number(input.dataset.weekNumber));
                        if (!row) return;
                        const values = {
                            planned_percentage: row.plannedWeekly,
                            weekly_realization: row.actualWeekly,
                        };
                        const value = values[input.name];
                        if (value !== undefined && value !== null && input !== document.activeElement) {
                            input.value = Number(value).toFixed(2);
                        }
                    });

                    const plannedKpi = document.querySelector('[data-curve-kpi="plannedProgress"]');
                    if (plannedKpi) {
                        plannedKpi.textContent = curve.plannedProgress === null || curve.plannedProgress === undefined ? '—' : `${Number(curve.plannedProgress).toFixed(2)}%`;
                    }
                    const actualKpi = document.querySelector('[data-curve-kpi="actualProgress"]');
                    if (actualKpi) {
                        actualKpi.textContent = `${Number(curve.actualProgress || 0).toFixed(2)}%`;
                    }
                    const deviationKpi = document.querySelector('[data-curve-kpi="deviation"]');
                    if (deviationKpi) {
                        if (curve.deviation === null || curve.deviation === undefined) {
                            deviationKpi.textContent = '—';
                        } else {
                            const dev = Number(curve.deviation);
                            deviationKpi.textContent = `${dev >= 0 ? '+' : ''}${dev.toFixed(2)}%`;
                        }
                    }

                    updateCalculatedValues();
                };

                const saveWeeklyForm = async form => {
                    if (!form || form.dataset.readonly === 'true') return;
                    const submitButton = form.querySelector('button[type="submit"]');
                    if (submitButton) submitButton.disabled = true;
                    setSaveStatus('Menyimpan…');

                    try {
                        const formData = new FormData(form);
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        const payload = await response.json();
                        if (! response.ok) {
                            const validationMessage = payload.errors
                                ? Object.values(payload.errors).flat()[0]
                                : null;
                            throw new Error(validationMessage || payload.message || 'Input gagal disimpan.');
                        }

                        applyServerCurve(payload.curve);
                        setSaveStatus('✓ ' + (payload.message || 'Tersimpan'), 'font-medium text-emerald-700');
                    } catch (error) {
                        setSaveStatus(error.message || 'Input gagal disimpan.', 'font-medium text-red-700');
                    } finally {
                        if (submitButton) submitButton.disabled = false;
                    }
                };

                document.querySelectorAll('[data-progress-field]').forEach(input => {
                    input.addEventListener('input', () => {
                        const index = Number(input.dataset.weekNumber) - 1;
                        if (index < 0 || index >= labels.length) {
                            return;
                        }

                        const value = input.value === '' ? 0 : Number(input.value);
                        if (input.name === 'planned_percentage') {
                            plannedWeekly[index] = clampPercent(value);
                        } else if (input.name === 'weekly_realization') {
                            actualWeekly[index] = clampPercent(value);
                        }

                        document.querySelectorAll(`[data-progress-field="${input.name}"][data-week-number="${input.dataset.weekNumber}"]`).forEach(peer => {
                            if (peer !== input) peer.value = input.value;
                        });
                        updateCalculatedValues();
                    });

                    if (input.form?.classList.contains('weekly-matrix-form')) {
                        input.addEventListener('change', () => {
                            if (!input.readOnly) {
                                void saveWeeklyForm(input.form);
                            }
                        });
                        input.addEventListener('keydown', event => {
                            if (event.key === 'Enter') {
                                event.preventDefault();
                                if (!input.readOnly) {
                                    void saveWeeklyForm(input.form);
                                }
                            }
                        });
                    }
                });

                document.querySelectorAll('.weekly-matrix-form').forEach(form => {
                    if (form.dataset.readonly === 'true') return;
                    form.addEventListener('submit', event => {
                        event.preventDefault();
                        void saveWeeklyForm(form);
                    });
                });
            });
        </script>
    @endif
</x-app-layout>
