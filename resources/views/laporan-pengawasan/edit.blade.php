<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$report->proyek" active-tab="reports" :project-type-available="false" />
        <div>
            <p class="arc-eyebrow">Pengawasan lapangan</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#142D50]">Edit Laporan Pengawasan</h1>
        </div>
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                <ul class="list-inside list-disc space-y-1 text-sm">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form id="supervision-report-form" method="POST" action="{{ route('laporan-pengawasan.update', $report) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                <div class="mb-5 border-b border-[#E3E8EF] pb-4"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2864D9]">Bagian 1</p><h2 class="mt-1 text-lg font-bold text-[#142D50]">Identitas Laporan</h2></div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="nama_laporan" class="block text-sm font-semibold text-[#43546A]">Nama Laporan <span class="text-red-600">*</span></label>
                        <input id="nama_laporan" name="nama_laporan" value="{{ old('nama_laporan', $report->nama_laporan) }}" required maxlength="150" class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                    </div>
                    <div>
                        <label for="jenis_laporan" class="block text-sm font-semibold text-[#43546A]">Jenis Laporan <span class="text-red-600">*</span></label>
                        <select id="jenis_laporan" name="jenis_laporan" required class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                            @foreach (['Harian', 'Mingguan', 'Bulanan'] as $type)
                                <option value="{{ $type }}" @selected(old('jenis_laporan', $report->jenis_laporan) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="laporan_ke" class="block text-sm font-semibold text-[#43546A]">Laporan Ke- <span class="text-red-600">*</span></label>
                        <input id="laporan_ke" name="laporan_ke" value="{{ old('laporan_ke', $report->laporan_ke ?: $report->jenis_laporan.' Ke-'.$nextReportNumbers[$report->jenis_laporan]) }}" required maxlength="50" class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                        <p class="mt-1 text-xs text-[#68758A]">Nomor berikutnya hanya rekomendasi dan dapat diubah.</p>
                    </div>
                    <div>
                        <label for="periode_mulai" class="block text-sm font-semibold text-[#43546A]">Periode Awal <span class="text-red-600">*</span></label>
                        <input id="periode_mulai" type="date" name="periode_mulai" value="{{ old('periode_mulai', $report->periode_mulai?->format('Y-m-d')) }}" required class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                    </div>
                    <div>
                        <label for="periode_selesai" class="block text-sm font-semibold text-[#43546A]">Periode Akhir <span class="text-red-600">*</span></label>
                        <input id="periode_selesai" type="date" name="periode_selesai" value="{{ old('periode_selesai', $report->periode_selesai?->format('Y-m-d')) }}" required class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                <div class="mb-5 border-b border-[#E3E8EF] pb-4"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2864D9]">Bagian 2</p><h2 class="mt-1 text-lg font-bold text-[#142D50]">Isi Laporan</h2></div>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ([
                        'rencana_kegiatan' => 'Rencana Kegiatan Selanjutnya',
                        'kegiatan_selesai' => 'Kegiatan yang Telah Diselesaikan',
                        'issues' => 'Kendala di Lapangan',
                        'recommendations' => 'Solusi untuk Masalah yang Ada',
                        'catatan' => 'Catatan',
                    ] as $field => $label)
                        <div @class(['md:col-span-2' => in_array($field, ['rencana_kegiatan', 'catatan'], true)])>
                            <label for="{{ $field }}" class="block text-sm font-semibold text-[#43546A]">{{ $label }}</label>
                            <textarea id="{{ $field }}" name="{{ $field }}" rows="4" class="mt-1 w-full rounded-xl border-[#D7E0EA] text-sm">{{ old($field, $report->{$field}) }}</textarea>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                <div class="mb-5 border-b border-[#E3E8EF] pb-4"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2864D9]">Bagian 3</p><h2 class="mt-1 text-lg font-bold text-[#142D50]">Foto Pendukung</h2><p class="mt-1 text-xs text-[#68758A]">Tersimpan: {{ count($report->photo_references ?? []) }} foto. Batas total per laporan 20 foto, maksimal 5 MB per file.</p></div>
                @if (($report->photo_references ?? []) !== [])
                    <div class="mb-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        @foreach ($report->photo_references as $index => $photo)
                            <a href="{{ route('laporan-pengawasan.photos.view', [$report, $index]) }}" target="_blank" rel="noopener" class="truncate rounded-lg border border-[#E2E7EF] px-3 py-2 text-xs font-medium text-[#2864D9]">{{ $photo['name'] ?? 'Foto laporan' }}</a>
                        @endforeach
                    </div>
                @endif
                <label id="photo-dropzone" for="photos" class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#B7C6D8] bg-[#F8FAFC] px-4 py-7 text-center transition hover:border-[#2864D9]">
                    <span class="text-sm font-semibold text-[#142D50]">Tambah foto (JPG, JPEG, PNG, WEBP)</span>
                    <span class="mt-1 text-xs text-[#68758A]">Foto disimpan privat dan hanya dapat dibuka pengguna berwenang.</span>
                </label>
                <input id="photos" type="file" name="photos[]" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="sr-only">
                <div id="photo-errors" role="alert" class="mt-3 hidden rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700"></div>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-xs">
                        <thead class="bg-[#F5F7FA] text-[#68758A]"><tr><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Ekstensi</th><th class="px-3 py-2">Ukuran</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Aksi</th></tr></thead>
                        <tbody id="photo-list" class="divide-y divide-[#E2E7EF]"></tbody>
                    </table>
                </div>
                @error('photos')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('photos.*')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            </section>

            <div class="flex flex-col-reverse gap-3 border-t border-[#E3E8EF] pt-4 sm:flex-row sm:justify-end">
                <a href="{{ route('laporan-pengawasan.show', $report) }}" class="arc-button arc-button--ghost">Batal</a>
                <button type="submit" class="arc-button arc-button--primary">Validasi &amp; Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const type = document.getElementById('jenis_laporan');
            const number = document.getElementById('laporan_ke');
            const numbers = {{ Illuminate\Support\Js::from($nextReportNumbers) }};
            const currentType = {{ Illuminate\Support\Js::from($report->jenis_laporan) }};
            const currentNumber = {{ Illuminate\Support\Js::from($report->laporan_ke) }};
            const existingCount = {{ count($report->photo_references ?? []) }};
            const input = document.getElementById('photos');
            const form = document.getElementById('supervision-report-form');
            const list = document.getElementById('photo-list');
            const errors = document.getElementById('photo-errors');
            const dropzone = document.getElementById('photo-dropzone');
            const allowed = new Set(['jpg', 'jpeg', 'png', 'webp']);
            const maxFileBytes = 5 * 1024 * 1024;
            let selectedFiles = [];
            let previewUrls = [];

            function clearPreviews() {
                previewUrls.forEach(url => URL.revokeObjectURL(url));
                previewUrls = [];
            }

            function formatBytes(bytes) {
                return bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
            }

            function updateNumber() {
                number.value = type.value === currentType ? currentNumber : `${type.value} Ke-${numbers[type.value]}`;
            }

            function syncInput() {
                const transfer = new DataTransfer();
                selectedFiles.forEach(file => transfer.items.add(file));
                input.files = transfer.files;
            }

            function renderPhotos() {
                clearPreviews();
                const problems = [];
                if (existingCount + selectedFiles.length > 20) problems.push('Jumlah foto total tidak boleh lebih dari 20.');
                selectedFiles.forEach(file => {
                    const extension = file.name.split('.').pop().toLowerCase();
                    if (!allowed.has(extension) || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) problems.push(`${file.name}: format foto tidak didukung.`);
                    if (file.size > maxFileBytes) problems.push(`${file.name}: ukuran melebihi 5 MB.`);
                });
                errors.textContent = problems.join(' ');
                errors.classList.toggle('hidden', problems.length === 0);
                list.replaceChildren();
                selectedFiles.forEach((file, index) => {
                    const row = document.createElement('tr');
                    const nameCell = document.createElement('td');
                    nameCell.className = 'flex max-w-[260px] items-center gap-2 truncate px-3 py-2';
                    const preview = document.createElement('img');
                    const previewUrl = URL.createObjectURL(file);
                    previewUrls.push(previewUrl);
                    preview.src = previewUrl;
                    preview.alt = `Pratinjau ${file.name}`;
                    preview.className = 'h-10 w-10 shrink-0 rounded object-cover';
                    const name = document.createElement('span');
                    name.className = 'truncate';
                    name.textContent = file.name;
                    nameCell.append(preview, name);
                    row.append(nameCell);
                    [file.name.split('.').pop().toUpperCase(), formatBytes(file.size), problems.some(problem => problem.startsWith(`${file.name}:`)) ? 'Periksa file' : 'Siap'].forEach(value => {
                        const cell = document.createElement('td');
                        cell.className = 'px-3 py-2';
                        cell.textContent = value;
                        row.append(cell);
                    });
                    const action = document.createElement('td');
                    action.className = 'px-3 py-2';
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'font-semibold text-red-600';
                    remove.textContent = 'Hapus';
                    remove.addEventListener('click', () => {
                        selectedFiles = selectedFiles.filter((_, fileIndex) => fileIndex !== index);
                        syncInput();
                        renderPhotos();
                    });
                    action.append(remove);
                    row.append(action);
                    list.append(row);
                });
            }

            type.addEventListener('change', updateNumber);
            input.addEventListener('change', () => {
                selectedFiles = Array.from(input.files || []);
                renderPhotos();
            });
            form.addEventListener('submit', event => {
                if (errors.textContent !== '') {
                    event.preventDefault();
                    errors.classList.remove('hidden');
                }
            });
            ['dragover', 'drop'].forEach(name => window.addEventListener(name, event => event.preventDefault()));
            ['dragenter', 'dragover'].forEach(name => dropzone.addEventListener(name, event => {
                event.preventDefault();
                dropzone.classList.add('border-[#2864D9]', 'bg-blue-50');
            }));
            ['dragleave', 'drop'].forEach(name => dropzone.addEventListener(name, event => {
                event.preventDefault();
                dropzone.classList.remove('border-[#2864D9]', 'bg-blue-50');
            }));
            dropzone.addEventListener('drop', event => {
                selectedFiles = Array.from(event.dataTransfer?.files || []);
                syncInput();
                renderPhotos();
            });
            updateNumber();
        })();
    </script>
</x-app-layout>
