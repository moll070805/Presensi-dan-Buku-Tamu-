@php
    $settings = app(\App\Services\SettingService::class)->all();
    $instansi = trim((string) ($settings['app.instansi'] ?? '')) ?: 'Diskominsa Aceh';
    $alamat = trim((string) ($settings['app.alamat'] ?? ''));
    $logoPath = trim((string) ($settings['app.logo'] ?? ''));
    $logoUrl = $logoPath !== '' ? asset('storage/'.ltrim(str_replace('public/', '', $logoPath), '/')) : null;
    $bgUrl = is_file(public_path('img/gedung.jpg')) ? asset('img/gedung.jpg') : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aplikasi Terpadu {{ $instansi }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        html, body {
            height: 100%;
        }
        body {
            display: flex;
            flex-direction: column;
        }
        main {
            flex: 1 0 auto;
        }
        footer {
            flex-shrink: 0;
        }
    </style>
</head>
<body class="min-h-screen bg-[#F4F8FD] font-sans text-slate-800 antialiased">

    {{-- Header --}}
    <header class="relative z-20 border-b border-slate-200 bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:gap-4 sm:px-8">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="Logo" class="h-12 w-12 shrink-0 object-contain sm:h-14 sm:w-14">
            @else
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-[#172554] text-base font-bold text-white sm:h-14 sm:w-14 sm:text-lg">DA</span>
            @endif
            <div class="h-10 w-px shrink-0 bg-slate-300 sm:h-12"></div>
            <div class="leading-tight">
                <p class="text-xs font-extrabold tracking-wide text-[#172554] sm:text-xl">PEMERINTAH ACEH</p>
                <p class="text-xs font-extrabold tracking-wide text-[#172554] sm:text-xl">DINAS KOMUNIKASI, INFORMATIKA DAN PERSANDIAN</p>
            </div>
            <div class="ml-auto hidden shrink-0 items-end gap-1.5 sm:flex" aria-hidden="true">
                <span class="h-4 w-10 -skew-x-[28deg] rounded-sm bg-[#60a5fa]"></span>
                <span class="h-7 w-10 -skew-x-[28deg] rounded-sm bg-[#1d4ed8]"></span>
                <span class="h-10 w-10 -skew-x-[28deg] rounded-sm bg-[#172554]"></span>
                <span class="h-7 w-10 -skew-x-[28deg] rounded-sm bg-[#f6b900]"></span>
            </div>
        </div>
    </header>

    {{-- Main content --}}
    <main class="relative flex-1 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-b from-[#DCE8FA] via-[#EAF1FB] to-[#F4F8FD]"></div>
        @if($bgUrl)
            <img src="{{ $bgUrl }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-20">
        @endif
        <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.07]" aria-hidden="true">
            <defs>
                <pattern id="corak" width="72" height="72" patternUnits="userSpaceOnUse">
                    <path d="M36 8c8 10 12 14 22 22-10 8-14 12-22 22-8-10-12-14-22-22 10-8 14-12 22-22z" fill="none" stroke="#1e3a8a" stroke-width="2"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#corak)"/>
        </svg>

        <div class="relative mx-auto max-w-7xl px-4 pb-8 pt-12 text-center sm:px-8 sm:pt-16">
            <h1 class="text-3xl font-extrabold leading-tight text-[#172554] sm:text-5xl">
                Selamat Datang di<br>
                <span class="sm:whitespace-nowrap">Aplikasi Terpadu {{ $instansi }}</span>
            </h1>
            <p class="mt-4 text-sm text-slate-500 sm:text-lg">Silakan pilih layanan yang ingin Anda akses</p>
        </div>

        <div class="relative mx-auto grid max-w-5xl gap-6 px-4 pb-16 pt-4 sm:px-8 md:grid-cols-2 md:gap-8 md:pb-20">
            {{-- Card 1: Presensi --}}
            <div class="group relative overflow-hidden rounded-2xl border-2 border-[#93c5fd] bg-white/95 p-8 text-center shadow-[0_10px_30px_-12px_rgba(23,37,84,.25)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_20px_40px_-12px_rgba(23,37,84,.35)]">
                <svg class="pointer-events-none absolute -left-8 -top-8 h-28 w-44 text-[#bfdbfe] opacity-70" viewBox="0 0 160 96" fill="currentColor" aria-hidden="true">
                    <path d="M0 0h160C92 10 44 36 20 78 12 92 5 96 0 98z"/>
                </svg>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-12 w-full text-[#1d4ed8] opacity-90" viewBox="0 0 400 48" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                    <path d="M0 48V26c58 6 104 16 150 16s96-14 122-24c24-9 74-14 128-10v40z"/>
                </svg>
                <div class="relative z-10">
                    <svg class="mx-auto h-16 w-16 text-[#1e3a8a]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <circle cx="12" cy="6.2" r="3"/>
                        <path d="M6.4 18.3c0-3.1 2.5-5.6 5.6-5.6s5.6 2.5 5.6 5.6v.6H6.4z"/>
                        <circle cx="5" cy="8.7" r="2.2"/>
                        <path d="M.5 17.9c0-2.2 1.4-4 3.3-4.5.5 1.3.8 2.7.8 4.2v.5H.5z"/>
                        <circle cx="19" cy="8.7" r="2.2"/>
                        <path d="M23.5 17.9c0-2.2-1.4-4-3.3-4.5-.5 1.3-.8 2.7-.8 4.2v.5h4.1z"/>
                        <circle cx="18.6" cy="18.4" r="5.4" fill="#fff"/>
                        <circle cx="18.6" cy="18.4" r="4.3"/>
                        <path d="M18.6 15.9v2.5l1.7 1.1" fill="none" stroke="#fff" stroke-width="1.2" stroke-linecap="round"/>
                    </svg>
                    <h2 class="mt-4 text-xl font-extrabold text-[#172554] sm:text-2xl">Presensi Peserta Magang</h2>
                    <p class="mx-auto mt-2 max-w-xs text-sm text-slate-500 sm:text-base">Sistem presensi otomatis untuk peserta magang di lingkungan {{ $instansi }}.</p>
                    <a href="/absensi/login" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-[#1e3a8a] px-8 py-3 text-base font-bold text-white transition hover:bg-[#172554]">
                        Masuk
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>
            </div>

            {{-- Card 2: Buku Tamu --}}
            <div class="group relative overflow-hidden rounded-2xl border-2 border-[#93c5fd] bg-white/95 p-8 text-center shadow-[0_10px_30px_-12px_rgba(23,37,84,.25)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_20px_40px_-12px_rgba(23,37,84,.35)]">
                <svg class="pointer-events-none absolute -left-8 -top-8 h-28 w-44 text-[#bfdbfe] opacity-70" viewBox="0 0 160 96" fill="currentColor" aria-hidden="true">
                    <path d="M0 0h160C92 10 44 36 20 78 12 92 5 96 0 98z"/>
                </svg>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-12 w-full text-[#1d4ed8] opacity-90" viewBox="0 0 400 48" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                    <path d="M0 48V26c58 6 104 16 150 16s96-14 122-24c24-9 74-14 128-10v40z"/>
                </svg>
                <div class="relative z-10">
                    <svg class="mx-auto h-16 w-16 text-[#1e3a8a]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <circle cx="8" cy="6" r="3.1"/>
                        <path d="M1.8 18.9c0-3.4 2.8-6.2 6.2-6.2s6.2 2.8 6.2 6.2v.6H1.8z"/>
                        <path d="M15.1 7.6h2.6l2.3 2.3v6.9a1.6 1.6 0 0 1-1.6 1.6h-3.7a1.6 1.6 0 0 1-1.6-1.6V9.2a1.6 1.6 0 0 1 1.6-1.6z"/>
                        <path fill="#fff" d="M16 12h3.4v1H16zM16 14.6h3.4v1H16z"/>
                        <path d="m19.2 2.4 2.4 2.4-4.4 4.4-3 .9.9-3z"/>
                    </svg>
                    <h2 class="mt-4 text-xl font-extrabold text-[#172554] sm:text-2xl">Buku Tamu Digital</h2>
                    <p class="mx-auto mt-2 max-w-xs text-sm text-slate-500 sm:text-base">Pencatatan kunjungan tamu secara digital untuk kemudahan administrasi.</p>
                    <a href="/login" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-[#1e3a8a] px-8 py-3 text-base font-bold text-white transition hover:bg-[#172554]">
                        Masuk
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </main>

    {{-- Footer --}}
    <footer class="bg-[#0b1f4b] text-white">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-center gap-2 px-4 py-4 text-center sm:flex-row sm:gap-5 sm:px-8 sm:text-left">
            <span class="flex items-center gap-2 text-xs sm:text-sm">
                <svg class="h-5 w-5 shrink-0 text-[#60a5fa]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.8 7-11a7 7 0 1 0-14 0c0 5.2 7 11 7 11z"/>
                    <circle cx="12" cy="10" r="2.6"/>
                </svg>
                <span>{{ $alamat !== '' ? $alamat : $instansi }}</span>
            </span>
        </div>
    </footer>
</body>
</html>