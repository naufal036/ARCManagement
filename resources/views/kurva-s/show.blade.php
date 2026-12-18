<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-[#68758A]">Perencanaan Proyek</p>
                <h2 class="text-2xl font-semibold text-[#142D50]">Kurva S Berbasis Uraian Pekerjaan</h2>
            </div>
            <a href="{{ route('progress-proyek.index', ['project_id' => $proyek->id]) }}" class="inline-flex items-center justify-center rounded-lg border border-[#D7DFEA] bg-white px-4 py-2 text-sm font-semibold text-[#2864D9] hover:bg-[#F5F7FA]">
                Kembali ke Progres
            </a>
        </div>
    </x-slot>

    @php
        $weeksByMonth = collect($curve['weeks'])->groupBy(fn ($week) => $week['start']?->format('Y-m') ?? '');
        $activeWeekData = $curve['weeks'][$activeWeek - 1] ?? null;
        $itemNumber = 0;
    @endphp

    <div class="space-y-6 py-6">
        <section class="rounded-2xl border border-[#E2E7EF] bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-[#68758A]">Identitas Proyek</p>
                    <h3 class="mt-1 text-xl font-semibold text-[#142D50]">{{ $proyek->nama_proyek }}</h3>
                    <div class="mt-4 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2 xl:grid-cols-4">
                        <div><span class="text-[#68758A]">Nama Laporan</span><p class="font-medium text-[#142D50]">{{ $curve['reportName'] ?: 'Belum tersedia' }}</p></div>
                        <div><span class="text-[#68758A]">Client / Instansi</span><p class="font-medium text-[#142D50]">{{ $proyek->klien?->nama_klien ?? 'Belum tersedia' }}</p></div>
                        <div><span class="text-[#68758A]">Jenis Pekerjaan</span><p class="font-medium text-[#142D50]">{{ $proyek->jenisPekerjaan?->nama_pekerjaan ?? 'Belum tersedia' }}</p></div>
                        <div><span class="text-[#68758A]">Kabupaten / Kota</span><p class="font-medium text-[#142D50]">{{ $proyek->kabupaten_kota ?: 'Belum tersedia' }}</p></div>
                        <div><span class="text-[#68758A]">Provinsi</span><p class="font-medium text-[#142D50]">{{ $proyek->provinsi ?: 'Belum tersedia' }}</p></div>
                        <div><span class="text-[#68758A]">Lokasi</span><p class="font-medium text-[#142D50]">{{ $proyek->lokasi ?: 'Belum tersedia' }}</p></div>
                        <div><span class="text-[#68758A]">Nilai Kontrak</span><p class="font-medium text-[#142D50]">{{ $proyek->nilai_kontrak === null ? 'Belum tersedia' : 'Rp '.number_format((float) $proyek->nilai_kontrak, 2, ',', '.') }}</p></div>
                        <div><span class="text-[#68758A]">Periode</span><p class="font-medium text-[#142D50]">{{ $proyek->tanggal_mulai?->format('d M Y') ?? 'Belum tersedia' }} – {{ $proyek->tanggal_selesai?->format('d M Y') ?? 'Belum tersedia' }}</p></div>
                        <div><span class="text-[#68758A]">Total Biaya Pekerjaan</span><p class="font-medium text-[#142D50]">Rp {{ number_format($curve['totalCost'], 2, ',', '.') }}</p></div>
                        <div><span class="text-[#68758A]">Rencana Kumulatif</span><p class="font-medium text-[#2864D9]">{{ $curve['plannedProgress'] === null ? 'Belum ada data' : number_format($curve['plannedProgress'], 2, ',', '.').'%' }}</p></div>
                        <div><span class="text-[#68758A]">Realisasi Kumulatif</span><p class="font-medium text-[#16836D]">{{ number_format($curve['actualProgress'], 2, ',', '.') }}%</p></div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('kurva-s.export.xlsx', $proyek) }}" class="rounded-lg bg-[#2864D9] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1E50B2]">Export Excel</a>
                    <a href="{{ route('kurva-s.export.pdf', $proyek) }}" class="rounded-lg border border-[#D7DFEA] px-4 py-2 text-sm font-semibold text-[#142D50] hover:bg-[#F5F7FA]">Export PDF</a>
                </div>
            </div>
        </section>

        @unless ($curve['schemaAvailable'])
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Schema RAB dan input mingguan Kurva S belum tersedia. Jalankan migration RAB dan migration Kurva S pada deployment sebelum mengelola data.
            </div>
        @else
            @if ($canManageItems && ! $rabLocked)
                <section class="rounded-2xl border border-[#E2E7EF] bg-white p-5 shadow-sm">
                    <div class="mb-4">
                        <h3 class="text-lg font-semibold text-[#142D50]">Tambah Uraian Pekerjaan</h3>
                        <p class="mt-1 text-sm text-[#68758A]">Tambahkan kategori atau uraian biaya. Bobot dihitung dari total biaya uraian pekerjaan.</p>
                    </div>
                    <form method="POST" action="{{ route('kurva-s.items.store', $proyek) }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        @csrf
                        <label class="text-sm font-medium text-[#43546A]">Kelompok
                            <select name="menu_key" required class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                @foreach (['menu_1' => 'Kelompok 1', 'menu_2' => 'Kelompok 2', 'menu_3' => 'Kelompok 3', 'menu_4' => 'Kelompok 4'] as $key => $label)
                                    <option value="{{ $key }}" @selected(old('menu_key') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm font-medium text-[#43546A]">Jenis baris
                            <select name="is_category" required class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                <option value="0" @selected(old('is_category', '0') === '0')>Uraian pekerjaan</option>
                                <option value="1" @selected(old('is_category') === '1')>Kategori</option>
                            </select>
                        </label>
                        <label class="text-sm font-medium text-[#43546A]">Kategori induk
                            <select name="parent_item_id" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                <option value="">Tanpa kategori induk</option>
                                @foreach ($curve['items']->where('is_category', true) as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('parent_item_id') === (string) $category->id)>{{ $category->uraian_pekerjaan }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm font-medium text-[#43546A]">Urutan
                            <input type="number" name="urutan" min="0" value="{{ old('urutan', 0) }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                        </label>
                        <label class="text-sm font-medium text-[#43546A] md:col-span-2 xl:col-span-4">Uraian pekerjaan / kategori
                            <input type="text" name="uraian_pekerjaan" required maxlength="500" value="{{ old('uraian_pekerjaan') }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                        </label>
                        <label class="text-sm font-medium text-[#43546A]">Total biaya (Rp)
                            <input type="number" name="nominal_biaya" min="0" step="0.01" value="{{ old('nominal_biaya') }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                        </label>
                        <label class="text-sm font-medium text-[#43546A]">Volume rencana
                            <input type="number" name="volume" min="0" step="0.0001" value="{{ old('volume') }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                        </label>
                        <label class="text-sm font-medium text-[#43546A]">Satuan
                            <input type="text" name="satuan" maxlength="50" value="{{ old('satuan') }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                        </label>
                        <div class="flex items-end">
                            <button type="submit" class="w-full rounded-lg bg-[#142D50] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#203F68]">+ Tambah Baris</button>
                        </div>
                    </form>
                </section>
            @elseif ($rabLocked)
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">RAB sedang atau sudah dalam proses validasi. Uraian hanya dapat diubah setelah revisi diminta.</div>
            @endif

            @if ($curve['hasWorkItems'] && ! $curve['weightsAvailable'])
                <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Input Kurva S belum aktif. Isi biaya positif pada setiap uraian RAB agar total bobot pekerjaan dapat dihitung menjadi 100%.</div>
            @endif

            @if ($curve['hasWorkItems'] && $curve['totalWeeks'] > 0)
                <section class="rounded-2xl border border-[#E2E7EF] bg-white p-5 shadow-sm">
                    <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-[#142D50]">Input Volume Bobot Progres</h3>
                            <p class="mt-1 text-sm text-[#68758A]">Input mingguan per uraian pekerjaan. Nilai rencana dan realisasi merupakan persentase progres mingguan item.</p>
                        </div>
                        <div class="flex flex-wrap gap-2 text-sm">
                            <span class="rounded-lg bg-blue-50 px-3 py-2 font-medium text-[#2864D9]">Rencana kumulatif: {{ $curve['plannedProgress'] === null ? '—' : number_format($curve['plannedProgress'], 2, ',', '.').'%' }}</span>
                            <span class="rounded-lg bg-emerald-50 px-3 py-2 font-medium text-[#16836D]">Realisasi kumulatif: {{ number_format($curve['actualProgress'], 2, ',', '.') }}%</span>
                            <span class="rounded-lg bg-slate-100 px-3 py-2 font-medium text-[#43546A]">Deviasi: {{ $curve['currentDeviation'] === null ? '—' : number_format($curve['currentDeviation'], 2, ',', '.').'%' }}</span>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('kurva-s.show', $proyek) }}" class="mb-4 flex flex-wrap items-end gap-3">
                        <label class="text-sm font-medium text-[#43546A]">Pilih minggu
                            <select name="week_number" onchange="this.form.submit()" class="mt-1 rounded-lg border-[#CBD5E1] text-sm">
                                @foreach ($curve['weeks'] as $week)
                                    <option value="{{ $week['number'] }}" @selected($activeWeek === $week['number'])>{{ $week['label'] ?? ('M' . ($week['number'] ?? $loop->iteration)) }} · {{ $week['start']?->format('d/m/Y') ?? '—' }}–{{ $week['end']?->format('d/m/Y') ?? '—' }}</option>
                                @endforeach
                            </select>
                        </label>
                        @if ($activeWeekData)
                            <p class="text-xs text-[#68758A]">Waktu proyek: {{ $activeWeekData['start']?->format('d/m/Y') ?? '—' }}–{{ $activeWeekData['end']?->format('d/m/Y') ?? '—' }}</p>
                        @endif
                    </form>
                        @if ($canInputProgress)
                            <form method="POST" action="{{ route('kurva-s.weeks.extend', $proyek) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-[#2864D9] px-4 py-2 text-sm font-semibold text-[#2864D9] hover:bg-blue-50">{{ __('+ Tambah Minggu') }}</button>
                            </form>
                        @endif

                    <form method="POST" action="{{ route('kurva-s.weeks.store', $proyek) }}" id="kurva-s-weekly-form">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="week_number" value="{{ $activeWeek }}">
                        <div class="overflow-x-auto rounded-xl border border-[#CBD5E1]">
                            <table class="min-w-max border-collapse text-left text-xs text-[#334155]">
                                <thead>
                                    <tr class="sticky top-0 z-30 bg-[#142D50] text-white">
                                        <th rowspan="3" class="border border-[#8FA2BB] px-3 py-2">No.</th>
                                        <th rowspan="3" class="sticky left-0 z-40 min-w-72 border border-[#8FA2BB] bg-[#142D50] px-3 py-2">Uraian Pekerjaan</th>
                                        <th rowspan="3" class="border border-[#8FA2BB] px-3 py-2 text-right">Total Biaya (Rp)</th>
                                        <th rowspan="3" class="border border-[#8FA2BB] px-3 py-2 text-right">Bobot (%)</th>
                                        <th rowspan="3" class="border border-[#8FA2BB] px-3 py-2 text-right">Volume</th>
                                        <th rowspan="3" class="border border-[#8FA2BB] px-3 py-2">Satuan</th>
                                        @foreach ($weeksByMonth as $monthWeeks)
                                            <th colspan="{{ count($monthWeeks) * 3 }}" class="border border-[#8FA2BB] px-3 py-2 text-center">{{ $monthWeeks->first()['start']?->translatedFormat('F Y') ?? '—' }}</th>
                                        @endforeach
                                        <th rowspan="3" class="border border-[#8FA2BB] px-3 py-2 text-right">Bobot Progres (%)</th>
                                        <th rowspan="3" class="border border-[#8FA2BB] px-3 py-2 text-right">Volume Progres</th>
                                        <th rowspan="3" class="border border-[#8FA2BB] px-3 py-2">Keterangan Terakhir</th>
                                    </tr>
                                    <tr class="sticky top-10 z-20 bg-[#203F68] text-white">
                                        @foreach ($curve['weeks'] as $week)
                                            <th colspan="3" class="border border-[#8FA2BB] px-2 py-2 text-center">{{ $week['label'] ?? ('M' . ($week['number'] ?? $loop->iteration)) }}</th>
                                        @endforeach
                                    </tr>
                                    <tr class="sticky top-20 z-10 bg-[#EAF1FF] text-[#142D50]">
                                        @foreach ($curve['weeks'] as $week)
                                            <th class="border border-[#CBD5E1] px-2 py-2">Rencana</th>
                                            <th class="border border-[#CBD5E1] px-2 py-2">Realisasi</th>
                                            <th class="border border-[#CBD5E1] px-2 py-2">Catatan</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($curve['rows'] as $row)
                                        @php
                                            $isItem = $row['type'] === 'item';
                                            $rowItem = $row['item'];
                                            $activeEntry = $isItem ? ($curve['itemEntries'][$rowItem->id][$activeWeek] ?? null) : null;
                                        @endphp
                                        <tr class="{{ $row['type'] === 'group' ? 'bg-[#EAF1FF] font-bold text-[#142D50]' : ($row['type'] === 'category' ? 'bg-[#F5F7FA] font-semibold text-[#142D50]' : 'bg-white') }}">
                                            <td class="border border-[#CBD5E1] px-3 py-2 text-center">{{ $isItem ? ++$itemNumber : '' }}</td>
                                            <td class="sticky left-0 border border-[#CBD5E1] px-3 py-2 {{ $row['type'] === 'group' ? 'bg-[#EAF1FF]' : ($row['type'] === 'category' ? 'bg-[#F5F7FA]' : 'bg-white') }}">
                                                <span class="{{ $row['level'] === 2 ? 'pl-5' : '' }}">{{ $row['label'] }}</span>
                                            </td>
                                            <td class="border border-[#CBD5E1] px-3 py-2 text-right">{{ number_format($row['totalCost'], 2, ',', '.') }}</td>
                                            <td class="border border-[#CBD5E1] px-3 py-2 text-right">{{ number_format($row['weight'], 2, ',', '.') }}%</td>
                                            <td class="border border-[#CBD5E1] px-3 py-2 text-right">{{ $row['item']?->volume === null ? '—' : number_format((float) $row['item']->volume, 4, ',', '.') }}</td>
                                            <td class="border border-[#CBD5E1] px-3 py-2">{{ $row['item']?->satuan ?? '—' }}</td>
                                            @foreach ($curve['weeks'] as $week)
                                                @php($cell = $row['weekly'][$week['number']])
                                                @if ($isItem && $canInputProgress && $week['number'] === $activeWeek)
                                                    <td class="border border-[#CBD5E1] bg-blue-50 p-1">
                                                        <input data-grid-row="{{ $loop->parent->index }}" data-grid-column="0" type="number" name="entries[{{ $rowItem->id }}][planned_percentage]" min="0" max="100" step="0.0001" value="{{ old('entries.'.$rowItem->id.'.planned_percentage', $activeEntry?->planned_percentage) }}" class="w-24 rounded border-[#CBD5E1] px-2 py-1 text-right text-xs" aria-label="Rencana {{ $row['label'] }}">
                                                    </td>
                                                    <td class="border border-[#CBD5E1] bg-emerald-50 p-1">
                                                        <input data-grid-row="{{ $loop->parent->index }}" data-grid-column="1" type="number" name="entries[{{ $rowItem->id }}][actual_percentage]" min="0" max="100" step="0.0001" value="{{ old('entries.'.$rowItem->id.'.actual_percentage', $activeEntry?->actual_percentage) }}" class="w-24 rounded border-[#CBD5E1] px-2 py-1 text-right text-xs" aria-label="Realisasi {{ $row['label'] }}">
                                                    </td>
                                                    <td class="border border-[#CBD5E1] bg-white p-1">
                                                        <input data-grid-row="{{ $loop->parent->index }}" data-grid-column="2" type="text" name="entries[{{ $rowItem->id }}][note]" maxlength="2000" value="{{ old('entries.'.$rowItem->id.'.note', $activeEntry?->note) }}" class="w-40 rounded border-[#CBD5E1] px-2 py-1 text-xs" aria-label="Catatan {{ $row['label'] }}">
                                                    </td>
                                                @else
                                                    <td class="border border-[#CBD5E1] px-2 py-2 text-right">{{ number_format($cell['planned'], 2, ',', '.') }}%</td>
                                                    <td class="border border-[#CBD5E1] px-2 py-2 text-right">{{ number_format($cell['actual'], 2, ',', '.') }}%</td>
                                                    <td class="border border-[#CBD5E1] px-2 py-2">{{ $cell['note'] ?: '—' }}</td>
                                                @endif
                                            @endforeach
                                            <td class="border border-[#CBD5E1] px-3 py-2 text-right">{{ number_format($row['weightedProgress'], 2, ',', '.') }}%</td>
                                            <td class="border border-[#CBD5E1] px-3 py-2 text-right">{{ $row['volumeProgress'] === null ? '—' : number_format($row['volumeProgress'], 4, ',', '.').' '.($row['volumeUnit'] ?? '') }}</td>
                                            <td class="max-w-56 border border-[#CBD5E1] px-3 py-2">{{ $row['note'] ?: '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ 9 + (count($curve['weeks']) * 3) }}" class="border border-[#CBD5E1] px-4 py-10 text-center text-sm text-[#68758A]">Belum ada uraian pekerjaan. Tambahkan uraian pada RAB sebelum mengisi Kurva S.</td></tr>
                                    @endforelse
                                    @if ($curve['hasWorkItems'])
                                        <tr class="bg-[#142D50] font-bold text-white">
                                            <td colspan="2" class="border border-[#8FA2BB] px-3 py-2">TOTAL KESELURUHAN</td>
                                            <td class="border border-[#8FA2BB] px-3 py-2 text-right">{{ number_format($curve['totalCost'], 2, ',', '.') }}</td>
                                            <td class="border border-[#8FA2BB] px-3 py-2 text-right">{{ $curve['totalCost'] > 0 ? '100,00%' : '0,00%' }}</td>
                                            <td colspan="2" class="border border-[#8FA2BB] px-3 py-2"></td>
                                            @foreach ($curve['weeks'] as $week)
                                                <td class="border border-[#8FA2BB] px-2 py-2 text-right">{{ number_format($week['planned'], 2, ',', '.') }}%</td>
                                                <td class="border border-[#8FA2BB] px-2 py-2 text-right">{{ number_format($week['actual'], 2, ',', '.') }}%</td>
                                                <td class="border border-[#8FA2BB] px-2 py-2"></td>
                                            @endforeach
                                            <td class="border border-[#8FA2BB] px-3 py-2 text-right">{{ number_format($curve['actualProgress'], 2, ',', '.') }}%</td>
                                            <td class="border border-[#8FA2BB] px-3 py-2"></td>
                                            <td class="border border-[#8FA2BB] px-3 py-2"></td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                        @if ($canInputProgress)
                            <div class="mt-4 flex justify-end">
                        <div class="flex items-center gap-3">
                            <span id="kurva-s-save-status" class="text-xs text-[#68758A]" role="status" aria-live="polite"></span>
                            <button type="submit" class="rounded-lg bg-[#2864D9] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#1E50B2]">Simpan Input M{{ $activeWeek }}</button>
                        </div>
                            </div>
                        @endif
                    </form>
                </section>
            @elseif ($curve['schemaAvailable'])
                <div class="rounded-xl border border-dashed border-[#CBD5E1] bg-white p-8 text-center text-sm text-[#68758A]">Belum ada uraian pekerjaan RAB yang dapat dihitung. Tambahkan uraian pekerjaan terlebih dahulu.</div>
            @endif

            @if ($curve['hasWorkItems'])
                <section class="rounded-2xl border border-[#E2E7EF] bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-[#142D50]">Grafik Kurva S</h3>
                            <p class="mt-1 text-sm text-[#68758A]">Data kumulatif aktual berbobot yang tersimpan per minggu.</p>
                        </div>
                        <div class="flex flex-wrap gap-3 text-xs font-medium">
                            <span class="text-[#2864D9]">● Rencana Kumulatif</span>
                            <span class="text-[#16836D]">● Realisasi Kumulatif</span>
                            <span class="text-[#D99018]">┆ Minggu berjalan</span>
                        </div>
                    </div>
                    <div class="h-80">
                        <canvas id="kurva-s-chart" aria-label="Grafik Kurva S rencana dan realisasi kumulatif"></canvas>
                    </div>
                </section>

                <details class="rounded-2xl border border-[#E2E7EF] bg-white p-5 shadow-sm">
                    <summary class="cursor-pointer text-lg font-semibold text-[#142D50]">Kelola Uraian Pekerjaan & Riwayat Input</summary>
                    <div class="mt-4 space-y-4">
                        @foreach ($curve['items'] as $item)
                            <details id="item-{{ $item->id }}" class="rounded-xl border border-[#E2E7EF] p-4">
                                <summary class="cursor-pointer font-semibold text-[#142D50]">{{ $item->uraian_pekerjaan }} <span class="text-xs font-normal text-[#68758A]">{{ $item->is_category ? '· Kategori' : '· Uraian' }}</span></summary>
                                @if ($canManageItems && ! $rabLocked)
                                    <div class="mt-4 grid gap-5 xl:grid-cols-[1fr_auto]">
                                        <form method="POST" action="{{ route('kurva-s.items.update', [$proyek, $item]) }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                            @csrf
                                            @method('PUT')
                                            <label class="text-xs font-medium text-[#43546A]">Kelompok
                                                <select name="menu_key" required class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                                    @foreach (['menu_1' => 'Kelompok 1', 'menu_2' => 'Kelompok 2', 'menu_3' => 'Kelompok 3', 'menu_4' => 'Kelompok 4'] as $key => $label)
                                                        <option value="{{ $key }}" @selected($item->menu_key === $key)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label class="text-xs font-medium text-[#43546A]">Kategori induk
                                                <select name="parent_item_id" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                                    <option value="">Tanpa kategori induk</option>
                                                    @foreach ($curve['items']->where('is_category', true)->where('id', '<>', $item->id) as $category)
                                                        <option value="{{ $category->id }}" @selected((int) $item->parent_item_id === (int) $category->id)>{{ $category->uraian_pekerjaan }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label class="text-xs font-medium text-[#43546A]">Jenis baris
                                                <select name="is_category" required class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                                    <option value="0" @selected(! $item->is_category)>Uraian pekerjaan</option>
                                                    <option value="1" @selected($item->is_category)>Kategori</option>
                                                </select>
                                            </label>
                                            <label class="text-xs font-medium text-[#43546A]">Urutan
                                                <input type="number" name="urutan" min="0" value="{{ $item->urutan }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                            </label>
                                            <label class="text-xs font-medium text-[#43546A] sm:col-span-2 xl:col-span-4">Uraian
                                                <input type="text" name="uraian_pekerjaan" required maxlength="500" value="{{ $item->uraian_pekerjaan }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                            </label>
                                            <label class="text-xs font-medium text-[#43546A]">Total biaya (Rp)
                                                <input type="number" name="nominal_biaya" min="0" step="0.01" value="{{ $item->nominal_biaya }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                            </label>
                                            <label class="text-xs font-medium text-[#43546A]">Volume rencana
                                                <input type="number" name="volume" min="0" step="0.0001" value="{{ $item->volume }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                            </label>
                                            <label class="text-xs font-medium text-[#43546A]">Satuan
                                                <input type="text" name="satuan" maxlength="50" value="{{ $item->satuan }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm">
                                            </label>
                                            <div class="flex items-end"><button class="w-full rounded-lg bg-[#142D50] px-4 py-2 text-sm font-semibold text-white">Simpan Perubahan</button></div>
                                        </form>
                                        <form method="POST" action="{{ route('kurva-s.items.destroy', [$proyek, $item]) }}" onsubmit="return confirm('Hapus uraian ini? Riwayat input mingguan yang sudah tersimpan tidak dapat dihapus.');" class="self-end">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                        </form>
                                    </div>
                                @endif
                                @if (! $item->is_category && $item->weeklyEntries->isNotEmpty())
                                    <div class="mt-4 overflow-x-auto">
                                        <table class="min-w-full text-left text-xs">
                                            <thead class="bg-[#F5F7FA] text-[#43546A]"><tr><th class="px-3 py-2">Minggu</th><th class="px-3 py-2">Rencana</th><th class="px-3 py-2">Realisasi</th><th class="px-3 py-2">Catatan</th><th class="px-3 py-2">Waktu Input</th><th class="px-3 py-2">Penginput</th></tr></thead>
                                            <tbody>
                                                @foreach ($item->weeklyEntries->sortBy('week_number') as $entry)
                                                    <tr class="border-t border-[#E2E7EF]"><td class="px-3 py-2">M{{ $entry->week_number }}</td><td class="px-3 py-2">{{ $entry->planned_percentage === null ? '—' : number_format((float) $entry->planned_percentage, 2, ',', '.').'%' }}</td><td class="px-3 py-2">{{ $entry->actual_percentage === null ? '—' : number_format((float) $entry->actual_percentage, 2, ',', '.').'%' }}</td><td class="px-3 py-2">{{ $entry->note ?: '—' }}</td><td class="px-3 py-2">{{ $entry->updated_at?->format('d/m/Y H:i') ?? '—' }}</td><td class="px-3 py-2">{{ $entry->user?->name ?? 'Pengguna terhapus' }}</td></tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </details>
                        @endforeach
                    </div>
                </details>
            @endif
        @endunless
    </div>

    @if ($curve['hasWorkItems'] && count($curve['labels']) > 0)
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                const canvas = document.getElementById('kurva-s-chart');
                if (!canvas || !window.Chart) return;

                const labels = @js($curve['labels']);
                const planned = @js($curve['plannedCumulative']);
                const actual = @js($curve['actualCumulative']);
                const deviation = @js($curve['deviation']);
                const currentWeek = @js($curve['currentWeek']);
                window.kurvaSChart = new window.Chart(canvas, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            { label: 'Rencana Kumulatif', data: planned, borderColor: '#2864D9', backgroundColor: '#2864D9', borderWidth: 2.5, pointRadius: 2, tension: .2 },
                            { label: 'Realisasi Kumulatif', data: actual, borderColor: '#16836D', backgroundColor: '#16836D', borderWidth: 2.5, pointRadius: 2, tension: .2 },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, color: '#3C5070' } },
                            tooltip: { callbacks: { afterBody: items => `Deviasi kumulatif: ${Number(deviation[items[0]?.dataIndex] || 0).toFixed(2)}%` } },
                        },
                        scales: {
                            y: { min: 0, max: 100, ticks: { callback: value => `${value}%` }, grid: { color: '#E2E7EF' } },
                            x: { ticks: { autoSkip: true, maxTicksLimit: 18 } },
                        },
                    },
                    plugins: [{
                        id: 'kurvaCurrentWeekMarker',
                        afterDraw(instance) {
                            if (!currentWeek || !instance.chartArea) return;
                            const x = instance.scales.x.getPixelForValue(Math.min(currentWeek - 1, labels.length - 1));
                            const context = instance.ctx;
                            context.save();
                            context.setLineDash([6, 5]);
                            context.strokeStyle = '#D99018';
                            context.lineWidth = 1.5;
                            context.beginPath();
                            context.moveTo(x, instance.chartArea.top);
                            context.lineTo(x, instance.chartArea.bottom);
                            context.stroke();
                            context.restore();
                        },
                    }],
                });

                const form = document.getElementById('kurva-s-weekly-form');
                const saveStatus = document.getElementById('kurva-s-save-status');
                const inputs = Array.from(document.querySelectorAll('#kurva-s-weekly-form [data-grid-row]'));

                async function saveWeeklyForm(event) {
                    event?.preventDefault();
                    const scrollTop = window.scrollY;
                    saveStatus.textContent = 'Menyimpan…';
                    saveStatus.className = 'text-xs text-[#68758A]';

                    try {
                        const response = await fetch(form.action, {
                            method: 'PUT',
                            body: new FormData(form),
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        const payload = await response.json();
                        if (! response.ok) {
                            throw new Error(payload.message || 'Input gagal disimpan.');
                        }

                        window.kurvaSChart.data.datasets[0].data = payload.plannedCumulative;
                        window.kurvaSChart.data.datasets[1].data = payload.actualCumulative;
                        window.kurvaSChart.options.plugins.tooltip.callbacks.afterBody = items => `Deviasi kumulatif: ${Number(payload.deviation[items[0]?.dataIndex] || 0).toFixed(2)}%`;
                        window.kurvaSChart.update('none');
                        saveStatus.textContent = '✓ Tersimpan';
                        saveStatus.className = 'text-xs font-medium text-emerald-700';
                    } catch (error) {
                        saveStatus.textContent = error.message || 'Input gagal disimpan.';
                        saveStatus.className = 'text-xs font-medium text-red-700';
                    } finally {
                        window.scrollTo(0, scrollTop);
                    }
                }

                form.addEventListener('submit', saveWeeklyForm);
                inputs.forEach(input => input.addEventListener('keydown', event => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        void saveWeeklyForm(event);
                        return;
                    }
                    const directions = { ArrowRight: [0, 1], ArrowLeft: [0, -1], ArrowDown: [1, 0], ArrowUp: [-1, 0] };
                    const direction = directions[event.key];
                    if (!direction) return;
                    const targetRow = Number(input.dataset.gridRow) + direction[0];
                    const targetColumn = Number(input.dataset.gridColumn) + direction[1];
                    const target = document.querySelector(`#kurva-s-weekly-form [data-grid-row="${targetRow}"][data-grid-column="${targetColumn}"]`);
                    if (target) {
                        event.preventDefault();
                        target.focus();
                    }
                }));
            });
        </script>
    @endif
</x-app-layout>
