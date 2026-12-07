<x-app-layout>
    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$selectedProject" active-tab="documents" />

        <section class="flex flex-col gap-4 rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm sm:flex-row sm:items-end sm:justify-between">
            <div><p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#2864D9]">{{ __('Perencanaan') }}</p><h1 class="mt-1 text-2xl font-bold text-[#142D50]">{{ __('Unggah Dokumen Perencanaan') }}</h1><p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('Kelola dokumen proyek, template, dan status verifikasi dalam satu tempat.') }}</p></div>
            <div class="flex flex-wrap gap-2">
                @if ($canManageCategories)<a href="{{ route('kategori-dokumen.index') }}" class="rounded-xl border border-[#D7E0EA] px-4 py-2.5 text-sm font-semibold text-[#5B6B80]">Master Jenis Dokumen</a>@endif
                @can('create', [\App\Models\DokumenProyek::class, $selectedProject])<a href="{{ route('dokumen-proyek.create', ['proyek_id' => $selectedProject->id]) }}" class="rounded-xl bg-[#142D50] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1D416D]">{{ __('+ Unggah Dokumen') }}</a>@endcan
            </div>
        </section>

        @if (session('success'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if (session('error'))<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm sm:flex sm:items-end sm:justify-between sm:gap-5">
            <div class="mb-3 sm:mb-0"><p class="text-sm font-semibold text-[#142D50]">Konteks Proyek</p><p class="mt-1 text-xs text-slate-500">Daftar dan statistik di bawah hanya memuat dokumen proyek yang dipilih.</p></div>
            <form method="GET" action="{{ route('dokumen-proyek.index') }}" class="w-full sm:max-w-xl">
                <label for="proyek_id" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Pilih proyek</label>
                <select id="proyek_id" name="proyek_id" required onchange="this.form.submit()" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#2864D9] focus:ring-[#2864D9]">
                    @foreach ($proyeks as $project)<option value="{{ $project->id }}" @selected((int) $selectedProject->id === (int) $project->id)>{{ $project->kode_proyek }} · {{ $project->nama_proyek }}</option>@endforeach
                </select>
            </form>
        </section>

        <section class="grid gap-4 sm:grid-cols-3">
            @foreach ([['label' => 'Total Dokumen', 'value' => $dmsSummary['documents']], ['label' => 'Jenis Dokumen', 'value' => $dmsSummary['categories']], ['label' => 'Versi File', 'value' => $dmsSummary['versions']]] as $summary)
                <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">{{ $summary['label'] }}</p><p class="mt-2 text-3xl font-bold tracking-tight text-[#142D50]">{{ number_format($summary['value']) }}</p></article>
            @endforeach
        </section>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm sm:p-6">
            <form method="GET" action="{{ route('dokumen-proyek.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4 xl:items-end">
                <input type="hidden" name="proyek_id" value="{{ $selectedProject->id }}">
                <div><label for="search" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Cari</label><input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama atau nomor dokumen" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></div>
                <div><label for="kategori_dokumen_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis dokumen</label><select id="kategori_dokumen_id" name="kategori_dokumen_id" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua jenis</option>@foreach ($kategoriDokumen as $kategori)<option value="{{ $kategori->id }}" @selected((string) ($filters['kategori_dokumen_id'] ?? '') === (string) $kategori->id)>{{ $kategori->nama_kategori }}</option>@endforeach</select></div>
                <div><label for="client_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Klien / Instansi</label><select id="client_id" name="client_id" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua klien</option>@foreach ($klien as $client)<option value="{{ $client->id }}" @selected((string) ($filters['client_id'] ?? '') === (string) $client->id)>{{ $client->nama_klien }}</option>@endforeach</select></div>
                <div><label for="status" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Verifikasi & validasi</label><select id="status" name="status" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
                <div><label for="user_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Pengunggah</label><select id="user_id" name="user_id" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="">Semua pengunggah</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></div>
                <div><label for="format" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Format file</label><select id="format" name="format" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option value="all">Semua format</option>@foreach (['pdf' => 'PDF', 'excel' => 'Excel', 'word' => 'Word', 'image' => 'Gambar', 'archive' => 'Arsip'] as $value => $label)<option value="{{ $value }}" @selected(($filters['format'] ?? 'all') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="uploaded_from" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal unggah mulai</label><input id="uploaded_from" name="uploaded_from" type="date" value="{{ $filters['uploaded_from'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></div>
                <div><label for="uploaded_to" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal unggah akhir</label><input id="uploaded_to" name="uploaded_to" type="date" value="{{ $filters['uploaded_to'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></div>
                <div><label for="revised_from" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal revisi mulai</label><input id="revised_from" name="revised_from" type="date" value="{{ $filters['revised_from'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></div>
                <div><label for="revised_to" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal revisi akhir</label><input id="revised_to" name="revised_to" type="date" value="{{ $filters['revised_to'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></div>
                <div><label for="ekstensi" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Ekstensi file</label><input id="ekstensi" name="ekstensi" value="{{ $filters['ekstensi'] ?? '' }}" placeholder="contoh: pdf" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></div>
                <div class="flex gap-2"><button class="flex-1 rounded-xl bg-[#142D50] px-4 py-2.5 text-sm font-semibold text-white">Filter</button><a href="{{ route('dokumen-proyek.index', ['proyek_id' => $selectedProject->id]) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600">Atur Ulang</a></div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
            <div class="border-b border-[#E3E8EF] px-5 py-4"><h2 class="font-bold text-[#142D50]">Dokumen Perencanaan · {{ $selectedProject->nama_proyek }}</h2><p class="mt-1 text-sm text-slate-500">Template dan status unggah mengikuti data dokumen proyek.</p></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] text-left text-sm">
                    <thead class="bg-[#F5F7FA] text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Nomor</th><th class="px-5 py-3">Nama Dokumen Perencanaan</th><th class="px-5 py-3">Template Dokumen</th><th class="px-5 py-3">Status Unggah</th><th class="px-5 py-3">Verifikasi & Validasi</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($dokumenProyek as $index => $dokumen)
                            <tr class="align-top hover:bg-slate-50"><td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-500">{{ $dokumenProyek->firstItem() + $index }}<p class="mt-1 text-[11px] text-[#2864D9]">{{ $dokumen->nomor_dokumen }}</p></td>
                                <td class="px-5 py-4"><a href="{{ route('dokumen-proyek.show', $dokumen) }}" class="font-semibold text-[#142D50] hover:text-[#2864D9]">{{ $dokumen->nama_dokumen }}</a><p class="mt-1 text-xs text-slate-500">{{ $dokumen->kategoriDokumen?->nama_kategori ?? 'Jenis belum diatur' }}</p><p class="mt-1 text-xs text-slate-500">{{ $dokumen->versiTerbaru?->created_at?->format('d M Y H:i') ?? 'Belum ada waktu unggah' }} · {{ $dokumen->versiTerbaru?->pengunggah?->name ?? 'Belum ada pengunggah' }}</p></td>
                                <td class="px-5 py-4">@if (! $templateAvailable)<span class="text-xs text-slate-500">Template belum tersedia</span>@elseif ($dokumen->kategoriDokumen?->template_path)<div class="space-y-1"><p class="max-w-48 truncate text-xs font-medium text-slate-700" title="{{ $dokumen->kategoriDokumen->template_name }}">{{ $dokumen->kategoriDokumen->template_name }}</p><p class="text-[11px] text-slate-500">{{ strtoupper(pathinfo($dokumen->kategoriDokumen->template_name, PATHINFO_EXTENSION)) }} · {{ number_format(($dokumen->kategoriDokumen->template_size ?? 0) / 1024, 1) }} KB</p><div class="flex gap-3 text-xs font-semibold">@if (in_array($dokumen->kategoriDokumen->template_mime, ['application/pdf', 'image/png', 'image/jpeg'], true))<a target="_blank" rel="noopener" href="{{ route('project-document-template.view', [$selectedProject, $dokumen->kategoriDokumen]) }}" class="text-[#2864D9]">Preview</a>@endif<a href="{{ route('project-document-template.download', [$selectedProject, $dokumen->kategoriDokumen]) }}" class="text-slate-600">Download Template</a></div></div>@else<span class="text-xs text-slate-500">Template belum disediakan</span>@endif</td>
                                <td class="px-5 py-4">@if ($dokumen->versiTerbaru)<span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Terunggah · v{{ $dokumen->versiTerbaru->nomor_versi }}</span><p class="mt-1 text-xs text-slate-500">{{ strtoupper($dokumen->versiTerbaru->ekstensi) }}</p>@else<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Belum Diunggah</span>@endif</td>
                                <td class="px-5 py-4"><span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $dokumen->verificationStatusLabel() }}</span></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right"><a href="{{ route('dokumen-proyek.show', $dokumen) }}" class="font-semibold text-[#2864D9]">Detail</a>@can('update', $dokumen)<a href="{{ route('dokumen-proyek.edit', $dokumen) }}" class="ml-3 font-semibold text-slate-600">Edit</a>@endcan @can('delete', $dokumen)<form method="POST" action="{{ route('dokumen-proyek.destroy', $dokumen) }}" class="mt-2" onsubmit="return confirm('Hapus dokumen dan seluruh riwayat versinya?')">@csrf @method('DELETE')<button class="font-semibold text-red-600">Hapus</button></form>@endcan</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-14 text-center"><p class="font-semibold text-[#142D50]">Belum ada dokumen untuk proyek ini</p><p class="mt-1 text-sm text-slate-500">Unggah dokumen perencanaan pertama untuk memulai pengelolaan.</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E3E8EF] px-5 py-4">{{ $dokumenProyek->links() }}</div>
        </section>

        <section class="grid gap-5 xl:grid-cols-2">
            <article class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm"><div class="border-b border-[#E3E8EF] px-5 py-4"><h2 class="font-bold text-[#142D50]">Dokumen Terbaru</h2><p class="mt-1 text-xs text-slate-500">Dokumen pada proyek terpilih.</p></div><div class="divide-y divide-slate-100">@forelse ($recentDocuments as $recent)<a href="{{ route('dokumen-proyek.show', $recent) }}" class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-slate-50"><div class="min-w-0"><p class="truncate text-sm font-semibold text-[#142D50]">{{ $recent->nama_dokumen }}</p><p class="mt-1 truncate text-xs text-slate-500">{{ $recent->nomor_dokumen }} · {{ $recent->created_at?->format('d M Y') }}</p></div><span class="shrink-0 text-xs font-semibold text-[#2864D9]">Detail →</span></a>@empty<p class="px-5 py-8 text-sm text-slate-500">Belum ada dokumen.</p>@endforelse</div></article>
            <article class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm"><div class="border-b border-[#E3E8EF] px-5 py-4"><h2 class="font-bold text-[#142D50]">Unggahan Terbaru</h2><p class="mt-1 text-xs text-slate-500">Versi dan pengunggah pada proyek terpilih.</p></div><div class="divide-y divide-slate-100">@forelse ($recentActivities as $activity)<a href="{{ route('dokumen-proyek.show', $activity->dokumenProyek) }}" class="block px-5 py-4 hover:bg-slate-50"><div class="flex items-start justify-between gap-3"><p class="truncate text-sm font-semibold text-[#142D50]">v{{ $activity->nomor_versi }} · {{ $activity->dokumenProyek?->nama_dokumen }}</p><span class="shrink-0 text-xs text-slate-500">{{ $activity->created_at?->format('d M Y') }}</span></div><p class="mt-1 text-xs text-slate-500">{{ $activity->pengunggah?->name ?? 'Pengguna dihapus' }} · {{ $activity->nama_file_asli }}</p></a>@empty<p class="px-5 py-8 text-sm text-slate-500">Belum ada unggahan.</p>@endforelse</div></article>
        </section>
    </div>
</x-app-layout>
