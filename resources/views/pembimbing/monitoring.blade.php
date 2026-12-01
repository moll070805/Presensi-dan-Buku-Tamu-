@extends('layouts.app')

@section('title', 'Monitoring Presensi')
@section('page-title', 'Monitoring Presensi')

@section('content')
<div class="rounded-xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-date" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select id="f-status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="masuk">Masuk</option>
            <option value="terlambat">Terlambat</option>
            <option value="keluar">Keluar</option>
        </select>
        <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">Jam Masuk</th><th class="py-2 pr-3">Jam Keluar</th>
                <th class="py-2 pr-3">Status</th><th class="py-2">Durasi</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada data presensi binaan.</p>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/pembimbing-monitoring.js') }}"></script>
@endpush
