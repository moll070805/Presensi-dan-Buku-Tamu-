@extends('layouts.app')

@section('title', 'Peserta Bimbingan')
@section('page-title', 'Peserta Bimbingan')

@section('content')
<div id="list-view" class="rounded-xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-search" type="text" placeholder="Cari nama / NIM..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Cari</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">NIM</th><th class="py-2 pr-3">Jurusan</th>
                <th class="py-2 pr-3">Bidang</th><th class="py-2 pr-3">Status</th><th class="py-2">Aksi</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Belum ada peserta binaan.</p>
</div>
<div id="detail-view" class="hidden space-y-5">
    <button id="btn-back" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600">&laquo; Kembali</button>
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-[#172554]">Profil Mahasiswa</h3>
        <div id="d-profile" class="mt-3 text-sm">
            <p class="text-slate-500">Memuat data peserta...</p>
        </div>
    </div>
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-[#172554]">Riwayat Presensi 1 Pekan Terakhir</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Tanggal</th><th class="py-2 pr-3">Masuk</th><th class="py-2 pr-3">Keluar</th><th class="py-2">Status</th></tr></thead>
                <tbody id="d-rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/pembimbing-binaan.js') }}"></script>
@endpush
