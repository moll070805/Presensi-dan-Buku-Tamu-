<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password - Buku Tamu Diskominsa</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="min-h-screen bg-[#F8FAFC] font-sans text-slate-800 antialiased">
    <header class="bg-[#0F172A] text-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-md bg-white text-xs font-bold text-[#0F172A]">DA</span>
                <span class="text-sm font-semibold">Buku Tamu - Diskominsa Kota Banda Aceh</span>
            </div>
            <a href="/" class="text-xs font-semibold text-slate-200 hover:text-white">&larr; Portal</a>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-10">
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm sm:p-10">

            <h1 class="text-center text-2xl font-bold text-[#0F172A]">LUPA PASSWORD</h1>
            <p class="mt-1 text-center text-sm text-slate-500">Masukkan email atau nomor HP yang terdaftar</p>

            <!-- Step Indicator -->
            <div class="mt-6 flex items-center justify-center gap-2" id="stepIndicator">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#2563EB] text-xs font-bold text-white">1</span>
                <span class="h-px w-8 bg-slate-200"></span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500" id="step-2">2</span>
                <span class="h-px w-8 bg-slate-200"></span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500" id="step-3">3</span>
                <span class="h-px w-8 bg-slate-200"></span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500" id="step-4">4</span>
            </div>

            <!-- Global Error / Success -->
            <div id="global-message" class="mt-6 hidden rounded-lg px-4 py-3 text-sm font-medium ring-1"></div>

            <!-- ====== STEP 1: IDENTITY ====== -->
            <form id="identityForm" class="mt-6">
                <label for="identity" class="text-sm font-medium text-slate-700">Email / No. HP / Username</label>
                <input id="identity" name="identity" type="text" required minlength="3" placeholder="Masukkan email, nomor HP, atau username"
                    class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                <div id="identityError" class="mt-1 hidden text-sm text-red-600"></div>
                <button type="submit" id="sendOtpButton"
                    class="mt-4 w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-60">KIRIM KODE VERIFIKASI</button>
                <a href="/login" class="mt-3 block w-full rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali ke Login</a>
            </form>

            <!-- ====== STEP 2: OTP ====== -->
            <form id="otpForm" class="mt-6 hidden">
                <div class="rounded-lg bg-[#EFF6FF] px-4 py-3 text-sm font-medium text-[#1E3A8A] ring-1 ring-[#BFDBFE]">
                    <p>Kode OTP dikirim ke:</p>
                    <p id="otpTarget" class="font-bold">-</p>
                </div>

                <label class="mt-5 block text-sm font-medium text-slate-700">Kode Verifikasi (6 digit)</label>
                <div class="mt-2 flex justify-center gap-2">
                    @for ($i = 0; $i < 6; $i++)
                        <input type="text" maxlength="1" class="otp-input h-12 w-11 rounded-lg border border-slate-200 text-center text-xl font-bold outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20" inputmode="numeric" autocomplete="off">
                    @endfor
                </div>
                <div id="otpError" class="mt-2 text-center text-sm text-red-600"></div>

                <div class="mt-4 flex items-center justify-center gap-2 text-sm text-slate-500">
                    <span>Belum menerima kode?</span>
                    <button type="button" id="resendButton" class="font-semibold text-[#2563EB] hover:underline" disabled>Kirim ulang (<span id="timer">60</span>s)</button>
                </div>

                <button type="submit" id="verifyOtpButton"
                    class="mt-5 w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-60">VERIFIKASI</button>
            </form>

            <!-- ====== STEP 3: NEW PASSWORD ====== -->
            <form id="passwordForm" class="mt-6 hidden">
                <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200">
                    Kode verifikasi berhasil. Silakan buat password baru Anda.
                </div>

                <label for="newPassword" class="mt-5 block text-sm font-medium text-slate-700">Password Baru</label>
                <div class="relative">
                    <input id="newPassword" name="password" type="password" required minlength="8" placeholder="Masukkan password baru"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 pr-10 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                    <button type="button" onclick="togglePassword('newPassword')" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">&#128065;</button>
                </div>

                <label for="confirmPassword" class="mt-4 block text-sm font-medium text-slate-700">Konfirmasi Password</label>
                <div class="relative">
                    <input id="confirmPassword" name="password_confirmation" type="password" required minlength="8" placeholder="Ulangi password baru"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 pr-10 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                    <button type="button" onclick="togglePassword('confirmPassword')" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">&#128065;</button>
                </div>

                <p class="mt-2 text-xs text-slate-500">Password minimal 8 karakter.</p>
                <div id="passwordError" class="mt-2 text-sm text-red-600"></div>

                <button type="submit" id="resetPasswordButton"
                    class="mt-4 w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-60">SIMPAN PASSWORD BARU</button>
            </form>

            <!-- ====== STEP 4: SUCCESS ====== -->
            <div id="successPanel" class="mt-6 hidden text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-3xl text-emerald-500 ring-1 ring-emerald-200">&#10003;</div>
                <h2 class="mt-4 text-xl font-bold text-[#0F172A]">Password Berhasil Diubah</h2>
                <p class="mt-1 text-sm text-slate-500">Silakan login dengan password baru Anda.</p>
                <a href="/login" class="mt-6 block w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-[#1D4ED8]">KEMBALI KE LOGIN</a>
            </div>

        </div>

        <p class="mt-4 text-center text-sm text-slate-500">Tamu kunjungan? <a href="/tamu/daftar" class="font-semibold text-[#2563EB] hover:underline">Isi buku tamu mandiri</a></p>
    </main>

    <script>
        let otpMethod = null;
        let timerInterval = null;
        const otpInputs = document.querySelectorAll('.otp-input');

        function showStep(n) {
            ['identityForm', 'otpForm', 'passwordForm'].forEach(id => {
                document.getElementById(id).classList.add('hidden');
            });
            document.getElementById('stepIndicator').classList.remove('hidden');
            for (let i = 1; i <= 4; i++) {
                const el = document.getElementById('step-' + i);
                if (!el) continue;
                if (i <= n) {
                    el.className = 'flex h-8 w-8 items-center justify-center rounded-full bg-[#2563EB] text-xs font-bold text-white';
                } else {
                    el.className = 'flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500';
                }
            }
            document.getElementById('step-1').textContent = '1';
        }

        function showGlobal(type, msg) {
            const box = document.getElementById('global-message');
            box.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'ring-red-200', 'bg-emerald-50', 'text-emerald-700', 'ring-emerald-200');
            box.classList.add(type === 'error' ? 'bg-red-50' : 'bg-emerald-50');
            box.classList.add(type === 'error' ? 'text-red-700' : 'text-emerald-700');
            box.classList.add(type === 'error' ? 'ring-red-200' : 'ring-emerald-200');
            box.innerText = msg;
        }

        function hideGlobal() { document.getElementById('global-message').classList.add('hidden'); }

        function setLoading(btnId, loading, normalText) {
            const btn = document.getElementById(btnId);
            btn.disabled = loading;
            btn.innerText = loading ? 'Memproses...' : normalText;
        }

        function togglePassword(id) {
            const el = document.getElementById(id);
            el.type = el.type === 'password' ? 'text' : 'password';
        }

        // ===== Step 1: Send OTP =====
        document.getElementById('identityForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            hideGlobal();
            const identity = document.getElementById('identity').value.trim();
            const err = document.getElementById('identityError');
            err.classList.add('hidden');

            if (!identity) {
                err.innerText = 'Email, nomor HP, atau username wajib diisi.';
                err.classList.remove('hidden');
                return;
            }

            setLoading('sendOtpButton', true, 'KIRIM KODE VERIFIKASI');
            try {
                const res = await fetch('/api/tamu/auth/forgot-password/send', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ identity })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showGlobal('error', data.message || 'Akun tidak ditemukan atau gagal mengirim OTP.');
                    setLoading('sendOtpButton', false, 'KIRIM KODE VERIFIKASI');
                    return;
                }

                otpMethod = data.method || otpMethod;
                document.getElementById('otpTarget').textContent = identity;
                clearOtp();
                document.getElementById('identityForm').classList.add('hidden');
                document.getElementById('otpForm').classList.remove('hidden');
                showStep(2);
                startTimer();
                setTimeout(() => otpInputs[0] && otpInputs[0].focus(), 100);
                setLoading('sendOtpButton', false, 'KIRIM KODE VERIFIKASI');
            } catch (e) {
                console.error(e);
                showGlobal('error', 'Terjadi kesalahan pada server. Silakan coba lagi.');
                setLoading('sendOtpButton', false, 'KIRIM KODE VERIFIKASI');
            }
        });

        // ===== OTP inputs =====
        otpInputs.forEach((input, index) => {
            input.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '').slice(0, 1);
                if (this.value.length === 1 && index < otpInputs.length - 1) otpInputs[index + 1].focus();
            });
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && !this.value && index > 0) otpInputs[index - 1].focus();
            });
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                if (!pasted) return;
                pasted.split('').forEach((n, i) => { if (otpInputs[i]) otpInputs[i].value = n; });
                const last = Math.min(pasted.length, otpInputs.length) - 1;
                if (last >= 0) otpInputs[last].focus();
            });
        });

        function clearOtp() { otpInputs.forEach(i => i.value = ''); }

        // ===== Step 2: Verify OTP =====
        document.getElementById('otpForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            hideGlobal();
            const otp = Array.from(otpInputs).map(i => i.value).join('');
            const err = document.getElementById('otpError');
            err.innerText = '';

            if (otp.length !== 6) {
                err.innerText = 'Masukkan 6 digit kode verifikasi.';
                return;
            }

            setLoading('verifyOtpButton', true, 'VERIFIKASI');
            try {
                const res = await fetch('/api/tamu/auth/forgot-password/verify', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ otp })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    err.innerText = data.message || 'Kode verifikasi salah atau sudah kedaluwarsa.';
                    setLoading('verifyOtpButton', false, 'VERIFIKASI');
                    return;
                }
                clearInterval(timerInterval);
                document.getElementById('otpForm').classList.add('hidden');
                document.getElementById('passwordForm').classList.remove('hidden');
                showStep(3);
                setTimeout(() => document.getElementById('newPassword').focus(), 100);
                setLoading('verifyOtpButton', false, 'VERIFIKASI');
            } catch (e) {
                console.error(e);
                err.innerText = 'Terjadi kesalahan pada server. Silakan coba lagi.';
                setLoading('verifyOtpButton', false, 'VERIFIKASI');
            }
        });

        // ===== Step 3: Reset Password =====
        document.getElementById('passwordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            hideGlobal();
            const password = document.getElementById('newPassword').value;
            const confirm = document.getElementById('confirmPassword').value;
            const err = document.getElementById('passwordError');
            err.innerText = '';

            if (password.length < 8) { err.innerText = 'Password minimal 8 karakter.'; return; }
            if (password !== confirm) { err.innerText = 'Konfirmasi password tidak sesuai.'; return; }

            setLoading('resetPasswordButton', true, 'SIMPAN PASSWORD BARU');
            try {
                const res = await fetch('/api/tamu/auth/forgot-password/reset', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ password, password_confirmation: confirm })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    err.innerText = data.message || 'Gagal mengubah password.';
                    setLoading('resetPasswordButton', false, 'SIMPAN PASSWORD BARU');
                    return;
                }
                document.getElementById('passwordForm').classList.add('hidden');
                document.getElementById('stepIndicator').classList.add('hidden');
                document.getElementById('successPanel').classList.remove('hidden');
                setLoading('resetPasswordButton', false, 'SIMPAN PASSWORD BARU');
            } catch (e) {
                console.error(e);
                err.innerText = 'Terjadi kesalahan pada server. Silakan coba lagi.';
                setLoading('resetPasswordButton', false, 'SIMPAN PASSWORD BARU');
            }
        });

        // ===== Timer =====
        function startTimer() {
            let seconds = 60;
            const timer = document.getElementById('timer');
            const btn = document.getElementById('resendButton');
            clearInterval(timerInterval);
            btn.disabled = true;
            if (timer) timer.innerText = seconds;
            timerInterval = setInterval(() => {
                seconds--;
                if (timer) timer.innerText = seconds;
                if (seconds <= 0) {
                    clearInterval(timerInterval);
                    btn.disabled = false;
                    btn.innerHTML = 'Kirim ulang';
                }
            }, 1000);
        }

        // ===== Resend =====
        document.getElementById('resendButton').addEventListener('click', async function() {
            const identity = document.getElementById('identity').value.trim();
            const err = document.getElementById('otpError');
            err.innerText = '';
            if (!identity) { err.innerText = 'Data akun tidak ditemukan. Silakan ulangi proses.'; return; }
            this.disabled = true;
            this.innerText = 'Mengirim...';
            try {
                const res = await fetch('/api/tamu/auth/forgot-password/send', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ identity })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    err.innerText = data.message || 'Gagal mengirim ulang OTP.';
                    this.disabled = false;
                    this.innerHTML = 'Kirim ulang';
                    return;
                }
                clearOtp();
                startTimer();
                if (otpInputs.length > 0) otpInputs[0].focus();
            } catch (e) {
                console.error(e);
                err.innerText = 'Terjadi kesalahan pada server. Silakan coba lagi.';
                this.disabled = false;
                this.innerHTML = 'Kirim ulang';
            }
        });
    </script>
</body>
</html>
