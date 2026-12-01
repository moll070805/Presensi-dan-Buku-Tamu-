@extends('layouts.app')

@section('title', 'Dashboard Pembimbing')
@section('page-title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Total Binaan</p><p id="m-total" class="mt-1 text-2xl font-bold text-[#172554]">-</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Hadir Hari Ini</p><p id="m-hadir" class="mt-1 text-2xl font-bold text-emerald-600">-</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Terlambat</p><p id="m-terlambat" class="mt-1 text-2xl font-bold text-amber-600">-</p></div>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h3 class="font-semibold text-[#172554]">Tren Kehadiran Mingguan Binaan</h3>
        <canvas id="chart-weekly" height="140"></canvas>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/pembimbing-dashboard.js') }}"></script>
@endpush
