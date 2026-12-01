@extends('layouts.tamu')
@section('title', 'Proses Kunjungan')
@section('breadcrumb', 'Proses Kunjungan')
@section('content')
<div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <h1 class="text-lg font-bold text-[#0F172A]">Proses Kunjungan</h1>
    <p class="mt-1 text-sm text-slate-500">Tamu yang sedang berkunjung hari ini — catat waktu keluar saat tamu pulang.</p>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full min-w-[680px] text-sm">
            <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Nama tamu</th><th class="py-2 pr-3">Instansi</th><th class="py-2 pr-3">Tujuan</th><th class="py-2 pr-3">Jam masuk</th><th class="py-2">Aksi</th></tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
</div>

<div class="mt-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <h2 class="font-bold text-[#0F172A]">Catat kunjungan baru (operator)</h2>
    <p class="mt-1 text-sm text-slate-500">Untuk tamu walk-in: isi manual, atau arahkan ke <a href="/tamu/daftar" class="font-semibold text-[#2563EB]">registrasi + scan KTP</a>.</p>
    <form id="form-kunjungan" class="mt-3 grid gap-3 sm:grid-cols-2" enctype="multipart/form-data">
        <div><label class="text-xs font-medium text-slate-700">Nama *</label><input name="nama" required minlength="3" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div><label class="text-xs font-medium text-slate-700">No. Telepon *</label><input name="no_telp" required minlength="10" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div><label class="text-xs font-medium text-slate-700">NIK</label><input name="nik" maxlength="30" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div><label class="text-xs font-medium text-slate-700">Instansi</label><input name="instansi" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div><label class="text-xs font-medium text-slate-700">Bertemu</label><input name="bertemu" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div><label class="text-xs font-medium text-slate-700">Email</label><input name="email" type="email" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div class="sm:col-span-2"><label class="text-xs font-medium text-slate-700">Tujuan * (min. 10 karakter)</label><textarea name="tujuan" required minlength="10" rows="2" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></textarea></div>
        <div class="grid grid-cols-3 gap-2 sm:col-span-2">
            <div><label class="text-xs font-medium text-slate-700">Foto Depan (profil+absensi)</label><input name="foto_wajah_depan" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Foto Kiri</label><input name="foto_wajah_kiri" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Foto Kanan</label><input name="foto_wajah_kanan" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        </div>
        <div class="sm:col-span-2"><button class="w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white">Catat Masuk</button></div>
    </form>
</div>
@endsection
@push('scripts')
<script src="/js/tamu-proses.js"></script>
@endpush
