@extends('layouts.app')

@section('title', 'Data Peserta Magang')
@section('page-title', 'Data Peserta Magang')

@section('content')
<div class="space-y-5">
<div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold">Data Peserta Magang</h2>
            <p class="mt-1 max-w-xl text-sm text-blue-100">Monitoring kehadiran peserta magang dan verifikasi presensi.</p>
        </div>
        <svg class="hidden h-20 w-28 shrink-0 text-white/80 md:block" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 120 80"><path stroke-linejoin="round" d="M28 22 52 32 28 42 4 32z"/><path stroke-linecap="round" d="M20 38v12c0 5 4 8 8 8s8-3 8-8V38M52 32v14M68 24l24 10-24 10-16-7"/><circle cx="90" cy="52" r="4"/><path stroke-linecap="round" d="M82 66c2-6 5-8 8-8s6 2 8 8"/></svg>
    </div>
</div>
<div class="rounded-xl bg-white p-5 shadow">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-search" type="text" placeholder="Cari nama / NIM / jurusan..." class="min-w-52 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select id="f-instansi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Instansi</option>
        </select>
        <select id="f-status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="selesai">Selesai</option>
            <option value="nonaktif">Tidak Aktif</option>
        </select>
        <button id="f-apply" class="rounded-lg bg-[#0f2352] px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">No</th><th class="py-2 pr-3">Foto</th><th class="py-2 pr-3">Nama Lengkap</th><th class="py-2 pr-3">NIM/ID</th>
                <th class="py-2 pr-3">Instansi</th><th class="py-2 pr-3">Periode</th><th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Terminal</th><th class="py-2">Aksi</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada data peserta.</p>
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
            <h3 class="text-base font-bold text-[#172554]">Detail Peserta</h3>
            <button id="detail-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <div id="detail-body" class="space-y-3 text-sm"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-peserta.js') }}"></script>
@endpush
