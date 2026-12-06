<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="arc-eyebrow">Konteks proyek</p>
                <h1 class="text-2xl font-bold text-[#142D50]">Pilih Proyek</h1>
                <p class="mt-1 text-sm text-[#68758A]">{{ $targetDefinition['description'] }}</p>
            </div>
            <span class="arc-status arc-status--info">{{ $targetDefinition['label'] }}</span>
        </div>
    </x-slot>

    <div class="space-y-6 px-4 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('project-selection.index', $target) }}" class="grid gap-3 rounded-2xl border border-[#E2E7EF] bg-white p-4 shadow-sm md:grid-cols-[1fr_180px_180px_auto]">
            <label class="relative block">
                <span class="sr-only">Cari proyek</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau kode proyek..." class="w-full rounded-xl border-[#E2E7EF] ps-4 text-sm focus:border-[#2864D9] focus:ring-[#2864D9]/20">
            </label>
            <select name="year" class="rounded-xl border-[#E2E7EF] text-sm focus:border-[#2864D9] focus:ring-[#2864D9]/20">
                <option value="">Semua tahun</option>
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected((string) ($filters['year'] ?? '') === (string) $year)>{{ $year }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border-[#E2E7EF] text-sm focus:border-[#2864D9] focus:ring-[#2864D9]/20">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
            <button class="arc-button arc-button--primary" type="submit">Terapkan</button>
        </form>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($projects as $proyek)
                <article class="overflow-hidden rounded-2xl border border-[#E2E7EF] bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    @if ($proyek->cover_image_path)
                        <img src="{{ asset('storage/'.$proyek->cover_image_path) }}" alt="Foto {{ $proyek->nama_proyek }}" class="h-40 w-full object-cover">
                    @else
                        <div class="flex h-40 items-center justify-center bg-[#EAF1FF] text-[#2864D9]" aria-label="Foto proyek belum tersedia">
                            <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-7h6v7M9 10h.01M15 10h.01M9 13h.01M15 13h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </div>
                    @endif
                    <div class="space-y-4 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="truncate font-bold text-[#17243A]">{{ $proyek->nama_proyek }}</h2>
                                <p class="mt-1 text-xs text-[#68758A]">{{ $proyek->kode_proyek }} · {{ $proyek->tanggal_mulai?->format('Y') ?? 'Tahun belum ditentukan' }}</p>
                            </div>
                            <span class="arc-status arc-status--info shrink-0">{{ $proyek->status ?: 'Belum diatur' }}</span>
                        </div>
                        <p class="text-sm text-[#68758A]">{{ $proyek->lokasi ?: 'Lokasi belum diatur' }}</p>
                        <a href="{{ route('project-selection.open', [$target, $proyek]) }}" class="arc-button arc-button--primary w-full justify-center">Buka Proyek</a>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-12 text-center text-sm text-[#68758A] md:col-span-2 xl:col-span-3">Tidak ada proyek yang sesuai dengan filter.</div>
            @endforelse
        </div>

        @if ($projects->hasPages())
            <div>{{ $projects->links() }}</div>
        @endif
    </div>
</x-app-layout>
