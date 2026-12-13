<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Absensi Peserta Magang')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-white font-sans text-slate-800 antialiased">
    <header class="bg-[#172554] text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="/" class="flex items-center gap-2 text-sm font-semibold tracking-wide">
                @php
                    $guestLogoPath = trim((string) (app(\App\Services\SettingService::class)->get('app.logo', '')));
                    $guestLogoUrl = $guestLogoPath !== '' ? asset('storage/'.ltrim(str_replace('public/', '', $guestLogoPath), '/')) : null;
                @endphp
                @if ($guestLogoUrl)
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white p-0.5">
                        <img src="{{ $guestLogoUrl }}" alt="Logo {{ trim((string) (app(\App\Services\SettingService::class)->get('app.instansi', ''))) ?: 'Diskominsa Aceh' }}" class="max-h-full max-w-full object-contain">
                    </span>
                @else
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-xs font-bold text-[#172554]">AM</span>
                @endif
                <span>Absensi Peserta Magang</span>
            </a>
            <nav class="flex items-center gap-2">
                @yield('header-nav')
            </nav>
        </div>
    </header>
    <main class="mx-auto w-full max-w-6xl px-4 py-10">
        @yield('content')
    </main>
    <footer class="border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        Sistem Absensi Peserta Magang
    </footer>
    @stack('scripts')
</body>
</html>
