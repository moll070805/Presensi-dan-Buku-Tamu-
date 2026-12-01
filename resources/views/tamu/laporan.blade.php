@extends('layouts.tamu')
@section('title', 'Laporan')
@section('breadcrumb', 'Laporan')
@section('content')
<div class="grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Total kunjungan periode</p><p id="s-total" class="mt-1 text-3xl font-bold text-[#0F172A]">-</p></div>
    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Selesai</p><p id="s-done" class="mt-1 text-3xl font-bold text-emerald-600">-</p></div>
    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Masih berkunjung</p><p id="s-active" class="mt-1 text-3xl font-bold text-amber-600">-</p></div>
</div>
<div class="mt-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-end gap-2">
        <div><label class="text-xs text-slate-500">Dari *</label><input id="f-start" type="date" class="block rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div><label class="text-xs text-slate-500">Sampai *</label><input id="f-end" type="date" class="block rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <button id="f-apply" class="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
        <button id="btn-export" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Ekspor CSV</button>
        <button id="btn-print" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cetak</button>
    </div>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Tanggal</th><th class="py-2 pr-3">Nama tamu</th><th class="py-2 pr-3">Instansi</th><th class="py-2 pr-3">Tujuan</th><th class="py-2 pr-3">Masuk</th><th class="py-2 pr-3">Keluar</th><th class="py-2">Status</th></tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <div class="mt-3 flex items-center justify-center gap-2 text-sm text-slate-500">
        <button id="pg-prev" class="rounded-lg border border-slate-200 px-3 py-1 hover:bg-slate-50">&lt;</button>
        <span id="pg-info">1</span>
        <button id="pg-next" class="rounded-lg border border-slate-200 px-3 py-1 hover:bg-slate-50">&gt;</button>
    </div>
</div>
@endsection
@push('scripts')
<script src="/js/tamu-laporan.js"></script>
@endpush
