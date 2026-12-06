@php
    $currentRole = Auth::user()?->role?->name;
    $roleCanView = static function (string $label) use ($currentRole): bool {
        return match ($label) {
            'Team & Penugasan Proyek', 'Team & Project Assignment' => in_array($currentRole, ['Admin', 'Direktur', 'Staff Administrasi', 'Staf Teknis', 'Pengawas Lapangan'], true),
            'Kontrak', 'Contracts' => in_array($currentRole, ['Admin', 'Direktur', 'Staff Administrasi'], true),
            'Laporan Pengawasan' => in_array($currentRole, ['Admin', 'Direktur', 'Pengawas Lapangan'], true),
            'Client', 'Clients', 'Jenis Pekerjaan' => in_array($currentRole, ['Admin', 'Direktur', 'Staff Administrasi'], true),
            'Manajemen Pengguna' => $currentRole === 'Admin',
            'Pengaturan Sistem' => in_array($currentRole, ['Admin', 'Direktur'], true),
            default => true,
        };
    };

    $navigationGroups = [
        [
            'label' => 'RUANG KERJA',
            'items' => [
                ['label' => 'Beranda', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'M3 3h7v7H3z M14 3h7v7h-7z M14 14h7v7h-7z M3 14h7v7H3z'],
                ['label' => 'Proyek', 'route' => 'proyek.index', 'active' => 'proyek.*', 'icon' => 'M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'],
                ['label' => 'Laporan Arsip Dokumen', 'route' => 'laporan-arsip-dokumen.index', 'active' => 'laporan-arsip-dokumen.*', 'icon' => 'M6 3h8l4 4v14H6z M14 3v5h5 M9 13h6 M9 17h4'],
                ['label' => 'Progres', 'route' => 'progress-proyek.index', 'active' => 'progress-proyek.*', 'icon' => 'M3 3v18h18 M7 14l4-4 4 3 6-7'],
                ['label' => 'Laporan', 'route' => 'reports.index', 'active' => 'reports.*', 'icon' => 'M4 4h16v16H4z M8 8h8 M8 12h5 M8 16h8'],
                ['label' => 'Foto Dokumentasi', 'route' => 'weekly-documentation.index', 'active' => 'weekly-documentation.*', 'icon' => 'M4 5h16v14H4z M8 14l2-2 2 2 3-4 3 4 M8 9h.01'],
                ['label' => 'Laporan Pengawasan', 'route' => 'laporan-pengawasan.index', 'active' => 'laporan-pengawasan.*', 'icon' => 'M5 4h14v16H5z M8 8h8 M8 12h8 M8 16h5'],
                ['label' => 'Pengaturan', 'route' => 'profile.edit', 'active' => 'profile.*', 'icon' => 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.8 1.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5v.2h-2.5v-.2a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1-1.8-1.8.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H6.5v-2.5h.2a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1 1.8-1.8.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.5V4h2.5v.2a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1 1.8 1.8-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.5 1h.2v2.5h-.2a1.7 1.7 0 0 0-1.5 1z'],
            ],
        ],
        [
            'label' => 'ADMINISTRASI DATA',
            'items' => [
                ['label' => 'Klien', 'route' => 'klien.index', 'active' => 'klien.*', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M20 8v6 M23 11h-6'],
                ['label' => 'Jenis Pekerjaan', 'route' => 'jenis-pekerjaan.index', 'active' => 'jenis-pekerjaan.*', 'icon' => 'M4 4h16v16H4z M8 8h8 M8 12h8 M8 16h5'],
            ],
        ],
        [
            'label' => 'TIM & PENUGASAN PROYEK',
            'items' => [
                ['label' => 'Penugasan Tim', 'route' => 'project-assignment.index', 'active' => 'project-assignment.*', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M17 11h4 M19 9v4'],
                ['label' => 'Tugas Proyek', 'route' => 'project-task.index', 'active' => 'project-task.*', 'icon' => 'M9 6h11 M9 12h11 M9 18h11 M4 6h.01 M4 12h.01 M4 18h.01'],
            ],
        ],
        [
            'label' => 'Operasi Proyek',
            'items' => [
                ['label' => 'Kontrak', 'route' => 'contract.index', 'active' => 'contract.*', 'icon' => 'M6 3h9l3 3v15H6z M15 3v4h4 M9 12h6 M9 16h6'],
            ],
        ],
        [
            'label' => 'MANAJEMEN DOKUMEN',
            'items' => [
                ['label' => 'Laporan Arsip Dokumen', 'route' => 'laporan-arsip-dokumen.index', 'active' => 'laporan-arsip-dokumen.*', 'icon' => 'M4 4h16v16H4z M8 8h8 M8 12h5 M8 16h8'],
            ],
        ],
    ];

    // Menu khusus Admin (cukup 1 blok)
    if (Auth::user()?->role && Auth::user()->role->name === 'Admin') {
        $navigationGroups[] = [
            'label' => 'Administrasi',
            'items' => [
                [
                    'label' => 'Manajemen Pengguna',
                    'route' => 'users.index',
                    'active' => 'users.*',
                    'icon' =>
                        'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2 M9 7a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M23 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75',
                ],
                [
                    'label' => 'Pengaturan Sistem',
                    'route' => 'settings.index',
                    'active' => 'settings.*',
                    'icon' =>
                        'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.6 2.8-.2-.1a1.7 1.7 0 0 0-1.8.2l-.2.1h-3.2l-.1-.2a1.7 1.7 0 0 0-1.5-1l-.2-.1-1.6-2.8.1-.2a1.7 1.7 0 0 0-.3-1.8l-.1-.2v-3.2l.2-.1a1.7 1.7 0 0 0 1-1.5l.1-.2 2.8-1.6.2.1a1.7 1.7 0 0 0 1.8-.3l.2-.1h3.2l.1.2a1.7 1.7 0 0 0 1.5 1l.2.1 1.6 2.8-.1.2a1.7 1.7 0 0 0 .3 1.8l.1.2v3.2l-.2.1a1.7 1.7 0 0 0-1 1.5z',
                ],
            ],
        ];
    }
@endphp

<div
    x-show="mobileNavOpen"
    x-cloak
    @click="mobileNavOpen = false"
    class="fixed inset-0 z-40 bg-[#172B4D]/60 lg:hidden"
    aria-hidden="true"
></div>

<aside
    id="app-sidebar"
    class="app-sidebar fixed inset-y-0 start-0 z-50 flex h-screen flex-col border-e border-white/10 bg-[#172B4D] text-white shadow-xl transition-[width,transform] duration-200 ease-out"
    :class="(mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0') + (sidebarCollapsed ? ' app-sidebar--collapsed' : '')"
    x-data="{ planningOpen: {{ request()->routeIs('project-rab.*', 'project-schedule.*', 'progress-proyek.*', 'dokumen-proyek.*') || (request()->routeIs('project-selection.*') && in_array(request('target'), ['rab', 'jadwal-kegiatan', 'progress-perencanaan', 'dokumen'], true)) ? 'true' : 'false' }}, supervisionOpen: {{ request()->routeIs('laporan-pengawasan.*', 'weekly-documentation.*') || (request()->routeIs('project-selection.*') && in_array(request('target'), ['laporan-pengawasan', 'progress-pengawasan', 'foto-dokumentasi'], true)) ? 'true' : 'false' }} }"
    aria-label="Navigasi utama"
>
    <div class="flex h-[80px] shrink-0 items-center justify-between border-b border-white/10 px-5">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" aria-label="ARC Management Dashboard">
            @if (file_exists(public_path('images/logo1.png')))
                <img src="{{ asset('images/logo1.png') }}" alt="Logo ARC Management" class="h-10 w-10 shrink-0 rounded-xl object-contain">
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#2563EB] text-xs font-bold tracking-wide text-white">ARC</span>
            @endif
            <span x-show="!sidebarCollapsed" x-cloak class="min-w-0">
                <span class="block truncate text-sm font-bold tracking-wide">
                    {{ \App\Models\SystemConfig::where('config_key', 'app_name')->value('config_value') ?? 'ARC MANAGEMENT' }}
                </span>
                <span class="mt-0.5 block truncate text-[10px] uppercase tracking-[0.12em] text-slate-300">CONSTRUCTION PROJECT MANAGEMENT</span>
            </span>
        </a>
        <button type="button" @click="mobileNavOpen = false"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-300 hover:bg-white/10 hover:text-white lg:hidden"
            aria-label="Tutup navigasi">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round">
                <path d="m18 6-12 12M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="min-h-0 flex-1 space-y-7 overflow-y-auto px-3 py-6">
        @php
            $linkClass = 'flex min-h-11 items-center gap-3 rounded-xl border-s-2 px-3 text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#93C5FD]';
            $activeClass = 'border-[#60A5FA] bg-[#2563EB] text-white shadow-lg shadow-[#172B4D]/20';
            $idleClass = 'border-transparent text-slate-300 hover:bg-white/10 hover:text-white';
            $planningActive = request()->routeIs('project-rab.*', 'project-schedule.*', 'progress-proyek.*', 'dokumen-proyek.*') || (request()->routeIs('project-selection.*') && in_array(request('target'), ['rab', 'jadwal-kegiatan', 'progress-perencanaan', 'dokumen'], true));
            $supervisionActive = request()->routeIs('laporan-pengawasan.*', 'weekly-documentation.*') || (request()->routeIs('project-selection.*') && in_array(request('target'), ['laporan-pengawasan', 'progress-pengawasan', 'foto-dokumentasi'], true));
        @endphp
        <section aria-label="MAIN NAVIGATION">
            <p x-show="!sidebarCollapsed" x-cloak class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">MAIN NAVIGATION</p>
            <div class="space-y-1.5">
                @foreach ([['Dashboard', 'dashboard', 'dashboard', 'M3 3h7v7H3z M14 3h7v7h-7z M14 14h7v7h-7z M3 14h7v7H3z'], ['Projects', 'proyek.index', 'proyek.*', 'M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'], ['Client', 'klien.index', 'klien.*', 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M20 8v6 M23 11h-6'], ['Jenis Pekerjaan', 'jenis-pekerjaan.index', 'jenis-pekerjaan.*', 'M4 4h16v16H4z M8 8h8 M8 12h8 M8 16h5'], ['Aktivitas', 'reports.index', 'reports.*', 'M4 4h16v16H4z M8 8h8 M8 12h5 M8 16h8']] as $item)
                    @if ($roleCanView($item[0]) && Route::has($item[1]))
                        @php $isActive = request()->routeIs($item[2]); @endphp
                        <a href="{{ route($item[1]) }}" @if ($isActive) aria-current="page" @endif :title="sidebarCollapsed ? '{{ $item[0] }}' : null" class="{{ $linkClass }} {{ $isActive ? $activeClass : $idleClass }}" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'"><svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $item[3] }}" /></svg><span x-show="!sidebarCollapsed" x-cloak class="truncate">{{ $item[0] }}</span></a>
                    @endif
                @endforeach
            </div>
        </section>

        <section aria-label="PERENCANAAN" class="mt-7">
            <button type="button" @click="sidebarCollapsed = false; planningOpen = !planningOpen" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold {{ $planningActive ? 'bg-white/10 text-white' : 'text-slate-200 hover:bg-white/10' }}" :title="sidebarCollapsed ? 'Perencanaan' : null"><svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 5h16M4 12h10M4 19h16" stroke-linecap="round" /></svg><span x-show="!sidebarCollapsed" x-cloak class="flex-1 text-left">PERENCANAAN</span><svg x-show="!sidebarCollapsed" x-cloak class="h-4 w-4 transition-transform" :class="planningOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6" /></svg></button>
            <div x-show="planningOpen && !sidebarCollapsed" x-cloak class="mt-1 space-y-1 ps-5">
                @foreach ([['RAB', 'rab'], ['Jadwal Kegiatan', 'jadwal-kegiatan'], ['Progress', 'progress-perencanaan'], ['Dokumen', 'dokumen']] as $item)
                    @php $isActive = request()->routeIs('project-'.$item[1].'.*') || (request()->routeIs('project-selection.*') && request('target') === $item[1]) || ($item[1] === 'progress-perencanaan' && request()->routeIs('progress-proyek.*')) || ($item[1] === 'dokumen' && request()->routeIs('dokumen-proyek.*')); @endphp
                    <a href="{{ route('project-selection.index', $item[1]) }}" class="block rounded-lg px-3 py-2 text-sm {{ $isActive ? 'bg-[#2864D9] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">{{ $item[0] }}</a>
                @endforeach
            </div>
        </section>

        <section aria-label="PENGAWASAN" class="mt-7">
            <button type="button" @click="sidebarCollapsed = false; supervisionOpen = !supervisionOpen" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold {{ $supervisionActive ? 'bg-white/10 text-white' : 'text-slate-200 hover:bg-white/10' }}" :title="sidebarCollapsed ? 'Pengawasan' : null"><svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 5h16M4 12h10M4 19h16" stroke-linecap="round" /></svg><span x-show="!sidebarCollapsed" x-cloak class="flex-1 text-left">PENGAWASAN</span><svg x-show="!sidebarCollapsed" x-cloak class="h-4 w-4 transition-transform" :class="supervisionOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6" /></svg></button>
            <div x-show="supervisionOpen && !sidebarCollapsed" x-cloak class="mt-1 space-y-1 ps-5">
                @foreach ([['Laporan Pengawasan', 'laporan-pengawasan'], ['Progress', 'progress-pengawasan'], ['Foto Dokumentasi', 'foto-dokumentasi']] as $item)
                    @php $isActive = ($item[1] === 'laporan-pengawasan' && request()->routeIs('laporan-pengawasan.*')) || ($item[1] === 'foto-dokumentasi' && request()->routeIs('weekly-documentation.*')) || (request()->routeIs('project-selection.*') && request('target') === $item[1]); @endphp
                    @if ($roleCanView($item[0]))<a href="{{ route('project-selection.index', $item[1]) }}" class="block rounded-lg px-3 py-2 text-sm {{ $isActive ? 'bg-[#2864D9] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">{{ $item[0] }}</a>@endif
                @endforeach
            </div>
        </section>

        <section aria-label="OTHER MANAGEMENT" class="mt-7">
            <p x-show="!sidebarCollapsed" x-cloak class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">OTHER MANAGEMENT</p>
            <div class="space-y-1.5">
                @foreach ([['Team & Penugasan Proyek', 'project-assignment.index', 'project-assignment.*', 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M17 11h4 M19 9v4'], ['Profile Pribadi', 'profile.edit', 'profile.*', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M4 21a8 8 0 0 1 16 0'], ['Kontrak', 'contract.index', 'contract.*', 'M6 3h9l3 3v15H6z M15 3v4h4 M9 12h6'], ['Laporan Arsip Dokumen', 'laporan-arsip-dokumen.index', 'laporan-arsip-dokumen.*', 'M4 4h16v16H4z M8 8h8 M8 12h5 M8 16h8'], ['Manajemen Pengguna', 'users.index', 'users.*', 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2 M9 7a4 4 0 1 0-8 0 4 4 0 0 0 0 8'], ['Pengaturan Sistem', 'settings.index', 'settings.*', 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z']] as $item)
                    @if ($roleCanView($item[0]) && Route::has($item[1])) @php $isActive = request()->routeIs($item[2]); @endphp<a href="{{ route($item[1]) }}" @if ($isActive) aria-current="page" @endif class="{{ $linkClass }} {{ $isActive ? $activeClass : $idleClass }}" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'"><svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $item[3] }}" /></svg><span x-show="!sidebarCollapsed" x-cloak class="truncate">{{ $item[0] }}</span></a>@endif
                @endforeach
            </div>
        </section>
    </nav>

    <div class="shrink-0 border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2" :class="sidebarCollapsed ? 'justify-center' : ''">
            @if (Auth::user()->avatar)
                <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Foto Profil"
                    class="h-9 w-9 shrink-0 rounded-full object-cover">
            @else
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#2A6F97] text-sm font-semibold text-white">
                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                </span>
            @endif
            <div x-show="!sidebarCollapsed" x-cloak class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-white">{{ Auth::user()->name }}</p>
                <p class="truncate text-xs text-slate-400">{{ Auth::user()->email }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit"
                class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#14B8A6]"
                :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak>{{ __('Keluar') }}</span>
            </button>
        </form>
    </div>
</aside>

<header class="app-topbar sticky top-0 z-30 flex h-[80px] items-center justify-between gap-4 border-b border-[#E2E8F0] bg-white px-4 sm:px-6 lg:px-8" :class="sidebarCollapsed ? 'app-topbar--collapsed' : ''">
    <div class="flex min-w-0 flex-1 items-center gap-3">
        <button type="button" @click="sidebarCollapsed = !sidebarCollapsed"
            class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl text-[#5B6B80] transition hover:bg-[#F5F8FA] hover:text-[#0A2342] focus:outline-none focus:ring-2 focus:ring-[#14B8A6] lg:inline-flex"
            :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'" :aria-expanded="!sidebarCollapsed">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round">
                <path d="M4 5h16M4 12h16M4 19h16M9 5v14" />
            </svg>
        </button>
        <button type="button" @click="mobileNavOpen = true"
            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#E3E8EF] text-[#0A2342] lg:hidden"
            aria-label="Buka navigasi" aria-controls="app-sidebar">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round">
                <path d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <a href="{{ route('dashboard') }}" class="hidden items-center gap-2.5 lg:flex"
            aria-label="ARCManagement Dashboard">
            @if (file_exists(public_path('images/logo1.png')))
                <img src="{{ asset('images/logo1.png') }}" alt="Logo ARCManagement" class="h-9 w-9 shrink-0 rounded-lg object-contain">
            @else
                <span
                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#0A2342] text-xs font-bold text-white">ARC</span>
            @endif
            <span class="text-sm font-bold tracking-wide text-[#0A2342]">ARCManagement</span>
        </a>
        <span class="hidden h-6 w-px bg-[#E3E8EF] lg:block"></span>
        <p class="hidden text-sm text-[#5B6B80] lg:block">Manajemen Konstruksi Terpadu</p>
    </div>

    <form method="GET" action="{{ route('proyek.index') }}" class="hidden min-w-0 flex-1 justify-center px-4 md:flex">
        <label for="global-project-search" class="sr-only">Cari proyek</label>
        <div class="relative w-full max-w-xl">
            <svg class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#68758A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
            <input id="global-project-search" type="search" name="search" placeholder="Cari proyek berdasarkan nama atau kode..." class="h-10 w-full rounded-xl border border-[#E2E7EF] bg-[#F8FAFC] ps-10 pe-4 text-sm text-[#17243A] placeholder:text-[#94A3B8] focus:border-[#2864D9] focus:bg-white focus:ring-4 focus:ring-[#2864D9]/10">
        </div>
    </form>

    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
        <x-dropdown align="right" width="48" contentClasses="py-1 bg-white ring-1 ring-[#E3E8EF] shadow-xl">
            <x-slot name="trigger">
                <button type="button"
                    class="flex min-h-11 items-center gap-2 rounded-xl px-2 text-start transition hover:bg-[#F5F8FA] focus:outline-none focus:ring-2 focus:ring-[#14B8A6] sm:gap-3 sm:px-3"
                    aria-label="Buka menu profil">
                    @if (Auth::user()->avatar)
                        <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Foto Profil"
                            class="h-9 w-9 shrink-0 rounded-full object-cover border border-[#E3E8EF]">
                    @else
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#E6F4F3] text-sm font-semibold text-[#0A2342]">
                            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                        </span>
                    @endif
                    <span class="hidden min-w-0 text-start sm:block">
                        <span
                            class="block max-w-36 truncate text-sm font-semibold text-[#0F1B2D]">{{ Auth::user()->name }}</span>
                        <span class="block text-xs text-[#5B6B80]">{{ Auth::user()->role->name ?? 'Pengguna' }}</span>
                    </span>
                    <svg class="hidden h-4 w-4 text-[#5B6B80] sm:block" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="m7 10 5 5 5-5" />
                    </svg>
                </button>
            </x-slot>
            <x-slot name="content">
                <x-dropdown-link :href="route('profile.edit')">
                    {{ __('Profil') }}
                </x-dropdown-link>
                <x-dropdown-link :href="route('profile.edit') . '#update-password'">
                    {{ __('Ganti Password') }}
                </x-dropdown-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-dropdown-link :href="route('logout')"
                        onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Keluar') }}</x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</header>

<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-[#E3E8EF] bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(15,27,45,0.06)] backdrop-blur lg:hidden"
    aria-label="Navigasi mobile">
    @php
        $mobileNavigationItems = array_values(array_filter([
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'M3 3h7v7H3z M14 3h7v7h-7z M14 14h7v7h-7z M3 14h7v7H3z'],
            ['label' => 'Proyek', 'route' => 'proyek.index', 'active' => 'proyek.*', 'icon' => 'M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'],
            ['label' => 'Clients', 'route' => 'klien.index', 'active' => 'klien.*', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0-8 0 4 4 0 0 0 0 8 M20 8v6 M23 11h-6'],
            ['label' => 'Progress', 'route' => 'project-selection.index', 'parameters' => ['target' => 'progress-perencanaan'], 'active' => 'progress-proyek.*', 'icon' => 'M3 3v18h18 M7 14l4-4 4 3 6-7'],
        ], fn (array $item): bool => $roleCanView($item['label'])));
    @endphp
    @foreach ($mobileNavigationItems as $item)
        @php $isActive = request()->routeIs($item['active']); @endphp
        <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif
            class="flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium {{ $isActive ? 'text-[#0A2342]' : 'text-[#5B6B80]' }}">
            <svg class="h-5 w-5 {{ $isActive ? 'text-[#14B8A6]' : '' }}" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="{{ $item['icon'] }}" />
            </svg>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
