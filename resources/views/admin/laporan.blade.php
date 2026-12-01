@extends('layouts.app')

@section('title', 'Laporan')
@section('page-title', 'Laporan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center gap-2 rounded-xl bg-white p-4 shadow-sm no-print">
        <input id="f-start" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input id="f-end" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
        <button id="btn-print" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Cetak PDF</button>
        <button id="btn-export" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Export Excel</button>
    </div>

    <!-- Area yang dicetak -->
    <div id="print-area" class="space-y-5 rounded-xl bg-white p-6 shadow-sm">
        <div class="hidden print-header mb-6 text-center">
            <div class="flex items-center justify-center gap-3">
                @php
                    $logoSetting = \Schema::hasTable('settings') ? \App\Models\Setting::where('key', 'app.logo')->first() : null;
                    $logoUrl = $logoSetting ? asset('storage/' . str_replace('public/', '', $logoSetting->value)) : null;
                @endphp
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-12 w-12 object-contain">
                @else
                    <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-[#1e3a8a] text-lg font-bold text-white">DA</span>
                @endif
                <div class="text-left">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-700">Dinas Komunikasi, Informatika dan Persandian</h2>
                    <p class="text-xs text-slate-500">Pemerintah Kota Banda Aceh</p>
                </div>
            </div>
            <hr class="my-4 border-slate-200">
            <h1 class="text-xl font-bold uppercase tracking-wider text-[#172554]">LAPORAN ABSENSI PESERTA MAGANG</h1>
        </div>

        <!-- Header Cetak: Logo + Judul -->
        <div class="grid gap-4 sm:grid-cols-4 no-print-cards">
            <div class="rounded-xl bg-white p-5 shadow-sm border border-slate-100"><p class="text-sm text-slate-500">Total Hari Kerja</p><p id="c-hari" class="mt-1 text-2xl font-bold text-[#172554]">-</p></div>
            <div class="rounded-xl bg-white p-5 shadow-sm border border-slate-100"><p class="text-sm text-slate-500">Rata-rata Kehadiran</p><p id="c-rata" class="mt-1 text-2xl font-bold text-[#172554]">-</p></div>
            <div class="rounded-xl bg-white p-5 shadow-sm border border-slate-100"><p class="text-sm text-slate-500">Total Keterlambatan</p><p id="c-lambat" class="mt-1 text-2xl font-bold text-amber-600">-</p></div>
            <div class="rounded-xl bg-white p-5 shadow-sm border border-slate-100"><p class="text-sm text-slate-500">Total Presensi</p><p id="c-total" class="mt-1 text-2xl font-bold text-[#172554]">-</p></div>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-sm border border-slate-100">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-semibold text-[#172554]">Grafik Kehadiran Bulanan</h3>
                <span class="text-xs text-slate-500">6 bulan terakhir &middot; <span id="chart-monthly-ket">memuat data…</span></span>
            </div>
            <div class="mt-4" style="height: 320px;">
                <canvas id="chart-monthly"></canvas>
            </div>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-sm border border-slate-100">
            <h3 class="font-semibold text-[#172554]">Ringkasan Performa Peserta</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">NIM</th><th class="py-2 pr-3">Hadir</th><th class="py-2 pr-3">Terlambat</th><th class="py-2 pr-3">Pulang Cepat</th><th class="py-2 pr-3">Izin</th><th class="py-2 pr-3">Sakit</th><th class="py-2 pr-3">Alpa</th><th class="py-2 pr-3">Libur</th><th class="py-2 pr-3">Total</th><th class="py-2">Predikat</th></tr></thead>
                    <tbody id="rows" class="divide-y divide-slate-100"></tbody>
                </table>
             </div>
         </div>
         <div id="holiday-section" class="rounded-xl bg-white p-5 shadow-sm border border-slate-100">
             <h3 class="font-semibold text-[#172554]">Daftar Hari Libur</h3>
             <div id="holiday-list" class="mt-3 text-sm text-slate-600"></div>
         </div>
     </div>
 </div>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    #print-area, #print-area * {
        visibility: visible;
    }
    #print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 0;
        margin: 0;
        background: white;
        box-shadow: none;
        border: none;
    }
    .no-print, .no-print-cards {
        display: none !important;
    }
    .print-header {
        display: block !important;
    }
    #holiday-section {
        break-before: page;
        page-break-before: always;
    }
}
</style>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-laporan.js') }}"></script>
@endpush
