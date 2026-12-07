@php
    $currentRole = Auth::user()?->role?->name;
    $navigationConfig = config('navigation');
    $roleGroups = $navigationConfig['role_groups'];
    $roleCanView = static fn (string $access): bool => in_array($currentRole, $roleGroups[$access] ?? [], true);
    $itemIsActive = static function (array $item): bool {
        foreach ((array) ($item['active'] ?? []) as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }
        $target = $item['parameters']['target'] ?? null;

        return $target !== null && request()->routeIs('project-selection.index') && request()->route('target') === $target;
    };
    $primaryItems = array_values(array_filter($navigationConfig['primary'], fn (array $item): bool => $roleCanView($item['access'])));
    $navigationGroups = collect($navigationConfig['groups'])->map(fn (array $group): array => array_merge($group, [
        'items' => array_values(array_filter($group['items'], fn (array $item): bool => $roleCanView($item['access']))),
    ]))->filter(fn (array $group): bool => $group['items'] !== [])->all();
    $secondaryItems = array_values(array_filter($navigationConfig['secondary'], fn (array $item): bool => $roleCanView($item['access'])));
    $allNavigationItems = $primaryItems;
    foreach ($navigationGroups as $group) {
        $allNavigationItems = array_merge($allNavigationItems, $group['items']);
    }
    $mobileNavigationItems = array_slice(array_merge($allNavigationItems, $secondaryItems), 0, 4);
    $planningActive = collect($navigationGroups['planning']['items'] ?? [])->contains(fn (array $item): bool => $itemIsActive($item));
    $supervisionActive = collect($navigationGroups['supervision']['items'] ?? [])->contains(fn (array $item): bool => $itemIsActive($item));
    $linkClass = 'flex min-h-11 items-center gap-3 rounded-xl border-s-2 px-3 text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#93C5FD]';
    $activeClass = 'border-[#60A5FA] bg-[#2563EB] text-white shadow-lg shadow-[#172B4D]/20';
    $idleClass = 'border-transparent text-slate-300 hover:bg-white/10 hover:text-white';
@endphp

<div x-show="mobileNavOpen" x-cloak @click="mobileNavOpen = false" class="fixed inset-0 z-40 bg-[#172B4D]/60 lg:hidden" aria-hidden="true"></div>

<aside id="app-sidebar"
    class="app-sidebar fixed inset-y-0 start-0 z-50 flex h-screen flex-col border-e border-white/10 bg-[#172B4D] text-white shadow-xl transition-[width,transform] duration-200 ease-out"
    :class="(mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0') + (sidebarCollapsed ? ' app-sidebar--collapsed' : '')"
    x-data="{ planningOpen: localStorage.getItem('arc-sidebar-planning') === null ? {{ $planningActive ? 'true' : 'false' }} : localStorage.getItem('arc-sidebar-planning') === 'true', supervisionOpen: localStorage.getItem('arc-sidebar-supervision') === null ? {{ $supervisionActive ? 'true' : 'false' }} : localStorage.getItem('arc-sidebar-supervision') === 'true' }"
    aria-label="{{ __('Navigasi utama') }}">
    <div class="flex h-[80px] shrink-0 items-center justify-between border-b border-white/10 px-5">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" aria-label="ARCManagement Beranda">
            @if (file_exists(public_path('images/logo1.png')))
                <img src="{{ asset('images/logo1.png') }}" alt="Logo ARCManagement" class="h-10 w-10 shrink-0 rounded-xl object-contain">
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#2563EB] text-xs font-bold tracking-wide text-white">ARC</span>
            @endif
            <span x-show="!sidebarCollapsed" x-cloak class="min-w-0">
                <span class="block truncate text-sm font-bold tracking-wide">ARCManagement</span>
                <span class="mt-0.5 block truncate text-[10px] uppercase tracking-[0.12em] text-slate-300">{{ __('Manajemen Konstruksi Terpadu') }}</span>
            </span>
        </a>
        <button type="button" @click="mobileNavOpen = false" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-300 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup navigasi">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m18 6-12 12M6 6l12 12" /></svg>
        </button>
    </div>

    <nav class="min-h-0 flex-1 space-y-5 overflow-y-auto px-3 py-5">
        <section aria-label="{{ __('Navigasi utama') }}" class="space-y-1.5">
            @foreach ($primaryItems as $item)
                @php $isActive = $itemIsActive($item); @endphp
                @if (Route::has($item['route']))
                    <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif :title="sidebarCollapsed ? @js(__($item['label'])) : null" class="{{ $linkClass }} {{ $isActive ? $activeClass : $idleClass }}" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
                        <span x-show="!sidebarCollapsed" x-cloak class="truncate">{{ __($item['label']) }}</span>
                    </a>
                @endif
            @endforeach
        </section>

        @foreach ($navigationGroups as $groupKey => $group)
            @php $isPlanning = $groupKey === 'planning'; $isOpen = $isPlanning ? $planningActive : $supervisionActive; @endphp
            <section aria-label="{{ __($group['label']) }}">
                <button type="button" @click="sidebarCollapsed = false; {{ $isPlanning ? "planningOpen = !planningOpen; localStorage.setItem('arc-sidebar-planning', planningOpen)" : "supervisionOpen = !supervisionOpen; localStorage.setItem('arc-sidebar-supervision', supervisionOpen)" }}" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold {{ $isOpen ? 'bg-white/10 text-white' : 'text-slate-200 hover:bg-white/10' }}" :title="sidebarCollapsed ? @js(__($group['label'])) : null" :aria-expanded="{{ $isPlanning ? 'planningOpen' : 'supervisionOpen' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 5h16M4 12h10M4 19h16" stroke-linecap="round" /></svg>
                    <span x-show="!sidebarCollapsed" x-cloak class="flex-1 text-left">{{ __($group['label']) }}</span>
                    <svg x-show="!sidebarCollapsed" x-cloak class="h-4 w-4 transition-transform" :class="{{ $isPlanning ? 'planningOpen' : 'supervisionOpen' }} ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div x-show="{{ $isPlanning ? 'planningOpen' : 'supervisionOpen' }} && !sidebarCollapsed" x-cloak class="mt-1 space-y-1 ps-5">
                    @foreach ($group['items'] as $item)
                        @php $isActive = $itemIsActive($item); @endphp
                        @if (Route::has($item['route']))
                            <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif class="flex min-h-10 items-center gap-2 rounded-lg px-3 py-2 text-sm {{ $isActive ? 'bg-[#2864D9] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
                                {{ __($item['label']) }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach

        <section aria-label="{{ __('Menu lainnya') }}" class="space-y-1.5">
            @foreach ($secondaryItems as $item)
                @php $isActive = $itemIsActive($item); @endphp
                @if (Route::has($item['route']))
                    <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif :title="sidebarCollapsed ? @js(__($item['label'])) : null" class="{{ $linkClass }} {{ $isActive ? $activeClass : $idleClass }}" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
                        <span x-show="!sidebarCollapsed" x-cloak class="truncate">{{ __($item['label']) }}</span>
                    </a>
                @endif
            @endforeach
        </section>
    </nav>

    <div class="shrink-0 border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2" :class="sidebarCollapsed ? 'justify-center' : ''">
            @if (Auth::user()->avatar)
                <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Foto Profil" class="h-9 w-9 shrink-0 rounded-full object-cover">
            @else
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#2A6F97] text-sm font-semibold text-white">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</span>
            @endif
            <div x-show="!sidebarCollapsed" x-cloak class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-white">{{ Auth::user()->name }}</p>
                <p class="truncate text-xs text-slate-400">{{ Auth::user()->email }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#93C5FD]" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg>
                <span x-show="!sidebarCollapsed" x-cloak>{{ __('Keluar') }}</span>
            </button>
        </form>
    </div>
</aside>

<header class="app-topbar sticky top-0 z-30 flex h-[80px] items-center justify-between gap-4 border-b border-[#E2E8F0] bg-white px-4 sm:px-6 lg:px-8" :class="sidebarCollapsed ? 'app-topbar--collapsed' : ''">
    <div class="flex min-w-0 flex-1 items-center gap-3">
        <button type="button" @click="sidebarCollapsed = !sidebarCollapsed" class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl text-[#5B6B80] transition hover:bg-[#F5F8FA] hover:text-[#142D50] focus:outline-none focus:ring-2 focus:ring-[#2864D9] lg:inline-flex" :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'" :aria-expanded="!sidebarCollapsed">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 5h16M4 12h16M4 19h16M9 5v14" /></svg>
        </button>
        <button type="button" @click="mobileNavOpen = true" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#E3E8EF] text-[#142D50] lg:hidden" aria-label="Buka navigasi" aria-controls="app-sidebar">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
        </button>
        <a href="{{ route('dashboard') }}" class="hidden items-center gap-2.5 lg:flex" aria-label="ARCManagement Beranda">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#142D50] text-xs font-bold text-white">ARC</span>
            <span class="text-sm font-bold tracking-wide text-[#142D50]">ARCManagement</span>
        </a>
        <span class="hidden h-6 w-px bg-[#E3E8EF] lg:block"></span>
        <p class="hidden text-sm text-[#5B6B80] lg:block">{{ __('Manajemen Konstruksi Terpadu') }}</p>
    </div>
    <form method="GET" action="{{ route('proyek.index') }}" class="hidden min-w-0 flex-1 justify-center px-4 md:flex">
        <label for="global-project-search" class="sr-only">{{ __('Cari proyek') }}</label>
        <div class="relative w-full max-w-xl">
            <svg class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#68758A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
            <input id="global-project-search" type="search" name="search" placeholder="{{ __('Cari proyek berdasarkan nama atau kode...') }}" class="h-10 w-full rounded-xl border border-[#E2E7EF] bg-[#F8FAFC] ps-10 pe-4 text-sm text-[#17243A] placeholder:text-[#94A3B8] focus:border-[#2864D9] focus:bg-white focus:ring-4 focus:ring-[#2864D9]/10">
        </div>
    </form>
    <x-dropdown align="right" width="48" contentClasses="py-1 bg-white ring-1 ring-[#E3E8EF] shadow-xl">
        <x-slot name="trigger">
            <button type="button" class="flex min-h-11 items-center gap-2 rounded-xl px-2 text-start transition hover:bg-[#F5F8FA] focus:outline-none focus:ring-2 focus:ring-[#2864D9] sm:gap-3 sm:px-3" aria-label="Buka menu profil">
                @if (Auth::user()->avatar)
                    <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Foto Profil" class="h-9 w-9 shrink-0 rounded-full border border-[#E3E8EF] object-cover">
                @else
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#EAF1FF] text-sm font-semibold text-[#142D50]">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</span>
                @endif
                <span class="hidden min-w-0 text-start sm:block"><span class="block max-w-36 truncate text-sm font-semibold text-[#0F1B2D]">{{ Auth::user()->name }}</span><span class="block text-xs text-[#5B6B80]">{{ __(Auth::user()->role?->name ?? 'Pengguna') }}</span></span>
                <svg class="hidden h-4 w-4 text-[#5B6B80] sm:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 10 5 5 5-5" /></svg>
            </button>
        </x-slot>
        <x-slot name="content">
            <x-dropdown-link :href="route('profile.edit')">{{ __('Profil Pribadi') }}</x-dropdown-link>
            <x-dropdown-link :href="route('profile.edit') . '#update-password'">{{ __('Ganti Kata Sandi') }}</x-dropdown-link>
            <form method="POST" action="{{ route('logout') }}">@csrf<x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Keluar') }}</x-dropdown-link></form>
        </x-slot>
    </x-dropdown>
</header>

<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-[#E3E8EF] bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(15,27,45,0.06)] backdrop-blur lg:hidden" aria-label="Navigasi mobile">
    @foreach ($mobileNavigationItems as $item)
        @php $isActive = $itemIsActive($item); @endphp
        <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif class="flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium {{ $isActive ? 'text-[#142D50]' : 'text-[#5B6B80]' }}">
            <svg class="h-5 w-5 {{ $isActive ? 'text-[#2864D9]' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
            <span>{{ __($item['label']) }}</span>
        </a>
    @endforeach
</nav>
