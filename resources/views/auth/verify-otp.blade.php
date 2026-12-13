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
    <title>Verifikasi OTP — {{ $instansi }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body {
            font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .otp-input {
            width: 100%;
            min-width: 0;
            aspect-ratio: 1 / 1;
            max-height: 60px;
            text-align: center;
            font-size: clamp(18px, 5.5vw, 22px);
            font-weight: 700;
            color: #0B2C53;
            background: #fff;
            border: 2px solid #CBD5E1;
            border-radius: 12px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .otp-input:focus {
            border-color: #1E40AF;
            box-shadow: 0 0 0 4px rgba(30, 64, 175, 0.15);
        }
        .otp-input.filled {
            border-color: #1E40AF;
            background: #EFF6FF;
        }
        .spinner {
            width: 1.05rem;
            height: 1.05rem;
            border-radius: 9999px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            animation: otp-spin 0.75s linear infinite;
        }
        @keyframes otp-spin {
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
            <pattern id="otp-corak" width="72" height="72" patternUnits="userSpaceOnUse">
                <path d="M36 8c8 10 12 14 22 22-10 8-14 12-22 22-8-10-12-14-22-22 10-8 14-12 22-22z" fill="none" stroke="#0B2C53" stroke-width="2"/>
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#otp-corak)"/>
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
                <li class="flex items-center gap-1.5 sm:gap-2" aria-current="step">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#1E40AF] text-white shadow-md shadow-blue-600/25 ring-4 ring-blue-600/15">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    </span>
                    <span class="text-xs font-bold text-[#1E40AF] sm:text-sm">Validasi</span>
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

            <div class="mb-5 flex justify-center">
                <span id="channel-icon" class="flex h-20 w-20 items-center justify-center rounded-full bg-blue-50 ring-1 ring-blue-100" aria-hidden="true">
                    <svg id="icon-email" class="h-10 w-10 text-[#1E40AF]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                    <svg id="icon-wa" class="hidden h-10 w-10" viewBox="0 0 24 24"><path fill="#25D366" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.2-.3.4-.1.7.2.3.9 1.5 2 2.4 2.2 1.9 3.2 2 3.5 1.7.1-.2.5-.6.7-.8l.6-.2 2 .9c.3.2.5.3.6.4 0 .1 0 .7-.2 1.2Z"/></svg>
                </span>
            </div>

            <h1 class="text-center text-2xl font-extrabold tracking-tight text-[#0B2C53] sm:text-[1.7rem]">Verifikasi Kode OTP</h1>
            <p class="mx-auto mt-2 max-w-sm text-center text-sm leading-relaxed text-slate-500">
                Kami telah mengirimkan kode verifikasi 6 digit ke <span id="email-display" class="font-semibold text-[#0B2C53]"></span> <span id="channel-label" class="text-slate-500"></span>.
                <span id="otp-expiry-note" class="mt-1 block text-xs text-slate-400"></span>
            </p>

            <div id="error-msg" class="mt-4 hidden items-start gap-3 rounded-2xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 ring-1 ring-rose-200" role="alert" aria-live="polite">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                <span id="error-text"></span>
            </div>
            <div id="success-msg" class="mt-4 hidden items-start gap-3 rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200" role="status" aria-live="polite">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                <span id="success-text"></span>
            </div>

            <form id="verify-form" class="mt-6 space-y-5">
                <div>
                    <label class="mb-3 block text-center text-sm font-bold text-slate-700">Masukkan Kode OTP</label>
                    <div id="otp-container" class="flex items-center justify-center gap-2 sm:gap-2.5">
                        @for ($i = 0; $i < 6; $i++)
                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" class="otp-input"
                                data-index="{{ $i }}" aria-label="Digit {{ $i + 1 }}">
                        @endfor
                    </div>
                    <p id="otp-timer-note" class="mt-3 text-center text-xs font-medium text-slate-400" aria-live="polite"></p>
                </div>

                <button type="submit" id="btn-submit" class="flex h-12 w-full items-center justify-center gap-2.5 rounded-2xl bg-[#1E40AF] text-sm font-extrabold uppercase tracking-wide text-white shadow-lg shadow-blue-700/25 transition hover:bg-[#1e3a8a] focus:outline-none focus:ring-4 focus:ring-blue-600/25 disabled:cursor-not-allowed disabled:opacity-60">
                    <span id="btn-spinner" class="spinner hidden" aria-hidden="true"></span>
                    <span id="btn-text">Verifikasi</span>
                </button>

                <div class="text-center text-sm">
                    <span class="text-slate-600">Tidak menerima kode? </span>
                    <button type="button" id="btn-resend" class="font-bold text-[#1E40AF] hover:underline disabled:cursor-not-allowed disabled:opacity-50">
                        Kirim Ulang
                    </button>
                    <span id="timer" class="ml-1 font-medium text-slate-500"></span>
                </div>

                <a href="/lupa-password" class="flex h-11 w-full items-center justify-center gap-2 rounded-2xl border border-slate-300 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Kembali
                </a>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">© {{ date('Y') }} {{ $instansi }} — Sistem Presensi Digital</p>
    </div>
</main>

<script>
(function() {
    var channel = sessionStorage.getItem('reset_channel') || 'email';
    var identifier = sessionStorage.getItem('reset_identifier');
    var targetMasked = sessionStorage.getItem('reset_masked') || identifier;
    var isWhatsApp = channel === 'whatsapp';

    if (!identifier) {
        window.location.href = '/lupa-password';
        return;
    }

    document.getElementById('email-display').textContent = targetMasked;
    document.getElementById('channel-label').textContent = isWhatsApp ? '(WhatsApp)' : '(Gmail)';
    document.getElementById('icon-email').classList.toggle('hidden', isWhatsApp);
    document.getElementById('icon-wa').classList.toggle('hidden', !isWhatsApp);
    document.getElementById('channel-icon').className = 'flex h-20 w-20 items-center justify-center rounded-full ring-1 ' + (isWhatsApp ? 'bg-emerald-50 ring-emerald-100' : 'bg-blue-50 ring-blue-100');

    var form = document.getElementById('verify-form');
    var btnSubmit = document.getElementById('btn-submit');
    var btnText = document.getElementById('btn-text');
    var btnSpinner = document.getElementById('btn-spinner');
    var btnResend = document.getElementById('btn-resend');
    var timerEl = document.getElementById('timer');
    var otpTimerNote = document.getElementById('otp-timer-note');
    var errorMsg = document.getElementById('error-msg');
    var errorText = document.getElementById('error-text');
    var successMsg = document.getElementById('success-msg');
    var successText = document.getElementById('success-text');
    var otpInputs = document.querySelectorAll('.otp-input');

    var countdown = 60;
    var timerInterval = null;
    var expirySeconds = parseInt(sessionStorage.getItem('reset_expires_in') || '300', 10);
    var expiryInterval = null;

    function formatDuration(totalSeconds) {
        var minutes = Math.floor(totalSeconds / 60);
        var seconds = totalSeconds % 60;
        return minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
    }

    function startExpiryTimer() {
        if (expiryInterval) clearInterval(expiryInterval);
        var remaining = expirySeconds;
        function render() {
            if (remaining <= 0) {
                otpTimerNote.textContent = 'Kode OTP telah kedaluwarsa. Silakan kirim ulang kode baru.';
                otpTimerNote.className = 'mt-3 text-center text-xs font-semibold text-rose-600';
                clearInterval(expiryInterval);
                return;
            }
            otpTimerNote.textContent = 'Kode OTP berlaku ' + formatDuration(remaining) + ' lagi.';
            otpTimerNote.className = 'mt-3 text-center text-xs font-medium text-slate-400';
            remaining--;
        }
        render();
        expiryInterval = setInterval(render, 1000);
    }

    function startResendTimer() {
        countdown = 60;
        btnResend.disabled = true;
        if (timerInterval) clearInterval(timerInterval);
        timerInterval = setInterval(function() {
            countdown--;
            timerEl.textContent = countdown > 0 ? '(' + countdown + 's)' : '';
            if (countdown <= 0) {
                clearInterval(timerInterval);
                btnResend.disabled = false;
                timerEl.textContent = '';
            }
        }, 1000);
        timerEl.textContent = '(' + countdown + 's)';
    }

    startExpiryTimer();
    startResendTimer();

    function setFocusState(input, active) {
        input.style.borderColor = active ? '#1E40AF' : '#CBD5E1';
        input.style.boxShadow = active ? '0 0 0 4px rgba(30,64,175,0.15)' : 'none';
    }

    function paintInputs() {
        otpInputs.forEach(function(input) {
            input.classList.toggle('filled', input.value !== '');
        });
    }

    otpInputs.forEach(function(input, index) {
        input.addEventListener('input', function(e) {
            var value = e.target.value;
            if (value && !/^[0-9]$/.test(value)) {
                input.value = '';
                hideMessages();
                return;
            }
            hideMessages();
            paintInputs();
            if (value && index < otpInputs.length - 1) {
                otpInputs[index + 1].focus();
            }
        });

        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace') {
                if (!e.target.value && index > 0) {
                    otpInputs[index - 1].focus();
                }
            } else if (e.key === 'ArrowLeft' && index > 0) {
                otpInputs[index - 1].focus();
            } else if (e.key === 'ArrowRight' && index < otpInputs.length - 1) {
                otpInputs[index + 1].focus();
            }
        });

        input.addEventListener('focus', function() { setFocusState(input, true); });
        input.addEventListener('blur', function() { setFocusState(input, false); });

        input.addEventListener('paste', function(e) {
            e.preventDefault();
            var paste = (e.clipboardData || window.clipboardData).getData('text');
            var digits = paste.replace(/\D/g, '').split('').slice(0, 6);
            digits.forEach(function(digit, i) {
                if (otpInputs[i]) {
                    otpInputs[i].value = digit;
                }
            });
            hideMessages();
            paintInputs();
            if (digits.length > 0) {
                otpInputs[Math.min(digits.length, 5)].focus();
            }
        });
    });

    if (otpInputs[0]) otpInputs[0].focus();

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

    function showSuccess(text) {
        errorMsg.classList.add('hidden');
        errorMsg.classList.remove('flex');
        successText.textContent = text;
        successMsg.classList.remove('hidden');
        successMsg.classList.add('flex');
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        hideMessages();

        var otp = Array.prototype.map.call(otpInputs, function(input) { return input.value; }).join('');

        if (otp.length !== 6) {
            showError('Masukkan 6 digit kode OTP.');
            return;
        }

        btnSubmit.disabled = true;
        btnSpinner.classList.remove('hidden');
        btnText.textContent = 'Memverifikasi...';

        try {
            var res = await fetch('/api/auth/verify-otp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ channel: channel, identifier: identifier, otp: otp })
            });

            var json = await res.json().catch(function () { return {}; });

            if (json.success) {
                sessionStorage.setItem('reset_token', json.data.reset_token);
                showSuccess(json.message || 'Verifikasi berhasil.');

                setTimeout(function() {
                    window.location.href = '/atur-password-baru';
                }, 1000);
            } else {
                var msg = (json.error && json.error.message) || 'Kode OTP salah atau kedaluwarsa.';
                showError(msg);

                otpInputs.forEach(function(input) { input.value = ''; });
                paintInputs();
                otpInputs[0].focus();
            }
        } catch (err) {
            showError('Tidak dapat terhubung ke server.');
        } finally {
            btnSubmit.disabled = false;
            btnSpinner.classList.add('hidden');
            btnText.textContent = 'Verifikasi';
        }
    });

    btnResend.addEventListener('click', async function() {
        hideMessages();

        btnResend.disabled = true;
        var originalText = btnResend.textContent;
        btnResend.textContent = 'Mengirim...';

        try {
            var res = await fetch('/api/auth/resend-otp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ channel: channel, identifier: identifier })
            });

            var json = await res.json().catch(function () { return {}; });

            if (json.success) {
                if (json.data && json.data.expires_in) {
                    expirySeconds = parseInt(json.data.expires_in, 10);
                    sessionStorage.setItem('reset_expires_in', String(expirySeconds));
                    startExpiryTimer();
                }
                showSuccess(isWhatsApp ? 'Kode OTP baru telah dikirim melalui WhatsApp.' : 'Kode OTP baru telah dikirim melalui Gmail.');
                startResendTimer();
            } else {
                showError((json.error && json.error.message) || 'Gagal mengirim ulang kode.');
                btnResend.disabled = false;
            }
        } catch (err) {
            showError('Tidak dapat terhubung ke server.');
            btnResend.disabled = false;
        } finally {
            btnResend.textContent = originalText;
        }
    });
})();
</script>
</body>
</html>
