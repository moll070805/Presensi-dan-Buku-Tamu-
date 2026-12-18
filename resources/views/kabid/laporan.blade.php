@extends('layouts.app')

@section('title', 'Rekapitulasi Presensi')
@section('page-title', 'Rekapitulasi Presensi')

@section('content')
<div class="space-y-5">
    <div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Rekapitulasi Presensi</h2>
                <p class="mt-1 text-sm text-blue-100">Laporan kehadiran peserta magang bidang Anda untuk monitoring dan evaluasi.</p>
            </div>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
        <div class="p-5 border-b border-slate-200">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <input id="f-start" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input id="f-end" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select id="f-lembaga" class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-48">
                    <option value="">Semua Lembaga</option>
                </select>
                <div class="relative flex-1 min-w-[200px] max-w-[300px]">
                    <input type="text" id="f-peserta-search" placeholder="Cari peserta..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-full pr-10" autocomplete="off">
                    <svg class="absolute right-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="hidden" id="f-peserta" value="">
                <button id="f-apply" class="rounded-lg bg-[#0f2352] px-4 py-2 text-sm font-semibold text-white">Filter</button>
                <button id="btn-pdf" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Download PDF</button>
                <button id="btn-excel" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Download Excel</button>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @component('components.metric-card', ['label' => 'Total Peserta', 'value' => 'm-total', 'color' => 'blue', 'delay' => 0]) @endcomponent
                @component('components.metric-card', ['label' => 'Hari Kerja Efektif', 'value' => 'm-hari-kerja', 'color' => 'green', 'delay' => 100]) @endcomponent
                @component('components.metric-card', ['label' => 'Persentase Kehadiran', 'value' => 'm-pct-hadir', 'color' => 'amber', 'delay' => 200]) @endcomponent
                @component('components.metric-card', ['label' => 'Ketepatan Waktu', 'value' => 'm-pct-tepat', 'color' => 'sky', 'delay' => 300]) @endcomponent
            </div>
        </div>



        <div class="p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-semibold text-[#172554]">Rekapitulasi per Peserta</h3>
                <input id="f-search-table" type="text" placeholder="Cari nama / NIM..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-full md:w-64">
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-slate-500">
                            <th class="py-2.5 pr-3">Foto</th>
                            <th class="py-2.5 pr-3">Nama</th>
                            <th class="py-2.5 pr-3">NIM</th>
                            <th class="py-2.5 pr-3">Bidang</th>
                            <th class="py-2.5 pr-3 text-center">Hadir</th>
                            <th class="py-2.5 pr-3 text-center">Terlambat</th>
                            <th class="py-2.5 pr-3 text-center">Izin</th>
                            <th class="py-2.5 pr-3 text-center">Sakit</th>
                            <th class="py-2.5 pr-3 text-center">Tanpa Ket.</th>
                            <th class="py-2.5 pr-3">% Kehadiran</th>
                            <th class="py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="rows" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <div id="empty" class="hidden py-8 text-center">
                <svg class="mx-auto h-12 w-12 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <p class="mt-2 text-slate-500">Tidak ada data rekapitulasi untuk periode ini</p>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                <span id="page-info" class="text-slate-500">Halaman 1</span>
                <div class="flex items-center gap-1.5">
                    <button id="prev" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed">&laquo; Sebelumnya</button>
                    <span id="page-numbers" class="flex items-center gap-1.5"></span>
                    <button id="next" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed">Berikutnya &raquo;</button>
                </div>
            </div>
        </div>
    </div>

    <div id="modal-detail" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl bg-white p-6 shadow-lg">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-bold text-[#172554]">Detail Rekapitulasi Peserta</h3>
                <button id="detail-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
            </div>
            <div id="detail-body" class="space-y-3 text-sm"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-rekap.js') }}"></script>
@endpush
