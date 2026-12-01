@extends('layouts.app')

@section('title', 'Dashboard Kabid')
@section('page-title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Selamat Datang <span id="banner-name">Kepala Bidang</span></h2>
                <p class="mt-1 text-sm text-blue-100">Verifikasi pengajuan dan pantau kehadiran peserta magang.</p>
                <div class="mt-3 flex gap-2 text-sm">
                    <a href="/kabid/pengajuan" class="rounded-lg bg-white px-4 py-2 font-semibold text-[#172554]">Verifikasi Pengajuan</a>
                    <a href="/kabid/laporan" class="rounded-lg bg-white/15 px-4 py-2 font-semibold text-white">Laporan</a>
                </div>
            </div>
            <svg class="hidden h-24 w-24 text-white/30 md:block" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/></svg>
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-blue-100"><p class="text-xs text-slate-500">Total Peserta Terdaftar</p><p id="m-total" class="mt-1 text-2xl font-bold text-[#2563eb]">-</p></div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-emerald-100"><p class="text-xs text-slate-500">Hadir Hari Ini</p><p id="m-hadir" class="mt-1 text-2xl font-bold text-emerald-600">-</p></div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-amber-100"><p class="text-xs text-slate-500">Terlambat</p><p id="m-terlambat" class="mt-1 text-2xl font-bold text-amber-600">-</p></div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-sky-100"><p class="text-xs text-slate-500">Izin</p><p id="m-izin" class="mt-1 text-2xl font-bold text-sky-600">-</p></div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-rose-100"><p class="text-xs text-slate-500">Sakit</p><p id="m-sakit" class="mt-1 text-2xl font-bold text-rose-500">-</p></div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-red-100"><p class="text-xs text-slate-500">Alpa</p><p id="m-alpa" class="mt-1 text-2xl font-bold text-red-600">-</p></div>
    </div>
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
            <h3 class="font-semibold text-[#172554]">Rekap Kehadiran 7 Hari Terakhir</h3>
            <canvas id="chart-weekly" height="140"></canvas>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Distribusi Status Hari Ini</h3>
            <canvas id="chart-donut" height="160"></canvas>
        </div>
    </div>
    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Presensi Terbaru</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-4">Nama</th><th class="py-2 pr-4">Jam</th><th class="py-2">Status</th></tr></thead>
                    <tbody id="rows" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Pengajuan Terbaru</h3>
            <div id="pengajuan-box" class="mt-3 space-y-2 text-sm"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-dashboard.js') }}"></script>
@endpush
