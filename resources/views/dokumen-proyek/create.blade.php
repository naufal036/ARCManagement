<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold tracking-tight text-[#0A2342]">Tambah Dokumen Proyek</h2></x-slot>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('dokumen-proyek.store') }}" enctype="multipart/form-data" class="mx-auto max-w-3xl space-y-5 rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
            @csrf
            @if ($errors->any())
                <div role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="nomor_dokumen" class="block text-sm font-semibold text-[#0F1B2D]">Nomor Dokumen <span class="font-normal text-[#8A97A8]">(otomatis)</span></label>
                    <input id="nomor_dokumen" name="nomor_dokumen" value="{{ old('nomor_dokumen') }}" readonly placeholder="Pilih proyek terlebih dahulu" class="mt-1 w-full cursor-not-allowed rounded-xl border-[#D7E0EA] bg-[#F8FAFC] text-[#64748B]">
                    @error('nomor_dokumen')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="nama_dokumen" class="block text-sm font-semibold text-[#0F1B2D]">Nama Dokumen <span class="text-red-600">*</span></label>
                    <input id="nama_dokumen" name="nama_dokumen" value="{{ old('nama_dokumen') }}" required class="mt-1 w-full rounded-xl border-[#D7E0EA]">
                    @error('nama_dokumen')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="proyek_id" class="block text-sm font-semibold text-[#0F1B2D]">Proyek <span class="text-red-600">*</span></label>
                <select id="proyek_id" name="proyek_id" required class="mt-1 w-full rounded-xl border-[#D7E0EA]">
                    <option value="">Pilih proyek</option>
                    @foreach ($proyeks as $proyek)
                        <option value="{{ $proyek->id }}" data-kode="{{ $proyek->kode_proyek ?? $proyek->id }}" @selected(old('proyek_id') == $proyek->id)>
                            {{ $proyek->nama_proyek }} · {{ $proyek->klien?->nama_klien ?? 'Client belum diatur' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="kategori_dokumen_id" class="block text-sm font-semibold text-[#0F1B2D]">Kategori <span class="text-red-600">*</span></label>
                    <select id="kategori_dokumen_id" name="kategori_dokumen_id" required class="mt-1 w-full rounded-xl border-[#D7E0EA]">
                        <option value="">Pilih kategori</option>
                        @foreach ($kategoriDokumen as $kategori)
                            <option value="{{ $kategori->id }}" @selected(old('kategori_dokumen_id') == $kategori->id)>{{ $kategori->nama_kategori }}</option>
                        @endforeach
                    </select>
                    @error('kategori_dokumen_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="progress_proyek_id" class="block text-sm font-semibold text-[#0F1B2D]">Laporan Progress</label>
                    <select id="progress_proyek_id" name="progress_proyek_id" class="mt-1 w-full rounded-xl border-[#D7E0EA]">
                        <option value="">Tidak dikaitkan</option>
                        @foreach ($progressProyek as $progress)
                            <option value="{{ $progress->id }}" @selected(old('progress_proyek_id') == $progress->id)>{{ $progress->proyek?->nama_proyek }} · {{ $progress->tanggal_laporan?->format('d M Y') }}</option>
                        @endforeach
                    </select>
                    @error('progress_proyek_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="deskripsi" class="block text-sm font-semibold text-[#0F1B2D]">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" class="mt-1 w-full rounded-xl border-[#D7E0EA]">{{ old('deskripsi') }}</textarea>
            </div>
            <div>
                <label for="drive_url" class="block text-sm font-semibold text-[#0F1B2D]">Drive URL <span class="font-normal text-[#8A97A8]">(opsional)</span></label>
                <input id="drive_url" type="url" name="drive_url" value="{{ old('drive_url') }}" placeholder="https://drive.google.com/..." class="mt-1 w-full rounded-xl border-[#D7E0EA]">
                @error('drive_url')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="files" class="block text-sm font-semibold text-[#0F1B2D]">Upload File <span class="text-red-600">*</span></label>
                <label id="dropzone" for="files" class="mt-1 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#B7C6D8] bg-[#F8FAFC] px-5 py-8 text-center transition hover:border-[#2563EB]">
                    <span class="font-semibold text-[#0A2342]">Tarik file ke sini atau pilih file</span>
                    <span class="mt-1 text-xs text-[#64748B]">Maksimal 20 file, total 100 MB, satu file maksimal 50 MB</span>
                    <span id="file-list" class="mt-3 text-sm font-medium text-[#2563EB]"></span>
                </label>
                <input id="files" name="files[]" type="file" multiple required class="sr-only" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.dwg,.dxf,.ifc,.skp,.jpg,.jpeg,.png,.zip,.rar,.ppt,.pptx">
                @error('files')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-3">
                <button type="submit" class="rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#123B63]">Simpan Dokumen</button>
                <a href="{{ route('dokumen-proyek.index') }}" class="rounded-xl border border-[#D7E0EA] px-4 py-2.5 text-sm font-semibold text-[#5B6B80] transition hover:bg-[#F8FAFC]">Batal</a>
            </div>
        </form>
    </div>
    <script>
        const proyekSelect = document.getElementById('proyek_id');
        const nomorInput = document.getElementById('nomor_dokumen');

        function updateNomorDokumen() {
            const selected = proyekSelect?.options[proyekSelect.selectedIndex];
            const kodeProyek = selected?.dataset?.kode;
            nomorInput.value = kodeProyek ? `DOC-${kodeProyek}-AUTO` : '';
        }

        proyekSelect?.addEventListener('change', updateNomorDokumen);
        updateNomorDokumen();

        const fileInput = document.getElementById('files');
        const dropzone = document.getElementById('dropzone');
        const fileList = document.getElementById('file-list');

        function renderFileList(files) {
            const items = Array.from(files || []);
            fileList.textContent = items.length
                ? items.map(file => `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`).join(', ')
                : '';
        }

        fileInput?.addEventListener('change', function () {
            renderFileList(this.files);
        });

        ['dragover', 'drop'].forEach(eventName => {
            window.addEventListener(eventName, function (e) {
                e.preventDefault();
            });
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone?.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('border-[#2563EB]', 'bg-blue-50/60');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone?.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('border-[#2563EB]', 'bg-blue-50/60');
            });
        });

        dropzone?.addEventListener('drop', function (e) {
            const droppedFiles = e.dataTransfer?.files;
            if (droppedFiles?.length && fileInput) {
                fileInput.files = droppedFiles;
                fileInput.dispatchEvent(new Event('change'));
            }
        });
    </script>
</x-app-layout>
