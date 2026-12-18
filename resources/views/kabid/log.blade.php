@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page-title', 'Log Aktivitas')

@section('content')
<div class="space-y-5">
    <div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Log Aktivitas</h2>
                <p class="mt-1 text-sm text-blue-100">Pantau aktivitas login, presensi, dan sistem pembimbing bidang Anda.</p>
            </div>
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @component('components.metric-card', ['label' => 'Total Aktivitas', 'value' => 'm-total', 'color' => 'blue', 'delay' => 0]) @endcomponent
        @component('components.metric-card', ['label' => 'Aktivitas Hari Ini', 'value' => 'm-today', 'color' => 'green', 'delay' => 100]) @endcomponent
        @component('components.metric-card', ['label' => 'Login', 'value' => 'm-login', 'color' => 'amber', 'delay' => 200]) @endcomponent
        @component('components.metric-card', ['label' => 'Presensi', 'value' => 'm-presensi', 'color' => 'sky', 'delay' => 300]) @endcomponent
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <input id="f-start" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input id="f-end" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <div class="relative flex-1 min-w-[200px] max-w-[300px]">
                <input type="text" id="f-peserta-search" placeholder="Cari peserta..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-full pr-10" autocomplete="off">
                <svg class="absolute right-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input type="hidden" id="f-search" value="">
            <select id="f-act" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Aktivitas</option>
                <option value="masuk">Masuk</option>
                <option value="terlambat">Terlambat</option>
                <option value="keluar">Keluar</option>
                <option value="tidak_dikenal">Tidak Dikenal</option>
                <option value="gagal">Gagal</option>
            </select>
            <button id="f-apply" class="rounded-lg bg-[#0f2352] px-4 py-2 text-sm font-semibold text-white">Filter</button>
            <button id="f-reset" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600">Reset</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500">
                    <th class="py-2 pr-3">No</th>
                    <th class="py-2 pr-3">Tanggal</th>
                    <th class="py-2 pr-3">Waktu</th>
                    <th class="py-2 pr-3">Foto</th>
                    <th class="py-2 pr-3">Nama</th>
                    <th class="py-2 pr-3">Role</th>
                    <th class="py-2 pr-3">Aktivitas</th>
                    <th class="py-2 pr-3">Deskripsi</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Aksi</th>
                </tr></thead>
                <tbody id="rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
        <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada log aktivitas.</p>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
            <span id="page-info" class="text-slate-500">Halaman 1</span>
            <div class="flex items-center gap-1.5">
                <button id="prev" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">&laquo; Sebelumnya</button>
                <span id="page-numbers" class="flex items-center gap-1.5"></span>
                <button id="next" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">Berikutnya &raquo;</button>
                <button id="btn-refresh" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600 ml-2"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg></button>
            </div>
        </div>
    </div>

    <div id="modal-detail" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl bg-white p-6 shadow-lg">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-bold text-[#172554]">Detail Aktivitas</h3>
                <button id="detail-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
            </div>
            <div id="detail-body" class="space-y-3 text-sm"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-log.js') }}"></script>
@endpush