<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Dokumentasi lapangan</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Foto Dokumentasi</h2>
            </div>
            @if ($selectedProject && $weeklyDocumentationAvailable)
                <button type="button" onclick="document.getElementById('add-photo-modal').classList.remove('hidden')" class="rounded-xl bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">+ Tambah</button>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([['label' => 'Total foto', 'value' => $documentationStats['photos'], 'suffix' => ''], ['label' => 'Dokumentasi mingguan', 'value' => $documentationStats['records'], 'suffix' => ' record'], ['label' => 'Proyek terdokumentasi', 'value' => $documentationStats['projects'], 'suffix' => ' proyek'], ['label' => 'Dokumentasi terakhir', 'value' => $documentationStats['latestDate'] ?: 'Belum ada', 'suffix' => '']] as $stat)
                <article class="rounded-2xl border border-[#E3E8EF] border-l-4 border-l-[#2563EB] bg-white p-5 shadow-[0_8px_24px_rgba(15,27,45,0.05)]"><p class="text-sm text-[#64748B]">{{ $stat['label'] }}</p><p class="mt-2 text-2xl font-bold text-[#0A2342]">{{ is_numeric($stat['value']) ? number_format($stat['value']).$stat['suffix'] : $stat['value'] }}</p></article>
            @endforeach
        </section>
        @if (! $weeklyDocumentationAvailable)
            <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                Dokumentasi mingguan belum tersedia karena schema database belum siap. Hubungi administrator untuk menyiapkan tabel dokumentasi mingguan.
            </div>
        @else
            <form method="GET" class="grid gap-3 rounded-2xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-5">
                <select name="project_id" class="min-w-0 flex-1 rounded-xl border-[#D7E0EA]">
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected($selectedProject?->id === $project->id)>{{ $project->nama_proyek }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ $selectedDate }}" class="rounded-xl border-[#D7E0EA]" aria-label="Filter tanggal foto">
                <input type="date" name="date_from" value="{{ $selectedDateFrom }}" class="rounded-xl border-[#D7E0EA]" aria-label="Tanggal mulai">
                <input type="date" name="date_to" value="{{ $selectedDateTo }}" class="rounded-xl border-[#D7E0EA]" aria-label="Tanggal akhir">
                <input type="number" min="1" name="week_number" value="{{ $selectedWeek ?? '' }}" placeholder="Minggu ke-" class="rounded-xl border-[#D7E0EA]">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari caption foto..." class="rounded-xl border-[#D7E0EA]">
                <button class="rounded-xl bg-[#2563EB] px-4 py-2 font-semibold text-white">Pilih</button>
            </form>

            @if ($selectedProject)
                <div class="rounded-2xl bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-[#0A2342]">{{ $selectedProject->nama_proyek }}</h3>
                            <p class="text-sm text-[#64748B]">{{ $selectedProject->lokasi ?: 'Lokasi belum diisi' }}</p>
                        </div>
                        <form method="POST" action="{{ route('weekly-documentation.store', $selectedProject) }}" class="flex gap-2">
                            @csrf
                            <input type="number" min="1" name="week_number" value="{{ ($selectedProject->weeklyDocumentations->max('week_number') ?? 0) + 1 }}" class="w-24 rounded-xl border-[#D7E0EA]">
                            <button class="rounded-xl bg-[#0A2342] px-3 py-2 text-sm font-semibold text-white">+ Mingguan</button>
                        </form>
                    </div>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($selectedProject->weeklyDocumentations->sortBy('week_number') as $weekly)
                            <a href="{{ route('weekly-documentation.show', $weekly) }}" class="rounded-xl border border-[#E3E8EF] p-4 hover:border-[#2563EB]">
                                <p class="font-semibold text-[#0A2342]">Minggu - {{ $weekly->week_number }}</p>
                                <p class="mt-2 text-sm text-[#2563EB]">{{ $weekly->completeness() }}% lengkap</p>
                            </a>
                        @endforeach
                    </div>
                </div>
                <div class="mt-6 border-t border-[#E3E8EF] pt-5">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2563EB]">Gallery</p>
                            <h3 class="mt-1 text-lg font-bold text-[#0A2342]">Foto terbaru</h3>
                        </div>
                        <p class="text-sm text-[#64748B]">{{ $documentationPhotos->total() }} foto</p>
                    </div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @forelse ($documentationPhotos as $photo)
                            <article class="overflow-hidden rounded-xl border border-[#E3E8EF] bg-[#F8FAFC]">
                                <a href="{{ route('weekly-documentation.photos.view', $photo) }}" onclick="openPhotoPreview(event, this.href, @js($photo->description ?: 'Foto dokumentasi'))" class="block">
                                    <img src="{{ route('weekly-documentation.photos.view', $photo) }}" alt="{{ $photo->description ?: 'Foto dokumentasi' }}" class="h-44 w-full object-cover transition hover:scale-[1.02]">
                                </a>
                                <div class="p-3">
                                    <p class="line-clamp-2 text-sm font-semibold text-[#0A2342]">{{ $photo->description ?: 'Tanpa keterangan' }}</p>
                                    <p class="mt-1 text-xs text-[#64748B]">{{ $photo->weeklyDocumentation?->week_number ? 'Minggu '.$photo->weeklyDocumentation->week_number.' · ' : '' }}{{ $photo->created_at?->format('d M Y') }}</p>
                                    @if ($photoUploaderAvailable && $photo->uploader)
                                        <p class="mt-1 text-xs text-[#64748B]">Diunggah oleh {{ $photo->uploader->name }}</p>
                                    @endif
                                    <a href="{{ route('weekly-documentation.photos.download', $photo) }}" class="mt-2 inline-block text-xs font-semibold text-[#2563EB]">Unduh foto</a>
                                    <a href="{{ route('weekly-documentation.show', $photo->weeklyDocumentation) }}" class="ml-3 mt-2 inline-block text-xs font-semibold text-[#64748B]">Edit metadata</a>
                                </div>
                            </article>
                        @empty
                            <div class="sm:col-span-2 lg:col-span-4 rounded-xl border border-dashed border-[#CBD5E1] p-8 text-center text-sm text-[#64748B]">Belum ada foto pada filter ini.</div>
                        @endforelse
                    </div>
                    @if ($documentationPhotos->hasPages())
                        <div class="mt-5">{{ $documentationPhotos->links() }}</div>
                    @endif
                </div>
            @endif
        @endif
    </div>

    @if ($selectedProject && $weeklyDocumentationAvailable)
        <div id="photo-preview-modal" class="fixed inset-0 z-[60] hidden bg-[#0A2342]/90 p-4" role="dialog" aria-modal="true" aria-labelledby="photo-preview-title">
            <div class="flex min-h-full items-center justify-center">
                <div class="relative w-full max-w-5xl rounded-2xl bg-white p-4 shadow-2xl">
                    <button type="button" onclick="closePhotoPreview()" class="absolute right-3 top-2 z-10 text-3xl text-[#64748B]" aria-label="Tutup preview">&times;</button>
                    <p id="photo-preview-title" class="mb-3 pr-8 font-semibold text-[#0A2342]"></p>
                    <img id="photo-preview-image" src="" alt="" class="max-h-[75vh] w-full rounded-xl object-contain">
                </div>
            </div>
        </div>
        <div id="add-photo-modal" class="fixed inset-0 z-50 hidden bg-[#0A2342]/60 p-4" role="dialog" aria-modal="true" aria-labelledby="add-photo-title">
            <div class="mx-auto mt-16 max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 id="add-photo-title" class="text-lg font-bold text-[#0A2342]">Tambah Foto Dokumentasi</h3>
                    <button type="button" onclick="document.getElementById('add-photo-modal').classList.add('hidden')" class="text-2xl text-[#64748B]" aria-label="Tutup">&times;</button>
                </div>
                <form method="POST" action="{{ route('weekly-documentation.photos.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4" data-submit-lock>
                    @csrf
                    <select name="weekly_documentation_id" required class="w-full rounded-xl border-[#D7E0EA]">
                        <option value="">Pilih minggu</option>
                        @foreach ($selectedProject->weeklyDocumentations->sortBy('week_number') as $weekly)
                            <option value="{{ $weekly->id }}">Minggu - {{ $weekly->week_number }}</option>
                        @endforeach
                    </select>
                    <input id="additional-photo" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required class="w-full rounded-xl border-[#D7E0EA] p-2 text-sm">
                    <img id="additional-photo-preview" class="hidden max-h-48 w-full rounded-xl object-cover" alt="Preview foto">
                    <input name="description" required maxlength="255" placeholder="Deskripsi foto" class="w-full rounded-xl border-[#D7E0EA]">
                    <div class="flex justify-end gap-3">
                        <button type="button" onclick="document.getElementById('add-photo-modal').classList.add('hidden')" class="rounded-xl border border-[#D7E0EA] px-4 py-2 text-sm font-semibold text-[#43546A]">Batal</button>
                        <button class="rounded-xl bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Upload Foto</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            function openPhotoPreview(event, url, caption) {
                event.preventDefault();
                document.getElementById('photo-preview-image').src = url;
                document.getElementById('photo-preview-image').alt = caption;
                document.getElementById('photo-preview-title').textContent = caption;
                document.getElementById('photo-preview-modal').classList.remove('hidden');
            }

            function closePhotoPreview() {
                document.getElementById('photo-preview-modal').classList.add('hidden');
                document.getElementById('photo-preview-image').removeAttribute('src');
            }

            document.getElementById('additional-photo')?.addEventListener('change', function (event) {
                const file = event.target.files[0];
                const preview = document.getElementById('additional-photo-preview');
                if (file) {
                    preview.src = URL.createObjectURL(file);
                    preview.classList.remove('hidden');
                } else {
                    preview.removeAttribute('src');
                    preview.classList.add('hidden');
                }
            });

            document.querySelectorAll('form[data-submit-lock]').forEach(function (form) {
                form.addEventListener('submit', function () {
                    const button = form.querySelector('button[type="submit"]');
                    if (!button) return;
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                    button.classList.add('cursor-wait', 'opacity-60');
                    button.dataset.originalLabel = button.textContent;
                    button.textContent = 'Menyimpan...';
                }, { once: true });
            });
        </script>
    @endif
</x-app-layout>
