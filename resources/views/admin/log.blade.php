@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page-title', 'Log Aktivitas')

@section('content')
<div class="rounded-xl bg-white p-5 shadow">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-start" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input id="f-end" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select id="f-user" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Pengguna</option>
        </select>
        <select id="f-act" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Aktivitas</option>
            <option value="masuk">Masuk</option>
            <option value="terlambat">Terlambat</option>
            <option value="keluar">Keluar</option>
            <option value="tidak_dikenal">Tidak Dikenal</option>
            <option value="gagal">Gagal</option>
        </select>
        <button id="f-apply" class="rounded-lg bg-[#0f2352] px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">No</th><th class="py-2 pr-3">Waktu</th><th class="py-2 pr-3">Pengguna</th><th class="py-2 pr-3">Aktivitas</th><th class="py-2">Detail</th>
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
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-log.js') }}"></script>
@endpush
