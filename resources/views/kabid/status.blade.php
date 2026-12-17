@extends('layouts.app')

@section('title', 'Status Kehadiran')
@section('page-title', 'Status Kehadiran')

@section('content')
<div class="rounded-xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <select id="f-jenis" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="izin">Izin</option>
                <option value="sakit">Sakit</option>
                <option value="alpa">Alpa</option>
            </select>
            <input id="f-search" type="text" placeholder="Cari nama / NIM..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">Tanggal</th><th class="py-2 pr-3">Keterangan</th>
                <th class="py-2 pr-3">Status</th><th class="py-2">Aksi</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <div class="mt-4 flex items-center justify-between text-sm">
        <button id="prev" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">&laquo; Sebelumnya</button>
        <span id="page-info" class="text-slate-500">Halaman 1</span>
        <button id="next" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">Berikutnya &raquo;</button>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/status-pengajuan.js') }}"></script>
@endpush