@extends('layouts.app')

@section('title', 'Perangkat Hikvision')
@section('page-title', 'Perangkat Hikvision')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Kelola terminal absensi dan sinkronisasi data kehadiran.</p>
        <button id="btn-tambah" class="rounded-lg bg-[#2563eb] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">+ Tambah Perangkat</button>
    </div>
    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-6 shadow">
            <h3 class="font-semibold text-[#0f2352]">Informasi Perangkat</h3>
            <div class="mt-3 flex items-center gap-3 rounded-xl bg-slate-50 p-4">
                <svg class="h-16 w-16 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><rect x="2" y="7" width="12" height="9" rx="2"/><path stroke-linejoin="round" d="m14 10.5 8-3.5v10l-8-3.5z"/><path stroke-linecap="round" d="M6 16v3M4 21h4"/></svg>
                <div class="text-sm">
                    <p>Nama: <span id="d-name" class="font-semibold">Hikvision DS-K1TA70MI-T</span></p>
                    <p>IP / Port: <span id="d-ip" class="font-mono">-</span> : <span id="d-port">-</span></p>
                    <p>Lokasi: <span id="d-loc" class="font-medium">Pintu Masuk</span></p>
                    <p>Status: <span id="d-status" class="font-semibold text-slate-500">Memeriksa...</span></p>
                </div>
            </div>
            <div class="mt-4">
                <button id="btn-test" class="rounded-lg border border-[#2563eb] px-4 py-2 text-sm font-semibold text-[#2563eb] hover:bg-blue-50">Uji Koneksi</button>
            </div>
        </div>
        <div class="rounded-xl bg-white p-6 shadow">
            <h3 class="font-semibold text-[#0f2352]">Pengaturan Sinkronisasi</h3>
            <div class="mt-4 space-y-3 text-sm">
                <div><label class="font-medium text-slate-700">Interval Sinkronisasi</label>
                    <select id="s-interval" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="1">Setiap 1 menit</option>
                        <option value="5">Setiap 5 menit</option>
                        <option value="15">Setiap 15 menit</option>
                        <option value="30">Setiap 30 menit</option>
                        <option value="60">Setiap 1 jam</option>
                    </select>
                </div>
                <div><label class="font-medium text-slate-700">IP Address</label><input id="s-hik-ip" type="text" placeholder="192.168.100.10" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
                <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                    <span class="font-medium text-slate-700">Sinkronisasi otomatis</span>
                    <button id="sync-toggle" class="relative h-6 w-11 rounded-full bg-slate-300 transition" aria-pressed="false"><span id="sync-knob" class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow"></span></button>
                </div>
                <p class="text-xs text-slate-500">Sinkron terakhir: <span id="s-last">-</span></p>
                <div class="flex justify-end">
                    <button id="btn-save" class="rounded-lg bg-[#2563eb] px-5 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">Simpan Pengaturan</button>
                </div>
            </div>
        </div>
    </div>
    <div class="rounded-xl bg-white p-6 shadow">
        <h3 class="font-semibold text-[#0f2352]">Daftar Perangkat</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500">
                    <th class="py-2 pr-3">No</th><th class="py-2 pr-3">Nama Perangkat</th><th class="py-2 pr-3">IP Address</th>
                    <th class="py-2 pr-3">Lokasi</th><th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Terakhir Sinkronisasi</th><th class="py-2">Aksi</th>
                </tr></thead>
                <tbody id="rows-dev" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
    <div id="antrean-sinkron" class="rounded-xl bg-white p-6 shadow">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-semibold text-[#0f2352]">Antrean Sinkronisasi Terminal
                <span id="sinkron-count" class="ml-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700">memeriksa...</span>
            </h3>
            <button id="btn-sinkron-all" class="rounded-lg bg-[#2563eb] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">Sinkronkan Semua</button>
        </div>
        <p class="mt-1 text-xs text-slate-500">Peserta yang nama atau fotonya berubah sejak wajah terakhir dikirim. Kirim ulang mengganti wajah lama di terminal, bukan menambah wajah kedua, dan tidak menyentuh riwayat presensi.</p>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500">
                    <th class="py-2 pr-3">No</th><th class="py-2 pr-3">Foto</th><th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">Employee No</th><th class="py-2 pr-3">Menunggu Karena</th><th class="py-2">Aksi</th>
                </tr></thead>
                <tbody id="rows-sinkron" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
    <div class="rounded-xl bg-white p-6 shadow">
        <h3 class="font-semibold text-[#0f2352]">Log Perangkat</h3>
        <div class="mt-3 max-h-80 overflow-y-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Foto</th><th class="py-2 pr-3">Waktu</th><th class="py-2 pr-3">Employee</th><th class="py-2 pr-3">Hasil</th><th class="py-2 pr-3">Delay</th><th class="py-2">Aksi</th></tr></thead>
                <tbody id="rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-perangkat.js') }}?v=sinkron-1"></script>
@endpush
