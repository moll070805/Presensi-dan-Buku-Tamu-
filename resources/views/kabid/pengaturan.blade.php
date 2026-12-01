@extends('layouts.app')

@section('title', 'Pengaturan')
@section('page-title', 'Pengaturan')

@section('content')
<div class="grid gap-5 lg:grid-cols-2">
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-[#172554]">Pengaturan Umum</h3>
        <div class="mt-4 space-y-3 text-sm">
            <div><label class="font-medium text-slate-700">Nama Sistem</label><input id="s-app-name" type="text" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-medium text-slate-700">Jam Masuk</label><input id="s-jam-masuk" type="time" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"></div>
                <div><label class="font-medium text-slate-700">Jam Pulang</label><input id="s-jam-pulang" type="time" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"></div>
            </div>
            <div><label class="font-medium text-slate-700">Toleransi Keterlambatan (menit)</label><input id="s-toleransi" type="number" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"></div>
        </div>
    </div>
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-[#172554]">Integrasi Kamera Hikvision</h3>
        <div class="mt-4 space-y-3 text-sm">
            <div><label class="font-medium text-slate-700">IP Address Kamera</label><input id="s-hik-ip" type="text" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"></div>
            <p class="text-sm">Status koneksi: <span id="cam-status" class="font-semibold text-slate-500">Memeriksa...</span></p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/kabid-pengaturan.js') }}"></script>
@endpush
