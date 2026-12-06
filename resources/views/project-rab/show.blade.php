<x-app-layout>
    <div class="space-y-6 px-4 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$proyek" active-tab="rab" />
        <div class="arc-panel p-6">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4"><div><p class="arc-eyebrow">Perencanaan</p><h1 class="text-2xl font-bold text-[#142D50]">Rencana Anggaran Biaya</h1></div><span class="arc-status arc-status--info">Data proyek</span></div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-[#F5F7FA] p-4"><p class="text-xs text-[#68758A]">Anggaran proyek</p><p class="mt-2 text-lg font-bold text-[#17243A]">Rp {{ number_format((float) ($proyek->anggaran ?? 0), 0, ',', '.') }}</p></div>
                <div class="rounded-xl bg-[#F5F7FA] p-4"><p class="text-xs text-[#68758A]">Nilai kontrak</p><p class="mt-2 text-lg font-bold text-[#17243A]">Rp {{ number_format((float) ($proyek->nilai_kontrak ?? 0), 0, ',', '.') }}</p></div>
                <div class="rounded-xl bg-[#F5F7FA] p-4"><p class="text-xs text-[#68758A]">Jenis pekerjaan</p><p class="mt-2 font-semibold text-[#17243A]">{{ $proyek->jenisPekerjaan?->nama_pekerjaan ?? 'Belum diatur' }}</p></div>
                <div class="rounded-xl bg-[#F5F7FA] p-4"><p class="text-xs text-[#68758A]">Kontrak terkait</p><p class="mt-2 text-lg font-bold text-[#17243A]">{{ $proyek->contracts->count() }}</p></div>
            </div>
            <div class="mt-6 overflow-x-auto"><table class="arc-table"><thead><tr><th>Nama kontrak</th><th>Nomor</th><th>Nilai</th><th>Status</th></tr></thead><tbody>@forelse($proyek->contracts as $contract)<tr><td>{{ $contract->contract_name ?? '-' }}</td><td>{{ $contract->contract_number ?? '-' }}</td><td>Rp {{ number_format((float) ($contract->contract_value ?? 0), 0, ',', '.') }}</td><td>{{ $contract->status ?? 'Tersedia' }}</td></tr>@empty<tr><td colspan="4" class="text-center text-[#68758A]">Belum ada data kontrak terhubung.</td></tr>@endforelse</tbody></table></div>
        </div>
    </div>
</x-app-layout>
