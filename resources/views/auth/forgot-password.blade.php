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
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lupa Password — {{ $instansi }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body {
            font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .method-tab {
            transition: all 0.25s ease;
        }
        .method-fields {
            transition: opacity 0.25s ease, transform 0.25s ease;
        }
        .method-fields.switching {
            opacity: 0;
            transform: translateY(4px);
        }
        .spinner {
            width: 1.05rem;
            height: 1.05rem;
            border-radius: 9999px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            animation: forgot-spin 0.75s linear infinite;
        }
        @keyframes forgot-spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="min-h-screen bg-[#F4F7FB] text-slate-800 antialiased">
<main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6 sm:py-12">
    <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-blue-200/50 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-28 -right-20 h-80 w-80 rounded-full bg-blue-100/80 blur-3xl" aria-hidden="true"></div>
    <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.05]" aria-hidden="true">
        <defs>
            <pattern id="forgot-corak" width="72" height="72" patternUnits="userSpaceOnUse">
                <path d="M36 8c8 10 12 14 22 22-10 8-14 12-22 22-8-10-12-14-22-22 10-8 14-12 22-22z" fill="none" stroke="#0B2C53" stroke-width="2"/>
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#forgot-corak)"/>
    </svg>

    <div class="relative w-full max-w-[520px]">
        <div class="mb-6 flex justify-center">
            <ol class="flex items-center">
                <li class="flex items-center gap-1.5 sm:gap-2" aria-current="step">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#1E40AF] text-white shadow-md shadow-blue-600/25 ring-4 ring-blue-600/15">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25h-6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-[#1E40AF] sm:text-sm">Akun</span>
                </li>
                <li class="mx-2 h-px w-8 bg-slate-300 sm:mx-3 sm:w-12" aria-hidden="true"></li>
                <li class="flex items-center gap-1.5 opacity-80 sm:gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-slate-400 sm:text-sm">Validasi</span>
                </li>
                <li class="mx-2 h-px w-8 bg-slate-300 sm:mx-3 sm:w-12" aria-hidden="true"></li>
                <li class="flex items-center gap-1.5 opacity-80 sm:gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25h-6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-slate-400 sm:text-sm">Password</span>
                </li>
                <li class="mx-2 h-px w-8 bg-slate-300 sm:mx-3 sm:w-12" aria-hidden="true"></li>
                <li class="flex items-center gap-1.5 opacity-80 sm:gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-slate-400 sm:text-sm">Selesai</span>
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
                <span class="flex h-20 w-20 items-center justify-center rounded-full bg-blue-50 ring-1 ring-blue-100" aria-hidden="true">
                    <svg class="h-10 w-10 text-[#1E40AF]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25h-6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                </span>
            </div>

            <h1 class="text-center text-2xl font-extrabold tracking-tight text-[#0B2C53] sm:text-[1.7rem]">Lupa Password?</h1>
            <p class="mx-auto mt-2 max-w-sm text-center text-sm leading-relaxed text-slate-500">Jangan khawatir. Pilih metode pemulihan, lalu masukkan data terdaftar Anda.</p>

            <div id="method-tabs" class="mt-6 grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1.5" role="tablist" aria-label="Metode pemulihan">
                <button type="button" id="tab-email" role="tab" aria-selected="true"
                    class="method-tab flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1E40AF] shadow-sm">
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path fill="#EA4335" d="M22 6.5 12 13 2 6.5V18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6.5Z"/><path fill="#4285F4" d="M2 6.5 5.5 4 12 8.5 18.5 4 22 6.5 12 13Z" opacity="0"/><path fill="#FBBC05" d="m2 6.5 3.5-2.5L12 8.5v4.5L2 6.5Z"/><path fill="#34A853" d="M22 6.5 18.5 4 12 8.5v4.5L22 6.5Z"/><path fill="#EA4335" d="M2 6.5 12 13v-4.5L5.5 4 2 6.5Z" opacity="0.85"/></svg>
                    <span>Gmail</span>
                </button>
                <button type="button" id="tab-wa" role="tab" aria-selected="false"
                    class="method-tab flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-slate-500 hover:text-slate-700">
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path fill="#25D366" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.2-.3.4-.1.7.2.3.9 1.5 2 2.4 2.2 1.9 3.2 2 3.5 1.7.1-.2.5-.6.7-.8l.6-.2 2 .9c.3.2.5.3.6.4 0 .1 0 .7-.2 1.2Z"/></svg>
                    <span>WhatsApp</span>
                </button>
            </div>

            <div id="error-msg" class="mt-4 hidden items-start gap-3 rounded-2xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 ring-1 ring-rose-200" role="alert" aria-live="polite">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                <span id="error-text"></span>
            </div>
            <div id="success-msg" class="mt-4 hidden items-start gap-3 rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200" role="status" aria-live="polite">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                <span id="success-text"></span>
            </div>

            <form id="forgot-form" class="mt-5 space-y-4" novalidate>
                <div id="method-fields" class="method-fields space-y-4">
                    <div id="field-email">
                        <label for="email" class="mb-1.5 block text-sm font-bold text-slate-700">Alamat Gmail</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                            <input id="email" name="email" type="email" autocomplete="email" inputmode="email"
                                class="h-12 w-full rounded-2xl border border-slate-300 bg-slate-50/60 pl-12 pr-4 text-[15px] font-medium text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#1E40AF] focus:bg-white focus:ring-4 focus:ring-blue-600/15"
                                placeholder="nama@gmail.com">
                        </div>
                        <p class="mt-1.5 flex items-start gap-1.5 text-xs leading-relaxed text-slate-500">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#1E40AF]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12v-.008Z"/></svg>
                            <span>Masukkan alamat Gmail yang terdaftar. Kode OTP akan dikirim melalui Gmail Anda.</span>
                        </p>
                    </div>

                    <div id="field-wa" class="hidden">
                        <label for="no_hp" class="mb-1.5 block text-sm font-bold text-slate-700">Nomor WhatsApp</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" aria-hidden="true"><path fill="#25D366" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.2-.3.4-.1.7.2.3.9 1.5 2 2.4 2.2 1.9 3.2 2 3.5 1.7.1-.2.5-.6.7-.8l.6-.2 2 .9c.3.2.5.3.6.4 0 .1 0 .7-.2 1.2Z"/></svg>
                            <input id="no_hp" name="no_hp" type="tel" inputmode="tel" autocomplete="tel"
                                class="h-12 w-full rounded-2xl border border-slate-300 bg-slate-50/60 pl-12 pr-4 text-[15px] font-medium text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#1E40AF] focus:bg-white focus:ring-4 focus:ring-blue-600/15"
                                placeholder="08xxxxxxxxxx">
                        </div>
                        <p class="mt-1.5 flex items-start gap-1.5 text-xs leading-relaxed text-slate-500">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#1E40AF]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12v-.008Z"/></svg>
                            <span>Masukkan nomor WhatsApp yang terdaftar. Kode OTP akan dikirim melalui WhatsApp Anda.</span>
                        </p>
                    </div>
                </div>

                <button type="submit" id="btn-submit"
                    class="flex h-12 w-full items-center justify-center gap-2.5 rounded-2xl bg-[#1E40AF] text-sm font-extrabold uppercase tracking-wide text-white shadow-lg shadow-blue-700/25 transition hover:bg-[#1e3a8a] focus:outline-none focus:ring-4 focus:ring-blue-600/25 disabled:cursor-not-allowed disabled:opacity-60">
                    <span id="btn-spinner" class="spinner hidden" aria-hidden="true"></span>
                    <span id="btn-text">Kirim Kode OTP</span>
                </button>

                <div class="relative py-1">
                    <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
                    <div class="relative flex justify-center text-xs"><span class="bg-white px-2 text-slate-400">atau</span></div>
                </div>

                <a href="/absensi/login"
                    class="flex h-11 w-full items-center justify-center gap-2 rounded-2xl border border-slate-300 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Kembali ke Login
                </a>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">© {{ date('Y') }} {{ $instansi }} — Sistem Presensi Digital</p>
    </div>
</main>

<script>
(function () {
    var form = document.getElementById('forgot-form');
    var btnSubmit = document.getElementById('btn-submit');
    var btnText = document.getElementById('btn-text');
    var btnSpinner = document.getElementById('btn-spinner');
    var errorMsg = document.getElementById('error-msg');
    var errorText = document.getElementById('error-text');
    var successMsg = document.getElementById('success-msg');
    var successText = document.getElementById('success-text');

    var emailInput = document.getElementById('email');
    var phoneInput = document.getElementById('no_hp');
    var tabEmail = document.getElementById('tab-email');
    var tabWa = document.getElementById('tab-wa');
    var fieldEmail = document.getElementById('field-email');
    var fieldWa = document.getElementById('field-wa');
    var methodFields = document.getElementById('method-fields');

    var channel = 'email';

    var TAB_ACTIVE = 'method-tab flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1E40AF] shadow-sm';
    var TAB_INACTIVE = 'method-tab flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-slate-500 hover:text-slate-700';

    function hideMessages() {
        errorMsg.classList.add('hidden');
        errorMsg.classList.remove('flex');
        successMsg.classList.add('hidden');
        successMsg.classList.remove('flex');
    }

    function showError(text) {
        successMsg.classList.add('hidden');
        successMsg.classList.remove('flex');
        errorText.textContent = text;
        errorMsg.classList.remove('hidden');
        errorMsg.classList.add('flex');
    }

    function selectMethod(next) {
        if (channel === next) return;
        channel = next;
        hideMessages();
        methodFields.classList.add('switching');

        setTimeout(function () {
            if (channel === 'whatsapp') {
                tabWa.className = TAB_ACTIVE;
                tabWa.setAttribute('aria-selected', 'true');
                tabEmail.className = TAB_INACTIVE;
                tabEmail.setAttribute('aria-selected', 'false');
                fieldEmail.classList.add('hidden');
                fieldWa.classList.remove('hidden');
                phoneInput.focus();
            } else {
                tabEmail.className = TAB_ACTIVE;
                tabEmail.setAttribute('aria-selected', 'true');
                tabWa.className = TAB_INACTIVE;
                tabWa.setAttribute('aria-selected', 'false');
                fieldWa.classList.add('hidden');
                fieldEmail.classList.remove('hidden');
                emailInput.focus();
            }
            methodFields.classList.remove('switching');
        }, 160);
    }

    tabEmail.addEventListener('click', function () {
        selectMethod('email');
    });

    tabWa.addEventListener('click', function () {
        selectMethod('whatsapp');
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        hideMessages();

        var identifier = (channel === 'whatsapp' ? phoneInput.value : emailInput.value).trim();

        if (!identifier) {
            showError(channel === 'whatsapp' ? 'Nomor WhatsApp wajib diisi.' : 'Alamat Gmail wajib diisi.');
            return;
        }

        if (channel === 'whatsapp') {
            var digits = identifier.replace(/[^0-9]/g, '');
            if (!/^(62|0)?8[0-9]{8,12}$/.test(digits)) {
                showError('Format nomor WhatsApp tidak valid. Contoh: 081234567890.');
                return;
            }
        } else {
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(identifier)) {
                showError('Format alamat Gmail tidak valid.');
                return;
            }
        }

        btnSubmit.disabled = true;
        btnSpinner.classList.remove('hidden');
        btnText.textContent = 'Mengirim...';

        try {
            var res = await fetch('/api/auth/forgot-password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ channel: channel, identifier: identifier })
            });

            var json = await res.json().catch(function () { return {}; });

            if (json.success) {
                var masked = (json.data && json.data.target_masked) || identifier;
                sessionStorage.setItem('reset_channel', channel);
                sessionStorage.setItem('reset_identifier', identifier);
                sessionStorage.setItem('reset_masked', masked);
                sessionStorage.removeItem('reset_token');
                if (json.data && json.data.expires_in) {
                    sessionStorage.setItem('reset_expires_in', String(json.data.expires_in));
                } else {
                    sessionStorage.removeItem('reset_expires_in');
                }

                successText.textContent = 'Jika data terdaftar, kode OTP telah dikirim ke ' + masked + '.';
                successMsg.classList.remove('hidden');
                successMsg.classList.add('flex');

                setTimeout(function () {
                    window.location.href = '/verifikasi-otp';
                }, 1200);
            } else {
                showError((json.error && json.error.message) || 'Gagal mengirim OTP.');
            }
        } catch (err) {
            showError('Tidak dapat terhubung ke server.');
        } finally {
            btnSubmit.disabled = false;
            btnSpinner.classList.add('hidden');
            btnText.textContent = 'Kirim Kode OTP';
        }
    });
})();
</script>
</body>
</html>
