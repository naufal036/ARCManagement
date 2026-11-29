<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-[#2563EB]">Kontrol lapangan · Construction QA</p>
                <h2 class="text-2xl font-bold tracking-tight text-[#0A2342]">Laporan Pengawasan</h2>
                <p class="mt-1 text-sm text-[#64748B]">Catat inspeksi, progres fisik, kendala, dan tindak lanjut proyek secara terstruktur.</p>
            </div>
            @if ($reportingAvailable && $projects->isNotEmpty())
                <a href="{{ route('laporan-pengawasan.create', ['proyek_id' => $projects->first()->id]) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#2563EB] px-5 text-sm font-semibold text-white shadow-sm hover:bg-[#1D4ED8]">+ Buat Laporan</a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (! $reportingAvailable)
            <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                <p class="font-bold">Schema laporan belum diaktifkan</p>
                <p class="mt-1">Migration tabel laporan pengawasan perlu dijalankan pada database testing/staging terlebih dahulu. Source implementation dan validasi sudah disiapkan; tidak ada data dummy yang ditampilkan.</p>
            </div>
        @endif
        @if (session('success')) <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div> @endif

        <section class="grid gap-4 sm:grid-cols-3">
            @foreach ([['label' => 'Total laporan', 'value' => $totalReports, 'tone' => 'border-l-[#0A2342]'], ['label' => 'Draft', 'value' => $draftReports, 'tone' => 'border-l-[#F59E0B]'], ['label' => 'Diajukan / disetujui', 'value' => $submittedReports, 'tone' => 'border-l-[#0F766E]']] as $summary)
                <article class="rounded-2xl border border-[#E3E8EF] border-l-4 {{ $summary['tone'] }} bg-white p-5 shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
                    <p class="text-sm text-[#64748B]">{{ $summary['label'] }}</p>
                    <p class="mt-2 text-3xl font-bold text-[#0A2342]">{{ number_format($summary['value']) }}</p>
                </article>
            @endforeach
        </section>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
            <form method="GET" class="grid gap-3 border-b border-[#E3E8EF] p-5 sm:grid-cols-2 lg:grid-cols-4">
                <select name="project_id" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm">
                    <option value="">Semua proyek</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $project->id)>{{ $project->kode_proyek }} · {{ $project->nama_proyek }}</option>
                    @endforeach
                </select>
                <select name="jenis_laporan" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm">
                    <option value="">Semua periode laporan</option>
                    @foreach (['Harian', 'Mingguan', 'Bulanan'] as $type)
                        <option value="{{ $type }}" @selected(($filters['jenis_laporan'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                <select name="status" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm">
                    <option value="">Semua status</option>
                    @foreach (['Draft', 'Diajukan', 'Disetujui', 'Perlu Perbaikan'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari laporan, proyek, pengawas..." class="min-h-11 rounded-xl border-[#D7E0EA] text-sm">
                <input type="date" name="period_from" value="{{ $filters['period_from'] ?? '' }}" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm" aria-label="Periode dari">
                <input type="date" name="period_to" value="{{ $filters['period_to'] ?? '' }}" class="min-h-11 rounded-xl border-[#D7E0EA] text-sm" aria-label="Periode sampai">
                <div class="flex gap-2"><button class="min-h-11 flex-1 rounded-xl bg-[#0A2342] px-4 text-sm font-semibold text-white">Filter</button><a href="{{ route('laporan-pengawasan.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-[#D7E0EA] px-4 text-sm font-semibold text-[#64748B]">Reset</a></div>
            </form>
        </section>

        <section class="grid gap-5 lg:grid-cols-[0.85fr_1.15fr]">
            <div class="space-y-4">
                <div class="flex items-center justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2563EB]">Scope proyek</p><h3 class="mt-1 text-lg font-bold text-[#0A2342]">Proyek Pengawasan</h3></div><span class="text-sm text-[#64748B]">{{ $projects->count() }} proyek</span></div>
                @forelse ($projects as $project)
                    <a href="{{ route('laporan-pengawasan.index', ['project_id' => $project->id]) }}" class="block rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#93C5FD]">
                        <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">{{ $project->kode_proyek }}</p><h4 class="mt-1 font-bold text-[#0A2342]">{{ $project->nama_proyek }}</h4></div><span class="rounded-full bg-[#EFF6FF] px-3 py-1 text-xs font-semibold text-[#2563EB]">{{ $project->status }}</span></div>
                        <p class="mt-2 text-sm text-[#64748B]">{{ $project->lokasi ?: ($project->klien?->nama_klien ?? 'Lokasi belum diisi') }}</p>
                        <div class="mt-4 flex items-center justify-between text-xs font-semibold text-[#64748B]"><span>Progress terakhir</span><span class="text-[#0F766E]">{{ (int) ($project->progress_proyek_max_persentase_progress ?? 0) }}%</span></div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#E2E8F0]"><div class="h-full rounded-full bg-[#0F766E]" style="width: {{ min((float) ($project->progress_proyek_max_persentase_progress ?? 0), 100) }}%"></div></div>
                    </a>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-8 text-sm text-[#64748B]">Belum ada proyek pada scope Anda.</div>
                @endforelse
            </div>
            <div>
                <div class="mb-4 flex items-end justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2563EB]">Activity log</p><h3 class="mt-1 text-lg font-bold text-[#0A2342]">Laporan terbaru</h3></div><span class="text-sm text-[#64748B]">{{ $reports->total() }} laporan</span></div>
                <div class="space-y-4">
                    @forelse ($reports as $report)
                        <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                            <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">{{ $report->jenis_laporan }} · {{ $report->periode_mulai?->format('d M Y') }}</p><h4 class="mt-1 font-bold text-[#0A2342]">{{ $report->proyek?->nama_proyek ?? 'Proyek tidak tersedia' }}</h4></div><span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ $report->status }}</span></div>
                            <div class="mt-4 grid grid-cols-2 gap-3 text-sm"><div><p class="text-xs text-[#64748B]">Progress fisik</p><p class="font-bold text-[#0F766E]">{{ $report->physical_progress !== null ? $report->physical_progress.'%' : '—' }}</p></div><div><p class="text-xs text-[#64748B]">Pengawas</p><p class="font-semibold text-[#0A2342]">{{ $report->nama_pengawas ?: ($report->user?->name ?? '—') }}</p></div></div>
                            <div class="mt-4 flex gap-4 text-sm font-semibold"><a href="{{ route('laporan-pengawasan.show', $report) }}" class="text-[#2563EB]">Buka detail</a><a href="{{ route('laporan-pengawasan.edit', $report) }}" class="text-[#64748B]">Edit</a></div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-12 text-center text-sm text-[#64748B]">Belum ada laporan pada filter ini.</div>
                    @endforelse
                </div>
                <div class="mt-5">{{ $reports->links() }}</div>
            </div>
        </section>
    </div>
</x-app-layout>
