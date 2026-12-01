@extends('layouts.tamu')
@section('title', 'Riwayat Kunjungan')
@section('breadcrumb', 'Riwayat Kunjungan')
@section('content')
<div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-lg font-bold text-[#0F172A]">Riwayat Kunjungan</h1>
        <span class="text-sm text-slate-500">Semua kunjungan, filter tanggal + pencarian</span>
    </div>
    <div class="mt-4 flex flex-wrap items-end gap-2">
        <div><label class="text-xs text-slate-500">Dari</label><input id="f-start" type="date" class="block rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div><label class="text-xs text-slate-500">Sampai</label><input id="f-end" type="date" class="block rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div class="min-w-52 flex-1"><label class="text-xs text-slate-500">Cari</label><input id="f-search" type="text" placeholder="Nama / instansi / tujuan..." class="block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <button id="f-apply" class="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white">Terapkan</button>
        <button id="btn-export" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Ekspor CSV</button>
    </div>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead><tr class="border-b text-left text-slate-500"><th class="py-2 pr-3">Nama tamu</th><th class="py-2 pr-3">Instansi</th><th class="py-2 pr-3">Tujuan</th><th class="py-2 pr-3">Masuk</th><th class="py-2 pr-3">Keluar</th><th class="py-2">Status</th></tr></thead>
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
<script src="/js/tamu-riwayat.js"></script>
@endpush
