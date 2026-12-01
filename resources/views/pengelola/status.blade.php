@extends('layouts.app')

@section('title', 'Pengajuan')
@section('page-title', 'Pengajuan')

@section('content')
<div class="rounded-xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <select id="f-jenis" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="izin">Izin</option>
                <option value="sakit">Sakit</option>
                <option value="alpa">Alpa</option>
            </select>
            <input id="f-search" type="text" placeholder="Cari nama / NIM..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </div>
        <button id="btn-catat" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">+ Catat Pengajuan</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">Tanggal</th>
                <th class="py-2 pr-3">Keterangan</th><th class="py-2 pr-3">Status</th><th class="py-2">Aksi</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <div class="mt-4 flex items-center justify-between text-sm">
        <button id="prev" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">&laquo; Sebelumnya</button>
        <span id="page-info" class="text-slate-500">Halaman 1</span>
        <button id="next" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">Berikutnya &raquo;</button>
    </div>
</div>

<div id="modal-catat" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-[#172554]">Catat Izin / Sakit / Alpa</h3>
            <button id="catat-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <form id="form-catat" class="grid gap-3">
            <div>
                <label class="text-xs font-medium text-slate-700">Pilih Peserta *</label>
                <select name="peserta_id" id="catat-peserta" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Memuat peserta --</option>
                </select>
            </div>
            <div>
                <label class="text-xs font-medium text-slate-700">Tanggal *</label>
                <input name="tanggal" id="catat-tanggal" type="date" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-xs font-medium text-slate-700">Jenis *</label>
                <select name="jenis" id="catat-jenis" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="alpa">Alpa</option>
                </select>
            </div>
            <div>
                <label class="text-xs font-medium text-slate-700">Keterangan *</label>
                <textarea name="keterangan" id="catat-ket" required rows="2" placeholder="Alasan..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="mt-2 flex justify-end gap-2">
                <button type="button" id="catat-batal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600">Batal</button>
                <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/status-pengajuan.js') }}"></script>
@endpush
