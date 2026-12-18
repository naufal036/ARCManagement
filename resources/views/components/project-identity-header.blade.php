@props([
    'proyek',
    'activeTab' => 'overview',
    'projectTypeAvailable' => true,
])

@php
    $isFieldSupervisor = auth()->user()?->role?->name === 'Pengawas Lapangan';
    $tabs = [
        ['key' => 'overview', 'label' => 'Ringkasan', 'route' => 'proyek.show', 'parameters' => $proyek],
        ...($isFieldSupervisor ? [] : [['key' => 'rab', 'label' => 'RAB', 'route' => 'project-rab.show', 'parameters' => $proyek]]),
        ['key' => 'schedule', 'label' => 'Jadwal Kegiatan', 'route' => 'project-schedule.show', 'parameters' => $proyek],
        ...($isFieldSupervisor ? [] : [['key' => 'documents', 'label' => 'Dokumen', 'route' => 'dokumen-proyek.index', 'parameters' => ['proyek_id' => $proyek->id]]]),
        ['key' => 'progress', 'label' => 'Progress', 'route' => 'progress-proyek.index', 'parameters' => ['project_id' => $proyek->id]],
        ['key' => 'team', 'label' => 'Tim', 'route' => 'project-assignment.index', 'parameters' => ['project_id' => $proyek->id]],
        ...($isFieldSupervisor ? [] : [['key' => 'contracts', 'label' => 'Kontrak', 'route' => 'contract.index', 'parameters' => ['project_id' => $proyek->id]]]),
        ['key' => 'reports', 'label' => 'Laporan Pengawasan', 'route' => 'laporan-pengawasan.index', 'parameters' => ['project_id' => $proyek->id]],
        ['key' => 'photos', 'label' => 'Foto Dokumentasi', 'route' => 'weekly-documentation.index', 'parameters' => ['project_id' => $proyek->id]],
    ];

    $canViewProjectTab = static function (string $key) use ($proyek): bool {
        return match ($key) {
            'team' => auth()->user()?->can('viewAny', \App\Models\ProjectAssignment::class) ?? false,
            'contracts' => auth()->user()?->can('viewAny', \App\Models\Contract::class) ?? false,
            'reports' => auth()->user()?->can('viewAny', \App\Models\LaporanPengawasan::class) ?? false,
            default => auth()->user()?->can('view', $proyek) ?? false,
        };
    };

    $statusClass = match (strtolower((string) $proyek->status)) {
        'selesai', 'completed' => 'arc-status--success',
        'batal', 'cancelled' => 'arc-status--danger',
        'tertunda', 'pending' => 'arc-status--warning',
        default => 'arc-status--info',
    };
@endphp

<section class="arc-project-header" aria-label="Identitas proyek">
    <div class="arc-project-header__main">
        <div class="arc-project-header__identity">
            @if ($proyek->cover_image_path)
                <img src="{{ asset('storage/'.$proyek->cover_image_path) }}" alt="Foto {{ $proyek->nama_proyek }}" class="arc-project-header__image">
            @else
                <div class="arc-project-header__placeholder" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-7h6v7M9 10h.01M15 10h.01M9 13h.01M15 13h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </div>
            @endif
            <div class="min-w-0">
                <div class="arc-eyebrow">Project identity</div>
                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <h1 class="arc-project-header__title">{{ $proyek->nama_proyek }}</h1>
                    <span class="arc-status {{ $statusClass }}">{{ $proyek->status }}</span>
                </div>
                <div class="arc-project-header__meta">
                    <span>{{ $proyek->kode_proyek }}</span>
                    <span aria-hidden="true">•</span>
                    <span>{{ $proyek->tanggal_mulai?->format('Y') ?? 'Tahun belum ditentukan' }}</span>
                    <span aria-hidden="true">•</span>
                    <span>{{ $proyek->lokasi ?: 'Kabupaten/Kota belum diatur' }}</span>
                    <span aria-hidden="true">•</span>
                    <span>{{ $proyek->klien?->nama_klien ?? 'Klien belum diatur' }}</span>
                </div>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs text-[#68758A]"><span><strong class="font-semibold text-[#17243A]">Nilai kontrak:</strong> {{ $proyek->nilai_kontrak !== null ? 'Rp '.number_format((float) $proyek->nilai_kontrak, 0, ',', '.') : 'Belum diatur' }}</span><span><strong class="font-semibold text-[#17243A]">Durasi:</strong> {{ $proyek->tanggal_mulai && $proyek->tanggal_selesai ? ($proyek->tanggal_mulai->diffInDays($proyek->tanggal_selesai) + 1).' hari' : ($proyek->waktu_pengerjaan ? $proyek->waktu_pengerjaan.' hari' : 'Belum diatur') }}</span></div>
            </div>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            @can('update', $proyek)
                <a href="{{ route('proyek.edit', $proyek) }}" class="arc-button arc-button--secondary">Edit proyek</a>
            @endcan
            <a href="{{ route('proyek.index') }}" class="arc-button arc-button--ghost">Kembali</a>
        </div>
    </div>

    <nav class="arc-project-tabs" aria-label="Navigasi proyek">
        @foreach ($tabs as $tab)
            @if (Route::has($tab['route']) && $canViewProjectTab($tab['key']))
                <a href="{{ route($tab['route'], $tab['parameters']) }}" class="arc-project-tab {{ $activeTab === $tab['key'] ? 'arc-project-tab--active' : '' }}" @if ($activeTab === $tab['key']) aria-current="page" @endif>
                    {{ $tab['label'] }}
                </a>
            @endif
        @endforeach
    </nav>
</section>
