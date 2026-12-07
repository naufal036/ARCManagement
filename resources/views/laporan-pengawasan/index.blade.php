<x-app-layout>
    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <section class="rounded-2xl border border-[#E2E7EF] bg-white p-5 shadow-sm sm:flex sm:items-end sm:justify-between sm:gap-6">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2864D9]">Pengawasan lapangan</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#142D50]">Laporan Pengawasan</h1>
                <p class="mt-1 text-sm text-[#68758A]">Pilih proyek untuk melihat ringkasan dan laporan pengawasan terkait.</p>
            </div>
            <form method="GET" action="{{ route('laporan-pengawasan.index') }}" class="mt-4 w-full sm:mt-0 sm:max-w-xl">
                <label for="project_id" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Proyek</label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <select id="project_id" name="project_id" onchange="this.form.requestSubmit()" class="min-h-11 min-w-0 flex-1 rounded-xl border-[#D7E0EA] text-sm text-[#142D50] shadow-sm focus:border-[#2864D9] focus:ring-[#2864D9]/20">
                        <option value="">Pilih proyek pengawasan</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $project->id)>
                                {{ $project->kode_proyek }} · {{ $project->nama_proyek }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="min-h-11 rounded-xl bg-[#142D50] px-5 text-sm font-semibold text-white transition hover:bg-[#1B355A]">Buka proyek</button>
                </div>
            </form>
        </section>

        @if ($selectedProject)
            <x-project-identity-header :proyek="$selectedProject" active-tab="reports" :project-type-available="false" />
        @endif

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if (! $reportingAvailable)
            <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                <p class="font-bold">Schema laporan belum diaktifkan</p>
                <p class="mt-1">Tabel laporan pengawasan belum tersedia pada database ini. Tidak ada data contoh yang ditampilkan.</p>
            </div>
        @endif

        @if ($selectedProject && $reportingAvailable)
            <section class="grid gap-4 sm:grid-cols-3" aria-label="Statistik laporan proyek">
                @foreach ([
                    ['label' => 'Total Laporan', 'value' => $totalReports, 'tone' => 'border-l-[#142D50]', 'icon' => 'M7 3h7l5 5v13H7z M14 3v5h5 M10 13h6 M10 17h6'],
                    ['label' => 'Draft', 'value' => $draftReports, 'tone' => 'border-l-[#D99018]', 'icon' => 'M12 8v4l3 2 M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0'],
                    ['label' => 'Diajukan / Disetujui', 'value' => $submittedReports, 'tone' => 'border-l-[#16836D]', 'icon' => 'm5 12 4 4L19 6'],
                ] as $summary)
                    <article class="flex items-center gap-4 rounded-2xl border border-[#E2E7EF] border-l-4 {{ $summary['tone'] }} bg-white p-5 shadow-sm">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#F2F6FC] text-[#2864D9]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $summary['icon'] }}" /></svg>
                        </span>
                        <div>
                            <p class="text-sm font-medium text-[#68758A]">{{ $summary['label'] }}</p>
                            <p class="mt-1 text-2xl font-bold tracking-tight text-[#142D50]">{{ number_format($summary['value']) }}</p>
                        </div>
                    </article>
                @endforeach
            </section>

            <section class="rounded-2xl border border-[#E2E7EF] bg-white p-5 shadow-sm">
                <form method="GET" action="{{ route('laporan-pengawasan.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">
                    <div>
                        <label for="jenis_laporan" class="mb-1 block text-xs font-semibold text-[#68758A]">Periode laporan</label>
                        <select id="jenis_laporan" name="jenis_laporan" class="min-h-11 w-full rounded-xl border-[#D7E0EA] text-sm text-[#142D50] focus:border-[#2864D9] focus:ring-[#2864D9]/20">
                            <option value="">Semua periode</option>
                            @foreach (['Harian', 'Mingguan', 'Bulanan'] as $type)
                                <option value="{{ $type }}" @selected(($filters['jenis_laporan'] ?? '') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status" class="mb-1 block text-xs font-semibold text-[#68758A]">Status laporan</label>
                        <select id="status" name="status" class="min-h-11 w-full rounded-xl border-[#D7E0EA] text-sm text-[#142D50] focus:border-[#2864D9] focus:ring-[#2864D9]/20">
                            <option value="">Semua status</option>
                            @foreach (['Draft', 'Diajukan', 'Disetujui', 'Perlu Perbaikan'] as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="search" class="mb-1 block text-xs font-semibold text-[#68758A]">Cari laporan / pengawas</label>
                        <input id="search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Jenis laporan, catatan, nama pengawas" class="min-h-11 w-full rounded-xl border-[#D7E0EA] text-sm text-[#142D50] placeholder:text-[#94A3B8] focus:border-[#2864D9] focus:ring-[#2864D9]/20">
                    </div>
                    <div>
                        <label for="period_from" class="mb-1 block text-xs font-semibold text-[#68758A]">Tanggal mulai</label>
                        <input id="period_from" type="date" name="period_from" value="{{ $filters['period_from'] ?? '' }}" class="min-h-11 w-full rounded-xl border-[#D7E0EA] text-sm text-[#142D50] focus:border-[#2864D9] focus:ring-[#2864D9]/20">
                    </div>
                    <div>
                        <label for="period_to" class="mb-1 block text-xs font-semibold text-[#68758A]">Tanggal akhir</label>
                        <input id="period_to" type="date" name="period_to" value="{{ $filters['period_to'] ?? '' }}" class="min-h-11 w-full rounded-xl border-[#D7E0EA] text-sm text-[#142D50] focus:border-[#2864D9] focus:ring-[#2864D9]/20">
                    </div>
                    <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6 lg:justify-end">
                        <button type="submit" class="min-h-11 rounded-xl bg-[#142D50] px-5 text-sm font-semibold text-white transition hover:bg-[#1B355A]">Filter</button>
                        <a href="{{ route('laporan-pengawasan.index', ['project_id' => $selectedProject->id]) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#D7E0EA] bg-white px-5 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">Atur Ulang</a>
                    </div>
                </form>
            </section>

            <section class="grid items-start gap-6 lg:grid-cols-[0.85fr_1.15fr]">
                <aside class="space-y-4">
                    <article class="overflow-hidden rounded-2xl border border-[#E2E7EF] bg-white shadow-sm">
                        <div class="border-b border-[#E2E7EF] bg-[#F8FAFC] px-5 py-4">
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#2864D9]">Proyek Pengawasan</p>
                            <h2 class="mt-1 text-lg font-bold text-[#142D50]">Ringkasan proyek</h2>
                        </div>
                        <dl class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-1">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-[#94A3B8]">Status proyek</dt>
                                <dd class="mt-1"><span class="arc-status arc-status--info">{{ $selectedProject->status ?: 'Belum diatur' }}</span></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-[#94A3B8]">Lokasi</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#43546A]">{{ $selectedProject->lokasi ?: ($selectedProject->klien?->alamat ?? 'Lokasi belum diisi') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-[#94A3B8]">Instansi / Klien</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#43546A]">{{ $selectedProject->instansi ?: ($selectedProject->klien?->nama_klien ?? 'Belum diatur') }}</dd>
                            </div>
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-[#94A3B8]">Progress terakhir</dt>
                                    <dd class="text-sm font-bold text-[#16836D]">{{ $latestProgress?->persentase_progress !== null ? number_format((float) $latestProgress->persentase_progress, 2).'%' : 'Belum ada data' }}</dd>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-[#E8EDF4]">
                                    <div class="h-full rounded-full bg-[#16836D]" style="width: {{ min((float) ($latestProgress?->persentase_progress ?? 0), 100) }}%"></div>
                                </div>
                                @if ($latestProgress)
                                    <p class="mt-2 text-xs leading-5 text-[#68758A]">{{ $latestProgress->tanggal_laporan?->format('d M Y') }} · {{ \Illuminate\Support\Str::limit($latestProgress->uraian_pekerjaan ?: 'Laporan progress terbaru', 100) }}</p>
                                @endif
                            </div>
                        </dl>
                    </article>
                    @can('create', [\App\Models\LaporanPengawasan::class, $selectedProject])
                        <a href="{{ route('laporan-pengawasan.create', ['proyek_id' => $selectedProject->id]) }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[#2864D9] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1F55BF]">Buat laporan pengawasan</a>
                    @endcan
                </aside>

                <div>
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#2864D9]">Riwayat aktivitas</p>
                            <h2 class="mt-1 text-lg font-bold text-[#142D50]">Laporan Terbaru</h2>
                        </div>
                        <span class="rounded-full border border-[#E2E7EF] bg-white px-3 py-1.5 text-xs font-semibold text-[#43546A]">{{ $reports->total() }} laporan</span>
                    </div>

                    <div class="space-y-4">
                        @forelse ($reports as $report)
                            @php
                                $statusBadge = match ($report->status) {
                                    'Disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                    'Diajukan' => 'border-blue-200 bg-blue-50 text-blue-700',
                                    'Perlu Perbaikan' => 'border-red-200 bg-red-50 text-red-700',
                                    default => 'border-amber-200 bg-amber-50 text-amber-700',
                                };
                            @endphp
                            <article class="rounded-2xl border border-[#E2E7EF] bg-white p-5 shadow-sm transition hover:border-[#CBD5E1]">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-[#68758A]">{{ $report->jenis_laporan }} · {{ $report->periode_mulai?->format('d M Y') }} — {{ $report->periode_selesai?->format('d M Y') }}</p>
                                        <h3 class="mt-1 text-base font-bold text-[#142D50]">{{ $selectedProject->nama_proyek }}</h3>
                                        <p class="mt-1 text-sm text-[#68758A]">Pengawas: {{ $report->nama_pengawas ?: ($report->user?->name ?? '—') }}</p>
                                    </div>
                                    <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $statusBadge }}">{{ $report->status }}</span>
                                </div>
                                <div class="mt-4 grid grid-cols-2 gap-3 border-t border-[#F1F5F9] pt-3 text-sm">
                                    <div><p class="text-xs text-[#68758A]">Progress fisik</p><p class="font-bold text-[#16836D]">{{ $report->physical_progress !== null ? $report->physical_progress.'%' : '—' }}</p></div>
                                    <div><p class="text-xs text-[#68758A]">Foto dokumentasi</p><p class="font-semibold text-[#43546A]">{{ count($report->photo_references ?? []) }} foto</p></div>
                                </div>
                                @if ($report->issues || $report->catatan)
                                    <p class="mt-3 line-clamp-2 text-sm leading-6 text-[#68758A]">{{ $report->issues ?: $report->catatan }}</p>
                                @endif
                                <div class="mt-4 flex items-center gap-4 border-t border-[#F1F5F9] pt-3 text-sm font-semibold">
                                    @can('view', $report)
                                        <a href="{{ route('laporan-pengawasan.show', $report) }}" class="text-[#2864D9] hover:underline">Buka detail</a>
                                    @endcan
                                    @can('update', $report)
                                        <a href="{{ route('laporan-pengawasan.edit', $report) }}" class="text-[#43546A] hover:text-[#142D50] hover:underline">Edit</a>
                                    @endcan
                                </div>
                            </article>
                        @empty
                            <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white px-6 py-12 text-center shadow-sm">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#F2F6FC] text-[#2864D9]">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h7l5 5v13H7z M14 3v5h5 M10 13h6 M10 17h4" /></svg>
                                </span>
                                <h3 class="mt-4 font-bold text-[#142D50]">Belum ada laporan pada filter ini</h3>
                                <p class="mt-1 text-sm text-[#68758A]">Laporan yang dibuat untuk proyek ini akan tampil di sini.</p>
                            </div>
                        @endforelse
                    </div>

                    @if ($reports->hasPages())
                        <div class="mt-5">{{ $reports->links() }}</div>
                    @endif
                </div>
            </section>
        @elseif ($selectedProject)
            <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-10 text-center text-sm text-[#68758A]">Data laporan belum dapat ditampilkan karena tabel laporan belum tersedia.</div>
        @else
            <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white px-6 py-14 text-center shadow-sm">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#F2F6FC] text-[#2864D9]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-7h6v7" /></svg>
                </span>
                <h2 class="mt-4 font-bold text-[#142D50]">Pilih proyek pengawasan</h2>
                <p class="mt-1 text-sm text-[#68758A]">Daftar laporan dan ringkasan proyek akan dimuat setelah proyek dipilih.</p>
            </div>
        @endif
    </div>
</x-app-layout>
