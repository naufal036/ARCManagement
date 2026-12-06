
<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.14em] text-[#2864D9]">Operational reporting</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#17243A]">Detail Progress Proyek</h2>
        </div>
    </x-slot>

    <div class="arc-page space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-7xl space-y-6">
            @if ($progress->proyek)
                <x-project-identity-header :proyek="$progress->proyek" active-tab="progress" />
            @endif

            <div class="arc-card p-5 sm:p-6">

                @if (session('success'))
                    <div class="mb-6 rounded-lg bg-green-100 px-4 py-3 text-green-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-lg bg-red-100 px-4 py-3 text-red-800">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                    <div><h3 class="text-lg font-bold text-[#17243A]">Informasi Laporan Progress</h3><p class="mt-1 text-sm text-[#68758A]">Status: <span class="font-semibold text-[#2864D9]">{{ $workflowAvailable ? (['draft' => 'Draft', 'submitted' => 'Diajukan', 'approved' => 'Disetujui', 'revision_required' => 'Perlu perbaikan'][$progress->status_validasi ?? 'draft'] ?? 'Draft') : 'Workflow belum aktif' }}</span></p></div>

                    <a href="{{ route('progress-proyek.index', ['project_id' => $progress->proyek_id]) }}"
                       class="arc-button arc-button--ghost">
                        Kembali
                    </a>
                </div>

                <div class="mb-6 flex flex-wrap gap-3">
                    @can('update', $progress)<a href="{{ route('progress-proyek.edit', $progress) }}" class="arc-button arc-button--secondary">Edit Laporan</a>@endcan
                    @if ($workflowAvailable) @can('submit', $progress)
                        @if (($progress->status_validasi ?? 'draft') !== 'submitted' && ($progress->status_validasi ?? 'draft') !== 'approved')<form method="POST" action="{{ route('progress-proyek.submit', $progress) }}">@csrf<button type="submit" class="arc-button arc-button--primary">Ajukan Validasi</button></form>@endif
                    @endcan
                    @can('review', $progress)
                        @if (($progress->status_validasi ?? 'draft') === 'submitted')<form method="POST" action="{{ route('progress-proyek.review', $progress) }}">@csrf<input type="hidden" name="status_validasi" value="approved"><button type="submit" class="arc-button border border-emerald-200 bg-emerald-50 text-emerald-700">Setujui</button></form><form method="POST" action="{{ route('progress-proyek.review', $progress) }}">@csrf<input type="hidden" name="status_validasi" value="revision_required"><button type="submit" class="arc-button border border-amber-200 bg-amber-50 text-amber-700">Minta Perbaikan</button></form>@endif
                    @endcan @endif
                    @can('delete', $progress)<form method="POST" action="{{ route('progress-proyek.destroy', $progress) }}" onsubmit="return confirm('Hapus laporan progress ini beserta dokumentasinya?');">@csrf @method('DELETE')<button type="submit" class="arc-button border border-red-200 bg-red-50 text-red-700 hover:bg-red-100">Hapus Laporan</button></form>@endcan
                </div>

                <div class="space-y-4">

                    <div>
                        <p class="text-sm text-gray-500">ID Proyek</p>
                        <p class="font-semibold">
                            {{ $progress->proyek?->nama_proyek ?? 'Belum tersedia' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Tanggal Laporan</p>
                        <p class="font-semibold">
                            {{ $progress->tanggal_laporan?->format('d-m-Y') ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Pelapor</p>
                        <p class="font-semibold">
                            {{ $progress->user?->name ?? 'Belum tersedia' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Persentase Progress</p>
                        <p class="font-semibold text-blue-600">
                            {{ $progress->persentase_progress }}%
                        </p>
                    </div>

                    <hr>

                    <div>
                        <p class="text-sm text-gray-500">Uraian Pekerjaan</p>
                        <p>{{ $progress->uraian_pekerjaan }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Kendala</p>
                        <p>{{ $progress->kendala ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Solusi</p>
                        <p>{{ $progress->solusi ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Catatan</p>
                        <p>{{ $progress->catatan ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Rencana Selanjutnya</p>
                        <p>{{ $progress->rencana_selanjutnya ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Link Google Drive</p>
                        @if ($driveUrlAvailable && $progress->drive_url)
                            <a href="{{ $progress->drive_url }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline">Buka folder Drive</a>
                        @elseif ($driveUrlAvailable)
                            <p>-</p>
                        @else
                            <p class="text-amber-700">Belum tersedia pada schema database.</p>
                        @endif
                    </div>

                    <hr>

                    <div>
                        <h4 class="mb-4 text-lg font-bold text-gray-800">Dokumentasi Progress</h4>

                        <form method="POST"
                              action="{{ route('progress-proyek.dokumentasi.store', ['progressProyek' => $progress]) }}"
                              enctype="multipart/form-data"
                              class="mb-6 space-y-4 rounded-lg bg-gray-50 p-4">
                            @csrf

                            <div>
                                <label for="dokumentasi_file" class="block text-sm font-medium text-gray-700">
                                    Foto atau PDF
                                </label>
                                <input id="dokumentasi_file"
                                       name="dokumentasi_file"
                                       type="file"
                                       accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.csv,.dwg,.dxf,.ifc,.skp,.zip,.rar"
                                       required
                                       class="mt-1 block w-full rounded-lg border-gray-300">
                                <p class="mt-1 text-xs text-gray-500">Format dokumen teknis umum, gambar, atau arsip; maksimal 50 MB.</p>
                            </div>

                            <div>
                                <label for="keterangan" class="block text-sm font-medium text-gray-700">
                                    Keterangan (opsional)
                                </label>
                                <textarea id="keterangan" name="keterangan" rows="2" class="mt-1 block w-full rounded-lg border-gray-300">{{ old('keterangan') }}</textarea>
                            </div>

                            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                                Unggah Dokumentasi
                            </button>
                        </form>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-gray-100 text-gray-600">
                                    <tr>
                                        <th class="p-3">Nama File</th>
                                        <th class="p-3">Tanggal Upload</th>
                                        <th class="p-3">Keterangan</th>
                                        <th class="p-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($progress->dokumentasi as $dokumentasi)
                                        <tr class="border-b">
                                            <td class="p-3">{{ $dokumentasi->nama_file_asli }}</td>
                                            <td class="p-3">{{ $dokumentasi->created_at?->format('d-m-Y H:i') }}</td>
                                            <td class="p-3">{{ $dokumentasi->keterangan ?? '-' }}</td>
                                            <td class="p-3 space-x-3 whitespace-nowrap">
                                                <a href="{{ route('progress-proyek.dokumentasi.view', ['progressProyek' => $progress, 'dokumentasi' => $dokumentasi]) }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline">Lihat</a>
                                                <a href="{{ route('progress-proyek.dokumentasi.download', ['progressProyek' => $progress, 'dokumentasi' => $dokumentasi]) }}" class="text-blue-600 hover:underline">Unduh</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="p-6 text-center text-gray-500">Belum ada dokumentasi.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
