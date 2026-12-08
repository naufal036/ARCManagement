<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">{{ $report->proyek->kode_proyek }} · {{ $report->proyek->nama_proyek }}</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">{{ $report->nama_laporan }} · {{ $report->laporan_ke }}</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('laporan-pengawasan.index', ['project_id' => $report->proyek_id]) }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                    Kembali
                </a>
                <button type="button" onclick="window.print()" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                    Cetak
                </button>
                <a href="{{ route('laporan-pengawasan.edit', $report) }}" class="rounded-xl bg-[#0A2342] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Edit
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8" id="supervision-report">
        <x-project-identity-header :proyek="$report->proyek" active-tab="reports" :project-type-available="false" />
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @php
            $statusBadge = match ($report->status) {
                'Disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                'Diajukan' => 'border-blue-200 bg-blue-50 text-blue-700',
                'Perlu Perbaikan' => 'border-red-200 bg-red-50 text-red-700',
                default => 'border-amber-200 bg-amber-50 text-amber-700',
            };
        @endphp

        <section class="grid gap-4 rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Jenis Laporan</p>
                <p class="mt-1 font-semibold text-[#0A2342]">{{ $report->jenis_laporan }} · {{ $report->laporan_ke }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Periode</p>
                <p class="mt-1 font-semibold text-[#0A2342]">{{ $report->periode_mulai?->format('d M Y') }} — {{ $report->periode_selesai?->format('d M Y') }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Pengawas</p>
                <p class="mt-1 font-semibold text-[#0A2342]">{{ $report->nama_pengawas ?: ($report->user?->name ?? '—') }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Progress Fisik</p>
                <p class="mt-1 text-xl font-bold text-[#0F766E]">{{ $report->physical_progress !== null ? $report->physical_progress.'%' : '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Status</p>
                <span class="mt-1.5 inline-flex rounded-full border px-3 py-0.5 text-xs font-semibold {{ $statusBadge }}">{{ $report->status }}</span>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Dibuat</p>
                <p class="mt-1 font-semibold text-[#0A2342]">{{ $report->created_at?->format('d M Y H:i') }} · {{ $report->user?->name ?? 'Pengguna dihapus' }}</p>
            </div>
        </section>

        <section class="grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
            <div class="space-y-5">
                <article class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                    <p class="text-xs font-bold uppercase tracking-wide text-[#2563EB]">Informasi Proyek</p>
                    <h3 class="mt-1 text-lg font-bold text-[#0A2342]">{{ $report->proyek->nama_proyek }}</h3>
                    <dl class="mt-4 space-y-3 border-t border-[#F1F5F9] pt-4 text-sm">
                        <div>
                            <dt class="text-xs text-[#64748B]">Kode Proyek</dt>
                            <dd class="font-semibold text-[#0A2342]">{{ $report->proyek->kode_proyek }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#64748B]">Klien</dt>
                            <dd class="font-semibold text-[#0A2342]">{{ $report->proyek->klien?->nama_klien ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#64748B]">Lokasi</dt>
                            <dd class="font-semibold text-[#0A2342]">{{ $report->proyek->lokasi ?: ($report->proyek->klien?->alamat ?? '—') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#64748B]">Progress Jadwal</dt>
                            <dd class="font-semibold text-[#0A2342]">{{ $report->schedule_progress !== null ? $report->schedule_progress.'%' : '—' }}</dd>
                        </div>
                    </dl>
                </article>

                <article class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                    <div class="border-b border-[#E3E8EF] pb-3">
                        <h3 class="text-base font-bold text-[#0A2342]">Checklist Inspeksi</h3>
                    </div>
                    <div class="divide-y divide-[#F1F5F9]">
                        @foreach (['safety_checklist' => 'Keselamatan kerja', 'quality_checklist' => 'Mutu pekerjaan', 'cleanliness_checklist' => 'Kebersihan area'] as $field => $label)
                            <div class="py-3.5 first:pt-4 last:pb-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-[#0A2342]">{{ $label }}</p>
                                    @if (is_array($report->{$field}) && array_key_exists('status', $report->{$field}))
                                        @php
                                            $checkStatus = $report->{$field}['status'];
                                            $checkBadge = match ($checkStatus) {
                                                'Sesuai' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                                'Perlu tindak lanjut' => 'border-amber-200 bg-amber-50 text-amber-700',
                                                default => 'border-slate-200 bg-slate-100 text-slate-600',
                                            };
                                        @endphp
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $checkBadge }}">{{ $checkStatus }}</span>
                                    @else
                                        <span class="text-xs text-[#94A3B8]">Belum diisi</span>
                                    @endif
                                </div>
                                @if (is_array($report->{$field}) && array_key_exists('status', $report->{$field}))
                                    <p class="mt-1.5 text-sm text-[#64748B]">{{ $report->{$field}['note'] ?: 'Tidak ada catatan.' }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </article>
            </div>

            <div class="space-y-5">
                <article class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                    <div class="border-b border-[#E3E8EF] pb-3">
                        <h3 class="text-base font-bold text-[#0A2342]">Temuan dan Tindak Lanjut</h3>
                    </div>

                    <div class="mt-5 grid gap-5 md:grid-cols-2">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-[#64748B]">Rencana Kegiatan Selanjutnya</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#43546A]">{{ $report->rencana_kegiatan ?: 'Belum diisi.' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-[#64748B]">Kegiatan Selesai</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#43546A]">{{ $report->kegiatan_selesai ?: 'Belum diisi.' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-[#64748B]">Kendala</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#43546A]">{{ $report->issues ?: 'Tidak ada kendala tercatat.' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-[#64748B]">Solusi untuk Masalah yang Ada</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#43546A]">{{ $report->recommendations ?: 'Belum ada rekomendasi.' }}</p>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-[#E3E8EF] pt-5">
                        <p class="text-xs font-bold uppercase tracking-wide text-[#64748B]">Material dan Peralatan</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#43546A]">{{ $report->materials_equipment ?: 'Belum diisi.' }}</p>
                    </div>

                    <div class="mt-5 border-t border-[#E3E8EF] pt-5">
                        <p class="text-xs font-bold uppercase tracking-wide text-[#64748B]">Catatan</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#43546A]">{{ $report->catatan ?: 'Belum ada catatan.' }}</p>
                    </div>
                </article>

                <article class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between border-b border-[#E3E8EF] pb-3">
                        <h3 class="text-base font-bold text-[#0A2342]">Foto Pendukung</h3>
                        <span class="rounded-full border border-[#E3E8EF] bg-[#F8FAFC] px-3 py-0.5 text-xs font-semibold text-[#43546A]">{{ count($report->photo_references ?? []) }} foto</span>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        @forelse (($report->photo_references ?? []) as $index => $photo)
                            <a href="{{ route('laporan-pengawasan.photos.view', [$report, $index]) }}" target="_blank" rel="noopener" class="overflow-hidden rounded-xl border border-[#E3E8EF] transition hover:border-[#2563EB]">
                                <img src="{{ route('laporan-pengawasan.photos.view', [$report, $index]) }}" alt="{{ $photo['name'] ?? 'Foto laporan' }}" class="h-32 w-full object-cover">
                                <span class="block truncate px-3 py-2 text-xs font-medium text-[#43546A]">{{ $photo['name'] ?? 'Foto laporan' }}</span>
                            </a>
                        @empty
                            <div class="rounded-xl border border-dashed border-[#CBD5E1] p-6 text-center text-sm text-[#64748B] sm:col-span-3">
                                Belum ada foto pendukung.
                            </div>
                        @endforelse
                    </div>
                </article>
            </div>
        </section>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <div class="border-b border-[#E3E8EF] pb-3">
                <h3 class="text-base font-bold text-[#0A2342]">Riwayat Perubahan</h3>
                <p class="mt-1 text-xs text-[#64748B]">Pencatatan otomatis berdasarkan audit trail aplikasi.</p>
            </div>
            <div class="mt-4 space-y-4">
                @forelse ($report->activityLogs as $activity)
                    <article class="border-s-2 border-[#2864D9] ps-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-semibold text-[#0F1B2D]">{{ $activity->activity_label }}</p>
                            <time class="text-xs text-[#8A97A8]">{{ $activity->created_at?->format('d M Y H:i:s') }}</time>
                        </div>
                        <p class="mt-1 text-sm text-[#5B6B80]">{{ $activity->description ?: 'Perubahan tercatat.' }} · {{ $activity->user?->name ?? 'Pengguna dihapus' }}</p>
                    </article>
                @empty
                    <p class="text-sm text-[#5B6B80]">Belum ada riwayat perubahan.</p>
                @endforelse
            </div>
        </section>

        <div class="flex items-center justify-between border-t border-[#E3E8EF] pt-4">
            <a href="{{ route('laporan-pengawasan.index', ['project_id' => $report->proyek_id]) }}" class="text-sm font-semibold text-[#2563EB] hover:underline">
                ← Kembali ke laporan
            </a>
            <form method="POST" action="{{ route('laporan-pengawasan.destroy', $report) }}" onsubmit="return confirm('Hapus laporan ini?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-100">
                    Hapus laporan
                </button>
            </form>
        </div>
    </div>

    <style media="print">
        nav, header, button, form, a[href*="edit"], a[href*="destroy"] { display: none !important; }
        #supervision-report { padding: 0; }
        .shadow-sm { box-shadow: none !important; }
    </style>
</x-app-layout>
