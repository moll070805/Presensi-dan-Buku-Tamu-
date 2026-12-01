@extends('layouts.tamu')
@section('title', 'Monitoring')
@section('breadcrumb', 'Monitoring')
@section('content')
<div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-lg font-bold text-[#0F172A]">Monitoring</h1>
        <span id="cam-status" class="rounded-full bg-[#F1F5F9] px-3 py-1 text-xs font-semibold text-[#334155]">Memeriksa kamera...</span>
    </div>
    <p class="mt-1 text-sm text-slate-500">Area kantor: lobby, pintu masuk, ruang tunggu. Snapshot server bila terkonfigurasi.</p>
    <div id="cam-grid" class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3"></div>
</div>
@endsection
@push('scripts')
<script src="/js/tamu-monitoring.js"></script>
@endpush
