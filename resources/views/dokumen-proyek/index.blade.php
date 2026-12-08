<x-app-layout>
    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$selectedProject" active-tab="documents" />

        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="arc-eyebrow">Perencanaan</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#142D50]">Dokumen Perencanaan</h1>
                <p class="mt-1 text-sm text-[#68758A]">Kelola dokumen proyek, versi file, dan catatan pemeriksaan.</p>
            </div>
            @if ($canManageCategories)
                <a href="{{ route('kategori-dokumen.index') }}" class="arc-button arc-button--ghost">Master Jenis Dokumen</a>
            @endif
        </section>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        <section class="grid gap-4 sm:grid-cols-3">
            @foreach ([['label' => 'Total Dokumen', 'value' => $dmsSummary['documents']], ['label' => 'Jenis Dokumen Terpakai', 'value' => $dmsSummary['categories']], ['label' => 'Versi File', 'value' => $dmsSummary['versions']]] as $summary)
                <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">{{ $summary['label'] }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-[#142D50]">{{ number_format($summary['value']) }}</p>
                </article>
            @endforeach
        </section>

        <section class="overflow-x-auto rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm sm:p-6">
            <form method="GET" action="{{ route('dokumen-proyek.index') }}" class="grid min-w-[980px] grid-cols-[2fr_1.4fr_.8fr_1.4fr_1.1fr_auto] items-end gap-3">
                <div>
                    <label for="search" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama / Nomor Dokumen</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau nomor" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label for="proyek_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Proyek</label>
                    <select id="proyek_id" name="proyek_id" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                        @foreach ($proyeks as $project)
                            <option value="{{ $project->id }}" @selected((int) $selectedProject->id === (int) $project->id)>{{ $project->kode_proyek }} · {{ $project->nama_proyek }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="year" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun</label>
                    <input id="year" name="year" type="number" min="2000" max="2100" value="{{ $filters['year'] ?? '' }}" placeholder="Semua" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label for="client_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Client / Instansi</label>
                    <select id="client_id" name="client_id" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                        <option value="">Semua client</option>
                        @foreach ($klien as $client)
                            <option value="{{ $client->id }}" @selected((string) ($filters['client_id'] ?? '') === (string) $client->id)>{{ $client->nama_klien }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="format" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Format File</label>
                    <select id="format" name="format" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                        @foreach (['all' => 'Semua format', 'pdf' => 'PDF', 'office' => 'Office', 'cad' => 'CAD / BIM', 'image' => 'Gambar', 'archive' => 'Arsip'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['format'] ?? 'all') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button class="arc-button arc-button--primary min-h-11 px-4" type="submit">Filter</button>
                    <a href="{{ route('dokumen-proyek.index') }}" class="arc-button arc-button--ghost min-h-11 px-4">Reset</a>
                </div>
            </form>
        </section>

        <div class="flex justify-end">
            @can('create', [\App\Models\DokumenProyek::class, $selectedProject])
                <a href="{{ route('dokumen-proyek.create', ['proyek_id' => $selectedProject->id]) }}" class="arc-button arc-button--primary">+ Tambah Dokumen</a>
            @endcan
        </div>

        <section class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
            <div class="border-b border-[#E3E8EF] px-5 py-4">
                <h2 class="font-bold text-[#142D50]">Dokumen · {{ $selectedProject->nama_proyek }}</h2>
                <p class="mt-1 text-sm text-slate-500">Versi lama tetap tersedia dalam riwayat dokumen.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1160px] text-left text-sm">
                    <thead class="bg-[#F5F7FA] text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3">Nama Dokumen</th>
                            <th class="px-5 py-3">Proyek</th>
                            <th class="px-5 py-3">Client</th>
                            <th class="px-5 py-3">Versi Ke-</th>
                            <th class="px-5 py-3">Terakhir Diunggah</th>
                            <th class="px-5 py-3">Diunggah Oleh</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($dokumenProyek as $index => $dokumen)
                            @php($latestVersion = $dokumen->versiTerbaru)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-[#43546A]">{{ $dokumen->nomor_dokumen }}</td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('dokumen-proyek.show', $dokumen) }}" class="font-semibold text-[#142D50] hover:text-[#2864D9]">{{ $dokumen->nama_dokumen }}</a>
                                </td>
                                <td class="px-5 py-4">{{ $dokumen->proyek?->nama_proyek ?? '—' }}</td>
                                <td class="px-5 py-4">{{ $dokumen->proyek?->klien?->nama_klien ?? '—' }}</td>
                                <td class="px-5 py-4 font-semibold text-[#142D50]">{{ $latestVersion ? 'V'.$latestVersion->nomor_versi : '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-4">{{ $latestVersion?->created_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-5 py-4">{{ $latestVersion?->pengunggah?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('dokumen-proyek.show', $dokumen) }}" class="font-semibold text-[#2864D9]">Detail</a>
                                        @if ($latestVersion)
                                            @can('downloadVersion', $dokumen)
                                                <a href="{{ route('versi-dokumen.download', $latestVersion) }}" class="font-semibold text-[#43546A]">Download</a>
                                            @endcan
                                        @endif
                                        @can('update', $dokumen)
                                            <a href="{{ route('dokumen-proyek.edit', $dokumen) }}" class="font-semibold text-[#43546A]">Edit</a>
                                        @endcan
                                        @can('delete', $dokumen)
                                            <form method="POST" action="{{ route('dokumen-proyek.destroy', $dokumen) }}" onsubmit="return confirm('Hapus dokumen dan seluruh riwayat versinya?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="font-semibold text-red-600">Hapus</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-14 text-center"><p class="font-semibold text-[#142D50]">Belum ada dokumen untuk proyek ini</p><p class="mt-1 text-sm text-slate-500">Tambahkan dokumen pertama dari formulir di atas.</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E3E8EF] px-5 py-4">{{ $dokumenProyek->links() }}</div>
        </section>
    </div>
</x-app-layout>
