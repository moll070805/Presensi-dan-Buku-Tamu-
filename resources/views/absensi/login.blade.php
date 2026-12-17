@extends('layouts.guest')

@section('title', $isAdmin ? 'Login Administrator' : 'Login Peserta Magang')

@section('content')
<div class="mx-auto w-full max-w-md">
    <div class="rounded-xl bg-white p-8 shadow-md">
        <h1 class="text-center text-xl font-bold text-[#172554]">{{ $isAdmin ? 'Login Administrator' : 'Login Peserta Magang' }}</h1>
        <p class="mt-1 text-center text-sm text-slate-500">Masuk untuk mengakses sistem absensi.</p>
        <div id="login-error" class="mt-4 hidden rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-red-200"></div>
        <form id="login-form" class="mt-6 space-y-4" data-admin="{{ $isAdmin ? '1' : '0' }}" onsubmit="return false">
            <div>
                <label for="username" class="text-sm font-medium text-slate-700">Username</label>
                <input id="username" name="username" type="text" autocomplete="username" required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#1e3a8a] focus:ring-2 focus:ring-[#1e3a8a]/20">
            </div>
            <div>
                <label for="password" class="text-sm font-medium text-slate-700">Password</label>
                <div class="relative">
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 pr-10 text-sm outline-none focus:border-[#1e3a8a] focus:ring-2 focus:ring-[#1e3a8a]/20">
                    <button type="button" id="toggle-password" class="absolute right-2 top-1/2 -translate-y-1/2 rounded px-2 py-1 text-xs text-slate-500 hover:text-[#1e3a8a]">Lihat</button>
                </div>
            </div>
            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-slate-600">
                    <input id="remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#1e3a8a]"> Ingat Saya
                </label>
               <a href="/lupa-password" class="font-medium text-[#1e3a8a] hover:underline">Lupa Password?</a>
            </div>
            <button type="submit" class="w-full rounded-lg bg-[#1e3a8a] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#172554]">Masuk</button>
            <a href="/" class="block w-full rounded-lg border border-[#1e3a8a] px-4 py-2.5 text-center text-sm font-semibold text-[#1e3a8a] hover:bg-[#1e3a8a]/5">Kembali</a>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/auth.js') }}"></script>
@endpush
