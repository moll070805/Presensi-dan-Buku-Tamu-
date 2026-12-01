<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - Buku Tamu Diskominsa Aceh</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        /* Sama seperti layouts/app: sidebar & header buku tamu diam, hanya <main> yang
           di-scroll pada layar desktop; di layar kecil shell scroll seperti semula. */
        @@media (min-width: 1024px) {
            body.app-shell-page .app-shell { height: 100vh; overflow: hidden; }
            body.app-shell-page .app-side { height: 100vh; overflow-y: auto; }
            body.app-shell-page .app-body,
            body.app-shell-page .app-main { min-height: 0; }
            body.app-shell-page .app-main { overflow-y: auto; }
        }
        @@media print {
            body.app-shell-page .app-shell,
            body.app-shell-page .app-side,
            body.app-shell-page .app-body,
            body.app-shell-page .app-main { height: auto !important; max-height: none !important; overflow: visible !important; }
        }
    </style>
</head>
<body class="app-shell-page bg-[#F8FAFC] font-sans text-slate-800 antialiased">
    <div class="app-shell flex min-h-screen flex-col lg:flex-row">
        <aside class="app-side flex w-full shrink-0 flex-col bg-[#0B2545] text-white lg:min-h-screen lg:w-64">
            <a href="/tamu/dashboard" class="flex items-center gap-2.5 border-b border-white/10 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-[#0B2545]">DA</span>
                <span class="text-sm font-semibold leading-tight">Diskominsa Aceh<br><span class="text-xs font-normal text-slate-300">SISTEM OPERASIONAL</span></span>
            </a>
            <div class="px-5 pb-1 pt-4 text-[11px] font-semibold tracking-widest text-slate-400">RUANG KERJA</div>
            <div class="px-3">
                <span class="flex items-center gap-2.5 rounded-xl bg-[#60A5FA]/20 px-3 py-2.5 text-sm font-semibold text-white ring-1 ring-[#60A5FA]/50">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linejoin="round" d="M6 2h9l5 5v15H6z"/><path stroke-linecap="round" d="M14 2v6h6M9 13h7M9 17h7"/></svg>
                    <span>Buku Tamu</span>
                </span>
            </div>
            <div class="px-5 pb-1 pt-4 text-[11px] font-semibold tracking-widest text-slate-400">MENU UTAMA</div>
            <nav class="flex flex-row gap-1 overflow-x-auto px-3 pb-3 lg:flex-1 lg:flex-col">
                @foreach ($menu ?? [] as $item)
                    <a href="{{ $item['url'] }}"
                        class="flex shrink-0 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm {{ ($active ?? '') === $item['key'] ? 'bg-[#60A5FA]/25 font-semibold text-white ring-1 ring-[#60A5FA]/50' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        @if (($item['icon'] ?? '') === 'home')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V21H3z"/><path stroke-linecap="round" d="M9 21v-6h6v6"/></svg>
                        @elseif (($item['icon'] ?? '') === 'users')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path stroke-linecap="round" d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5"/><circle cx="17" cy="9" r="2.8"/><path stroke-linecap="round" d="M16.5 14.6c2.4.4 4.5 2 4.5 4.4"/></svg>
                        @elseif (($item['icon'] ?? '') === 'clipboard')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path stroke-linecap="round" d="M9 4a3 3 0 0 1 6 0M9 11l2 2 4-4"/></svg>
                        @elseif (($item['icon'] ?? '') === 'cctv')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="2" y="7" width="12" height="9" rx="2"/><path stroke-linejoin="round" d="m14 10.5 8-3.5v10l-8-3.5z"/><path stroke-linecap="round" d="M6 16v3M4 21h4"/></svg>
                        @elseif (($item['icon'] ?? '') === 'log')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h10"/><circle cx="19" cy="18" r="2.2"/></svg>
                        @elseif (($item['icon'] ?? '') === 'doc')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linejoin="round" d="M6 2h9l5 5v15H6z"/><path stroke-linecap="round" d="M14 2v6h6M9 13h7M9 17h7"/></svg>
                        @elseif (($item['icon'] ?? '') === 'gear')
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3.2"/><path stroke-linecap="round" d="M19 12a7 7 0 0 0-.14-1.4l2-1.55-2-3.46-2.35.95a7 7 0 0 0-2.42-1.4L13.7 2.6h-3.4l-.39 2.54a7 7 0 0 0-2.42 1.4l-2.35-.95-2 3.46 2 1.55a7 7 0 0 0 0 2.8l-2 1.55 2 3.46 2.35-.95a7 7 0 0 0 2.42 1.4l.39 2.54h3.4l.39-2.54a7 7 0 0 0 2.42-1.4l2.35.95 2-3.46-2-1.55c.09-.46.14-.93.14-1.4Z"/></svg>
                        @else
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                        @endif
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-white/10 p-3">
                <div class="mb-2 flex items-center gap-2 rounded-xl bg-white/5 px-3 py-2.5 text-xs text-slate-300">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-400"></span>
                    <span>Sistem beroperasi normal</span>
                </div>
                <button id="tamu-logout-btn" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm text-slate-200 hover:bg-white/10 hover:text-white">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2v-2M10 12h11M18 12l-3-3m3 3-3 3"/></svg>
                    <span>Logout</span>
                </button>
            </div>
        </aside>
        <div class="app-body flex min-w-0 flex-1 flex-col">
            <header class="app-head flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 shadow-sm lg:px-6">
                <p class="text-xs text-slate-500 sm:text-sm">Buku Tamu &gt; <span class="font-semibold text-[#0F172A]">@yield('breadcrumb', 'Dashboard')</span></p>
                <div class="flex items-center gap-3">
                    <span id="tamu-date-badge" class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600">...</span>
                    <span class="flex items-center gap-2">
                        <span id="tamu-avatar" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#0B2545] text-xs font-bold text-white">OP</span>
                        <span class="hidden text-right leading-tight sm:block">
                            <span id="tamu-name" class="block text-sm font-semibold text-[#0F172A]">...</span>
                            <span class="block text-xs text-slate-500">Admin Operasional - Administrator</span>
                        </span>
                    </span>
                </div>
            </header>
            <main class="app-main flex-1 bg-[#F8FAFC] p-4 lg:p-6">
                @yield('content')
            </main>
        </div>
    </div>
    <script src="/js/tamu-shell.js"></script>
    @stack('scripts')
</body>
</html>
