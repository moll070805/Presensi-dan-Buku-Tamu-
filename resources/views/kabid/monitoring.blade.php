@extends('layouts.app')

@section('title', 'Monitoring')
@section('page-title', 'Monitoring')

@section('content')
<div class="rounded-xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <button id="btn-refresh" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Muat Ulang</button>
        <span class="text-xs text-slate-500">Otomatis refresh tiap 30 detik</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">Jam Masuk</th><th class="py-2 pr-3">Status</th><th class="py-2">Keterangan</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-monitoring.js') }}"></script>
@endpush
