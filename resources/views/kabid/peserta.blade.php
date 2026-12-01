@extends('layouts.app')

@section('title', 'Data Peserta Magang')
@section('page-title', 'Data Peserta Magang')

@section('content')
<div class="rounded-xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-search" type="text" placeholder="Cari nama / NIM / jurusan..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select id="f-status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="selesai">Selesai</option>
        </select>
        <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Cari</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">No</th><th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">NIM/ID</th>
                <th class="py-2 pr-3">Jurusan</th><th class="py-2 pr-3">Bidang</th><th class="py-2 pr-3">Status</th><th class="py-2">Aksi</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada data peserta.</p>
    <div class="mt-4 flex items-center justify-between text-sm">
        <button id="prev" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">&laquo; Sebelumnya</button>
        <span id="page-info" class="text-slate-500">Halaman 1</span>
        <button id="next" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">Berikutnya &raquo;</button>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-peserta.js') }}"></script>
@endpush
