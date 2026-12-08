<x-app-layout>
    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <x-project-identity-header :proyek="$progress->proyek" active-tab="progress" />
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <h3 class="text-lg font-bold mb-6">Edit Laporan Progress</h3>

                <form method="POST" action="{{ route('progress-proyek.update', $progress) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <p class="block text-sm font-medium mb-2">Proyek</p>
                        <div class="rounded-lg bg-gray-100 px-4 py-3 text-gray-700">
                            {{ $progress->proyek?->kode_proyek }} - {{ $progress->proyek?->nama_proyek ?? 'Belum tersedia' }}
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Proyek dan pembuat laporan tidak diubah pada proses edit.</p>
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
                                <input id="week_number" type="number" name="week_number" min="1" step="1" value="{{ old('week_number', $progress->week_number) }}" class="w-full border-gray-300 rounded-lg">
                                @error('week_number') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                            </div>
                            <div class="mb-4">
                                <label for="rencana_mingguan" class="block text-sm font-medium mb-2">Rencana minggu ini (%)</label>
                                <input id="rencana_mingguan" type="number" name="rencana_mingguan" min="0" max="100" step="0.01" value="{{ old('rencana_mingguan', $progress->planned_percentage) }}" class="w-full border-gray-300 rounded-lg">
                                @error('rencana_mingguan') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                            </div>
                            <div class="mb-4">
                                <label for="realisasi_mingguan" class="block text-sm font-medium mb-2">Realisasi minggu ini (%)</label>
                                <input id="realisasi_mingguan" type="number" name="realisasi_mingguan" min="0" max="100" step="0.01" value="{{ old('realisasi_mingguan', $progress->weekly_realization) }}" class="w-full border-gray-300 rounded-lg">
                                @error('realisasi_mingguan') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif

                    <div class="mb-4">
                        <label for="tanggal_laporan" class="block text-sm font-medium mb-2">Tanggal Laporan</label>
                        <input id="tanggal_laporan" type="date" name="tanggal_laporan" value="{{ old('tanggal_laporan', $progress->tanggal_laporan?->format('Y-m-d')) }}" required class="w-full border-gray-300 rounded-lg">
                        @error('tanggal_laporan') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                    </div>

                    @unless ($hasWorkItems)
                        <div class="mb-4">
                            <label for="persentase_progress" class="block text-sm font-medium mb-2">Persentase Progress (%)</label>
                            <input id="persentase_progress" type="number" name="persentase_progress" min="0" max="100" step="0.01" value="{{ old('persentase_progress', $progress->persentase_progress) }}" class="w-full border-gray-300 rounded-lg">
                            @error('persentase_progress') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                        </div>
                    @endunless

                    <div class="mb-4">
                        <label for="uraian_pekerjaan" class="block text-sm font-medium mb-2">Uraian Pekerjaan</label>
                        <textarea id="uraian_pekerjaan" name="uraian_pekerjaan" rows="3" required class="w-full border-gray-300 rounded-lg">{{ old('uraian_pekerjaan', $progress->uraian_pekerjaan) }}</textarea>
                        @error('uraian_pekerjaan') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                    </div>

                    @foreach (['kendala' => 'Kendala', 'solusi' => 'Solusi', 'catatan' => 'Catatan', 'rencana_selanjutnya' => 'Rencana Selanjutnya'] as $field => $label)
                        <div class="mb-4">
                            <label for="{{ $field }}" class="block text-sm font-medium mb-2">{{ $label }}</label>
                            <textarea id="{{ $field }}" name="{{ $field }}" rows="2" class="w-full border-gray-300 rounded-lg">{{ old($field, $progress->{$field}) }}</textarea>
                            @error($field) <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    @if ($driveUrlAvailable)
                        <div class="mb-6">
                            <label for="drive_url" class="block text-sm font-medium mb-2">Link Google Drive (opsional)</label>
                            <input id="drive_url" type="url" name="drive_url" value="{{ old('drive_url', $progress->drive_url) }}" placeholder="https://drive.google.com/..." class="w-full border-gray-300 rounded-lg">
                            @error('drive_url') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Link Google Drive belum aktif karena kolom `drive_url` belum tersedia pada schema database.</div>
                    @endif

                    <div class="flex flex-wrap justify-between gap-2">
                        <a href="{{ route('progress-proyek.show', $progress) }}" class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded-lg">Batal</a>
                        <div class="flex flex-wrap gap-2"><button type="submit" name="action" value="draft" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">Simpan Draft</button><button type="submit" name="action" value="submit" class="bg-[#0A2342] hover:bg-[#123B63] text-white px-4 py-2 rounded-lg">Ajukan Laporan</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
