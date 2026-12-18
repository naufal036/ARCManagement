<x-app-layout>
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <div>
            <p class="arc-eyebrow">Perencanaan</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#142D50]">Tambah Dokumen</h1>
            <p class="mt-1 text-sm text-[#68758A]">Dokumen dan file versi awal langsung tersimpan setelah validasi berhasil.</p>
        </div>

        <form id="document-form" method="POST" action="{{ route('dokumen-proyek.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            @csrf
            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="nomor_dokumen" class="block text-sm font-semibold text-[#142D50]">Nomor Dokumen <span class="text-red-600">*</span></label>
                    <input id="nomor_dokumen" name="nomor_dokumen" value="{{ old('nomor_dokumen') }}" required maxlength="100" class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                    @error('nomor_dokumen')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="nama_dokumen" class="block text-sm font-semibold text-[#142D50]">Nama Dokumen <span class="text-red-600">*</span></label>
                    <input id="nama_dokumen" name="nama_dokumen" value="{{ old('nama_dokumen') }}" required maxlength="150" class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                    @error('nama_dokumen')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="proyek_id" class="block text-sm font-semibold text-[#142D50]">Proyek <span class="text-red-600">*</span></label>
                    <select id="proyek_id" name="proyek_id" required class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                        <option value="">Pilih proyek</option>
                        @foreach ($proyeks as $proyek)
                            <option value="{{ $proyek->id }}" @selected(old('proyek_id', request()->integer('proyek_id')) == $proyek->id)>{{ $proyek->kode_proyek }} · {{ $proyek->nama_proyek }}</option>
                        @endforeach
                    </select>
                    @error('proyek_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="deskripsi" class="block text-sm font-semibold text-[#142D50]">Deskripsi <span class="font-normal text-[#68758A]">(opsional)</span></label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="5000" class="mt-1 w-full rounded-xl border-[#D7E0EA]">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="drive_url" class="block text-sm font-semibold text-[#142D50]">Drive URL <span class="font-normal text-[#68758A]">(opsional)</span></label>
                    <input id="drive_url" type="url" name="drive_url" value="{{ old('drive_url') }}" maxlength="2048" placeholder="https://drive.google.com/..." class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                    @error('drive_url')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="files" class="block text-sm font-semibold text-[#142D50]">Upload File <span class="text-red-600">*</span></label>
                <label id="dropzone" for="files" class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#B7C6D8] bg-[#F8FAFC] px-5 py-7 text-center transition hover:border-[#2864D9]">
                    <span class="font-semibold text-[#142D50]">Tarik file ke sini atau pilih file</span>
                    <span class="mt-1 text-xs text-[#68758A]">Maksimal 20 file, total 250 MB. File disimpan di private storage.</span>
                </label>
                <input id="files" name="files[]" type="file" multiple required class="sr-only" accept=".pdf,.doc,.docx,.xls,.xlsx,.dwg,.dxf,.dgn,.cad,.skp,.ifc,.jpg,.jpeg,.png,.webp,.zip,.rar">
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-[#68758A]">
                    <span id="file-summary">0 file dipilih</span>
                    <span>Total: <strong id="file-total">0 B</strong> · Sisa: <strong id="file-remaining">250 MB</strong></span>
                </div>
                <div id="file-errors" role="alert" class="mt-2 hidden rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700"></div>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-xs">
                        <thead class="bg-[#F5F7FA] text-[#68758A]"><tr><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Ekstensi</th><th class="px-3 py-2">Ukuran</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Aksi</th></tr></thead>
                        <tbody id="file-list" class="divide-y divide-[#E2E7EF]"></tbody>
                    </table>
                </div>
                @error('files')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('files.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-wrap justify-end gap-3 border-t border-[#E2E7EF] pt-5">
                <a href="{{ route('dokumen-proyek.index', ['proyek_id' => request()->integer('proyek_id')]) }}" class="arc-button arc-button--ghost">Batal</a>
                <button type="submit" class="arc-button arc-button--primary">Validasi &amp; Simpan Dokumen</button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const input = document.getElementById('files');
            const form = document.getElementById('document-form');
            const list = document.getElementById('file-list');
            const summary = document.getElementById('file-summary');
            const totalLabel = document.getElementById('file-total');
            const remainingLabel = document.getElementById('file-remaining');
            const errors = document.getElementById('file-errors');
            const dropzone = document.getElementById('dropzone');
            const maxBytes = 250 * 1024 * 1024;
            const allowed = new Set(['pdf', 'doc', 'docx', 'xls', 'xlsx', 'dwg', 'dxf', 'dgn', 'cad', 'skp', 'ifc', 'jpg', 'jpeg', 'png', 'webp', 'zip', 'rar']);
            const allowedMimes = {
                pdf: ['application/pdf'],
                doc: ['application/msword', 'application/octet-stream'],
                docx: ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
                xls: ['application/vnd.ms-excel', 'application/octet-stream'],
                xlsx: ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
                dwg: ['application/acad', 'application/octet-stream', 'application/x-dwg', 'image/vnd.dwg'],
                dxf: ['application/dxf', 'application/octet-stream', 'image/vnd.dxf', 'text/plain'],
                dgn: ['application/octet-stream', 'application/vnd.dgn', 'application/x-dgn', 'image/vnd.dgn'],
                cad: ['application/acad', 'application/octet-stream', 'application/vnd.cad', 'application/x-cad'],
                skp: ['application/octet-stream', 'application/vnd.sketchup.skp'],
                ifc: ['application/ifc', 'application/octet-stream', 'text/plain'],
                jpg: ['image/jpeg'],
                jpeg: ['image/jpeg'],
                png: ['image/png'],
                webp: ['image/webp'],
                zip: ['application/zip', 'application/x-zip-compressed'],
                rar: ['application/vnd.rar', 'application/x-rar-compressed', 'application/octet-stream'],
            };
            const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
            let selectedFiles = [];

            function fileIssues(file) {
                const extension = file.name.split('.').pop().toLowerCase();
                const issues = [];
                if (!allowed.has(extension)) issues.push(`${file.name}: ekstensi tidak didukung.`);
                if (file.type && !((allowedMimes[extension] || []).includes(file.type))) issues.push(`${file.name}: MIME type tidak sesuai.`);
                if (file.size === 0) issues.push(`${file.name}: file kosong.`);
                return issues;
            }

            function formatBytes(bytes) {
                if (bytes < 1024) return `${bytes} B`;
                if (bytes < 1024 * 1024) return `${formatter.format(bytes / 1024)} KB`;
                return `${formatter.format(bytes / (1024 * 1024))} MB`;
            }

            function syncInput() {
                const transfer = new DataTransfer();
                selectedFiles.forEach(file => transfer.items.add(file));
                input.files = transfer.files;
            }

            function render() {
                const total = selectedFiles.reduce((sum, file) => sum + file.size, 0);
                const problems = [];
                if (selectedFiles.length > 20) problems.push('Jumlah file tidak boleh lebih dari 20.');
                if (total > maxBytes) problems.push('Ukuran total file melebihi 250 MB.');
                selectedFiles.forEach(file => problems.push(...fileIssues(file)));
                summary.textContent = `${selectedFiles.length} file dipilih`;
                totalLabel.textContent = formatBytes(total);
                remainingLabel.textContent = formatBytes(Math.max(0, maxBytes - total));
                errors.textContent = problems.join(' ');
                errors.classList.toggle('hidden', problems.length === 0);
                list.replaceChildren();

                selectedFiles.forEach((file, index) => {
                    const row = document.createElement('tr');
                    const status = fileIssues(file).length === 0 ? 'Siap divalidasi' : 'Tidak valid';
                    [file.name, file.name.split('.').pop().toUpperCase(), formatBytes(file.size), status].forEach(value => {
                        const cell = document.createElement('td');
                        cell.className = 'max-w-[260px] truncate px-3 py-2';
                        cell.textContent = value;
                        row.append(cell);
                    });
                    const actionCell = document.createElement('td');
                    actionCell.className = 'px-3 py-2';
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'font-semibold text-red-600';
                    remove.textContent = 'Hapus';
                    remove.addEventListener('click', () => {
                        selectedFiles = selectedFiles.filter((_, fileIndex) => fileIndex !== index);
                        syncInput();
                        render();
                    });
                    actionCell.append(remove);
                    row.append(actionCell);
                    list.append(row);
                });
            }

            input.addEventListener('change', () => {
                selectedFiles = Array.from(input.files || []);
                render();
            });
            form.addEventListener('submit', event => {
                if (selectedFiles.length === 0 || selectedFiles.length > 20 || selectedFiles.reduce((sum, file) => sum + file.size, 0) > maxBytes || errors.textContent !== '') {
                    event.preventDefault();
                    errors.textContent = errors.textContent || 'Pilih setidaknya satu file yang valid.';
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
                render();
            });
        })();
    </script>
</x-app-layout>
