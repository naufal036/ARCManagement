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
    $formatLabel = static function (string $label): string {
        $translated = __($label);

        return in_array($translated, ['Profil Pribadi', 'Personal Profile'], true) ? 'Profil' : $translated;
    };
    $primaryItems = array_values(array_filter($navigationConfig['primary'], fn (array $item): bool => $roleCanView($item['access'])));
    $navigationGroups = collect($navigationConfig['groups'])->map(fn (array $group): array => array_merge($group, [
        'items' => array_values(array_filter($group['items'], fn (array $item): bool => $roleCanView($item['access']))),
    ]))->filter(fn (array $group): bool => $group['items'] !== [])->all();
    $secondaryItems = array_values(array_filter($navigationConfig['secondary'], fn (array $item): bool => $roleCanView($item['access'])));
    $topSecondaryItems = array_slice($secondaryItems, 0, 2);
    $bottomSecondaryItems = array_slice($secondaryItems, 2);
    $allNavigationItems = $primaryItems;
    $allNavigationItems = array_merge($allNavigationItems, $topSecondaryItems);
    foreach ($navigationGroups as $group) {
        $allNavigationItems = array_merge($allNavigationItems, $group['items']);
    }
    $mobileNavigationItems = array_slice(array_merge($allNavigationItems, $bottomSecondaryItems), 0, 4);
    $planningActive = collect($navigationGroups['planning']['items'] ?? [])->contains(fn (array $item): bool => $itemIsActive($item));
    $supervisionActive = collect($navigationGroups['supervision']['items'] ?? [])->contains(fn (array $item): bool => $itemIsActive($item));
    $linkClass = 'flex min-h-11 items-center gap-3 rounded-xl border-s-2 px-3 text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#E0C58F]';
    $activeClass = 'border-[#E0C58F] bg-[#E0C58F] text-[#112250] shadow-lg shadow-[#E0C58F]/10';
    $idleClass = 'border-transparent text-[#F5F0E9]/75 hover:bg-white/10 hover:text-[#F5F0E9]';
@endphp

<div x-show="mobileNavOpen" x-cloak @click="mobileNavOpen = false" class="fixed inset-0 z-40 bg-[#172B4D]/60 lg:hidden" aria-hidden="true"></div>

<aside id="app-sidebar"
    class="app-sidebar fixed inset-y-0 start-0 z-50 flex h-screen flex-col border-e border-white/10 bg-[#112250] text-[#F5F0E9] shadow-xl transition-[width,transform] duration-200 ease-out"
    :class="(mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0') + (sidebarCollapsed ? ' app-sidebar--collapsed' : '')"
    x-data="{ planningOpen: {{ $planningActive ? 'true' : "localStorage.getItem('arc-sidebar-planning') === 'true'" }}, supervisionOpen: {{ $supervisionActive ? 'true' : "localStorage.getItem('arc-sidebar-supervision') === 'true'" }} }"
    aria-label="{{ __('Navigasi utama') }}">
    <div class="flex h-[80px] shrink-0 items-center justify-between border-b border-white/10 px-5">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" aria-label="ARCManagement Beranda">
            @if (file_exists(public_path('images/logo1.png')))
                <img src="{{ asset('images/logo1.png') }}" alt="Logo ARCManagement" class="h-10 w-10 shrink-0 rounded-xl object-contain">
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#E0C58F] text-xs font-bold tracking-wide text-[#112250]">ARC</span>
            @endif
            <span x-show="!sidebarCollapsed" x-cloak class="min-w-0">
                <span class="block truncate text-sm font-bold tracking-wide">ARCManagement</span>
                <span class="mt-0.5 block truncate text-[10px] uppercase tracking-[0.12em] text-[#F5F0E9]/70">{{ __('Manajemen Konstruksi Terpadu') }}</span>
            </span>
        </a>
        <button type="button" @click="mobileNavOpen = false" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-[#F5F0E9]/70 hover:bg-white/10 hover:text-[#F5F0E9] lg:hidden" aria-label="Tutup navigasi">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m18 6-12 12M6 6l12 12" /></svg>
        </button>
    </div>

    <nav id="sidebar-scroll" class="min-h-0 flex-1 space-y-5 overflow-y-auto px-3 py-5">
        <section aria-label="{{ __('Navigasi utama') }}" class="space-y-1.5">
            @foreach ($primaryItems as $item)
                @php $isActive = $itemIsActive($item); @endphp
                @if (Route::has($item['route']))
                    <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif :title="sidebarCollapsed ? @js($formatLabel($item['label'])) : null" class="{{ $linkClass }} {{ $isActive ? $activeClass : $idleClass }}" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
                        <span x-show="!sidebarCollapsed" x-cloak class="truncate">{{ $formatLabel($item['label']) }}</span>
                    </a>
                @endif
            @endforeach
        </section>

        <section aria-label="{{ __('Menu utama') }}" class="space-y-1.5">
            @foreach ($topSecondaryItems as $item)
                @php $isActive = $itemIsActive($item); @endphp
                @if (Route::has($item['route']))
                    <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif :title="sidebarCollapsed ? @js($formatLabel($item['label'])) : null" class="{{ $linkClass }} {{ $isActive ? $activeClass : $idleClass }}" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
                        <span x-show="!sidebarCollapsed" x-cloak class="truncate">{{ $formatLabel($item['label']) }}</span>
                    </a>
                @endif
            @endforeach
        </section>

        @foreach ($navigationGroups as $groupKey => $group)
            @php $isPlanning = $groupKey === 'planning'; $isOpen = $isPlanning ? $planningActive : $supervisionActive; @endphp
            <section aria-label="{{ __($group['label']) }}">
                <button type="button" @click="sidebarCollapsed = false; {{ $isPlanning ? "planningOpen = !planningOpen; localStorage.setItem('arc-sidebar-planning', planningOpen)" : "supervisionOpen = !supervisionOpen; localStorage.setItem('arc-sidebar-supervision', supervisionOpen)" }}" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold {{ $isOpen ? 'bg-white/10 text-[#F5F0E9]' : 'text-[#F5F0E9]/80 hover:bg-white/10' }}" :title="sidebarCollapsed ? @js(__($group['label'])) : null" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" :aria-expanded="{{ $isPlanning ? 'planningOpen' : 'supervisionOpen' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 5h16M4 12h10M4 19h16" stroke-linecap="round" /></svg>
                    <span x-show="!sidebarCollapsed" x-cloak class="flex-1 text-left">{{ __($group['label']) }}</span>
                    <svg x-show="!sidebarCollapsed" x-cloak class="h-4 w-4 transition-transform" :class="{{ $isPlanning ? 'planningOpen' : 'supervisionOpen' }} ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div x-show="{{ $isPlanning ? 'planningOpen' : 'supervisionOpen' }} && !sidebarCollapsed" @unless ($isOpen) x-cloak @endunless class="mt-1 space-y-1 ps-5" style="{{ $isOpen ? '' : 'display: none;' }}">
                    @foreach ($group['items'] as $item)
                        @php $isActive = $itemIsActive($item); @endphp
                        @if (Route::has($item['route']))
                            <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif class="flex min-h-10 items-center gap-2 rounded-lg px-3 py-2 text-sm {{ $isActive ? 'bg-[#E0C58F]/20 text-[#E0C58F]' : 'text-[#F5F0E9]/75 hover:bg-white/10 hover:text-[#F5F0E9]' }}">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
                                {{ $formatLabel($item['label']) }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach

        <section aria-label="{{ __('Menu lainnya') }}" class="space-y-1.5">
            @foreach ($bottomSecondaryItems as $item)
                @php $isActive = $itemIsActive($item); @endphp
                @if (Route::has($item['route']))
                    <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif :title="sidebarCollapsed ? @js($formatLabel($item['label'])) : null" class="{{ $linkClass }} {{ $isActive ? $activeClass : $idleClass }}" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
                        <span x-show="!sidebarCollapsed" x-cloak class="truncate">{{ $formatLabel($item['label']) }}</span>
                    </a>
                @endif
            @endforeach
        </section>
    </nav>

    <div class="shrink-0 border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2" :class="sidebarCollapsed ? 'justify-center' : ''">
            @if (Auth::user()->avatar)
                <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Foto Profil" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');" class="h-9 w-9 shrink-0 rounded-full object-cover">
            @endif
            <span class="{{ Auth::user()->avatar ? 'hidden ' : '' }}flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#3C5070] text-sm font-semibold text-[#F5F0E9]">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</span>
            <div x-show="!sidebarCollapsed" x-cloak class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-white">{{ Auth::user()->name }}</p>
                <p class="truncate text-xs text-[#F5F0E9]/60">{{ Auth::user()->email }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-[#F5F0E9]/75 transition hover:bg-white/5 hover:text-[#F5F0E9] focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#E0C58F]" :class="sidebarCollapsed ? 'justify-center !px-0' : 'justify-start'">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg>
                <span x-show="!sidebarCollapsed" x-cloak>{{ __('Keluar') }}</span>
            </button>
        </form>
    </div>
</aside>

<script>
(function () {
    var KEY = 'sidebar-scroll-top';
    var el = document.querySelector('#sidebar-scroll');
    if (!el) return;

    function save() {
        try {
            sessionStorage.setItem(KEY, String(el.scrollTop));
        } catch (e) {}
    }

    function restore() {
        var saved = 0;
        try {
            saved = parseInt(sessionStorage.getItem(KEY) || '0', 10) || 0;
        } catch (e) {}
        if (saved > 0) el.scrollTop = saved;
    }

    function revealActiveItem() {
        var active = el.querySelector('[aria-current="page"], .active, [data-active="true"]');
        if (!active || active.getClientRects().length === 0) return;

        var r = active.getBoundingClientRect();
        var c = el.getBoundingClientRect();
        if (r.top < c.top || r.bottom > c.bottom) {
            active.scrollIntoView({ block: 'nearest' });
        }
    }

    restore();

    document.addEventListener('DOMContentLoaded', function () {
        restore();
        requestAnimationFrame(function () {
            restore();
            requestAnimationFrame(function () {
                restore();
                revealActiveItem();
            });
        });
    });

    window.addEventListener('load', restore);

    var timer;
    el.addEventListener('scroll', function () {
        clearTimeout(timer);
        timer = setTimeout(save, 50);
    }, { passive: true });
    el.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('a')) save();
    }, true);
    window.addEventListener('pagehide', save);
    window.addEventListener('beforeunload', save);
})();
</script>

<header class="app-topbar sticky top-0 z-30 flex h-[80px] items-center justify-between gap-4 border-b border-[#D9CBC2] bg-[#F5F0E9] px-4 sm:px-6 lg:px-8" :class="sidebarCollapsed ? 'app-topbar--collapsed' : ''">
    <div class="flex min-w-0 flex-1 items-center gap-3">
        <button type="button" @click="sidebarCollapsed = !sidebarCollapsed" class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl text-[#3C5070] transition hover:bg-[#D9CBC2]/35 hover:text-[#112250] focus:outline-none focus:ring-2 focus:ring-[#E0C58F] lg:inline-flex" :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'" :aria-expanded="!sidebarCollapsed">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 5h16M4 12h16M4 19h16" /></svg>
        </button>
        <button type="button" @click="mobileNavOpen = true" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#D9CBC2] text-[#112250] lg:hidden" aria-label="Buka navigasi" aria-controls="app-sidebar">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
        </button>
        <a href="{{ route('dashboard') }}" class="hidden items-center gap-2.5 lg:flex" aria-label="ARCManagement Beranda">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#112250] text-xs font-bold text-[#F5F0E9]">ARC</span>
            <span class="text-sm font-bold tracking-wide text-[#112250]">ARCManagement</span>
        </a>
        <span class="hidden h-6 w-px bg-[#D9CBC2] lg:block"></span>
        <p class="hidden text-sm text-[#3C5070] lg:block">{{ __('Manajemen Konstruksi Terpadu') }}</p>
    </div>
    <form method="GET" action="{{ route('proyek.index') }}" class="hidden min-w-0 flex-1 justify-center px-4 md:flex">
        <label for="global-project-search" class="sr-only">{{ __('Cari proyek') }}</label>
        <div class="relative w-full max-w-xl">
            <svg class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#3C5070]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
            <input id="global-project-search" type="search" name="search" placeholder="{{ __('Cari proyek berdasarkan nama atau kode...') }}" class="h-10 w-full rounded-full border border-[#D9CBC2] bg-[#F5F0E9] ps-10 pe-4 text-sm text-[#112250] placeholder:text-[#3C5070]/60 focus:border-[#3C5070] focus:bg-white focus:ring-4 focus:ring-[#E0C58F]/35">
        </div>
    </form>
    <x-dropdown align="right" width="48" contentClasses="py-1 bg-[#FFFCF8] ring-1 ring-[#D9CBC2] shadow-xl">
        <x-slot name="trigger">
            <button type="button" class="flex min-h-11 items-center gap-2 rounded-xl px-2 text-start transition hover:bg-[#D9CBC2]/35 focus:outline-none focus:ring-2 focus:ring-[#E0C58F] sm:gap-3 sm:px-3" aria-label="Buka menu profil">
                @if (Auth::user()->avatar)
                    <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Foto Profil" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');" class="h-9 w-9 shrink-0 rounded-full border border-[#D9CBC2] object-cover">
                @endif
                <span class="{{ Auth::user()->avatar ? 'hidden ' : '' }}flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#112250] text-sm font-semibold text-[#F5F0E9]">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</span>
                <span class="hidden min-w-0 text-start sm:block"><span class="block max-w-36 truncate text-sm font-semibold text-[#112250]">{{ Auth::user()->name }}</span><span class="block text-xs text-[#3C5070]">{{ __(Auth::user()->role?->name ?? 'Pengguna') }}</span></span>
                <svg class="hidden h-4 w-4 text-[#3C5070] sm:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 10 5 5 5-5" /></svg>
            </button>
        </x-slot>
        <x-slot name="content">
            <x-dropdown-link :href="route('profile.edit')">Profil</x-dropdown-link>
            <x-dropdown-link :href="route('profile.edit') . '#update-password'">Ganti Kata Sandi</x-dropdown-link>
            <form method="POST" action="{{ route('logout') }}">@csrf<x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Keluar</x-dropdown-link></form>
        </x-slot>
    </x-dropdown>
</header>

<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-[#D9CBC2] bg-[#F5F0E9]/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(17,34,80,0.08)] backdrop-blur lg:hidden" aria-label="Navigasi mobile">
    @foreach ($mobileNavigationItems as $item)
        @php $isActive = $itemIsActive($item); @endphp
        <a href="{{ route($item['route'], $item['parameters'] ?? []) }}" @if ($isActive) aria-current="page" @endif class="flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium {{ $isActive ? 'text-[#112250]' : 'text-[#3C5070]' }}">
            <svg class="h-5 w-5 {{ $isActive ? 'text-[#E0C58F]' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
            <span>{{ $formatLabel($item['label']) }}</span>
        </a>
    @endforeach
</nav>
