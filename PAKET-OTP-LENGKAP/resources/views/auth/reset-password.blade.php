@extends('layouts.guest')

@section('title', 'Atur Password Baru')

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
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </div>
                <span class="text-xs font-semibold text-emerald-600">Validasi</span>
            </div>
            <svg class="h-4 w-4 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#1E40AF] text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                </div>
                <span class="text-xs font-semibold text-[#1E40AF]">Password</span>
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
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                </svg>
            </div>
        </div>

        <h1 class="text-center text-2xl font-bold text-[#0B2C53]">Atur Password Baru</h1>
        <p class="mt-2 text-center text-sm text-[#64748B]">Masukkan password baru Anda di bawah ini.</p>

        <div id="error-msg" class="mt-4 hidden rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-red-200"></div>
        <div id="success-msg" class="mt-4 hidden rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200"></div>

        <form id="reset-form" class="mt-6 space-y-4">
            <div>
                <label for="password" class="text-sm font-medium text-slate-700">Password Baru</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required minlength="8"
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 pr-10 text-sm outline-none focus:border-[#1E40AF] focus:ring-2 focus:ring-[#1E40AF]/20"
                        placeholder="Minimal 8 karakter">
                    <button type="button" id="toggle-password" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <svg id="eye-off" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                        </svg>
                        <svg id="eye-on" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div>
                <label for="password_confirmation" class="text-sm font-medium text-slate-700">Konfirmasi Password</label>
                <div class="relative">
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 pr-10 text-sm outline-none focus:border-[#1E40AF] focus:ring-2 focus:ring-[#1E40AF]/20"
                        placeholder="Masukkan ulang password">
                    <button type="button" id="toggle-password-confirm" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <svg id="eye-off-confirm" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                        </svg>
                        <svg id="eye-on-confirm" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="rounded-lg bg-blue-50 p-4 text-xs text-[#0B2C53]">
                <p class="font-semibold">Persyaratan Password:</p>
                <ul class="mt-2 space-y-1 pl-4">
                    <li class="flex items-center gap-2">
                        <svg class="h-3.5 w-3.5 text-[#1E40AF]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        Minimal 8 karakter
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="h-3.5 w-3.5 text-[#1E40AF]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        Kombinasi huruf dan angka
                    </li>
                </ul>
            </div>

            <button type="submit" id="btn-submit" class="w-full rounded-lg bg-[#1E40AF] px-4 py-3 text-sm font-bold uppercase tracking-wide text-white hover:bg-[#1e3a8a]">
                Simpan Password
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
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
    var errorMsg = document.getElementById('error-msg');
    var successMsg = document.getElementById('success-msg');
    var passwordInput = document.getElementById('password');
    var confirmInput = document.getElementById('password_confirmation');

    document.getElementById('toggle-password').addEventListener('click', function() {
        var type = passwordInput.type === 'password' ? 'text' : 'password';
        passwordInput.type = type;
        document.getElementById('eye-off').classList.toggle('hidden');
        document.getElementById('eye-on').classList.toggle('hidden');
    });

    document.getElementById('toggle-password-confirm').addEventListener('click', function() {
        var type = confirmInput.type === 'password' ? 'text' : 'password';
        confirmInput.type = type;
        document.getElementById('eye-off-confirm').classList.toggle('hidden');
        document.getElementById('eye-on-confirm').classList.toggle('hidden');
    });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        errorMsg.classList.add('hidden');
        successMsg.classList.add('hidden');
        
        var password = passwordInput.value;
        var confirm = confirmInput.value;
        
        if (password.length < 8) {
            errorMsg.textContent = 'Password minimal 8 karakter.';
            errorMsg.classList.remove('hidden');
            return;
        }

        if (!/[a-zA-Z]/.test(password) || !/\d/.test(password)) {
            errorMsg.textContent = 'Password harus kombinasi huruf dan angka.';
            errorMsg.classList.remove('hidden');
            return;
        }

        if (password !== confirm) {
            errorMsg.textContent = 'Password dan konfirmasi tidak sama.';
            errorMsg.classList.remove('hidden');
            return;
        }

        btnSubmit.disabled = true;
        btnSubmit.textContent = 'MENYIMPAN...';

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

            var json = await res.json();

            if (json.success) {
                sessionStorage.removeItem('reset_channel');
                sessionStorage.removeItem('reset_identifier');
                sessionStorage.removeItem('reset_masked');
                sessionStorage.removeItem('reset_token');
                
                successMsg.textContent = json.message || 'Password berhasil diubah.';
                successMsg.classList.remove('hidden');
                
                setTimeout(function() {
                    window.location.href = '/password-berhasil';
                }, 1000);
            } else {
                var msg = (json.error && json.error.message) || 'Gagal mengubah password.';
                errorMsg.textContent = msg;
                errorMsg.classList.remove('hidden');
            }
        } catch (err) {
            errorMsg.textContent = 'Tidak dapat terhubung ke server.';
            errorMsg.classList.remove('hidden');
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.textContent = 'SIMPAN PASSWORD';
        }
    });
})();
</script>
@endpush
