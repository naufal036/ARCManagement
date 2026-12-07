<x-app-layout>
    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#68758A]">Perencanaan proyek</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#142D50]">Rekapitulasi Proyek</h1>
                <p class="mt-1 text-sm text-[#68758A]">Ringkasan nilai anggaran, kontrak, dan progres dari data proyek tersimpan.</p>
            </div>
            <a href="{{ route('proyek.index') }}" class="arc-button arc-button--secondary">Lihat daftar proyek</a>
        </section>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="Ringkasan rekapitulasi">
            @foreach ([['Jumlah proyek', number_format($projectCount)], ['Total anggaran', 'Rp '.number_format($budgetTotal, 0, ',', '.')], ['Nilai kontrak', 'Rp '.number_format($contractTotal, 0, ',', '.')]] as [$label, $value])
                <article class="arc-panel p-5">
                    <p class="text-sm text-[#68758A]">{{ $label }}</p>
                    <p class="mt-2 text-xl font-bold text-[#142D50]">{{ $value }}</p>
                </article>
            @endforeach
        </section>

        <section class="arc-panel overflow-hidden">
            <div class="border-b border-[#E2E7EF] px-5 py-4 sm:px-6">
                <h2 class="text-lg font-bold text-[#142D50]">Ringkasan per proyek</h2>
            </div>
            <div class="max-w-full overflow-x-auto">
                <table class="arc-table min-w-[900px]">
                    <thead><tr><th>Proyek</th><th>Klien</th><th>Anggaran</th><th>Nilai kontrak</th><th>Progres terakhir</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($projects as $project)
                            <tr>
                                <td><a href="{{ route('proyek.show', $project) }}" class="font-semibold text-[#2864D9] hover:underline">{{ $project->nama_proyek }}</a><span class="mt-1 block text-xs text-[#68758A]">{{ $project->kode_proyek }}</span></td>
                                <td>{{ $project->klien?->nama_klien ?? '—' }}</td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) ($project->anggaran ?? 0), 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) ($project->contracts_sum_contract_value ?? 0), 0, ',', '.') }}</td>
                                <td>{{ $project->progress_proyek_max_persentase_progress === null ? '—' : number_format((float) $project->progress_proyek_max_persentase_progress, 2).'%' }}</td>
                                <td>{{ $project->status ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-sm text-[#68758A]">Belum ada proyek yang dapat direkap.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
