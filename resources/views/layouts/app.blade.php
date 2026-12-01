<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        /* Chrome aplikasi (sidebar + header) diam; hanya area <main> yang di-scroll,
           khusus layar desktop. Di layar kecil shell kembali scroll normal karena
           sidebar berubah menjadi bar navigasi horizontal.
           Selector diawali body.app-shell-page agar menang atas utilitas Tailwind
           (lg:min-h-screen dll) tanpa bergantung pada urutan muat stylesheet. */
        @@media (min-width: 1024px) {
            body.app-shell-page .app-shell { height: 100vh; overflow: hidden; }
            body.app-shell-page .app-side { height: 100vh; overflow-y: auto; }
            body.app-shell-page .app-body,
            body.app-shell-page .app-main { min-height: 0; }
            body.app-shell-page .app-main { overflow-y: auto; }
        }
        /* Saat cetak / simpan PDF: lepaskan batasan tinggi & overflow supaya konten
           panjang tidak terpotong dan tabel laporan tercetak seluruhnya. */
        @@media print {
            body.app-shell-page .app-shell,
            body.app-shell-page .app-side,
            body.app-shell-page .app-body,
            body.app-shell-page .app-main { height: auto !important; max-height: none !important; overflow: visible !important; }
        }
    </style>
</head>
<body class="app-shell-page bg-[#eef3fb] font-sans text-slate-800 antialiased">
    <div class="app-shell flex min-h-screen flex-col lg:flex-row">
        <aside class="app-side flex shrink-0 flex-col bg-[#0f2352] text-white lg:min-h-screen lg:w-64">
            <a href="/" class="flex items-center gap-2.5 border-b border-white/10 px-5 py-4">
                <img id="sidebar-logo" src="" alt="logo" class="hidden h-9 w-9 shrink-0 rounded-lg bg-white object-contain p-0.5">
                <span id="sidebar-logo-fallback" class="flex h-9 w-9 shrink-0 flex-col items-center justify-center gap-[3px] rounded-lg bg-sky-300/90 p-1.5">
                    <span class="block h-1.5 w-5 rounded-sm bg-[#0f2352]"></span>
                    <span class="block h-1.5 w-5 rounded-sm bg-[#0f2352]/70"></span>
                    <span class="block h-1.5 w-5 rounded-sm bg-[#0f2352]/40"></span>
                </span>
                <span class="text-sm font-semibold leading-tight"><span id="sidebar-brand">Absensi Magang</span></span>
            </a>
            <nav class="flex flex-row gap-1 overflow-x-auto px-3 py-3 lg:flex-1 lg:flex-col lg:py-4">
                @foreach ($menu ?? [] as $item)
                    <a href="{{ $item['url'] }}"
                        class="flex shrink-0 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm {{ ($active ?? '') === $item['key'] ? 'bg-[#2563eb] font-semibold text-white shadow' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        @if (($item['icon'] ?? '') === 'home')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V21H3z"/><path stroke-linecap="round" d="M9 21v-6h6v6"/></svg>
                        @elseif (($item['icon'] ?? '') === 'users')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path stroke-linecap="round" d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5"/><circle cx="17" cy="9" r="2.8"/><path stroke-linecap="round" d="M16.5 14.6c2.4.4 4.5 2 4.5 4.4"/></svg>
                        @elseif (($item['icon'] ?? '') === 'toga')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linejoin="round" d="m12 3 10 4-10 4L2 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 10.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-5.5M22 7v6"/></svg>
                        @elseif (($item['icon'] ?? '') === 'cctv')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="2" y="7" width="12" height="9" rx="2"/><path stroke-linejoin="round" d="m14 10.5 8-3.5v10l-8-3.5z"/><path stroke-linecap="round" d="M6 16v3M4 21h4"/></svg>
                        @elseif (($item['icon'] ?? '') === 'calendar-check')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M3 10h18M8 3v4M16 3v4M9.5 15l2 2 3.5-3.5"/></svg>
                        @elseif (($item['icon'] ?? '') === 'user' || ($item['icon'] ?? '') === 'profile')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/></svg>
                        @elseif (($item['icon'] ?? '') === 'clipboard')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path stroke-linecap="round" d="M9 4a3 3 0 0 1 6 0M9 11l2 2 4-4"/></svg>
                        @elseif (($item['icon'] ?? '') === 'doc')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linejoin="round" d="M6 2h9l5 5v15H6z"/><path stroke-linecap="round" d="M14 2v6h6M9 13h7M9 17h7"/></svg>
                        @elseif (($item['icon'] ?? '') === 'gear')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3.2"/><path stroke-linecap="round" d="M19 12a7 7 0 0 0-.14-1.4l2-1.55-2-3.46-2.35.95a7 7 0 0 0-2.42-1.4L13.7 2.6h-3.4l-.39 2.54a7 7 0 0 0-2.42 1.4l-2.35-.95-2 3.46 2 1.55a7 7 0 0 0 0 2.8l-2 1.55 2 3.46 2.35-.95a7 7 0 0 0 2.42 1.4l.39 2.54h3.4l.39-2.54a7 7 0 0 0 2.42-1.4l2.35.95 2-3.46-2-1.55c.09-.46.14-.93.14-1.4Z"/></svg>
                        @elseif (($item['icon'] ?? '') === 'camera')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="2" y="7" width="13" height="11" rx="2"/><path stroke-linejoin="round" d="m15 10 7-3v10l-7-3z"/><circle cx="8.5" cy="12.5" r="2.5"/></svg>
                        @elseif (($item['icon'] ?? '') === 'log')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h10"/><circle cx="19" cy="18" r="2.2"/></svg>
                        @elseif (($item['icon'] ?? '') === 'check')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4 12 5 5L20 6"/></svg>
                        @else
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                        @endif
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-white/10 p-3">
                <div class="mb-2 flex items-center gap-2.5 rounded-xl bg-white/5 px-3 py-2.5">
                    <img id="sidebar-photo" src="" alt="foto" class="hidden h-10 w-10 rounded-full bg-white/20 object-cover">
                    <span id="sidebar-avatar" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-300/90 text-sm font-bold text-[#0f2352]">A</span>
                    <span class="min-w-0 flex-1 leading-tight">
                        <span id="sidebar-name" class="block truncate text-sm font-semibold">Admin Sistem</span>
                        <span id="sidebar-role" class="block truncate text-xs text-slate-300">Administrator</span>
                        <span class="mt-0.5 flex items-center gap-1 text-[11px] text-emerald-300"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>Online</span>
                    </span>
                </div>
                <button id="logout-btn" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm text-slate-200 hover:bg-white/10 hover:text-white">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2v-2M10 12h11M18 12l-3-3m3 3-3 3"/></svg>
                    <span>Logout</span>
                </button>
            </div>
        </aside>
        <div class="app-body flex min-w-0 flex-1 flex-col">
            <header class="app-head flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 shadow-sm lg:px-6">
                <h1 class="text-base font-semibold text-[#0f2352] lg:text-lg">@yield('page-title', 'Dashboard')</h1>
                <div class="flex items-center gap-3 text-slate-600">
                    <span id="topbar-clock" class="hidden text-sm tabular-nums md:block">...</span>
                    <button id="topbar-bell" class="relative rounded-full p-2 hover:bg-slate-100" title="Notifikasi">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M10.3 21a2 2 0 0 0 3.4 0"/></svg>
                        <span id="topbar-bell-dot" class="absolute right-2 top-2 h-2 w-2 rounded-full bg-red-500"></span>
                    </button>
                    <span id="topbar-username" class="hidden text-sm font-medium sm:block">...</span>
                    <img id="topbar-photo" src="" alt="foto" class="hidden h-9 w-9 rounded-full bg-slate-200 object-cover">
                </div>
            </header>
            <main class="app-main flex-1 bg-[#eef3fb] p-4 lg:p-6">
                <div id="toast" class="fixed right-5 top-16 z-50 hidden max-w-sm rounded-lg px-4 py-3 text-sm font-medium shadow-lg"></div>
                @yield('content')
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script src="{{ asset('js/app-shell.js') }}?v=sinkron-1"></script>
    @stack('scripts')
</body>
</html>
