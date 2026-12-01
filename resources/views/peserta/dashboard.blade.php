@extends('layouts.app')

@section('title', 'Dashboard Peserta')
@section('page-title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <!-- Identitas peserta: seluruh isinya dibaca dari data dirinya sendiri -->
    <div class="rounded-xl bg-[#0f2352] p-6 text-white shadow">
        <div class="flex flex-wrap items-center gap-4">
            <div class="relative h-16 w-16 shrink-0">
                <img id="p-photo" alt="foto profil" class="hidden h-full w-full rounded-full bg-white/20 object-cover">
                <span id="p-photo-awal" class="flex h-16 w-16 items-center justify-center rounded-full bg-white/15 text-xl font-bold">P</span>
            </div>
            <div class="min-w-0">
                <h2 class="text-xl font-bold">Selamat Datang, <span id="p-name">...</span></h2>
                <p class="text-sm text-blue-100">
                    <span id="p-nim">-</span> &bull; <span id="p-jurusan">-</span> &bull; <span id="p-universitas">-</span>
                </p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <span id="p-status" class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">-</span>
                    <span id="p-periode" class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">-</span>
                </div>
            </div>
            <div class="ml-auto text-right">
                <p class="text-xs text-blue-200">Sisa waktu magang</p>
                <p id="s-sisa" class="text-2xl font-bold text-emerald-400">-</p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-6 shadow-sm lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-semibold text-[#172554]">Presensi Hari Ini</h3>
                <span id="today-date" class="text-sm text-slate-500">-</span>
            </div>
            <p id="today-kosong" class="mt-4 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
                Belum ada catatan presensi untuk hari ini. Absensi direkam saat Anda menghadap terminal wajah di kantor.
            </p>
            <div id="today-isi" class="mt-4 hidden grid gap-4 sm:grid-cols-4">
                <div>
                    <p class="text-xs text-slate-500">Jam Masuk</p>
                    <p id="t-masuk" class="mt-1 text-2xl font-bold text-[#172554]">-</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Jam Keluar</p>
                    <p id="t-keluar" class="mt-1 text-2xl font-bold text-[#172554]">-</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Durasi</p>
                    <p id="t-durasi" class="mt-1 text-2xl font-bold text-[#172554]">-</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Status</p>
                    <p id="t-status" class="mt-1 text-sm font-semibold text-slate-600">-</p>
                </div>
            </div>
            <p id="t-catatan" class="mt-4 hidden rounded-lg bg-slate-50 p-3 text-sm text-slate-600"></p>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Pendamping Magang</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Pembimbing Lembaga</dt>
                    <dd id="i-pemb-lembaga" class="font-medium text-slate-700">-</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Pembimbing Dinas</dt>
                    <dd id="i-pemb-dinas" class="font-medium text-slate-700">-</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Bidang</dt>
                    <dd id="i-bidang" class="font-medium text-slate-700">-</dd>
                </div>
            </dl>
            <p class="mt-4 text-xs text-slate-500">
                Pengajuan izin atau sakit dicatat oleh pembimbing atau admin. Hubungi pembimbing Anda bila perlu mengajukan.
            </p>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Hadir</p>
            <p id="s-hadir" class="mt-1 text-3xl font-bold text-emerald-600">-</p>
            <p id="s-hadir-ket" class="text-xs text-slate-500">menunggu data</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Terlambat</p>
            <p id="s-terlambat" class="mt-1 text-3xl font-bold text-amber-600">-</p>
            <p id="s-terlambat-ket" class="text-xs text-slate-500">menunggu data</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Izin / Sakit</p>
            <p id="s-izin" class="mt-1 text-3xl font-bold text-sky-600">-</p>
            <p id="s-izin-ket" class="text-xs text-slate-500">menunggu data</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs text-slate-500">Alpa</p>
            <p id="s-alpa" class="mt-1 text-3xl font-bold text-red-600">-</p>
            <p id="s-alpa-ket" class="text-xs text-slate-500">menunggu data</p>
        </div>
    </div>
    <p id="s-total" class="mt-1 text-xs text-slate-500">menunggu data</p>

    <div class="rounded-xl bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold text-[#172554]">14 Hari Terakhir</h3>
            <p id="strip-ket" class="text-xs text-slate-500">menunggu data</p>
        </div>
        <div id="strip" class="mt-4 flex flex-wrap gap-1.5"></div>
        <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-500">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>Hadir tepat waktu</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-amber-500"></span>Terlambat</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-sky-500"></span>Izin / Sakit</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-red-500"></span>Alpa</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-slate-200"></span>Libur / tanpa catatan</span>
        </div>
    </div>

    <div class="rounded-xl bg-white p-6 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-semibold text-[#172554]">Catatan Presensi Terakhir</h3>
            <a href="/peserta/riwayat" class="rounded-lg bg-[#1e3a8a] px-3 py-1.5 text-xs font-semibold text-white">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-left text-slate-500">
                        <th class="py-2 pr-4">Tanggal</th>
                        <th class="py-2 pr-4">Masuk</th>
                        <th class="py-2 pr-4">Keluar</th>
                        <th class="py-2 pr-4">Durasi</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2">Keterangan</th>
                    </tr>
                </thead>
                <tbody id="recent-rows"></tbody>
            </table>
        </div>
        <p id="recent-empty" class="hidden py-4 text-center text-sm text-slate-500">Belum ada riwayat presensi.</p>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/peserta-dashboard.js') }}?v=dash-1"></script>
@endpush
