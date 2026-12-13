@php
    $settings = app(\App\Services\SettingService::class)->all();
    $instansi = trim((string) ($settings['app.instansi'] ?? '')) ?: 'Diskominsa Aceh';
    $logoPath = trim((string) ($settings['app.logo'] ?? ''));
    $logoUrl = $logoPath !== '' ? asset('storage/'.ltrim(str_replace('public/', '', $logoPath), '/')) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Password Berhasil Diubah — {{ $instansi }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body {
            font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        @keyframes success-pop {
            0% { transform: scale(0.6); opacity: 0; }
            60% { transform: scale(1.08); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes success-draw {
            from { stroke-dashoffset: 48; }
            to { stroke-dashoffset: 0; }
        }
        @keyframes float-soft {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }
        .success-icon {
            animation: success-pop 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) both;
        }
        .success-check {
            stroke-dasharray: 48;
            animation: success-draw 0.7s ease-out 0.25s both;
        }
        .success-badge {
            animation: success-pop 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) 0.35s both;
        }
        .success-illustration {
            animation: float-soft 5s ease-in-out infinite;
        }
    </style>
</head>
<body class="min-h-screen bg-[#F4F7FB] text-slate-800 antialiased">
<main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6 sm:py-12">
    <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-emerald-100/70 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-28 -right-20 h-80 w-80 rounded-full bg-blue-100/80 blur-3xl" aria-hidden="true"></div>
    <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.05]" aria-hidden="true">
        <defs>
            <pattern id="reset-success-corak" width="72" height="72" patternUnits="userSpaceOnUse">
                <path d="M36 8c8 10 12 14 22 22-10 8-14 12-22 22-8-10-12-14-22-22 10-8 14-12 22-22z" fill="none" stroke="#0B2C53" stroke-width="2"/>
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#reset-success-corak)"/>
    </svg>

    <div class="relative w-full max-w-[520px]">
        <div class="mb-6 flex justify-center">
            <ol class="flex items-center">
                <li class="flex items-center gap-1.5 sm:gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white shadow-md shadow-emerald-500/25">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    </span>
                    <span class="text-xs font-bold text-emerald-600 sm:text-sm">Akun</span>
                </li>
                <li class="mx-2 h-px w-8 bg-emerald-300 sm:mx-3 sm:w-12" aria-hidden="true"></li>
                <li class="flex items-center gap-1.5 sm:gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white shadow-md shadow-emerald-500/25">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-emerald-600 sm:text-sm">Validasi</span>
                </li>
                <li class="mx-2 h-px w-8 bg-emerald-300 sm:mx-3 sm:w-12" aria-hidden="true"></li>
                <li class="flex items-center gap-1.5 sm:gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white shadow-md shadow-emerald-500/25">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25h-6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-emerald-600 sm:text-sm">Password</span>
                </li>
                <li class="mx-2 h-px w-8 bg-emerald-300 sm:mx-3 sm:w-12" aria-hidden="true"></li>
                <li class="flex items-center gap-1.5 sm:gap-2" aria-current="step">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white shadow-md shadow-emerald-500/25 ring-4 ring-emerald-500/15">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-emerald-600 sm:text-sm">Selesai</span>
                </li>
            </ol>
        </div>

        <div class="rounded-[20px] border border-slate-200/90 bg-white p-6 shadow-[0_24px_70px_-28px_rgba(11,44,83,0.35)] sm:p-8">
            <div class="mb-6 flex items-center justify-center gap-3">
                @if ($logoUrl)
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-[#F8FAFC] p-1.5 ring-1 ring-slate-200">
                        <img src="{{ $logoUrl }}" alt="Logo {{ $instansi }}" class="max-h-full max-w-full object-contain">
                    </span>
                @else
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#0B2C53] text-lg font-extrabold text-white shadow-md">DA</span>
                @endif
                <div class="leading-tight">
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#2563EB]">Pemerintah Aceh</p>
                    <p class="text-base font-extrabold text-[#0B2C53] sm:text-lg">{{ $instansi }}</p>
                    <p class="text-xs font-medium text-slate-500">Sistem Presensi Digital</p>
                </div>
            </div>

            <div class="mb-6 flex justify-center">
                <span class="success-icon flex h-20 w-20 items-center justify-center rounded-full bg-emerald-50 ring-1 ring-emerald-100">
                    <svg class="h-10 w-10 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path class="success-check" stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </span>
            </div>

            <h1 class="text-center text-2xl font-extrabold tracking-tight text-[#0B2C53] sm:text-[1.7rem]">Password Berhasil Diubah!</h1>
            <p class="mx-auto mt-2 max-w-sm text-center text-sm leading-relaxed text-slate-500">Password Anda telah berhasil diubah. Silakan masuk dengan password baru Anda.</p>

            <div class="success-illustration my-8 flex justify-center" aria-hidden="true">
                <div class="relative">
                    <svg class="h-44 w-56 sm:h-48 sm:w-64" viewBox="0 0 200 160" fill="none">
                        <rect x="35" y="35" width="130" height="85" rx="10" fill="#EFF6FF" stroke="#CBD5E1" stroke-width="2"/>
                        <rect x="50" y="52" width="100" height="52" rx="6" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.5"/>
                        <path d="M100 62 82 69v11c0 11 7.5 19.5 18 24 10.5-4.5 18-13 18-24V69l-18-7Z" fill="#1E40AF"/>
                        <path d="m94 80 4.5 4.5 8-9" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="25" y="120" width="150" height="10" rx="5" fill="#0B2C53"/>
                        <path d="M75 130h50" stroke="#334155" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                    <span class="success-badge absolute -right-3 -top-3 flex h-11 w-11 items-center justify-center rounded-full bg-emerald-500 text-white shadow-lg shadow-emerald-500/40 ring-4 ring-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    </span>
                </div>
            </div>

            <a href="{{ $loginUrl }}" class="flex h-12 w-full items-center justify-center gap-2 rounded-2xl bg-[#1E40AF] px-5 text-sm font-extrabold uppercase tracking-wide text-white shadow-lg shadow-blue-700/25 transition hover:bg-[#1e3a8a] focus:outline-none focus:ring-4 focus:ring-blue-600/25">
                {{ $loginLabel }}
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">© {{ date('Y') }} {{ $instansi }} — Sistem Presensi Digital</p>
    </div>
</main>

<script>
(function() {
    sessionStorage.removeItem('reset_channel');
    sessionStorage.removeItem('reset_identifier');
    sessionStorage.removeItem('reset_masked');
    sessionStorage.removeItem('reset_token');
    sessionStorage.removeItem('reset_expires_in');
})();
</script>
</body>
</html>
