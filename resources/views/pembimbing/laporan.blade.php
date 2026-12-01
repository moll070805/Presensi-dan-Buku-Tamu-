@extends('layouts.app')

@section('title', 'Laporan Binaan')
@section('page-title', 'Laporan')

@section('content')
<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Rata-rata Kehadiran (%)</p><p id="c-rata" class="mt-1 text-2xl font-bold text-[#172554]">-</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Total Presensi Binaan</p><p id="c-total" class="mt-1 text-2xl font-bold text-[#172554]">-</p></div>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold text-[#172554]">Akumulasi per Peserta</h3>
            <button id="btn-print" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Cetak Laporan</button>
        </div>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">Hadir</th><th class="py-2 pr-3">Terlambat</th><th class="py-2 pr-3">Pulang Cepat</th><th class="py-2 pr-3">Izin</th><th class="py-2 pr-3">Sakit</th><th class="py-2 pr-3">Alpa</th><th class="py-2 pr-3">Libur</th><th class="py-2">Total</th></tr></thead>
                <tbody id="rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
     </div>
     <div class="rounded-xl bg-white p-5 shadow-sm">
         <h3 class="font-semibold text-[#172554]">Daftar Hari Libur</h3>
         <div id="holiday-list" class="mt-3 text-sm text-slate-600"></div>
     </div>
 </div>
 @endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/pembimbing-laporan.js') }}"></script>
@endpush
