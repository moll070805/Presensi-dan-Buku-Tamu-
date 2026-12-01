@extends('layouts.app')

@section('title', 'Statistik')
@section('page-title', 'Dasbor Analitik')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center gap-2 rounded-xl bg-white p-4 shadow-sm">
        <input id="f-month" type="month" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button id="f-apply" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
    </div>
    <div class="rounded-xl bg-white p-5 text-center shadow-sm">
        <p class="text-sm text-slate-500">Rata-rata Kehadiran</p>
        <p id="c-rata" class="mt-1 text-3xl font-bold text-[#172554]">-</p>
    </div>
    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Komparasi Kehadiran antar Bidang</h3>
            <canvas id="chart-bidang" height="180"></canvas>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#172554]">Distribusi Status Kehadiran</h3>
            <canvas id="chart-donut" height="180"></canvas>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-statistik.js') }}"></script>
@endpush
