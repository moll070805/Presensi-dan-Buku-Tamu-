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
    <title>Atur Password Baru — {{ $instansi }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body {
            font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .reset-shell input::placeholder {
            color: #94a3b8;
        }
        .field-correct {
            border-color: #10b981 !important;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.12) !important;
        }
        .field-error {
            border-color: #f43f5e !important;
            box-shadow: 0 0 0 4px rgba(244, 63, 94, 0.12) !important;
        }
        .spinner {
            width: 1.05rem;
            height: 1.05rem;
            border-radius: 9999px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            animation: reset-spin 0.75s linear infinite;
        }
        @keyframes reset-spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="min-h-screen bg-[#F4F7FB] text-slate-800 antialiased">
<main class="reset-shell relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6 sm:py-12">
    <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-blue-200/50 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-28 -right-20 h-80 w-80 rounded-full bg-blue-100/80 blur-3xl" aria-hidden="true"></div>
    <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.05]" aria-hidden="true">
        <defs>
            <pattern id="reset-corak" width="72" height="72" patternUnits="userSpaceOnUse">
                <path d="M36 8c8 10 12 14 22 22-10 8-14 12-22 22-8-10-12-14-22-22 10-8 14-12 22-22z" fill="none" stroke="#0B2C53" stroke-width="2"/>
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#reset-corak)"/>
    </svg>

    <div class="relative w-full max-w-[540px]">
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
                <li class="flex items-center gap-1.5 sm:gap-2" aria-current="step">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#1E40AF] text-white shadow-md shadow-blue-600/25 ring-4 ring-blue-600/15">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25h-6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-[#1E40AF] sm:text-sm">Password</span>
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

            <h1 class="text-center text-2xl font-extrabold tracking-tight text-[#0B2C53] sm:text-[1.7rem]">Atur Password Baru</h1>
            <p class="mx-auto mt-2 max-w-sm text-center text-sm leading-relaxed text-slate-500">Masukkan password baru Anda di bawah ini.</p>

            <div id="error-msg" class="mt-4 hidden items-start gap-3 rounded-2xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 ring-1 ring-rose-200" role="alert" aria-live="polite">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                <span id="error-text"></span>
            </div>
            <div id="success-msg" class="mt-4 hidden items-start gap-3 rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200" role="status" aria-live="polite">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                <span id="success-text"></span>
            </div>

            <form id="reset-form" class="mt-6 space-y-5" novalidate>
                <div>
                    <label for="password" class="mb-2 block text-sm font-bold text-slate-700">Password Baru</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25h-6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                            class="w-full rounded-2xl border border-slate-300 bg-slate-50/60 py-3.5 pl-12 pr-12 text-[15px] font-medium text-slate-900 outline-none transition focus:border-[#1E40AF] focus:bg-white focus:ring-4 focus:ring-blue-600/15"
                            placeholder="Minimal 8 karakter">
                        <button type="button" id="toggle-password" class="absolute right-2 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-[#0B2C53]" aria-label="Tampilkan atau sembunyikan password baru">
                            <svg id="eye-off" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                            <svg id="eye-on" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                        </button>
                    </div>
                    <div class="mt-3">
                        <div class="flex items-center justify-between text-[11px] font-bold">
                            <span class="uppercase tracking-wide text-slate-400">Kekuatan password</span>
                            <span id="strength-label" class="text-slate-400">Masukkan password</span>
                        </div>
                        <div class="mt-1.5 grid grid-cols-4 gap-1.5" aria-hidden="true">
                            <span class="strength-seg h-1.5 rounded-full bg-slate-200 transition"></span>
                            <span class="strength-seg h-1.5 rounded-full bg-slate-200 transition"></span>
                            <span class="strength-seg h-1.5 rounded-full bg-slate-200 transition"></span>
                            <span class="strength-seg h-1.5 rounded-full bg-slate-200 transition"></span>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-bold text-slate-700">Konfirmasi Password Baru</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                            class="w-full rounded-2xl border border-slate-300 bg-slate-50/60 py-3.5 pl-12 pr-12 text-[15px] font-medium text-slate-900 outline-none transition focus:border-[#1E40AF] focus:bg-white focus:ring-4 focus:ring-blue-600/15"
                            placeholder="Masukkan ulang password baru">
                        <button type="button" id="toggle-password-confirm" class="absolute right-2 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-[#0B2C53]" aria-label="Tampilkan atau sembunyikan konfirmasi password baru">
                            <svg id="eye-off-confirm" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                            <svg id="eye-on-confirm" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                        </button>
                    </div>
                    <p id="match-feedback" class="mt-2 hidden items-center gap-1.5 text-xs font-semibold" aria-live="polite">
                        <span id="match-icon"></span><span id="match-text"></span>
                    </p>
                </div>

                <div class="rounded-2xl bg-blue-50/70 p-4 ring-1 ring-blue-100">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-[#0B2C53]">Persyaratan Password</p>
                    <ul class="mt-3 space-y-2 text-[13px] font-medium text-slate-500">
                        <li class="flex items-center gap-2.5">
                            <span id="req-length-icon" class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            <span id="req-length-text">Minimal 8 karakter</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span id="req-letter-icon" class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            <span id="req-letter-text">Mengandung huruf</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span id="req-number-icon" class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            <span id="req-number-text">Mengandung angka</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span id="req-match-icon" class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            <span id="req-match-text">Password dan konfirmasi sama</span>
                        </li>
                    </ul>
                </div>

                <button type="submit" id="btn-submit" class="flex h-12 w-full items-center justify-center gap-2.5 rounded-2xl bg-[#1E40AF] text-sm font-extrabold uppercase tracking-wide text-white shadow-lg shadow-blue-700/25 transition hover:bg-[#1e3a8a] focus:outline-none focus:ring-4 focus:ring-blue-600/25 disabled:cursor-not-allowed disabled:opacity-60">
                    <span id="btn-spinner" class="spinner hidden" aria-hidden="true"></span>
                    <span id="btn-text">Simpan Password</span>
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">© {{ date('Y') }} {{ $instansi }} — Sistem Presensi Digital</p>
    </div>
</main>

<script>
(function() {
    var channel = sessionStorage.getItem('reset_channel') || 'email';
    var identifier = sessionStorage.getItem('reset_identifier');
    var resetToken = sessionStorage.getItem('reset_token');

    if (!identifier || !resetToken) {
        window.location.href = '/lupa-password';
        return;
    }

    var form = document.getElementById('reset-form');
    var btnSubmit = document.getElementById('btn-submit');
    var btnText = document.getElementById('btn-text');
    var btnSpinner = document.getElementById('btn-spinner');
    var errorMsg = document.getElementById('error-msg');
    var errorText = document.getElementById('error-text');
    var successMsg = document.getElementById('success-msg');
    var successText = document.getElementById('success-text');
    var passwordInput = document.getElementById('password');
    var confirmInput = document.getElementById('password_confirmation');
    var strengthLabel = document.getElementById('strength-label');
    var strengthSegments = Array.prototype.slice.call(document.querySelectorAll('.strength-seg'));
    var lengthIcon = document.getElementById('req-length-icon');
    var lengthText = document.getElementById('req-length-text');
    var letterIcon = document.getElementById('req-letter-icon');
    var letterText = document.getElementById('req-letter-text');
    var numberIcon = document.getElementById('req-number-icon');
    var numberText = document.getElementById('req-number-text');
    var matchIcon = document.getElementById('req-match-icon');
    var matchText = document.getElementById('req-match-text');
    var matchFeedback = document.getElementById('match-feedback');
    var matchStateIcon = document.getElementById('match-icon');
    var matchStateText = document.getElementById('match-text');

    document.getElementById('toggle-password').addEventListener('click', function() {
        var show = passwordInput.type === 'password';
        passwordInput.type = show ? 'text' : 'password';
        document.getElementById('eye-off').classList.toggle('hidden', show);
        document.getElementById('eye-on').classList.toggle('hidden', !show);
        passwordInput.focus();
    });

    document.getElementById('toggle-password-confirm').addEventListener('click', function() {
        var show = confirmInput.type === 'password';
        confirmInput.type = show ? 'text' : 'password';
        document.getElementById('eye-off-confirm').classList.toggle('hidden', show);
        document.getElementById('eye-on-confirm').classList.toggle('hidden', !show);
        confirmInput.focus();
    });

    function setChecklist(icon, text, valid, hasValue) {
        icon.className = icon.className.replace(/bg-[a-z0-9-]+|text-[a-z0-9-]+/g, '').trim();
        if (hasValue && valid) {
            icon.classList.add('bg-emerald-500', 'text-white');
            text.classList.add('text-emerald-700');
            text.classList.remove('text-slate-500');
        } else {
            icon.classList.add('bg-slate-200', 'text-slate-500');
            text.classList.remove('text-emerald-700');
            text.classList.add('text-slate-500');
        }
    }

    function updatePasswordFeedback() {
        var password = passwordInput.value;
        var confirm = confirmInput.value;
        var lengthValid = password.length >= 8;
        var letterValid = /[A-Za-z]/.test(password);
        var numberValid = /\d/.test(password);

        var score = 0;
        if (password.length > 0) score += 1;
        if (password.length >= 8) score += 1;
        if (letterValid && numberValid) score += 1;
        if (password.length >= 12 && /[^A-Za-z0-9]/.test(password)) score += 1;

        var labels = ['Masukkan password', 'Sangat lemah', 'Lemah', 'Sedang', 'Kuat'];
        var colors = ['bg-slate-200', 'bg-rose-500', 'bg-amber-500', 'bg-sky-500', 'bg-emerald-500'];
        var textColors = ['text-slate-400', 'text-rose-600', 'text-amber-600', 'text-sky-600', 'text-emerald-600'];
        strengthSegments.forEach(function (segment, index) {
            segment.className = 'strength-seg h-1.5 rounded-full transition ' + (index < score ? colors[score] : 'bg-slate-200');
        });
        strengthLabel.textContent = labels[score];
        strengthLabel.className = textColors[score];

        setChecklist(lengthIcon, lengthText, lengthValid, password.length > 0);
        setChecklist(letterIcon, letterText, letterValid, password.length > 0);
        setChecklist(numberIcon, numberText, numberValid, password.length > 0);

        var matchValid = confirm.length > 0 && password === confirm;
        setChecklist(matchIcon, matchText, matchValid, confirm.length > 0);

        passwordInput.classList.toggle('field-correct', lengthValid && letterValid && numberValid);
        passwordInput.classList.toggle('field-error', password.length > 0 && !(lengthValid && letterValid && numberValid));
        confirmInput.classList.toggle('field-correct', matchValid);
        confirmInput.classList.toggle('field-error', confirm.length > 0 && !matchValid);

        if (confirm.length === 0) {
            matchFeedback.classList.add('hidden');
            matchFeedback.classList.remove('flex');
        } else {
            matchFeedback.classList.remove('hidden');
            matchFeedback.classList.add('flex');
            matchFeedback.classList.toggle('text-emerald-600', matchValid);
            matchFeedback.classList.toggle('text-rose-600', !matchValid);
            matchStateText.textContent = matchValid ? 'Password cocok' : 'Password belum cocok';
            matchStateIcon.innerHTML = matchValid
                ? '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>'
                : '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>';
        }
    }

    passwordInput.addEventListener('input', updatePasswordFeedback);
    confirmInput.addEventListener('input', updatePasswordFeedback);
    updatePasswordFeedback();

    function showError(message) {
        successMsg.classList.add('hidden');
        successMsg.classList.remove('flex');
        errorText.textContent = message;
        errorMsg.classList.remove('hidden');
        errorMsg.classList.add('flex');
    }

    function showSuccess(message) {
        errorMsg.classList.add('hidden');
        errorMsg.classList.remove('flex');
        successText.textContent = message;
        successMsg.classList.remove('hidden');
        successMsg.classList.add('flex');
    }

    function clearRecoveryData() {
        sessionStorage.removeItem('reset_channel');
        sessionStorage.removeItem('reset_identifier');
        sessionStorage.removeItem('reset_masked');
        sessionStorage.removeItem('reset_token');
        sessionStorage.removeItem('reset_expires_in');
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        var password = passwordInput.value;
        var confirm = confirmInput.value;

        if (password.length < 8) {
            showError('Password minimal 8 karakter.');
            passwordInput.focus();
            return;
        }

        if (!/[A-Za-z]/.test(password) || !/\d/.test(password)) {
            showError('Password harus kombinasi huruf dan angka.');
            passwordInput.focus();
            return;
        }

        if (password !== confirm) {
            showError('Password dan konfirmasi tidak sama.');
            confirmInput.focus();
            return;
        }

        btnSubmit.disabled = true;
        btnSpinner.classList.remove('hidden');
        btnText.textContent = 'Menyimpan...';
        errorMsg.classList.add('hidden');
        errorMsg.classList.remove('flex');
        successMsg.classList.add('hidden');
        successMsg.classList.remove('flex');

        try {
            var res = await fetch('/api/auth/reset-password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    channel: channel,
                    identifier: identifier,
                    reset_token: resetToken,
                    password: password,
                    password_confirmation: confirm
                })
            });

            var json = await res.json().catch(function () { return {}; });

            if (json.success) {
                clearRecoveryData();
                showSuccess(json.message || 'Password berhasil diubah.');

                setTimeout(function() {
                    window.location.href = '/password-berhasil';
                }, 1000);
            } else {
                var msg = (json.error && json.error.message) || 'Gagal mengubah password.';
                showError(msg);
            }
        } catch (err) {
            showError('Tidak dapat terhubung ke server.');
        } finally {
            btnSubmit.disabled = false;
            btnSpinner.classList.add('hidden');
            btnText.textContent = 'Simpan Password';
        }
    });
})();
</script>
</body>
</html>
