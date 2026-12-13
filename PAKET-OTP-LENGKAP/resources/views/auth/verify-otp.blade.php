@extends('layouts.guest')

@section('title', 'Verifikasi OTP')

@section('content')
<div class="mx-auto w-full max-w-md">
    <div class="mb-6 flex justify-center">
        <div class="flex items-center gap-2">
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </div>
                <span class="text-xs font-semibold text-emerald-600">Email</span>
            </div>
            <svg class="h-4 w-4 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#1E40AF] text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                </div>
                <span class="text-xs font-semibold text-[#1E40AF]">Validasi</span>
            </div>
            <svg class="h-4 w-4 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                </div>
                <span class="text-xs font-semibold text-slate-400">Password</span>
            </div>
            <svg class="h-4 w-4 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                </div>
                <span class="text-xs font-semibold text-slate-400">Selesai</span>
            </div>
        </div>
    </div>

    <div class="rounded-xl bg-white p-8 shadow-md">
        <div class="mb-6 flex justify-center">
            <div class="flex h-20 w-20 items-center justify-center rounded-full bg-blue-50">
                <svg class="h-10 w-10 text-[#1E40AF]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/>
                </svg>
            </div>
        </div>

        <h1 class="text-center text-2xl font-bold text-[#0B2C53]">Verifikasi Kode OTP</h1>
        <p class="mt-2 text-center text-sm text-[#64748B]">Kami telah mengirimkan kode verifikasi 6 digit ke <span id="email-display" class="font-semibold text-[#0B2C53]"></span> <span id="channel-label" class="text-slate-500"></span></p>

        <div id="error-msg" class="mt-4 hidden rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-red-200"></div>
        <div id="success-msg" class="mt-4 hidden rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200"></div>

        <form id="verify-form" class="mt-6 space-y-6">
            <div>
                <label class="mb-3 block text-center text-sm font-medium text-slate-700">Masukkan Kode OTP</label>
                <div id="otp-container" style="display:flex;justify-content:center;gap:8px;flex-wrap:nowrap;">
                    <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" class="otp-input"
                        data-index="0" aria-label="Digit 1"
                        style="width:52px;height:52px;text-align:center;font-size:20px;font-weight:700;color:#0B2C53;background:#FFFFFF;border:2px solid #CBD5E1;border-radius:10px;outline:none;">
                    <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" class="otp-input"
                        data-index="1" aria-label="Digit 2"
                        style="width:52px;height:52px;text-align:center;font-size:20px;font-weight:700;color:#0B2C53;background:#FFFFFF;border:2px solid #CBD5E1;border-radius:10px;outline:none;">
                    <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" class="otp-input"
                        data-index="2" aria-label="Digit 3"
                        style="width:52px;height:52px;text-align:center;font-size:20px;font-weight:700;color:#0B2C53;background:#FFFFFF;border:2px solid #CBD5E1;border-radius:10px;outline:none;">
                    <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" class="otp-input"
                        data-index="3" aria-label="Digit 4"
                        style="width:52px;height:52px;text-align:center;font-size:20px;font-weight:700;color:#0B2C53;background:#FFFFFF;border:2px solid #CBD5E1;border-radius:10px;outline:none;">
                    <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" class="otp-input"
                        data-index="4" aria-label="Digit 5"
                        style="width:52px;height:52px;text-align:center;font-size:20px;font-weight:700;color:#0B2C53;background:#FFFFFF;border:2px solid #CBD5E1;border-radius:10px;outline:none;">
                    <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="one-time-code" class="otp-input"
                        data-index="5" aria-label="Digit 6"
                        style="width:52px;height:52px;text-align:center;font-size:20px;font-weight:700;color:#0B2C53;background:#FFFFFF;border:2px solid #CBD5E1;border-radius:10px;outline:none;">
                </div>
            </div>

            <button type="submit" id="btn-submit" class="w-full rounded-lg bg-[#1E40AF] px-4 py-3 text-sm font-bold uppercase tracking-wide text-white hover:bg-[#1e3a8a]">
                Verifikasi
            </button>

            <div class="text-center text-sm">
                <span class="text-slate-600">Tidak menerima kode? </span>
                <button type="button" id="btn-resend" class="font-semibold text-[#1E40AF] hover:underline">
                    Kirim ulang
                </button>
                <span id="timer" class="ml-1 text-slate-500"></span>
            </div>

            <a href="/lupa-password" class="flex w-full items-center justify-center gap-2 rounded-lg border-2 border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                </svg>
                Kembali
            </a>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    var channel = sessionStorage.getItem('reset_channel') || 'email';
    var identifier = sessionStorage.getItem('reset_identifier');
    var targetMasked = sessionStorage.getItem('reset_masked') || identifier;

    if (!identifier) {
        window.location.href = '/lupa-password';
        return;
    }

    document.getElementById('email-display').textContent = targetMasked;
    document.getElementById('channel-label').textContent = channel === 'whatsapp' ? '(WhatsApp)' : '(email)';

    var form = document.getElementById('verify-form');
    var btnSubmit = document.getElementById('btn-submit');
    var btnResend = document.getElementById('btn-resend');
    var timerEl = document.getElementById('timer');
    var errorMsg = document.getElementById('error-msg');
    var successMsg = document.getElementById('success-msg');
    var otpInputs = document.querySelectorAll('.otp-input');

    var countdown = 60;
    var timerInterval = null;

    function startTimer() {
        countdown = 60;
        btnResend.disabled = true;
        timerInterval = setInterval(function() {
            countdown--;
            timerEl.textContent = '(' + countdown + 's)';
            if (countdown <= 0) {
                clearInterval(timerInterval);
                btnResend.disabled = false;
                timerEl.textContent = '';
            }
        }, 1000);
    }

    startTimer();

    function setFocusState(input, active) {
        input.style.borderColor = active ? '#1E40AF' : '#CBD5E1';
        input.style.boxShadow = active ? '0 0 0 3px rgba(30,64,175,0.15)' : 'none';
    }

    otpInputs.forEach(function(input, index) {
        input.addEventListener('input', function(e) {
            var value = e.target.value;
            if (value && !/^[0-9]$/.test(value)) {
                input.value = '';
                errorMsg.classList.add('hidden');
                return;
            }
            errorMsg.classList.add('hidden');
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
            errorMsg.classList.add('hidden');
            if (digits.length > 0) {
                otpInputs[Math.min(digits.length, 5)].focus();
            }
        });
    });

    otpInputs[0].focus();

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        errorMsg.classList.add('hidden');
        successMsg.classList.add('hidden');
        
        var otp = Array.from(otpInputs).map(function(input) { return input.value; }).join('');
        
        if (otp.length !== 6) {
            errorMsg.textContent = 'Masukkan 6 digit kode OTP.';
            errorMsg.classList.remove('hidden');
            return;
        }

        btnSubmit.disabled = true;
        btnSubmit.textContent = 'MEMVERIFIKASI...';

        try {
            var res = await fetch('/api/auth/verify-otp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ channel: channel, identifier: identifier, otp: otp })
            });

            var json = await res.json();

            if (json.success) {
                sessionStorage.setItem('reset_token', json.data.reset_token);
                successMsg.textContent = json.message || 'Verifikasi berhasil.';
                successMsg.classList.remove('hidden');
                
                setTimeout(function() {
                    window.location.href = '/atur-password-baru';
                }, 1000);
            } else {
                var msg = (json.error && json.error.message) || 'Kode OTP salah atau kedaluwarsa.';
                errorMsg.textContent = msg;
                errorMsg.classList.remove('hidden');
                
                otpInputs.forEach(function(input) { input.value = ''; });
                otpInputs[0].focus();
            }
        } catch (err) {
            errorMsg.textContent = 'Tidak dapat terhubung ke server.';
            errorMsg.classList.remove('hidden');
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.textContent = 'VERIFIKASI';
        }
    });

    btnResend.addEventListener('click', async function() {
        errorMsg.classList.add('hidden');
        successMsg.classList.add('hidden');
        
        btnResend.disabled = true;
        var originalText = btnResend.textContent;
        btnResend.textContent = 'Mengirim...';

        try {
            var res = await fetch('/api/auth/resend-otp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ channel: channel, identifier: identifier })
            });

            var json = await res.json();

            if (json.success) {
                successMsg.textContent = 'Kode OTP baru telah dikirim.';
                successMsg.classList.remove('hidden');
                startTimer();
            } else {
                errorMsg.textContent = (json.error && json.error.message) || 'Gagal mengirim ulang kode.';
                errorMsg.classList.remove('hidden');
                btnResend.disabled = false;
            }
        } catch (err) {
            errorMsg.textContent = 'Tidak dapat terhubung ke server.';
            errorMsg.classList.remove('hidden');
            btnResend.disabled = false;
        } finally {
            btnResend.textContent = originalText;
        }
    });
})();
</script>
@endpush
