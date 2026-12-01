@extends('layouts.app')

@section('title', 'Riwayat Saya')
@section('page-title', 'Riwayat Saya')

@section('content')
<div class="rounded-xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-search" type="text" placeholder="Cari tanggal / status..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-left text-slate-500">
                    <th class="py-2 pr-4">Tanggal</th>
                    <th class="py-2 pr-4">Jam Masuk</th>
                    <th class="py-2 pr-4">Jam Keluar</th>
                    <th class="py-2 pr-4">Durasi</th>
                    <th class="py-2 pr-4">Status</th>
                    <th class="py-2">Keterangan</th>
                </tr>
            </thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Belum ada riwayat presensi.</p>
    <p id="page-info" class="mt-4 text-sm text-slate-500">Memuat data...</p>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/peserta-riwayat.js') }}"></script>
@endpush
