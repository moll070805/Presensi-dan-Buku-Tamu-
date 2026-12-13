@extends('layouts.guest')

@section('title', 'Lupa Password')

@section('content')
<div class="mx-auto w-full max-w-[440px]">
    <div class="mb-6 flex items-center justify-center gap-1 sm:gap-1.5">
        <div class="flex items-center gap-1.5">
            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#1E40AF] text-[11px] font-bold text-white">1</span>
            <span class="hidden text-xs font-semibold text-[#1E40AF] sm:inline">Akun</span>
        </div>
        <span class="h-px w-4 bg-slate-200 sm:w-6"></span>
        <div class="flex items-center gap-1.5">
            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-200 text-[11px] font-bold text-slate-500">2</span>
            <span class="hidden text-xs font-semibold text-slate-400 sm:inline">Validasi</span>
        </div>
        <span class="h-px w-4 bg-slate-200 sm:w-6"></span>
        <div class="flex items-center gap-1.5">
            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-200 text-[11px] font-bold text-slate-500">3</span>
            <span class="hidden text-xs font-semibold text-slate-400 sm:inline">Password</span>
        </div>
        <span class="h-px w-4 bg-slate-200 sm:w-6"></span>
        <div class="flex items-center gap-1.5">
            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-200 text-[11px] font-bold text-slate-500">4</span>
            <span class="hidden text-xs font-semibold text-slate-400 sm:inline">Selesai</span>
        </div>
    </div>

    <div class="rounded-2xl bg-white p-6 shadow-lg ring-1 ring-slate-100 sm:p-8">
        <h1 class="text-center text-[22px] font-bold text-[#0B2C53] sm:text-2xl">Lupa Password?</h1>
        <p class="mt-2 text-center text-sm leading-relaxed text-slate-500">Pilih metode pemulihan, lalu masukkan data terdaftar Anda.</p>

        <div id="method-tabs" class="mt-6 grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Metode pemulihan">
            <button type="button" id="tab-email" role="tab" aria-selected="true"
                class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-[#1E40AF] shadow-sm transition">Email</button>
            <button type="button" id="tab-wa" role="tab" aria-selected="false"
                class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-500 transition hover:text-slate-700">WhatsApp</button>
        </div>

        <div id="error-msg" class="mt-4 hidden rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-red-200"></div>
        <div id="success-msg" class="mt-4 hidden rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200"></div>
        <div id="dev-note" class="mt-4 hidden rounded-lg bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800 ring-1 ring-amber-200"></div>

        <form id="forgot-form" class="mt-5 space-y-4" novalidate>
            <div id="field-email">
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email Terdaftar</label>
                <input id="email" name="email" type="email" autocomplete="email" inputmode="email"
                    class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#1E40AF] focus:ring-2 focus:ring-[#1E40AF]/20"
                    placeholder="contoh@email.com">
            </div>

            <div id="field-wa" class="hidden">
                <label for="no_hp" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor HP Aktif (WhatsApp)</label>
                <input id="no_hp" name="no_hp" type="tel" inputmode="tel" autocomplete="tel"
                    class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#1E40AF] focus:ring-2 focus:ring-[#1E40AF]/20"
                    placeholder="081234567890">
                <p class="mt-1.5 text-xs text-slate-500">Format: 081234567890, 6281234567890, atau +6281234567890.</p>
            </div>

            <button type="submit" id="btn-submit"
                class="flex h-12 w-full items-center justify-center rounded-lg bg-[#1E40AF] text-sm font-bold uppercase tracking-wide text-white transition hover:bg-[#1e3a8a] disabled:cursor-not-allowed disabled:opacity-60">
                Kirim
            </button>

            <div class="relative py-1">
                <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
                <div class="relative flex justify-center text-xs"><span class="bg-white px-2 text-slate-400">atau</span></div>
            </div>

            <a href="/absensi/login"
                class="flex h-11 w-full items-center justify-center rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                Kembali ke Login
            </a>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('forgot-form');
    var btnSubmit = document.getElementById('btn-submit');
    var errorMsg = document.getElementById('error-msg');
    var successMsg = document.getElementById('success-msg');
    var devNote = document.getElementById('dev-note');

    var emailInput = document.getElementById('email');
    var phoneInput = document.getElementById('no_hp');
    var tabEmail = document.getElementById('tab-email');
    var tabWa = document.getElementById('tab-wa');
    var fieldEmail = document.getElementById('field-email');
    var fieldWa = document.getElementById('field-wa');

    var channel = 'email';

    var TAB_ACTIVE = 'rounded-lg bg-white px-4 py-2 text-sm font-semibold text-[#1E40AF] shadow-sm transition';
    var TAB_INACTIVE = 'rounded-lg px-4 py-2 text-sm font-semibold text-slate-500 transition hover:text-slate-700';

    function hideMessages() {
        errorMsg.classList.add('hidden');
        successMsg.classList.add('hidden');
        devNote.classList.add('hidden');
    }

    function showError(text) {
        successMsg.classList.add('hidden');
        errorMsg.textContent = text;
        errorMsg.classList.remove('hidden');
    }

    function selectMethod(next) {
        channel = next;
        hideMessages();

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
            showError(channel === 'whatsapp' ? 'Nomor WhatsApp wajib diisi.' : 'Email wajib diisi.');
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
                showError('Format email tidak valid.');
                return;
            }
        }

        btnSubmit.disabled = true;
        btnSubmit.textContent = 'MENGIRIM...';

        try {
            var res = await fetch('/api/auth/forgot-password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ channel: channel, identifier: identifier })
            });

            var json = await res.json();

            if (json.success) {
                var masked = (json.data && json.data.target_masked) || identifier;
                sessionStorage.setItem('reset_channel', channel);
                sessionStorage.setItem('reset_identifier', identifier);
                sessionStorage.setItem('reset_masked', masked);
                sessionStorage.removeItem('reset_token');

                successMsg.textContent = 'Jika data terdaftar, kode OTP telah dikirim ke ' + masked + '.';
                successMsg.classList.remove('hidden');

                if (json.data && json.data.warning) {
                    devNote.textContent = json.data.warning;
                    devNote.classList.remove('hidden');
                }

                setTimeout(function () {
                    window.location.href = '/verifikasi-otp';
                }, json.data && json.data.warning ? 4000 : 1500);
            } else {
                showError((json.error && json.error.message) || 'Gagal mengirim OTP.');
            }
        } catch (err) {
            showError('Tidak dapat terhubung ke server.');
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.textContent = 'KIRIM';
        }
    });
})();
</script>
@endpush
