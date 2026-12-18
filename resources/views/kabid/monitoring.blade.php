@extends('layouts.app')

@section('title', 'Monitoring Kehadiran')
@section('page-title', 'Monitoring Kehadiran')

@section('content')
<div class="space-y-5">
    <div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Monitoring Kehadiran</h2>
                <p class="mt-1 text-sm text-blue-100">Pantau kehadiran peserta magang bidang Anda secara real-time.</p>
            </div>
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @component('components.metric-card', ['label' => 'Total Peserta', 'value' => 'm-total', 'color' => 'blue', 'delay' => 0]) @endcomponent
        @component('components.metric-card', ['label' => 'Hadir', 'value' => 'm-hadir', 'color' => 'green', 'delay' => 100]) @endcomponent
        @component('components.metric-card', ['label' => 'Terlambat', 'value' => 'm-terlambat', 'color' => 'amber', 'delay' => 200]) @endcomponent
        @component('components.metric-card', ['label' => 'Izin', 'value' => 'm-izin', 'color' => 'sky', 'delay' => 300]) @endcomponent
        @component('components.metric-card', ['label' => 'Sakit', 'value' => 'm-sakit', 'color' => 'rose', 'delay' => 400]) @endcomponent
        @component('components.metric-card', ['label' => 'Tanpa Keterangan', 'value' => 'm-alpa', 'color' => 'red', 'delay' => 500]) @endcomponent
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <input id="f-date" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <div class="relative flex-1 min-w-[200px] max-w-[300px]">
                <input type="text" id="f-peserta-search" placeholder="Cari peserta..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-full pr-10" autocomplete="off">
                <svg class="absolute right-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input type="hidden" id="f-search" value="">
            <select id="f-status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="masuk">Hadir</option>
                <option value="terlambat">Terlambat</option>
                <option value="izin">Izin</option>
                <option value="sakit">Sakit</option>
                <option value="alpa">Tanpa Keterangan</option>
            </select>
            <button id="f-apply" class="rounded-lg bg-[#0f2352] px-4 py-2 text-sm font-semibold text-white">Filter</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500">
                    <th class="py-2 pr-3">No</th>
                    <th class="py-2 pr-3">Foto</th>
                    <th class="py-2 pr-3">Nama Lengkap</th>
                    <th class="py-2 pr-3">NIM</th>
                    <th class="py-2 pr-3">Bidang</th>
                    <th class="py-2 pr-3">Tanggal</th>
                    <th class="py-2 pr-3">Jam Masuk</th>
                    <th class="py-2 pr-3">Jam Pulang</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Aksi</th>
                </tr></thead>
                <tbody id="rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
        <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada data presensi pada tanggal ini.</p>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
            <span id="page-info" class="text-slate-500">Halaman 1</span>
            <div class="flex items-center gap-1.5">
                <button id="prev" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">&laquo; Sebelumnya</button>
                <span id="page-numbers" class="flex items-center gap-1.5"></span>
                <button id="next" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">Berikutnya &raquo;</button>
            </div>
        </div>
    </div>

    <div id="modal-detail" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl bg-white p-6 shadow-lg">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-bold text-[#172554]">Detail Presensi</h3>
                <button id="detail-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
            </div>
            <div id="detail-body" class="space-y-3 text-sm"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-monitoring.js') }}"></script>
@endpush
