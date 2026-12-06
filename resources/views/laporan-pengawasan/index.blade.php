<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Kontrol lapangan · Penjaminan Mutu Konstruksi</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Laporan Pengawasan</h2>
                <p class="mt-1 text-sm text-[#64748B]">Catat inspeksi, progres fisik, kendala, dan tindak lanjut proyek secara terstruktur.</p>
            </div>
            @if ($reportingAvailable && $projects->isNotEmpty())
                <a href="{{ route('laporan-pengawasan.create', ['proyek_id' => $selectedProject->id]) }}"
                    class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Tambah Laporan
                </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$selectedProject" active-tab="reports" :project-type-available="false" />
        @if (! $reportingAvailable)
            <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                <p class="font-bold">Schema laporan belum diaktifkan</p>
                <p class="mt-1">Migration tabel laporan pengawasan perlu dijalankan pada database testing/staging terlebih dahulu. Source implementation dan validasi sudah disiapkan; tidak ada data dummy yang ditampilkan.</p>
            </div>
        @endif

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <section class="grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['label' => 'Total laporan', 'value' => $totalReports, 'tone' => 'border-l-[#0A2342]'],
                ['label' => 'Draf', 'value' => $draftReports, 'tone' => 'border-l-[#F59E0B]'],
                ['label' => 'Diajukan / disetujui', 'value' => $submittedReports, 'tone' => 'border-l-[#0F766E]'],
            ] as $summary)
                <article class="rounded-2xl border border-[#E3E8EF] border-l-4 {{ $summary['tone'] }} bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-[#64748B]">{{ $summary['label'] }}</p>
                    <p class="mt-2 text-3xl font-bold text-[#0A2342]">{{ number_format($summary['value']) }}</p>
                </article>
            @endforeach
        </section>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
            <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <select name="project_id" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    <option value="">Semua proyek</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $project->id)>{{ $project->kode_proyek }} · {{ $project->nama_proyek }}</option>
                    @endforeach
                </select>
                <select name="jenis_laporan" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    <option value="">Semua periode laporan</option>
                    @foreach (['Harian', 'Mingguan', 'Bulanan'] as $type)
                        <option value="{{ $type }}" @selected(($filters['jenis_laporan'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                <select name="status" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    <option value="">Semua status</option>
                    @foreach (['Draf', 'Diajukan', 'Disetujui', 'Perlu Perbaikan'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari laporan, proyek, pengawas..." class="min-h-11 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                <input type="date" name="period_from" value="{{ $filters['period_from'] ?? '' }}" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]" aria-label="Periode dari">
                <input type="date" name="period_to" value="{{ $filters['period_to'] ?? '' }}" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]" aria-label="Periode sampai">
                <div class="flex gap-2 sm:col-span-2 lg:col-span-2">
                    <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[#0A2342] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                        Filter
                    </button>
                    <a href="{{ route('laporan-pengawasan.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#D7E0EA] bg-white px-4 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                        Atur Ulang
                    </a>
                </div>
            </form>
        </section>

        <section class="grid gap-6 lg:grid-cols-[0.85fr_1.15fr]">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2563EB]">Lingkup Proyek</p>
                        <h3 class="mt-1 text-lg font-bold text-[#0A2342]">Proyek Pengawasan</h3>
                    </div>
                    <span class="rounded-full border border-[#E3E8EF] bg-white px-3 py-1 text-xs font-semibold text-[#43546A]">{{ $projects->count() }} proyek</span>
                </div>

                @forelse ($projects as $project)
                    <a href="{{ route('laporan-pengawasan.index', ['project_id' => $project->id]) }}" class="block rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#93C5FD]">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">{{ $project->kode_proyek }}</p>
                                <h4 class="mt-1 font-bold text-[#0A2342]">{{ $project->nama_proyek }}</h4>
                            </div>
                            <span class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-[#2563EB]">{{ $project->status }}</span>
                        </div>
                        <p class="mt-2 text-sm text-[#64748B]">{{ $project->lokasi ?: ($project->klien?->nama_klien ?? 'Lokasi belum diisi') }}</p>
                        <div class="mt-4 flex items-center justify-between text-xs font-semibold text-[#64748B]">
                            <span>Progress terakhir</span>
                            <span class="text-[#0F766E]">{{ (int) ($project->progress_proyek_max_persentase_progress ?? 0) }}%</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#E2E8F0]">
                            <div class="h-full rounded-full bg-[#0F766E]" style="width: {{ min((float) ($project->progress_proyek_max_persentase_progress ?? 0), 100) }}%"></div>
                        </div>
                    </a>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-8 text-center text-sm text-[#64748B]">
                        Belum ada proyek pada lingkup Anda.
                    </div>
                @endforelse
            </div>

            <div>
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2563EB]">Riwayat Aktivitas</p>
                        <h3 class="mt-1 text-lg font-bold text-[#0A2342]">Laporan Terbaru</h3>
                    </div>
                    <span class="rounded-full border border-[#E3E8EF] bg-white px-3 py-1 text-xs font-semibold text-[#43546A]">{{ $reports->total() }} laporan</span>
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
                        <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm transition hover:border-[#CBD5E1]">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">{{ $report->jenis_laporan }} · {{ $report->periode_mulai?->format('d M Y') }}</p>
                                    <h4 class="mt-1 font-bold text-[#0A2342]">{{ $report->proyek?->nama_proyek ?? 'Proyek tidak tersedia' }}</h4>
                                </div>
                                <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $statusBadge }}">{{ $report->status }}</span>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-3 border-t border-[#F1F5F9] pt-3 text-sm">
                                <div>
                                    <p class="text-xs text-[#64748B]">Progress fisik</p>
                                    <p class="font-bold text-[#0F766E]">{{ $report->physical_progress !== null ? $report->physical_progress.'%' : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-[#64748B]">Pengawas</p>
                                    <p class="font-semibold text-[#0A2342]">{{ $report->nama_pengawas ?: ($report->user?->name ?? '—') }}</p>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center gap-4 border-t border-[#F1F5F9] pt-3 text-sm font-semibold">
                                <a href="{{ route('laporan-pengawasan.show', $report) }}" class="text-[#2563EB] hover:underline">Buka detail</a>
                                <a href="{{ route('laporan-pengawasan.edit', $report) }}" class="text-[#43546A] hover:text-[#0A2342] hover:underline">Edit</a>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-12 text-center text-sm text-[#64748B]">
                            Belum ada laporan pada filter ini.
                        </div>
                    @endforelse
                </div>

                <div class="mt-5">{{ $reports->links() }}</div>
            </div>
        </section>
    </div>
</x-app-layout>
