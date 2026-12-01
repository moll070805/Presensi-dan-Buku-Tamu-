@extends('layouts.tamu')

@section('title', 'Dashboard Buku Tamu')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0F172A]">Dashboard Buku Tamu</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau kunjungan, aktivitas tamu, dan area kantor secara langsung.</p>
        </div>
        <span id="filter-date" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 shadow-sm">...</span>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total tamu hari ini</p>
            <p id="m-total" class="mt-1 text-3xl font-bold text-[#0F172A]">-</p>
            <p id="m-diff" class="mt-1 text-xs text-slate-500">-</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Sedang berkunjung</p>
            <p id="m-active" class="mt-1 text-3xl font-bold text-[#0F172A]">-</p>
            <p class="mt-1 text-xs font-medium text-emerald-600">Tamu berada di area kantor</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Kunjungan selesai</p>
            <p id="m-done" class="mt-1 text-3xl font-bold text-[#0F172A]">-</p>
            <p id="m-done-pct" class="mt-1 text-xs text-slate-500">-</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Dengan janji temu</p>
            <p id="m-appoint" class="mt-1 text-3xl font-bold text-[#0F172A]">-</p>
            <p id="m-appoint-sub" class="mt-1 text-xs text-slate-500">-</p>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-[#0F172A]">Monitoring kamera</h2>
            <span id="cam-status" class="rounded-full bg-[#F1F5F9] px-3 py-1 text-xs font-semibold text-[#334155]">Memeriksa kamera...</span>
        </div>
        <div id="cam-grid" class="mt-4 grid gap-4 md:grid-cols-3"></div>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="recent-title" class="font-bold text-[#0F172A]">Tamu terbaru</h2>
            <div class="flex items-center gap-2">
                <a href="/tamu/riwayat" class="text-sm font-semibold text-[#2563EB] hover:underline">Lihat semua</a>
                <button id="btn-export" class="rounded-xl bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1D4ED8]">Ekspor</button>
            </div>
        </div>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead>
                    <tr class="border-b text-left text-slate-500">
                        <th class="py-2 pr-3">Nama tamu</th>
                        <th class="py-2 pr-3">Instansi</th>
                        <th class="py-2 pr-3">Keperluan</th>
                        <th class="py-2 pr-3">Pegawai tujuan</th>
                        <th class="py-2 pr-3">Jam masuk</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody id="rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
        <div class="mt-3 flex items-center justify-center gap-2 text-sm text-slate-500">
            <button id="pg-prev" class="rounded-lg border border-slate-200 px-3 py-1 hover:bg-slate-50">&lt;</button>
            <span id="pg-info">1</span>
            <button id="pg-next" class="rounded-lg border border-slate-200 px-3 py-1 hover:bg-slate-50">&gt;</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="/js/tamu-dashboard.js"></script>
@endpush
