@extends('layouts.app')

@section('title', 'Profil Admin')
@section('page-title', 'Profil Admin')

@section('content')
<div class="grid gap-5 lg:grid-cols-3">
    <div class="rounded-xl bg-white p-6 text-center shadow">
        <img id="p-photo" src="" alt="foto" class="mx-auto hidden h-28 w-28 rounded-full bg-slate-200 object-cover">
        <span id="p-avatar" class="mx-auto flex h-28 w-28 items-center justify-center rounded-full bg-[#0f2352] text-4xl font-bold text-white">A</span>
        <p id="p-name" class="mt-3 text-lg font-bold text-[#0f2352]">...</p>
        <p id="p-role" class="text-sm text-slate-500">...</p>
        <p id="p-email" class="text-sm text-slate-500">...</p>
        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Online</p>
    </div>
    <div class="rounded-xl bg-white p-6 shadow lg:col-span-2">
        <div class="mb-4 flex gap-2 border-b border-slate-200 pb-3 text-sm">
            <button id="tab-info" class="rounded-lg bg-[#2563eb] px-4 py-2 font-semibold text-white">Informasi Profil</button>
            <button id="tab-pass" class="rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100">Ganti Password</button>
        </div>
        <form id="form-info" class="grid gap-3 sm:grid-cols-2">
            <div><label class="text-xs font-medium text-slate-700">Nama Lengkap</label><input name="nama_lengkap" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Username</label><input name="username" required minlength="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Email</label><input name="email" type="email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Nomor Telepon</label><input name="no_telp" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div class="sm:col-span-2"><label class="text-xs font-medium text-slate-700">Alamat</label><textarea name="alamat" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></div>
            <div class="mt-2 flex justify-end sm:col-span-2">
                <button type="submit" class="rounded-lg bg-[#2563eb] px-5 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">Simpan Perubahan</button>
            </div>
        </form>
        <form id="form-pass" class="hidden max-w-md space-y-3">
            <div><label class="text-xs font-medium text-slate-700">Password Lama</label><input name="password_lama" type="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Password Baru (min 6)</label><input name="password_baru" type="password" required minlength="6" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Konfirmasi Password Baru</label><input name="password_baru_confirmation" type="password" required minlength="6" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-[#2563eb] px-5 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">Ganti Password</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/profile.js') }}"></script>
@endpush
