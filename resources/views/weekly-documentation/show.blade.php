<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-[#2563EB]">{{ $weekly->proyek->nama_proyek }}</p>
            <h2 class="text-2xl font-bold text-[#0A2342]">Minggu - {{ $weekly->week_number }}</h2>
        </div>
    </x-slot>

    <div class="space-y-6 px-4 sm:px-6">
        <x-project-identity-header :proyek="$weekly->proyek" active-tab="photos" :project-type-available="false" />
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('weekly-documentation.photos.update', $weekly) }}" enctype="multipart/form-data" class="space-y-5" data-submit-lock>
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($weekly->photos->where('is_mandatory', true) as $photo)
                    <div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                        <div class="mb-3 flex items-center justify-between">
                            <p class="font-semibold text-[#0A2342]">Foto wajib {{ $photo->slot_index }}</p>
                            @if ($photo->path)
                                <a href="{{ route('weekly-documentation.photos.download', $photo) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Unduh foto</a>
                            @endif
                        </div>
                        @if ($photo->path)
                            <img src="{{ route('weekly-documentation.photos.view', $photo) }}" alt="{{ $photo->description ?: 'Foto wajib' }}" class="mb-3 h-44 w-full rounded-xl border border-[#E3E8EF] object-cover">
                        @endif
                        <div class="space-y-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#43546A]">Unggah Foto</label>
                                <input type="file" name="photos[{{ $photo->id }}][image]" accept="image/*" class="w-full rounded-xl border border-[#D7E0EA] p-2 text-sm text-[#43546A]">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#43546A]">Deskripsi Foto</label>
                                <input name="photos[{{ $photo->id }}][description]" value="{{ $photo->description }}" placeholder="Deskripsi foto" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                Simpan Foto Wajib
            </button>
        </form>

        <div class="border-t border-[#E3E8EF] pt-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-base font-bold text-[#0A2342]">Detail tambahan</h3>
                <a href="{{ route('weekly-documentation.index', ['project_id' => $weekly->proyek_id]) }}" class="inline-flex items-center justify-center rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#0A2342] transition hover:bg-[#F8FAFC]">
                    + Tambah lewat galeri
                </a>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($weekly->photos->where('is_mandatory', false) as $photo)
                    <div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                        @if ($photo->path)
                            <img src="{{ route('weekly-documentation.photos.view', $photo) }}" alt="{{ $photo->description ?: 'Foto tambahan' }}" class="mb-3 h-44 w-full rounded-xl border border-[#E3E8EF] object-cover">
                            <a href="{{ route('weekly-documentation.photos.download', $photo) }}" class="inline-block text-xs font-semibold text-[#2563EB] hover:underline">Unduh foto</a>
                        @endif
                        <details class="mt-3 rounded-xl border border-[#E3E8EF] bg-[#F8FAFC] p-3.5">
                            <summary class="cursor-pointer text-xs font-semibold text-[#2563EB] hover:underline">Ubah metadata foto</summary>
                            <form method="POST" action="{{ route('weekly-documentation.photos.update-single', $photo) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                                @csrf
                                @method('PATCH')
                                <label class="block text-xs font-semibold text-[#43546A]">
                                    Keterangan Foto
                                    <input name="description" value="{{ $photo->description }}" required maxlength="255" class="mt-1 w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                </label>
                                <label class="block text-xs font-semibold text-[#43546A]">
                                    Periode dokumentasi
                                    <select name="weekly_documentation_id" class="mt-1 w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                        @foreach($availableWeeklies as $availableWeekly)
                                            <option value="{{ $availableWeekly->id }}" @selected($availableWeekly->id === $photo->weekly_documentation_id)>{{ $availableWeekly->proyek?->nama_proyek }} · Minggu {{ $availableWeekly->week_number }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-xs font-semibold text-[#43546A]">
                                    Tanggal dokumentasi
                                    <input type="date" name="documentation_date" value="{{ $photo->created_at?->format('Y-m-d') }}" class="mt-1 w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                </label>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Ganti File Foto (Opsional)</label>
                                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-[#D7E0EA] bg-white p-1.5 text-xs text-[#43546A]">
                                </div>
                                <div class="flex justify-end pt-1">
                                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#123B63]" data-submit-button>
                                        Simpan metadata
                                    </button>
                                </div>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('weekly-documentation.photos.destroy', $photo) }}" onsubmit="return confirm('Hapus foto ini?');" class="mt-3 border-t border-[#F1F5F9] pt-2.5">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus foto</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
