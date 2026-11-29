<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-[#2563EB]">{{ $weekly->proyek->nama_proyek }}</p>
            <h2 class="text-2xl font-bold text-[#0A2342]">Minggu - {{ $weekly->week_number }}</h2>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('weekly-documentation.photos.update', $weekly) }}" enctype="multipart/form-data" class="space-y-5" data-submit-lock>
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($weekly->photos->where('is_mandatory', true) as $photo)
                    <div class="rounded-2xl bg-white p-4 shadow-sm">
                        <p class="mb-3 font-semibold text-[#0A2342]">Foto wajib {{ $photo->slot_index }}</p>
                        @if ($photo->path)
                            <img src="{{ route('weekly-documentation.photos.view', $photo) }}" alt="{{ $photo->description ?: 'Foto wajib' }}" class="mb-3 h-40 w-full rounded-xl object-cover">
                            <a href="{{ route('weekly-documentation.photos.download', $photo) }}" class="mb-3 inline-block text-xs font-semibold text-[#2563EB]">Unduh foto</a>
                        @endif
                        <input type="file" name="photos[{{ $photo->id }}][image]" accept="image/*" class="w-full text-sm">
                        <input name="photos[{{ $photo->id }}][description]" value="{{ $photo->description }}" placeholder="Deskripsi foto" class="mt-3 w-full rounded-xl border-[#D7E0EA]">
                    </div>
                @endforeach
            </div>
            <button class="rounded-xl bg-[#2563EB] px-5 py-3 font-semibold text-white">Simpan Foto Wajib</button>
        </form>

            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-bold text-[#0A2342]">Detail tambahan</h3>
                    <a href="{{ route('weekly-documentation.index', ['project_id' => $weekly->proyek_id]) }}" class="rounded-xl border border-[#D7E0EA] px-3 py-2 text-sm font-semibold text-[#2563EB]">+ Tambah lewat galeri</a>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($weekly->photos->where('is_mandatory', false) as $photo)
                        <div class="rounded-2xl bg-white p-4 shadow-sm">
                            @if ($photo->path)
                                <img src="{{ route('weekly-documentation.photos.view', $photo) }}" alt="{{ $photo->description ?: 'Foto tambahan' }}" class="mb-3 h-40 w-full rounded-xl object-cover">
                                <a href="{{ route('weekly-documentation.photos.download', $photo) }}" class="mb-3 inline-block text-xs font-semibold text-[#2563EB]">Unduh foto</a>
                            @endif
                            <details class="mt-3 rounded-xl border border-[#E3E8EF] p-3">
                                <summary class="cursor-pointer text-xs font-semibold text-[#2563EB]">Edit metadata foto</summary>
                                <form method="POST" action="{{ route('weekly-documentation.photos.update-single', $photo) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                                    @csrf @method('PATCH')
                                    <label class="block text-xs font-semibold text-[#43546A]">Caption<input name="description" value="{{ $photo->description }}" required maxlength="255" class="mt-1 w-full rounded-lg border-[#D7E0EA] text-sm"></label>
                                    <label class="block text-xs font-semibold text-[#43546A]">Periode dokumentasi<select name="weekly_documentation_id" class="mt-1 w-full rounded-lg border-[#D7E0EA] text-sm">@foreach($availableWeeklies as $availableWeekly)<option value="{{ $availableWeekly->id }}" @selected($availableWeekly->id === $photo->weekly_documentation_id)>{{ $availableWeekly->proyek?->nama_proyek }} · Minggu {{ $availableWeekly->week_number }}</option>@endforeach</select></label>
                                    <label class="block text-xs font-semibold text-[#43546A]">Tanggal dokumentasi<input type="date" name="documentation_date" value="{{ $photo->created_at?->format('Y-m-d') }}" class="mt-1 w-full rounded-lg border-[#D7E0EA] text-sm"></label>
                                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full text-xs">
                                    <button type="submit" class="rounded-lg bg-[#0A2342] px-3 py-2 text-xs font-semibold text-white" data-submit-button>Simpan metadata</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('weekly-documentation.photos.destroy', $photo) }}" onsubmit="return confirm('Hapus foto ini?');" class="mt-3">@csrf @method('DELETE')<button class="text-xs font-semibold text-red-600">Hapus foto</button></form>
                        </div>
                    @endforeach
                </div>
            </div>

    </div>

</x-app-layout>
