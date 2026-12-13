@extends('layouts.app')

@section('title', 'Data Pengguna')
@section('page-title', 'Data Pengguna')

@section('content')
<div class="space-y-5">
    <div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Manajemen Data Pengguna</h2>
                <p class="mt-1 max-w-xl text-sm text-blue-100">Kelola akun admin, petugas, peserta, pembimbing, dan kabid beserta status aktifnya.</p>
            </div>
            <svg class="hidden h-20 w-28 shrink-0 text-white/80 md:block" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 120 80"><circle cx="42" cy="26" r="12"/><path stroke-linecap="round" d="M14 70c0-14 12-22 28-22s28 8 28 22"/><circle cx="88" cy="30" r="9"/><path stroke-linecap="round" d="M78 54c8 1 16 6 18 14M60 12l14 6M78 8v16M70 16h16"/></svg>
        </div>
    </div>

    <div class="rounded-xl bg-white p-5 shadow">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <input id="f-search" type="text" placeholder="Cari nama / username / email..." class="min-w-52 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select id="f-role" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Role</option>
                <option value="admin">Admin</option>
                <option value="petugas">Petugas</option>
                <option value="peserta">Peserta</option>
                <option value="pembimbing">Pembimbing</option>
                <option value="kabid">Kabid</option>
            </select>
            <select id="f-status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Tidak Aktif</option>
            </select>
            <button id="f-apply" class="rounded-lg bg-[#0f2352] px-4 py-2 text-sm font-semibold text-white">Filter</button>
            <button id="btn-tambah" class="rounded-lg bg-[#2563eb] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">+ Tambah Pengguna</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500">
                    <th class="py-2 pr-3">No</th><th class="py-2 pr-3">Foto</th><th class="py-2 pr-3">Nama Lengkap</th>
                    <th class="py-2 pr-3">Username</th><th class="py-2 pr-3">Email</th><th class="py-2 pr-3">Role</th>
                    <th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Terakhir Login</th><th class="py-2">Aksi</th>
                </tr></thead>
                <tbody id="rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
        <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada data pengguna.</p>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
            <span id="page-info" class="text-slate-500">Halaman 1</span>
            <div class="flex items-center gap-1.5">
                <button id="prev" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">&laquo; Sebelumnya</button>
                <span id="page-numbers" class="flex items-center gap-1.5"></span>
                <button id="next" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">Berikutnya &raquo;</button>
            </div>
        </div>
    </div>
</div>

<div id="modal-user" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 id="modal-title" class="text-base font-bold text-[#0f2352]">Tambah Pengguna</h3>
            <button id="modal-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <form id="form-user" class="grid gap-3 sm:grid-cols-2">
            <input type="hidden" name="id">
            <div><label class="text-xs font-medium text-slate-700">Nama Lengkap</label><input name="nama_lengkap" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Username *</label><input name="username" required minlength="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Email</label><input name="email" type="email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Password <span id="pw-hint">(wajib saat tambah)</span></label><input name="password" type="password" minlength="6" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Role *</label><select name="role" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="admin">Admin</option><option value="pembimbing">Pembimbing</option><option value="kabid">Kabid</option></select></div>
            <div><label class="text-xs font-medium text-slate-700">Nomor Telepon</label><input name="no_telp" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div class="sm:col-span-2"><label class="text-xs font-medium text-slate-700">Alamat</label><textarea name="alamat" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></div>
            <div class="sm:col-span-2"><label class="text-xs font-medium text-slate-700">Tautkan ke Pegawai</label><select name="pegawai_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">-- Tidak Ada --</option></select></div>
            <input type="hidden" name="notify_email" value="0">
            <input type="hidden" name="notify_whatsapp" value="0">
            <div class="sm:col-span-2 flex items-start gap-2 mt-2">
                <div class="flex items-center">
                    <input type="checkbox" name="notify_email" id="notify_email" checked class="mt-0.5 accent-emerald-600">
                    <label for="notify_email" class="ml-1 text-xs text-slate-600">Kirim notifikasi melalui Gmail</label>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="notify_whatsapp" id="notify_whatsapp" checked class="mt-0.5 accent-emerald-600">
                    <label for="notify_whatsapp" class="ml-1 text-xs text-slate-600">Kirim notifikasi melalui WhatsApp</label>
                </div>
            </div>
            <div class="mt-2 flex justify-end gap-2 sm:col-span-2">
                <button type="button" id="modal-batal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600">Batal</button>
                <button type="submit" class="rounded-lg bg-[#2563eb] px-5 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-detail" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-[#0f2352]">Detail Pengguna</h3>
            <button id="detail-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <div id="detail-body" class="space-y-2 text-sm"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-users.js') }}"></script>
@endpush
