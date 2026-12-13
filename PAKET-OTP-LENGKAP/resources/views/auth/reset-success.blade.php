@extends('layouts.guest')

@section('title', 'Password Berhasil Diubah')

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
            <svg class="h-4 w-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </div>
                <span class="text-xs font-semibold text-emerald-600">Validasi</span>
            </div>
            <svg class="h-4 w-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </div>
                <span class="text-xs font-semibold text-emerald-600">Password</span>
            </div>
            <svg class="h-4 w-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </div>
                <span class="text-xs font-semibold text-emerald-600">Selesai</span>
            </div>
        </div>
    </div>

    <div class="rounded-xl bg-white p-8 shadow-md">
        <div class="mb-6 flex justify-center">
            <div class="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-50">
                <svg class="h-10 w-10 text-emerald-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
            </div>
        </div>

        <h1 class="text-center text-2xl font-bold text-[#0B2C53]">Password Berhasil Diubah!</h1>
        <p class="mt-2 text-center text-sm text-[#64748B]">Password Anda telah berhasil diubah. Silakan login dengan password baru.</p>

        <div class="my-8 flex justify-center">
            <div class="relative">
                <svg class="h-48 w-48 text-emerald-500" fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 200 200">
                    <rect x="40" y="60" width="120" height="90" rx="8" class="fill-blue-50 stroke-slate-300"/>
                    <rect x="60" y="80" width="80" height="50" rx="4" class="fill-white stroke-slate-300"/>
                    <circle cx="100" cy="105" r="15" class="fill-blue-100 stroke-[#1E40AF]" stroke-width="2"/>
                    <path d="M 95 105 L 98 108 L 105 100" class="stroke-emerald-500" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                    <line x1="70" y1="135" x2="90" y2="135" class="stroke-slate-300" stroke-width="2" stroke-linecap="round"/>
                    <line x1="70" y1="142" x2="130" y2="142" class="stroke-slate-300" stroke-width="2" stroke-linecap="round"/>
                    <circle cx="140" cy="50" r="20" class="fill-emerald-500"/>
                    <path d="M 133 50 L 137 54 L 147 44" class="stroke-white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                </svg>
            </div>
        </div>

        <a href="/absensi/login" class="block w-full rounded-lg bg-[#1E40AF] px-4 py-3 text-center text-sm font-bold uppercase tracking-wide text-white hover:bg-[#1e3a8a]">
            Kembali ke Login
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    sessionStorage.removeItem('reset_email');
    sessionStorage.removeItem('reset_email_masked');
    sessionStorage.removeItem('reset_token');
})();
</script>
@endpush
