@extends('layouts.app')

@section('title', 'Presensi')
@section('page-title', 'Presensi')

@section('content')
<div class="rounded-xl bg-white p-5 shadow">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-start" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input id="f-end" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select id="f-instansi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Instansi</option>
        </select>
        <select id="f-status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="masuk">Hadir</option>
            <option value="terlambat">Terlambat</option>
            <option value="keluar">Keluar</option>
        </select>
        <button id="f-apply" class="rounded-lg border border-[#0f2352] px-4 py-2 text-sm font-semibold text-[#0f2352] hover:bg-slate-50">Filter</button>
        <button id="btn-export" class="rounded-lg bg-[#2563eb] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">⭳ Export</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">No</th><th class="py-2 pr-3">Foto</th><th class="py-2 pr-3">Nama Peserta</th><th class="py-2 pr-3">NIM/ID</th>
                <th class="py-2 pr-3">Tanggal</th><th class="py-2 pr-3">Check-in</th><th class="py-2 pr-3">Check-out</th>
                <th class="py-2 pr-3">Status</th><th class="py-2">Keterangan</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada data presensi.</p>
    <p id="page-info" class="mt-4 text-sm text-slate-500">Memuat data...</p>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-presensi.js') }}"></script>
@endpush
