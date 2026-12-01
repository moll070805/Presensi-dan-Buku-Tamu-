@extends('layouts.app')

@section('title', 'Rekap Presensi')
@section('page-title', 'Rekap Presensi')

@section('content')
<div class="rounded-xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-start" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input id="f-end" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
        <button id="btn-export" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Export Excel</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">Bidang Penempatan</th><th class="py-2 pr-3">Hadir</th>
                <th class="py-2 pr-3">Terlambat</th><th class="py-2 pr-3">Total</th><th class="py-2">Performa</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-rekap.js') }}"></script>
@endpush
