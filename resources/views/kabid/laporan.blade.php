@extends('layouts.app')

@section('title', 'Laporan Kabid')
@section('page-title', 'Laporan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center gap-2 rounded-xl bg-white p-4 shadow-sm">
        <select id="f-jenis" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="kehadiran">Laporan Kehadiran</option>
            <option value="pengajuan">Laporan Pengajuan</option>
        </select>
        <input id="f-bidang" type="text" placeholder="Bidang..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input id="f-start" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input id="f-end" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Generate</button>
        <button id="btn-print" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Export PDF</button>
        <button id="btn-export" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Export Excel</button>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h3 class="font-semibold text-[#172554]">Ringkasan</h3>
        <ul id="ringkasan" class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-600"></ul>
    </div>
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500">
                    <th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">NIM</th><th class="py-2 pr-3">Bidang</th>
                    <th class="py-2 pr-3">Masuk</th><th class="py-2 pr-3">Keluar</th><th class="py-2 pr-3">Status</th><th class="py-2">Keterangan</th>
                </tr></thead>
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
<script src="{{ asset('js/kabid-laporan.js') }}"></script>
@endpush
