<x-app-layout>
    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$proyek" active-tab="schedule" />

        <section class="grid gap-6 xl:grid-cols-[0.8fr_1.2fr]">
            <article class="arc-panel p-6">
                <p class="arc-eyebrow">Perencanaan</p>
                <h1 class="mt-1 text-2xl font-bold text-[#142D50]">Jadwal Kegiatan</h1>
                <div class="mt-6 space-y-4">
                    <div class="flex items-center justify-between border-b border-[#E2E7EF] pb-4"><span class="text-sm text-[#68758A]">Mulai</span><strong>{{ $proyek->tanggal_mulai?->format('d M Y') ?? 'Belum diatur' }}</strong></div>
                    <div class="flex items-center justify-between border-b border-[#E2E7EF] pb-4"><span class="text-sm text-[#68758A]">Selesai</span><strong>{{ $proyek->tanggal_selesai?->format('d M Y') ?? 'Belum diatur' }}</strong></div>
                    <div class="flex items-center justify-between border-b border-[#E2E7EF] pb-4"><span class="text-sm text-[#68758A]">Durasi</span><strong>{{ $proyek->waktu_pengerjaan ? $proyek->waktu_pengerjaan.' hari' : 'Belum diatur' }}</strong></div>
                </div>
                <div class="mt-6 space-y-3">
                    @forelse ($proyek->progressProyek as $progress)
                        <article class="rounded-xl border border-[#E2E7EF] p-4">
                            <div class="flex justify-between gap-4"><strong>{{ $progress->tanggal_laporan?->format('d M Y') ?? 'Progress' }}</strong><span class="text-[#2864D9]">{{ $progress->persentase_progress ?? 0 }}%</span></div>
                            <p class="mt-1 text-sm text-[#68758A]">{{ $progress->uraian_pekerjaan ?? 'Pembaruan progress proyek.' }}</p>
                        </article>
                    @empty
                        <p class="text-sm text-[#68758A]">Belum ada data progress untuk membentuk timeline.</p>
                    @endforelse
                </div>
            </article>

            @include('checklist._manager')
        </section>
    </div>
</x-app-layout>
