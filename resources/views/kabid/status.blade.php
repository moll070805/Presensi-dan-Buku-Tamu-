@extends('layouts.app')

@section('title', 'Verifikasi Presensi')
@section('page-title', 'Verifikasi Presensi')

@section('content')
<div class="space-y-5">
    <div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Verifikasi Presensi</h2>
                <p class="mt-1 text-sm text-blue-100">Setujui atau tolak pengajuan izin, sakit, dan alpa peserta magang bidang Anda.</p>
            </div>
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @component('components.metric-card', ['label' => 'Total Verifikasi', 'value' => 'm-total', 'color' => 'blue', 'delay' => 0]) @endcomponent
        @component('components.metric-card', ['label' => 'Menunggu', 'value' => 'm-menunggu', 'color' => 'amber', 'delay' => 100]) @endcomponent
        @component('components.metric-card', ['label' => 'Disetujui', 'value' => 'm-disetujui', 'color' => 'green', 'delay' => 200]) @endcomponent
        @component('components.metric-card', ['label' => 'Ditolak', 'value' => 'm-ditolak', 'color' => 'red', 'delay' => 300]) @endcomponent
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <input id="f-search" type="text" placeholder="Cari nama / NIM..." class="min-w-52 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input id="f-start" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input id="f-end" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select id="f-jenis" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Jenis</option>
                <option value="izin">Izin</option>
                <option value="sakit">Sakit</option>
                <option value="alpa">Alpa</option>
            </select>
            <select id="f-verif" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="menunggu">Menunggu</option>
                <option value="disetujui">Disetujui</option>
                <option value="ditolak">Ditolak</option>
            </select>
            <button id="f-apply" class="rounded-lg bg-[#0f2352] px-4 py-2 text-sm font-semibold text-white">Filter</button>
        </div>
        <div class="mb-3 border-b border-slate-200">
            <nav class="flex gap-4" role="tablist">
                <button data-tab="menunggu" class="tab-btn pb-2 text-sm font-semibold text-[#2563eb] border-b-2 border-[#2563eb]" role="tab" aria-selected="true">Menunggu</button>
                <button data-tab="disetujui" class="tab-btn pb-2 text-sm font-semibold text-slate-500 border-b-2 border-transparent hover:text-slate-700" role="tab" aria-selected="false">Disetujui</button>
                <button data-tab="ditolak" class="tab-btn pb-2 text-sm font-semibold text-slate-500 border-b-2 border-transparent hover:text-slate-700" role="tab" aria-selected="false">Ditolak</button>
                <button data-tab="semua" class="tab-btn pb-2 text-sm font-semibold text-slate-500 border-b-2 border-transparent hover:text-slate-700" role="tab" aria-selected="false">Semua</button>
            </nav>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b text-left text-slate-500">
                    <th class="py-2 pr-3">Foto</th>
                    <th class="py-2 pr-3">Nama Peserta</th>
                    <th class="py-2 pr-3">NIM</th>
                    <th class="py-2 pr-3">Bidang</th>
                    <th class="py-2 pr-3">Tanggal</th>
                    <th class="py-2 pr-3">Jenis</th>
                    <th class="py-2 pr-3">Keterangan</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Aksi</th>
                </tr></thead>
                <tbody id="rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
        <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada data pengajuan.</p>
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
                <h3 class="text-base font-bold text-[#172554]">Detail Verifikasi</h3>
                <button id="detail-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
            </div>
            <div id="detail-body" class="space-y-3 text-sm"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-verifikasi.js') }}"></script>
@endpush