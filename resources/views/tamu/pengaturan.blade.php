@extends('layouts.tamu')
@section('title', 'Pengaturan')
@section('breadcrumb', 'Pengaturan')
@section('content')
<div class="grid gap-4 lg:grid-cols-2">
    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
        <h1 class="text-lg font-bold text-[#0F172A]">Profil Operator</h1>
        <p class="mt-1 text-sm text-slate-500">Nama dan email akun yang sedang login.</p>
        <div id="prof-msg" class="mt-3 hidden rounded-lg px-4 py-3 text-sm font-medium"></div>
        <form id="form-profil" class="mt-3 space-y-3">
            <div><label class="text-xs font-medium text-slate-700">Nama</label><input id="p-nama" minlength="3" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Username (tidak bisa diubah)</label><input id="p-username" disabled class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500"></div>
            <div><label class="text-xs font-medium text-slate-700">Email</label><input id="p-email" type="email" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <button class="w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white">Simpan Profil</button>
        </form>
    </div>
    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-bold text-[#0F172A]">Ganti Password</h2>
        <p class="mt-1 text-sm text-slate-500">Minimal 6 karakter.</p>
        <div id="pass-msg" class="mt-3 hidden rounded-lg px-4 py-3 text-sm font-medium"></div>
        <form id="form-password" class="mt-3 space-y-3">
            <div><label class="text-xs font-medium text-slate-700">Password Lama</label><input id="pw-lama" type="password" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Password Baru</label><input id="pw-baru" type="password" required minlength="6" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Konfirmasi Password Baru</label><input id="pw-konf" type="password" required minlength="6" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <button class="w-full rounded-xl bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white">Ganti Password</button>
        </form>
    </div>
</div>
<div class="mt-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <h2 class="font-bold text-[#0F172A]">Akun Operator</h2>
    <p class="mt-1 text-sm text-slate-500">Tanpa pendaftaran publik. Akun dibuat via seeder (<span class="font-mono text-xs">operator / password123</span>) atau langsung di tabel <span class="font-mono text-xs">db_buku_tamu.tamu_operators</span>.</p>
</div>
@endsection
@push('scripts')
<script src="/js/tamu-pengaturan.js"></script>
@endpush
