@extends('layouts.guest')

@section('title', 'Aktivasi Tidak Valid')

@section('content')
<div class="mx-auto w-full max-w-md">
    <div class="mb-6 flex justify-center">
        <div class="flex items-center gap-2">
            <div class="flex items-center gap-1.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-red-500 text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m-2 2l2 2m-2 2l-2 2m-2-2l-2 2m-2 2l2 2m-2 2l-2 2m-2-2l-2 2m-2 2l2 2m-2 2l2 2m-2-2l-2 2m-2 2l2 2m-2-2l-2 2"/></svg>
                </div>
                <span class="text-xs font-semibold text-red-600">Akun</span>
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
            <div class="flex h-20 w-20 items-center justify-center rounded-full bg-red-50">
                <svg class="h-10 w-10 text-red-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m-2 2l2 2m-2 2l-2 2m-2-2l-2 2m-2 2l2 2m-2 2l-2 2m-2-2l-2 2m-2 2l2 2m-2 2l2 2m-2-2l-2 2m-2 2l2 2m-2-2l-2 2m-2 2l2 2m-2-2l-2 2"/></svg>
                </div>
            </div>

            <h1 class="text-center text-2xl font-bold text-[#0B2C53]">Link Aktivasi Tidak Berlaku</h1>
            <p class="mt-2 text-center text-sm text-[#64748B]">{{ $message }}</p>

            <div class="mt-6 rounded-lg bg-amber-50 p-4 text-sm text-amber-800">
                <p class="font-semibold">Mungkin penyebabnya:</p>
                <ul class="mt-2 space-y-1 pl-4 list-disc">
                    <li>Link aktivasi sudah kedaluwarsa (berlaku selama 24 jam).</li>
                    <li>Link aktivasi sudah digunakan sebelumnya.</li>
                    <li>Link aktivasi tidak valid atau rusak.</li>
                    <li>Akun sudah diaktifkan sebelumnya.</li>
                </ul>
            </div>

            <div class="mt-6 space-y-3">
                <a href="/lupa-password" class="w-full rounded-lg bg-[#1E40AF] px-4 py-3 text-center text-sm font-bold uppercase tracking-wide text-white hover:bg-[#1e3a8a]">
                    Kirim Ulang Link Aktivasi
                </a>
                <a href="/absensi/login" class="block w-full rounded-lg border border-slate-300 px-4 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Kembali ke Login
                </a>
            </div>
        </div>
    </div>
</div>
@endsection