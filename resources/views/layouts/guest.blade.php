<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            try {
                $appName = \App\Models\SystemConfig::where('config_key', 'app_name')->value('config_value') ?: config('app.name', 'ARC Management');
            } catch (\Throwable $e) {
                $appName = config('app.name', 'ARC Management');
            }
        @endphp

        <title>{{ $appName }} - Masuk</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
        @if (file_exists(public_path('images/logo1.png')))
            <link rel="icon" type="image/png" href="{{ asset('images/logo1.png') }}">
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-inter bg-[#F5F7FA] text-[#17243A] antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-[minmax(420px,0.82fr)_minmax(560px,1.18fr)]">
            <main class="flex min-h-screen flex-col bg-white px-6 py-8 sm:px-12 lg:px-16 xl:px-24">
                <a href="{{ route('login') }}" class="flex w-fit items-center gap-3" aria-label="{{ $appName }}">
                    @if (file_exists(public_path('images/logo1.png')))
                        <img src="{{ asset('images/logo1.png') }}" alt="Logo {{ $appName }}" class="h-11 w-11 rounded-xl object-contain">
                    @else
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#142D50] text-sm font-extrabold text-white">ARC</span>
                    @endif
                    <span>
                        <span class="block text-lg font-extrabold tracking-tight text-[#142D50]">{{ $appName }}</span>
                        <span class="block text-xs text-[#718096]">Construction Project Management</span>
                    </span>
                </a>

                <div class="flex flex-1 items-center py-12 lg:py-16">
                    <div class="w-full max-w-md">
                        {{ $slot }}
                    </div>
                </div>

                <footer class="flex flex-col gap-1 border-t border-[#E2E8F0] pt-4 text-xs text-[#718096] sm:flex-row sm:items-center sm:justify-between">
                    <span>© {{ date('Y') }} {{ $appName }}</span>
                    <span>Internal operations platform</span>
                </footer>
            </main>

            <aside class="relative hidden min-h-screen overflow-hidden bg-[#142D50] text-white lg:flex lg:flex-col lg:justify-between lg:px-12 lg:py-12 xl:px-20">
                <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full border border-white/10"></div>
                <div class="pointer-events-none absolute -bottom-48 -left-20 h-[34rem] w-[34rem] rounded-full border border-[#2864D9]/30"></div>

                <div class="relative z-10 max-w-xl">
                    <div class="mb-8 flex items-center gap-3 text-[#BFD3F5]">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-7h6v7M9 10h.01M15 10h.01M9 13h.01M15 13h.01" /></svg>
                        <span class="text-xs font-bold uppercase tracking-[0.2em]">Operational intelligence</span>
                    </div>
                    <h1 class="max-w-2xl text-4xl font-extrabold leading-tight tracking-[-0.04em] xl:text-5xl">Satu ruang kerja untuk proyek konstruksi yang lebih terkendali.</h1>
                    <p class="mt-6 max-w-lg text-base leading-7 text-[#D7E4F7]">Pantau progres, kontrak, tim, dokumen, dan laporan pengawasan melalui sistem yang terintegrasi untuk kebutuhan operasional PT Dasa Hartana Consultant.</p>
                </div>

                <div class="relative z-10 grid gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                    @foreach ([
                        ['title' => 'Project control', 'text' => 'Visibilitas proyek dan progress lapangan.'],
                        ['title' => 'Document governance', 'text' => 'Arsip terstruktur dengan workflow yang jelas.'],
                        ['title' => 'Field reporting', 'text' => 'Laporan pengawasan untuk keputusan yang cepat.'],
                    ] as $feature)
                        <div class="border-t border-white/20 pt-4">
                            <p class="text-sm font-bold">{{ $feature['title'] }}</p>
                            <p class="mt-1 text-xs leading-5 text-[#BFD3F5]">{{ $feature['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </aside>
        </div>
    </body>
</html>
