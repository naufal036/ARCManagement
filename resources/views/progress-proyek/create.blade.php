
<x-app-layout>
    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <x-project-identity-header :proyek="$project" active-tab="progress" />

            <div class="bg-white p-6 rounded-lg shadow-sm">

                <h3 class="text-lg font-bold mb-6">
                    Form Laporan Progress
                </h3>

                <form method="POST"
                      action="{{ route('progress-proyek.store') }}">

                    @csrf

                    <!-- Proyek -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">
                            Proyek
                        </label>

                        <select name="proyek_id"
                            class="w-full border-gray-300 rounded-lg" required>
                            <option value="">Pilih proyek</option>
                            @foreach ($proyeks as $proyek)
                                <option value="{{ $proyek->id }}" @selected(old('proyek_id') == $proyek->id)>
                                    {{ $proyek->kode_proyek }} - {{ $proyek->nama_proyek }}
                                </option>
                            @endforeach
                        </select>

                        @error('proyek_id')
                            <p class="text-red-600 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($hasWorkItems)
                        <div class="mb-4 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                            Rencana dan realisasi mingguan untuk proyek ini dikelola per uraian pekerjaan pada halaman Kurva S. Nilai progress laporan ini mengikuti realisasi berbobot tersimpan.
                        </div>
                        <input type="hidden" name="persentase_progress" value="{{ number_format($derivedProgress, 2, '.', '') }}">
                    @else
                        <div class="grid gap-4 md:grid-cols-3">
                            <div class="mb-4">
                                <label for="week_number" class="block text-sm font-medium mb-2">Minggu ke-</label>
                                <input id="week_number" type="number" name="week_number" min="1" step="1" value="{{ old('week_number', $suggestedWeek) }}" class="w-full border-gray-300 rounded-lg">
                                @error('week_number') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                            </div>
                            <div class="mb-4">
                                <label for="rencana_mingguan" class="block text-sm font-medium mb-2">Rencana minggu ini (%)</label>
                                <input id="rencana_mingguan" type="number" name="rencana_mingguan" min="0" max="100" step="0.01" value="{{ old('rencana_mingguan') }}" placeholder="Contoh: 7.50" class="w-full border-gray-300 rounded-lg">
                                @error('rencana_mingguan') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                            </div>
                            <div class="mb-4">
                                <label for="realisasi_mingguan" class="block text-sm font-medium mb-2">Realisasi minggu ini (%)</label>
                                <input id="realisasi_mingguan" type="number" name="realisasi_mingguan" min="0" max="100" step="0.01" value="{{ old('realisasi_mingguan') }}" placeholder="Contoh: 6.50" class="w-full border-gray-300 rounded-lg">
                                @error('realisasi_mingguan') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif

                    <!-- Tanggal Laporan -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">Tanggal Laporan</label>
                        <input type="date" name="tanggal_laporan" value="{{ old('tanggal_laporan', date('Y-m-d')) }}" class="w-full border-gray-300 rounded-lg">
                        @error('tanggal_laporan') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                    </div>

                    @unless ($hasWorkItems)
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-2">Persentase Progress (%)</label>
                            <input type="number" name="persentase_progress" min="0" max="100" step="0.01" value="{{ old('persentase_progress') }}" placeholder="Fallback lama, contoh: 75" required class="w-full border-gray-300 rounded-lg">
                            @error('persentase_progress') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                        </div>
                    @endunless

                    <!-- Uraian Pekerjaan -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">
                            Uraian Pekerjaan
                        </label>

                        <textarea name="uraian_pekerjaan"
                            rows="3"
                            required
                            placeholder="Jelaskan pekerjaan yang telah dilakukan..."
                            class="w-full border-gray-300 rounded-lg">{{ old('uraian_pekerjaan') }}</textarea>

                        @error('uraian_pekerjaan')
                            <p class="text-red-600 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Kendala -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">
                            Kendala
                        </label>

                        <textarea name="kendala"
                            rows="2"
                            class="w-full border-gray-300 rounded-lg">{{ old('kendala') }}</textarea>

                        @error('kendala')
                            <p class="text-red-600 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Solusi -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">
                            Solusi
                        </label>

                        <textarea name="solusi"
                            rows="2"
                            class="w-full border-gray-300 rounded-lg">{{ old('solusi') }}</textarea>

                        @error('solusi')
                            <p class="text-red-600 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Catatan -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">
                            Catatan
                        </label>

                        <textarea name="catatan"
                            rows="2"
                            class="w-full border-gray-300 rounded-lg">{{ old('catatan') }}</textarea>

                        @error('catatan')
                            <p class="text-red-600 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Rencana Selanjutnya -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium mb-2">
                            Rencana Selanjutnya
                        </label>

                        <textarea name="rencana_selanjutnya"
                            rows="2"
                            class="w-full border-gray-300 rounded-lg">{{ old('rencana_selanjutnya') }}</textarea>

                        @error('rencana_selanjutnya')
                            <p class="text-red-600 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($driveUrlAvailable)
                        <div class="mb-6">
                            <label for="drive_url" class="block text-sm font-medium mb-2">Link Google Drive (opsional)</label>
                            <input id="drive_url" type="url" name="drive_url" value="{{ old('drive_url') }}" placeholder="https://drive.google.com/..." class="w-full border-gray-300 rounded-lg">
                            @error('drive_url') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Link Google Drive belum aktif karena kolom `drive_url` belum tersedia pada schema database.</div>
                    @endif

                    <!-- Tombol -->
                    <div class="flex flex-wrap justify-between gap-2">

                        <a href="{{ route('progress-proyek.index', ['project_id' => $project->id]) }}"
                           class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded-lg">
                            Kembali
                        </a>

                        <button type="submit" name="action" value="draft"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                            Simpan Draft
                        </button>
                        <button type="submit" name="action" value="submit" class="bg-[#0A2342] hover:bg-[#123B63] text-white px-4 py-2 rounded-lg">Ajukan Laporan</button>

                    </div>

                </form>

            </div>
        </div>
    </div>
</x-app-layout>
