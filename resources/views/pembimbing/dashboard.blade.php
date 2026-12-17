@extends('layouts.app')

@section('title', 'Dashboard Pembimbing')
@section('page-title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-3">
        @component('components.metric-card', ['label' => 'Total Binaan', 'value' => 'm-total', 'color' => 'blue', 'delay' => 0]) @endcomponent
        @component('components.metric-card', ['label' => 'Hadir Hari Ini', 'value' => 'm-hadir', 'color' => 'green', 'delay' => 100]) @endcomponent
        @component('components.metric-card', ['label' => 'Terlambat', 'value' => 'm-terlambat', 'color' => 'amber', 'delay' => 200]) @endcomponent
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