@extends('layouts.app')

@section('title', 'Dashboard Kabid')
@section('page-title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Selamat Datang <span id="banner-name">Kepala Bidang</span></h2>
                <p class="mt-1 text-sm text-blue-100">Pantau kehadiran dan verifikasi presensi peserta magang bidang Anda.</p>
                <div class="mt-3 flex gap-2 text-sm">
                    <a href="/kabid/status" class="rounded-lg bg-white px-4 py-2 font-semibold text-[#172554]">Verifikasi Presensi</a>
                    <a href="/kabid/laporan" class="rounded-lg bg-white/15 px-4 py-2 font-semibold text-white">Lihat Laporan</a>
                </div>
            </div>
            <svg class="hidden h-24 w-24 text-white/30 md:block" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/></svg>
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @component('components.metric-card', ['label' => 'Total Peserta', 'value' => 'm-total', 'color' => 'blue', 'delay' => 0]) @endcomponent
        @component('components.metric-card', ['label' => 'Hadir Hari Ini', 'value' => 'm-hadir', 'color' => 'green', 'delay' => 100]) @endcomponent
        @component('components.metric-card', ['label' => 'Terlambat', 'value' => 'm-terlambat', 'color' => 'amber', 'delay' => 200]) @endcomponent
        @component('components.metric-card', ['label' => 'Izin', 'value' => 'm-izin', 'color' => 'sky', 'delay' => 300]) @endcomponent
        @component('components.metric-card', ['label' => 'Sakit', 'value' => 'm-sakit', 'color' => 'rose', 'delay' => 400]) @endcomponent
        @component('components.metric-card', ['label' => 'Alpa', 'value' => 'm-alpa', 'color' => 'red', 'delay' => 500]) @endcomponent
    </div>
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-semibold text-[#172554]">Tren Kehadiran</h3>
                <div class="flex gap-1">
                    <button id="trend-7" class="trend-btn px-3 py-1 text-xs rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50">7 Hari</button>
                    <button id="trend-14" class="trend-btn px-3 py-1 text-xs rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50">14 Hari</button>
                    <button id="trend-30" class="trend-btn px-3 py-1 text-xs rounded-lg bg-[#2563eb] text-white">30 Hari</button>
                </div>
            </div>
            <canvas id="chart-weekly" height="280"></canvas>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Distribusi Kehadiran Hari Ini</h3>
            <canvas id="chart-donut" height="280"></canvas>
            <div id="donut-legend" class="mt-3 grid grid-cols-2 gap-2 text-xs"></div>
        </div>
    </div>
    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Presensi Terbaru</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Foto</th><th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">Masuk</th><th class="py-2 pr-3">Pulang</th><th class="py-2">Status</th></tr></thead>
                    <tbody id="rows" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Menunggu Verifikasi</h3>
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
