<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div><p class="text-sm font-medium text-[#2A6F97]">Arsip proyek</p><h2 class="text-2xl font-bold tracking-tight text-[#0A2342]">Dokumen Proyek</h2></div>
            <div class="flex gap-2"><a href="{{ route('kategori-dokumen.index') }}" class="rounded-xl border border-[#D7E0EA] px-4 py-2.5 text-sm font-semibold text-[#5B6B80]">Kategori</a><a href="{{ route('dokumen-proyek.create') }}" class="rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white">+ Dokumen</a></div>
        </div>
    </x-slot>
    <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>@endif
        <section class="grid gap-4 sm:grid-cols-3">@foreach ([['label' => 'Total dokumen', 'value' => $dmsSummary['documents']], ['label' => 'Kategori aktif', 'value' => $dmsSummary['categories']], ['label' => 'Total versi file', 'value' => $dmsSummary['versions']]] as $summary)<div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm"><p class="text-sm font-medium text-[#5B6B80]">{{ $summary['label'] }}</p><p class="mt-3 text-3xl font-bold tracking-tight text-[#0A2342]">{{ number_format($summary['value']) }}</p></div>@endforeach</section>
        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
            <form method="GET" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama dokumen..." class="rounded-xl border-[#E2E8F0] text-sm">
                <select name="proyek_id" class="rounded-xl border-[#E2E8F0] text-sm"><option value="">Semua proyek</option>@foreach ($proyeks as $proyek)<option value="{{ $proyek->id }}" @selected((string) ($filters['proyek_id'] ?? '') === (string) $proyek->id)>{{ $proyek->nama_proyek }}</option>@endforeach</select>
                <select name="client_id" class="rounded-xl border-[#E2E8F0] text-sm"><option value="">Semua client</option>@foreach ($klien as $client)<option value="{{ $client->id }}" @selected((string) ($filters['client_id'] ?? '') === (string) $client->id)>{{ $client->nama_klien }}</option>@endforeach</select>
                <div class="flex gap-2"><select name="format" class="min-w-0 flex-1 rounded-xl border-[#E2E8F0] text-sm"><option value="all">Semua format</option>@foreach (['pdf' => 'PDF', 'excel' => 'Excel', 'word' => 'Word', 'image' => 'Gambar', 'archive' => 'Arsip'] as $value => $label)<option value="{{ $value }}" @selected(($filters['format'] ?? 'all') === $value)>{{ $label }}</option>@endforeach</select><button class="rounded-xl bg-[#172B4D] px-4 text-sm font-semibold text-white">Filter</button></div>
            </form>
        </section>
        <section class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
            <div class="overflow-x-auto"><table class="w-full min-w-[1200px] text-left text-sm"><thead class="bg-[#F8FAFC] text-xs uppercase tracking-wide text-[#5B6B80]"><tr><th class="px-6 py-3">Nomor Dokumen</th><th class="px-6 py-3">Nama Dokumen</th><th class="px-6 py-3">Proyek</th><th class="px-6 py-3">Client / Instansi</th><th class="px-6 py-3">File Terbaru</th><th class="px-6 py-3">Upload Terakhir</th><th class="px-6 py-3">Uploader</th><th class="px-6 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-[#E3E8EF]">
                    @forelse ($dokumenProyek as $dokumen)
                        <tr x-data="{ deleteModalOpen: false }" class="hover:bg-[#F8FAFC]">
                            <td class="px-6 py-4 font-semibold text-[#2563EB]">{{ $dokumen->nomor_dokumen ?: '-' }}</td>
                            <td class="px-6 py-4"><p class="font-semibold text-[#0F1B2D]">{{ $dokumen->nama_dokumen }}</p><p class="mt-1 text-xs text-[#5B6B80]">{{ $dokumen->deskripsi ?: 'Tanpa deskripsi' }}</p></td>
                            <td class="px-6 py-4 text-[#5B6B80]">{{ $dokumen->proyek?->nama_proyek }}</td>
                            <td class="px-6 py-4 text-[#5B6B80]">{{ $dokumen->proyek?->klien?->nama_klien ?? $dokumen->proyek?->instansi ?? '-' }}</td>
                            <td class="px-6 py-4 text-[#5B6B80]">{{ $dokumen->versiTerbaru ? $dokumen->versiTerbaru->nama_file_asli.' · v'.$dokumen->versiTerbaru->nomor_versi : 'Belum ada file' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-[#5B6B80]">{{ $dokumen->versiTerbaru?->created_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-[#5B6B80]">{{ $dokumen->versiTerbaru?->pengunggah?->name ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <a href="{{ route('dokumen-proyek.show', $dokumen) }}" class="font-semibold text-[#2A6F97]">Detail</a>
                                @can('update', $dokumen)<a href="{{ route('dokumen-proyek.edit', $dokumen) }}" class="ml-3 font-semibold text-[#5B6B80]">Edit</a>@endcan
                                @can('delete', $dokumen)
                                    <button type="button" @click="deleteModalOpen = true" class="ml-3 font-semibold text-red-600">Hapus</button>
                                    <div x-show="deleteModalOpen" x-cloak @keydown.escape.window="deleteModalOpen = false" class="fixed inset-0 z-50 overflow-y-auto bg-[#0A2342]/60 p-4 text-left" role="dialog" aria-modal="true">
                                        <div class="mx-auto mt-10 max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                                            <div class="flex items-start justify-between gap-4"><div><p class="text-sm font-medium text-red-600">Konfirmasi penghapusan</p><h3 class="text-xl font-bold text-[#0A2342]">Hapus dokumen?</h3></div><button type="button" @click="deleteModalOpen = false" class="text-2xl text-[#64748B]" aria-label="Tutup">&times;</button></div>
                                            <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-2"><div><dt class="text-xs font-semibold uppercase text-[#8A97A8]">Nomor</dt><dd class="font-semibold text-[#0A2342]">{{ $dokumen->nomor_dokumen ?: '-' }}</dd></div><div><dt class="text-xs font-semibold uppercase text-[#8A97A8]">Proyek</dt><dd class="font-semibold text-[#0A2342]">{{ $dokumen->proyek?->nama_proyek ?? '-' }}</dd></div><div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase text-[#8A97A8]">Client / Instansi</dt><dd class="text-[#5B6B80]">{{ $dokumen->proyek?->klien?->nama_klien ?? $dokumen->proyek?->instansi ?? '-' }}</dd></div></dl>
                                            <div class="mt-5 rounded-xl bg-[#F8FAFC] p-4"><p class="text-xs font-semibold uppercase text-[#8A97A8]">File dan versi yang ikut dihapus</p>@forelse ($dokumen->versiDokumen as $versi)<div class="mt-2 flex items-center justify-between gap-3 text-sm"><span class="truncate text-[#0F1B2D]">v{{ $versi->nomor_versi }} · {{ $versi->nama_file_asli }}</span><span class="shrink-0 text-xs text-[#64748B]">{{ strtoupper($versi->ekstensi) }} · {{ number_format($versi->ukuran_file / 1024, 1) }} KB</span></div>@empty<p class="mt-2 text-sm text-[#64748B]">Dokumen ini belum memiliki file versi.</p>@endforelse</div>
                                            <p class="mt-4 text-sm text-red-700">Tindakan ini tidak dapat dibatalkan dan akan menghapus metadata serta seluruh versi file dokumen.</p>
                                            <div class="mt-6 flex justify-end gap-3"><button type="button" @click="deleteModalOpen = false" class="rounded-xl border border-[#D7E0EA] px-4 py-2 text-sm font-semibold text-[#5B6B80]">Batal</button><form method="POST" action="{{ route('dokumen-proyek.destroy', $dokumen) }}">@csrf @method('DELETE')<button class="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white">Ya, hapus dokumen</button></form></div>
                                        </div>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-12 text-center text-[#5B6B80]">Belum ada dokumen proyek.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <div class="border-t border-[#E3E8EF] px-6 py-4">{{ $dokumenProyek->links() }}</div>
        </section>
    </div>
</x-app-layout>
