@extends('layouts.tamu')

@section('title', 'Data Tamu')
@section('breadcrumb', 'Data Tamu')

@section('content')
<div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-lg font-bold text-[#0F172A]">Data Tamu</h1>
        <span class="text-sm text-slate-500">Master identitas tamu (nama, NIK, kontak, instansi)</span>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-2">
        <input id="f-search" type="text" placeholder="Cari nama / instansi / no. telepon..." class="min-w-52 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB]">
        <button id="f-apply" class="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white">Cari</button>
        <button id="btn-tambah" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1D4ED8]">+ Tambah Tamu</button>
    </div>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Foto</th><th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">NIK/ID</th><th class="py-2 pr-3">Instansi</th><th class="py-2 pr-3">No. Telepon</th><th class="py-2 pr-3">Email</th><th class="py-2">Aksi</th></tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <div class="mt-3 flex items-center justify-center gap-2 text-sm text-slate-500">
        <button id="pg-prev" class="rounded-lg border border-slate-200 px-3 py-1 hover:bg-slate-50">&lt;</button>
        <span id="pg-info">1</span>
        <button id="pg-next" class="rounded-lg border border-slate-200 px-3 py-1 hover:bg-slate-50">&gt;</button>
    </div>
</div>

<div id="modal-tamu" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 id="modal-title" class="text-base font-bold text-[#0F172A]">Tambah Tamu</h3>
            <button id="modal-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <div class="mb-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3 text-xs text-slate-600">
            Tips: isi NIK/instansi/kontak dari <a href="/tamu/daftar" class="font-semibold text-[#2563EB]">registrasi + scan KTP</a>, atau tambah manual di sini.
        </div>
        <form id="form-tamu" class="grid gap-3 sm:grid-cols-2">
            <input type="hidden" id="tamu-id">
            <div><label class="text-xs font-medium text-slate-700">Nama Lengkap *</label><input id="f-nama" required minlength="3" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">No. Telepon *</label><input id="f-telp" required minlength="10" maxlength="20" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">NIK</label><input id="f-nik" maxlength="30" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Instansi</label><input id="f-instansi" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div class="sm:col-span-2"><label class="text-xs font-medium text-slate-700">Alamat</label><textarea id="f-alamat" rows="2" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></textarea></div>
            <div><label class="text-xs font-medium text-slate-700">Email</label><input id="f-email" type="email" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
            <div class="sm:col-span-2">
                <label class="text-xs font-medium text-slate-700">Foto Wajah (depan = profil + absensi, kiri/kanan opsional)</label>
                <div class="mt-1 grid grid-cols-3 gap-2">
                    <div><img id="f-prev-depan" class="hidden w-full rounded-lg border border-slate-200" alt="depan"><input id="f-depan" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full text-xs"><p class="text-[11px] text-slate-500">Depan *</p></div>
                    <div><img id="f-prev-kiri" class="hidden w-full rounded-lg border border-slate-200" alt="kiri"><input id="f-kiri" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full text-xs"><p class="text-[11px] text-slate-500">Kiri</p></div>
                    <div><img id="f-prev-kanan" class="hidden w-full rounded-lg border border-slate-200" alt="kanan"><input id="f-kanan" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full text-xs"><p class="text-[11px] text-slate-500">Kanan</p></div>
                </div>
            </div>
            <div class="mt-2 flex justify-end gap-2 sm:col-span-2">
                <button type="button" id="modal-batal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600">Batal</button>
                <button type="submit" class="rounded-lg bg-[#2563EB] px-5 py-2 text-sm font-semibold text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="/js/tamu-data-tamu.js"></script>
@endpush
