<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">{{ $weekly->proyek->nama_proyek }}</p>
                <h2 class="text-2xl font-bold text-[#112250]">Minggu {{ $weekly->week_number }} — Daftar Ruangan</h2>
            </div>
            <a href="{{ route('weekly-documentation.index', ['project_id' => $weekly->proyek_id]) }}" class="inline-flex items-center justify-center rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#112250] transition hover:bg-[#F8FAFC]">
                &larr; Kembali ke Daftar Minggu
            </a>
        </div>
    </x-slot>

    @php
        $canEdit = auth()->user()?->role?->name !== 'Direktur';
        $rooms = $weekly->relationLoaded('rooms') ? $weekly->rooms : collect();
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

        @if ($canEdit)
            <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h3 class="text-base font-bold text-[#112250]">Tambah Ruangan Dokumentasi</h3>
                        <p class="mt-1 text-sm text-[#64748B]">Setiap ruangan memiliki maksimal 4 slot foto dokumentasi untuk Minggu {{ $weekly->week_number }}.</p>
                    </div>
                    <form method="POST" action="{{ route('weekly-documentation.rooms.store', $weekly) }}" class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                        @csrf
                        <input
                            type="text"
                            name="name"
                            required
                            maxlength="150"
                            value="{{ old('name') }}"
                            placeholder="Contoh: Ruang Guru, Kamar Mandi Pria"
                            aria-label="Nama ruangan baru"
                            class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#112250] focus:border-[#112250] focus:ring-[#E0C58F] sm:w-72"
                        >
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#112250] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1E3A78]">
                            + Tambah Ruangan
                        </button>
                    </form>
                </div>
            </section>
        @endif

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-[#112250]">Ruangan pada Minggu {{ $weekly->week_number }}</h3>
                    <p class="text-sm text-[#64748B]">Pilih ruangan untuk melihat, mengunggah, mengganti, atau mengunduh maksimal 4 foto dokumentasi.</p>
                </div>
                <span class="rounded-full bg-[#F5F0E9] px-3 py-1 text-xs font-semibold text-[#112250]">{{ $rooms->count() }} ruangan</span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($rooms as $room)
                    @php
                        $uploadedCount = $room->uploadedPhotosCount();
                        $status = $room->statusLabel();
                        $badgeClasses = match ($status) {
                            'Lengkap' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                            'Belum Lengkap' => 'border-amber-200 bg-amber-50 text-amber-700',
                            default => 'border-slate-200 bg-slate-50 text-slate-600',
                        };
                    @endphp
                    <article class="flex flex-col justify-between rounded-2xl border border-[#E3E8EF] bg-[#FFFCF8] p-5 transition hover:border-[#112250] hover:bg-white hover:shadow-sm">
                        <a href="{{ route('weekly-documentation.rooms.show', [$weekly, $room]) }}" class="block">
                            <div class="flex items-start justify-between gap-2">
                                <h4 class="text-base font-bold text-[#112250]">{{ $room->name }}</h4>
                                <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClasses }}">{{ $status }}</span>
                            </div>
                            <p class="mt-2 text-sm font-medium text-[#3C5070]">{{ $uploadedCount }} / 4 foto terunggah</p>
                            <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-[#E2E7EF]">
                                <div class="h-full rounded-full bg-[#112250]" style="width: {{ min(100, $uploadedCount * 25) }}%"></div>
                            </div>
                        </a>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[#E2E7EF] pt-3">
                            <a href="{{ route('weekly-documentation.rooms.show', [$weekly, $room]) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                                Buka 4 Slot Foto &rarr;
                            </a>
                            @if ($canEdit)
                                <div class="flex items-center gap-2">
                                    <details class="relative">
                                        <summary class="cursor-pointer text-xs font-semibold text-[#64748B] hover:text-[#112250]">Ubah nama</summary>
                                        <form method="POST" action="{{ route('weekly-documentation.rooms.update', [$weekly, $room]) }}" class="mt-2 flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="name" value="{{ $room->name }}" required maxlength="150" class="w-40 rounded-lg border-[#D7E0EA] px-2 py-1 text-xs">
                                            <button type="submit" class="rounded-lg bg-[#112250] px-2.5 py-1 text-xs font-semibold text-white">Simpan</button>
                                        </form>
                                    </details>
                                    @if ($uploadedCount === 0)
                                        <form method="POST" action="{{ route('weekly-documentation.rooms.destroy', [$weekly, $room]) }}" onsubmit="return confirm('Hapus ruangan {{ $room->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-10 text-center text-sm text-[#64748B] sm:col-span-2 lg:col-span-3">
                        Belum ada ruangan pada Minggu {{ $weekly->week_number }}. Tambahkan ruangan di atas untuk mulai mengunggah 4 foto dokumentasi per ruangan.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
