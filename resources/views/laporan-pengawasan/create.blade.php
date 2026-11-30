<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">{{ $project->kode_proyek }} · {{ $project->nama_proyek }}</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Buat Laporan Pengawasan</h2>
            </div>
            <a href="{{ route('laporan-pengawasan.index') }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                Kembali
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                <ul class="list-inside list-disc text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('laporan-pengawasan.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="proyek_id" value="{{ $project->id }}">

            <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                <div class="mb-5 border-b border-[#E3E8EF] pb-4">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2563EB]">Pengaturan Laporan</p>
                    <h3 class="mt-1 text-lg font-bold text-[#0A2342]">Identitas Laporan</h3>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="jenis_laporan" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Jenis Laporan</label>
                        <select id="jenis_laporan" name="jenis_laporan" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                            <option value="Harian" @selected(old('jenis_laporan') === 'Harian')>Harian</option>
                            <option value="Mingguan" @selected(old('jenis_laporan', 'Mingguan') === 'Mingguan')>Mingguan</option>
                            <option value="Bulanan" @selected(old('jenis_laporan') === 'Bulanan')>Bulanan</option>
                        </select>
                    </div>

                    <div>
                        <label for="nama_pengawas" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Nama Pengawas</label>
                        <input id="nama_pengawas" name="nama_pengawas" value="{{ old('nama_pengawas', auth()->user()->name) }}" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </div>

                    <div>
                        <label for="periode_mulai" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Periode Mulai</label>
                        <input id="periode_mulai" type="date" name="periode_mulai" value="{{ old('periode_mulai', now()->format('Y-m-d')) }}" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </div>

                    <div>
                        <label for="periode_selesai" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Periode Selesai</label>
                        <input id="periode_selesai" type="date" name="periode_selesai" value="{{ old('periode_selesai', now()->format('Y-m-d')) }}" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </div>

                    <div>
                        <label for="status" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Status Workflow</label>
                        <select id="status" name="status" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                            <option value="Draft" @selected(old('status', 'Draft') === 'Draft')>Draft</option>
                            <option value="Diajukan" @selected(old('status') === 'Diajukan')>Diajukan</option>
                        </select>
                    </div>

                    <div>
                        <label for="physical_progress" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Progress Fisik (%)</label>
                        <input id="physical_progress" type="number" min="0" max="100" step="0.01" name="physical_progress" value="{{ old('physical_progress') }}" placeholder="0.00" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </div>

                    <div class="md:col-span-2">
                        <label for="schedule_progress" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Progress Jadwal (%)</label>
                        <input id="schedule_progress" type="number" min="0" max="100" step="0.01" name="schedule_progress" value="{{ old('schedule_progress') }}" placeholder="0.00" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </div>
                </div>
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <div class="space-y-4 rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                    <div class="border-b border-[#E3E8EF] pb-4">
                        <h3 class="text-lg font-bold text-[#0A2342]">Aktivitas dan Kendala</h3>
                        <p class="mt-1 text-xs text-[#64748B]">Rincian pelaksanaan pekerjaan dan temuan lapangan.</p>
                    </div>

                    <div>
                        <label for="rencana_kegiatan" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Rencana Kegiatan</label>
                        <textarea id="rencana_kegiatan" name="rencana_kegiatan" rows="3" placeholder="Rencana kegiatan periode ini" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('rencana_kegiatan') }}</textarea>
                    </div>

                    <div>
                        <label for="kegiatan_selesai" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Kegiatan Selesai</label>
                        <textarea id="kegiatan_selesai" name="kegiatan_selesai" rows="3" placeholder="Kegiatan yang telah selesai" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('kegiatan_selesai') }}</textarea>
                    </div>

                    <div>
                        <label for="issues" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Kendala / Deviasi Lapangan</label>
                        <textarea id="issues" name="issues" rows="3" placeholder="Kendala / deviasi lapangan" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('issues') }}</textarea>
                    </div>

                    <div>
                        <label for="recommendations" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Rekomendasi dan Tindak Lanjut</label>
                        <textarea id="recommendations" name="recommendations" rows="3" placeholder="Rekomendasi dan tindak lanjut" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('recommendations') }}</textarea>
                    </div>

                    <div>
                        <label for="materials_equipment" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Material dan Peralatan</label>
                        <textarea id="materials_equipment" name="materials_equipment" rows="3" placeholder="Material dan peralatan" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('materials_equipment') }}</textarea>
                    </div>

                    <div>
                        <label for="catatan" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Catatan Umum</label>
                        <textarea id="catatan" name="catatan" rows="3" placeholder="Catatan umum" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('catatan') }}</textarea>
                    </div>
                </div>

                <div class="space-y-4 rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
                    <div class="border-b border-[#E3E8EF] pb-4">
                        <h3 class="text-lg font-bold text-[#0A2342]">Checklist dan Dokumentasi</h3>
                        <p class="mt-1 text-xs text-[#64748B]">Pemeriksaan K3, mutu pekerjaan, dan foto bukti lapangan.</p>
                    </div>

                    @foreach (['safety_checklist' => 'Keselamatan kerja', 'quality_checklist' => 'Mutu pekerjaan', 'cleanliness_checklist' => 'Kebersihan area'] as $field => $label)
                        <fieldset class="rounded-xl border border-[#E3E8EF] bg-[#F8FAFC]/50 p-4">
                            <legend class="px-1.5 text-sm font-semibold text-[#0A2342]">{{ $label }}</legend>
                            <select name="{{ $field }}[status]" class="w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                                <option value="Sesuai" @selected(old("{$field}.status", 'Sesuai') === 'Sesuai')>Sesuai</option>
                                <option value="Perlu tindak lanjut" @selected(old("{$field}.status") === 'Perlu tindak lanjut')>Perlu tindak lanjut</option>
                                <option value="Tidak diperiksa" @selected(old("{$field}.status") === 'Tidak diperiksa')>Tidak diperiksa</option>
                            </select>
                            <textarea name="{{ $field }}[note]" rows="2" placeholder="Catatan checklist (opsional)" class="mt-3 w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old("{$field}.note") }}</textarea>
                        </fieldset>
                    @endforeach

                    <div>
                        <label for="photos" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Foto Pendukung</label>
                        <label id="photo-dropzone" for="photos" class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#B7C6D8] bg-[#F8FAFC] px-4 py-6 text-center transition hover:border-[#2563EB]">
                            <span class="text-sm font-semibold text-[#0A2342]">Tarik foto ke sini atau pilih foto pendukung lapangan</span>
                            <span class="mt-1 text-xs text-[#64748B]">Format JPG, PNG, atau WEBP. Maksimal 20 foto, masing-masing 5 MB.</span>
                            <span id="photo-list" class="mt-2 text-xs font-medium text-[#2563EB]"></span>
                        </label>
                        <input id="photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
                        <p class="mt-1.5 text-xs text-[#64748B]">File disimpan private dan hanya dapat dibuka oleh pengguna yang berwenang.</p>
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-3 border-t border-[#E3E8EF] pt-4 sm:flex-row sm:justify-end">
                <a href="{{ route('laporan-pengawasan.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#D7E0EA] bg-white px-5 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                    Batal
                </a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0A2342] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Simpan Laporan
                </button>
            </div>
        </form>
    </div>

    <script>
        const photoInput = document.getElementById('photos');
        const photoDropzone = document.getElementById('photo-dropzone');
        const photoList = document.getElementById('photo-list');

        function renderPhotoList(files) {
            const items = Array.from(files || []);
            photoList.textContent = items.length
                ? `${items.length} foto dipilih: ` + items.map(file => `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`).join(', ')
                : '';
        }

        photoInput?.addEventListener('change', function () {
            renderPhotoList(this.files);
        });

        ['dragover', 'drop'].forEach(eventName => {
            window.addEventListener(eventName, function (e) {
                e.preventDefault();
            });
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            photoDropzone?.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                photoDropzone.classList.add('border-[#2563EB]', 'bg-blue-50/60');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            photoDropzone?.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                photoDropzone.classList.remove('border-[#2563EB]', 'bg-blue-50/60');
            });
        });

        photoDropzone?.addEventListener('drop', function (e) {
            const droppedFiles = e.dataTransfer?.files;
            if (!droppedFiles?.length || !photoInput) {
                return;
            }

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const dataTransfer = new DataTransfer();

            Array.from(droppedFiles).forEach(file => {
                if (allowedTypes.includes(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name)) {
                    dataTransfer.items.add(file);
                }
            });

            if (dataTransfer.files.length) {
                photoInput.files = dataTransfer.files;
                photoInput.dispatchEvent(new Event('change'));
            }
        });
    </script>
</x-app-layout>
