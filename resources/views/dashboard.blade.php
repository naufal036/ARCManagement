<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.14em] text-[#2563EB]">{{ __('Ringkasan Ruang Kerja') }}</p>
                <h2 class="text-2xl font-bold tracking-tight text-[#172B4D]">{{ __('Selamat Datang di ARC Management') }}</h2>
            </div>
            <div class="flex items-center gap-2 text-sm text-[#68758A]">
                <svg class="h-4 w-4 text-[#2864D9]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2" /><path d="M16 2v4M8 2v4M3 10h18" /></svg>
                <span>{{ now()->format('d M Y') }}</span>
            </div>
        </div>
    </x-slot>

    <div class="space-y-8 px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach (($isFieldSupervisor ? [
                ['label' => 'Total Proyek', 'value' => $totalProyek, 'route' => 'proyek.index', 'tone' => 'navy', 'icon' => 'M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'],
                ['label' => 'Laporan Progress', 'value' => $totalProgress, 'route' => 'progress-proyek.index', 'tone' => 'amber', 'icon' => 'M3 3v18h18 M7 14l4-4 4 3 6-7'],
            ] : [
                ['label' => 'Total Proyek', 'value' => $totalProyek, 'route' => 'proyek.index', 'tone' => 'navy', 'icon' => 'M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'],
                ['label' => 'Total Klien', 'value' => $totalKlien, 'route' => 'klien.index', 'tone' => 'teal', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8'],
                ['label' => 'Total Kontrak', 'value' => $totalKontrak, 'route' => 'contract.index', 'tone' => 'blue', 'icon' => 'M6 3h9l3 3v15H6z M15 3v4h4 M9 12h6 M9 16h6'],
                ['label' => 'Total Dokumen', 'value' => $totalDokumen, 'route' => 'dokumen-proyek.index', 'tone' => 'teal', 'icon' => 'M6 3h8l4 4v14H6z M14 3v5h5 M9 13h6'],
                ['label' => 'Laporan Progress', 'value' => $totalProgress, 'route' => 'progress-proyek.index', 'tone' => 'amber', 'icon' => 'M3 3v18h18 M7 14l4-4 4 3 6-7'],
            ]) as $stat)
                <a href="{{ route($stat['route']) }}" class="group rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-[0_8px_24px_rgba(15,27,45,0.05)] transition hover:-translate-y-0.5 hover:shadow-lg">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-[#5B6B80]">{{ $stat['label'] }}</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight text-[#0A2342]">{{ number_format($stat['value']) }}</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $stat['tone'] === 'navy' ? 'bg-[#E8EEF5] text-[#0A2342]' : ($stat['tone'] === 'teal' ? 'bg-[#E6F4F3] text-[#0F766E]' : ($stat['tone'] === 'blue' ? 'bg-[#E8F1FA] text-[#2A6F97]' : 'bg-[#FFF5D6] text-[#A16207]')) }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $stat['icon'] }}" /></svg>
                        </span>
                    </div>
                    <p class="mt-5 text-xs font-semibold text-[#2563EB] group-hover:text-[#172B4D]">{{ __('Buka modul') }} <span aria-hidden="true">→</span></p>
                </a>
            @endforeach
        </div>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-[0_8px_24px_rgba(15,27,45,0.05)] sm:p-6">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="font-bold text-[#0A2342]">{{ __('Ringkasan Data Proyek') }}</h3>
                    <p class="mt-1 text-xs text-[#5B6B80]">{{ __('Jumlah proyek pada setiap status saat ini.') }}</p>
                </div>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                @forelse ($jumlahProyekPerStatus as $status)
                    <div class="rounded-xl border border-[#E3E8EF] bg-[#F8FAFC] px-4 py-3">
                        <p class="text-xs font-medium text-[#5B6B80]">{{ $status->status }}</p>
                        <p class="mt-1 text-2xl font-bold text-[#0A2342]">{{ number_format($status->total) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#5B6B80]">{{ __('Belum ada data proyek.') }}</p>
                @endforelse
            </div>
        </section>

        @php $maxStatusTotal = max(1, (int) $jumlahProyekPerStatus->max('total')); @endphp
        <section class="grid gap-6 xl:grid-cols-[1.25fr_0.75fr]">
            @if (! $isFieldSupervisor)
            <article class="arc-card overflow-hidden">
                <div class="flex flex-col gap-1 border-b border-[#E2E7EF] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <p class="arc-eyebrow">Portfolio analytics</p>
                        <h3 class="mt-1 text-lg font-bold text-[#17243A]">{{ __('Distribusi status proyek') }}</h3>
                    </div>
                    <span class="text-xs font-medium text-[#68758A]">{{ __('Data aktual sistem') }}</span>
                </div>
                <div class="space-y-5 px-5 py-6 sm:px-6">
                    @forelse ($jumlahProyekPerStatus as $status)
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-4 text-sm">
                                <span class="font-semibold text-[#17243A]">{{ $status->status }}</span>
                                <span class="font-bold text-[#2864D9]">{{ number_format($status->total) }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-[#EAF1FF]" role="progressbar" aria-label="{{ $status->status }}" aria-valuenow="{{ $status->total }}" aria-valuemin="0" aria-valuemax="{{ $maxStatusTotal }}">
                                <div class="h-full rounded-full bg-[#2864D9] transition-all" style="width: {{ min(100, (($status->total / $maxStatusTotal) * 100)) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] px-5 py-8 text-center text-sm text-[#68758A]">Belum ada data status proyek.</div>
                    @endforelse
                </div>
            </article>
            @endif

            <article class="arc-card overflow-hidden">
                <div class="border-b border-[#E2E7EF] px-5 py-4 sm:px-6">
                    <p class="arc-eyebrow">Operational shortcuts</p>
                    <h3 class="mt-1 text-lg font-bold text-[#17243A]">Akses cepat</h3>
                </div>
                <div class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-1 sm:p-6">
                    <a href="{{ route('proyek.create') }}" class="group flex items-center justify-between rounded-xl border border-[#E2E7EF] p-4 transition hover:border-[#2864D9] hover:bg-[#F8FAFC]">
                        <span><span class="block text-sm font-bold text-[#17243A]">Registrasi proyek</span><span class="mt-1 block text-xs text-[#68758A]">Buat proyek baru</span></span><span class="text-xl text-[#2864D9] transition group-hover:translate-x-1" aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('dokumen-proyek.create') }}" class="group flex items-center justify-between rounded-xl border border-[#E2E7EF] p-4 transition hover:border-[#2864D9] hover:bg-[#F8FAFC]">
                        <span><span class="block text-sm font-bold text-[#17243A]">Tambah dokumen</span><span class="mt-1 block text-xs text-[#68758A]">Simpan arsip proyek</span></span><span class="text-xl text-[#2864D9] transition group-hover:translate-x-1" aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('progress-proyek.create') }}" class="group flex items-center justify-between rounded-xl border border-[#E2E7EF] p-4 transition hover:border-[#2864D9] hover:bg-[#F8FAFC]">
                        <span><span class="block text-sm font-bold text-[#17243A]">Catat progress</span><span class="mt-1 block text-xs text-[#68758A]">Perbarui kondisi lapangan</span></span><span class="text-xl text-[#2864D9] transition group-hover:translate-x-1" aria-hidden="true">→</span>
                    </a>
                </div>
            </article>
        </section>

        <div class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
            <section class="rounded-2xl border border-[#E3E8EF] bg-white shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
                <div class="flex items-center justify-between border-b border-[#E3E8EF] px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-bold text-[#0A2342]">Proyek Terbaru</h3>
                        <p class="mt-1 text-xs text-[#5B6B80]">Data proyek yang paling baru didaftarkan.</p>
                    </div>
                    <a href="{{ route('proyek.index') }}" class="text-sm font-semibold text-[#2A6F97] hover:text-[#0A2342]">Lihat semua</a>
                </div>
                <div class="divide-y divide-[#E3E8EF]">
                    @forelse ($proyekTerbaru as $proyek)
                        <a href="{{ route('proyek.show', $proyek) }}" class="flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-[#F5F8FA] sm:px-6">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#0F1B2D]">{{ $proyek->nama_proyek }}</p>
                                <p class="mt-1 truncate text-xs text-[#64748B]">{{ $proyek->kode_proyek }} · {{ $proyek->klien?->nama_klien ?? 'Tanpa klien' }}</p>
                                <div class="mt-3 flex items-center gap-3"><div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[#E2E8F0]"><div class="h-full rounded-full bg-[#2563EB]" style="width: {{ min((int) ($proyek->progress_proyek_max_persentase_progress ?? 0), 100) }}%"></div></div><span class="text-[11px] font-semibold text-[#64748B]">{{ (int) ($proyek->progress_proyek_max_persentase_progress ?? 0) }}%</span></div>
                            </div>
                            <span class="shrink-0 rounded-full bg-[#EFF6FF] px-3 py-1 text-xs font-semibold text-[#2563EB]">{{ $proyek->status }}</span>
                        </a>
                    @empty
                        <p class="px-6 py-10 text-center text-sm text-[#5B6B80]">Belum ada proyek.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-2xl border border-[#E3E8EF] bg-white shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
                <div class="border-b border-[#E3E8EF] px-5 py-4 sm:px-6">
                    <h3 class="font-bold text-[#172B4D]">Aktivitas Terkini</h3>
                    <p class="mt-1 text-xs text-[#64748B]">Aktivitas pelaporan progress terakhir.</p>
                </div>
                <div class="divide-y divide-[#E3E8EF]">
                    @forelse ($progressTerbaru as $progress)
                        <a href="{{ route('progress-proyek.show', $progress) }}" class="block px-5 py-4 transition hover:bg-[#F5F8FA] sm:px-6">
                            <div class="flex items-start justify-between gap-3">
                                <p class="truncate text-sm font-semibold text-[#0F1B2D]">{{ $progress->proyek?->nama_proyek ?? 'Proyek belum tersedia' }}</p>
                                <span class="shrink-0 text-xs font-bold text-[#2A6F97]">{{ $progress->persentase_progress }}%</span>
                            </div>
                            <p class="mt-1 line-clamp-2 text-xs text-[#5B6B80]">{{ $progress->uraian_pekerjaan }}</p>
                            <p class="mt-2 text-[11px] text-[#8A97A8]">{{ $progress->tanggal_laporan?->format('d M Y') }} · {{ $progress->user?->name ?? 'Pengguna' }}</p>
                        </a>
                    @empty
                        <p class="px-6 py-10 text-center text-sm text-[#5B6B80]">Belum ada laporan progress.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <!-- Monitoring Kesehatan & Ringkasan Proyek (Database VIEW `vw_ringkasan_proyek` + Stored Function `fn_status_kesehatan_proyek`) -->
        <section class="rounded-2xl border border-[#E3E8EF] bg-white shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
            <div class="flex flex-col gap-1 border-b border-[#E3E8EF] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 class="font-bold text-[#0A2342]">Monitoring Kesehatan &amp; Ringkasan Proyek</h3>
                    <p class="mt-1 text-xs text-[#5B6B80]">Rekap terintegrasi progres, nilai kontrak, dokumen disetujui, tim aktif, dan indikator jadwal proyek.</p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full bg-[#F1F5F9] px-3 py-1 text-xs font-medium text-[#475569]">
                    Total: {{ $ringkasanProyekView->count() }} Proyek
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E3E8EF] text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#5B6B80]">
                        <tr>
                            <th class="px-5 py-3 text-left">Proyek &amp; Klien</th>
                            <th class="px-4 py-3 text-left">Nilai Kontrak Awal</th>
                            <th class="px-4 py-3 text-center">Dokumen</th>
                            <th class="px-4 py-3 text-center">Tim Aktif</th>
                            <th class="px-4 py-3 text-left">Progres</th>
                            <th class="px-5 py-3 text-left">Indikator Jadwal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E8EF] bg-white">
                        @forelse ($ringkasanProyekView as $item)
                            @php
                                $indikatorClass = match ($item->indikator_jadwal) {
                                    'Selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'Sesuai Jadwal' => 'bg-sky-50 text-sky-700 border-sky-200',
                                    'Perlu Perhatian' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'Terlambat' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <tr class="hover:bg-[#F8FAFC] transition">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('proyek.show', $item->proyek_id) }}" class="font-semibold text-[#0F1B2D] hover:text-[#2563EB]">
                                        {{ $item->nama_proyek }}
                                    </a>
                                    <div class="mt-0.5 text-xs text-[#64748B]">{{ $item->kode_proyek }} · {{ $item->nama_klien }}</div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap font-medium text-[#0F1B2D]">
                                    Rp {{ number_format((float) $item->total_nilai_kontrak_awal, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap text-xs text-[#475569]">
                                    <span class="font-semibold text-[#0F1B2D]">{{ $item->dokumen_disetujui }}</span> / {{ $item->jumlah_dokumen }} Disetujui
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap text-xs font-semibold text-[#0A2342]">
                                    {{ $item->jumlah_anggota_tim }} Orang
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div class="h-1.5 w-20 overflow-hidden rounded-full bg-[#E2E8F0]">
                                            <div class="h-full rounded-full bg-[#2563EB]" style="width: {{ min((float) $item->progress_terakhir, 100) }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-[#0F1B2D]">{{ number_format((float) $item->progress_terakhir, 1) }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $indikatorClass }}">
                                        {{ $item->indikator_jadwal }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-[#5B6B80]">Belum ada data ringkasan proyek.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Rekap Kinerja Tugas Tim Proyek (Database VIEW `vw_kinerja_tugas_tim`) -->
        <section class="rounded-2xl border border-[#E3E8EF] bg-white shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
            <div class="flex flex-col gap-1 border-b border-[#E3E8EF] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 class="font-bold text-[#0A2342]">Rekap Kinerja Tugas Tim Proyek</h3>
                    <p class="mt-1 text-xs text-[#5B6B80]">Distribusi beban kerja dan status penyelesaian tugas setiap anggota tim.</p>
                </div>
                <a href="{{ route('project-task.index') }}" class="text-sm font-semibold text-[#2A6F97] hover:text-[#0A2342]">Kelola tugas</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E3E8EF] text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#5B6B80]">
                        <tr>
                            <th class="px-5 py-3 text-left">Anggota Tim</th>
                            <th class="px-4 py-3 text-left">Proyek &amp; Peran</th>
                            <th class="px-4 py-3 text-center">Total Tugas</th>
                            <th class="px-4 py-3 text-center">Selesai</th>
                            <th class="px-4 py-3 text-center">Berjalan</th>
                            <th class="px-5 py-3 text-center">Terlambat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E8EF] bg-white">
                        @forelse ($kinerjaTimView as $tim)
                            <tr class="hover:bg-[#F8FAFC] transition">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-[#0F1B2D]">{{ $tim->nama_anggota }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $tim->nama_role ?? ($tim->jabatan ?? '-') }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-medium text-[#0F1B2D]">{{ $tim->nama_proyek }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $tim->kode_proyek }}{{ $tim->role_in_project ? ' · '.$tim->role_in_project : '' }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-center font-semibold text-[#0A2342]">{{ $tim->total_tugas }}</td>
                                <td class="px-4 py-3.5 text-center font-semibold text-emerald-700">{{ $tim->tugas_selesai }}</td>
                                <td class="px-4 py-3.5 text-center font-semibold text-sky-700">{{ $tim->tugas_berjalan }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ((int) $tim->tugas_terlambat > 0)
                                        <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                            {{ $tim->tugas_terlambat }}
                                        </span>
                                    @else
                                        <span class="text-xs text-[#64748B]">0</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-[#5B6B80]">Belum ada penugasan tim proyek.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
