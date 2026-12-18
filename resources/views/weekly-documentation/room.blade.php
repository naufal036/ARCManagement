<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">{{ $weekly->proyek->nama_proyek }} · Minggu {{ $weekly->week_number }}</p>
                <h2 class="text-2xl font-bold text-[#112250]">{{ $room->name }}</h2>
            </div>
            <a href="{{ route('weekly-documentation.show', $weekly) }}" class="inline-flex items-center justify-center rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#112250] transition hover:bg-[#F8FAFC]">
                &larr; Kembali ke Daftar Ruangan
            </a>
        </div>
    </x-slot>

    @php
        $uploadedCount = $room->uploadedPhotosCount();
        $status = $room->statusLabel();
        $badgeClasses = match ($status) {
            'Lengkap' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'Belum Lengkap' => 'border-amber-200 bg-amber-50 text-amber-700',
            default => 'border-slate-200 bg-slate-50 text-slate-600',
        };
    @endphp

    <div class="space-y-6 px-4 py-6 sm:px-6">
        <x-project-identity-header :proyek="$weekly->proyek" active-tab="photos" :project-type-available="false" />

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Dokumentasi Ruangan</p>
                <h3 class="mt-0.5 text-lg font-bold text-[#112250]">{{ $room->name }} — Minggu {{ $weekly->week_number }}</h3>
                <p class="mt-1 text-sm text-[#64748B]">Tersedia tepat 4 slot foto dokumentasi untuk ruangan ini.</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $badgeClasses }}">{{ $status }} ({{ $uploadedCount }} / 4)</span>
            </div>
        </section>

        @if ($canEdit)
            <form method="POST" action="{{ route('weekly-documentation.photos.update', $weekly) }}" enctype="multipart/form-data" class="space-y-5" data-submit-lock>
                @csrf
        @endif
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach ($slots as $index => $photo)
                        <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <h4 class="font-bold text-[#112250]">Foto {{ $photo->slot_index ?? ($index + 1) }}</h4>
                                @if ($photo->path)
                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('weekly-documentation.photos.view', $photo) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-[#112250] hover:underline">Lihat</a>
                                        <a href="{{ route('weekly-documentation.photos.download', $photo) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Unduh</a>
                                    </div>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-500">Belum diunggah</span>
                                @endif
                            </div>

                            @if ($photo->path)
                                <a href="{{ route('weekly-documentation.photos.view', $photo) }}" target="_blank" rel="noopener" class="mb-4 block overflow-hidden rounded-xl border border-[#E3E8EF]">
                                    <img src="{{ route('weekly-documentation.photos.view', $photo) }}" alt="{{ $photo->description ?: 'Foto '.($photo->slot_index ?? ($index + 1)) }}" class="h-52 w-full object-cover transition hover:scale-[1.02]">
                                </a>
                            @else
                                <div class="mb-4 flex h-52 items-center justify-center rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] text-xs text-[#64748B]">
                                    Belum ada foto pada slot ini
                                </div>
                            @endif

                            @if ($canEdit)
                                <div class="space-y-3">
                                    <div>
                                        <label for="slot-image-{{ $photo->id }}" class="mb-1 block text-xs font-semibold text-[#43546A]">
                                            {{ $photo->path ? 'Ganti Foto' : 'Unggah Foto' }}
                                        </label>
                                        <input id="slot-image-{{ $photo->id }}" type="file" name="photos[{{ $photo->id }}][image]" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-[#D7E0EA] p-2 text-xs text-[#43546A]">
                                    </div>
                                    <div>
                                        <label for="slot-desc-{{ $photo->id }}" class="mb-1 block text-xs font-semibold text-[#43546A]">Keterangan Foto</label>
                                        <input id="slot-desc-{{ $photo->id }}" type="text" name="photos[{{ $photo->id }}][description]" value="{{ $photo->description }}" maxlength="255" placeholder="Keterangan pekerjaan pada {{ $room->name }}" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#112250] focus:border-[#112250] focus:ring-[#E0C58F]">
                                    </div>
                                </div>
                            @else
                                <p class="text-sm text-[#43546A]">{{ $photo->description ?: 'Tanpa keterangan' }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>

        @if ($canEdit)
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#112250] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E3A78]">
                        Simpan Foto Ruangan
                    </button>
                </div>
            </form>

            @if ($slots->contains(fn ($slot) => filled($slot->path)))
                <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                    <h4 class="text-sm font-bold text-[#112250]">Hapus Foto Per Slot</h4>
                    <div class="mt-3 flex flex-wrap gap-3">
                        @foreach ($slots as $index => $photo)
                            @if ($photo->path)
                                <form method="POST" action="{{ route('weekly-documentation.photos.destroy', $photo) }}" onsubmit="return confirm('Hapus Foto {{ $photo->slot_index ?? ($index + 1) }} dari {{ $room->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                        Hapus Foto {{ $photo->slot_index ?? ($index + 1) }}
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>
</x-app-layout>
