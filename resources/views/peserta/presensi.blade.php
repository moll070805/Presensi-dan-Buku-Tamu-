@extends('layouts.app')

@section('title', 'Presensi Mandiri')
@section('page-title', 'Presensi Mandiri')

@section('content')
<div class="grid gap-5 lg:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
        <div class="mb-3 flex flex-wrap items-center gap-2 text-xs">
            <span class="rounded-full bg-emerald-100 px-3 py-1 font-semibold text-emerald-700">Kamera Presensi FHD Aktif</span>
            <span id="cam-fps" class="rounded-full bg-slate-100 px-3 py-1 text-slate-600">FPS: -</span>
            <span id="cam-res" class="rounded-full bg-slate-100 px-3 py-1 text-slate-600">Resolusi: -</span>
        </div>
        <div class="relative overflow-hidden rounded-lg bg-black">
            <video id="cam" autoplay playsinline muted class="block aspect-video w-full -scale-x-100 object-cover"></video>
            <canvas id="overlay" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div class="h-48 w-40 rounded-lg border-4 border-emerald-500"></div>
            </div>
        </div>
        <p id="cam-msg" class="mt-3 text-sm text-slate-500">Menyalakan kamera...</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <button id="btn-start-cam" class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a]">Nyalakan Kamera</button>
            <button id="btn-capture" class="rounded-lg bg-[#1e3a8a] px-6 py-2 text-sm font-semibold text-white hover:bg-[#172554]">Ambil &amp; Kirim Presensi</button>
        </div>
    </div>
    <div class="space-y-4">
        <div class="rounded-xl bg-white p-5 text-center shadow-sm">
            <p class="text-sm text-slate-500">Waktu Presensi Saat Ini</p>
            <p id="clock" class="mt-1 text-3xl font-bold tabular-nums text-[#172554]">--:--:--</p>
            <p id="date-line" class="text-xs text-slate-500">-</p>
        </div>
        <div class="rounded-xl bg-white p-5 text-sm shadow-sm">
            <p class="font-semibold text-[#172554]">Aturan Scan Wajah</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-slate-600">
                <li>Hadapkan wajah ke kamera dalam kotak hijau.</li>
                <li>Pastikan pencahayaan cukup.</li>
                <li>Lepas masker/kacamata hitam.</li>
            </ul>
        </div>
        <div class="rounded-xl bg-white p-5 text-sm shadow-sm">
            <p class="font-semibold text-[#172554]">Status Deteksi</p>
            <dl class="mt-2 space-y-1 text-slate-600">
                <div class="flex justify-between"><dt>ID Wajah</dt><dd id="d-face-id" class="font-medium">-</dd></div>
                <div class="flex justify-between"><dt>Tipe Presensi</dt><dd id="d-type" class="font-medium">-</dd></div>
                <div class="flex justify-between"><dt>Akurasi</dt><dd id="d-acc" class="font-medium">-</dd></div>
            </dl>
            <div id="proc-wrap" class="mt-3 hidden">
                <div class="h-2 overflow-hidden rounded bg-slate-200">
                    <div id="proc-bar" class="h-full w-1/3 animate-pulse rounded bg-[#1e3a8a]"></div>
                </div>
                <p class="mt-1 text-xs text-[#1e3a8a]">PROCESSING...</p>
            </div>
        </div>
    </div>
</div>

<div id="result-success" class="mt-5 hidden rounded-xl bg-white p-6 text-center shadow-sm">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-600">&#10003;</div>
    <h3 class="mt-3 text-lg font-bold text-emerald-700">Wajah Terverifikasi (<span id="r-acc">-</span>)</h3>
    <p class="mt-1 text-sm text-slate-600">Halo, <span id="r-name" class="font-semibold">-</span>!</p>
    <table class="mx-auto mt-4 max-w-md text-sm">
        <tbody class="divide-y divide-slate-100">
            <tr><td class="py-1 pr-6 text-left text-slate-500">Hari</td><td id="r-day" class="py-1 text-left font-medium">-</td></tr>
            <tr><td class="py-1 pr-6 text-left text-slate-500">Waktu Server</td><td id="r-time" class="py-1 text-left font-medium">-</td></tr>
            <tr><td class="py-1 pr-6 text-left text-slate-500">Tipe Presensi</td><td id="r-type" class="py-1 text-left font-medium">-</td></tr>
        </tbody>
    </table>
    <a href="/peserta/dashboard" class="mt-4 inline-block rounded-lg border border-[#1e3a8a] px-5 py-2 text-sm font-semibold text-[#1e3a8a]">Kembali ke Dashboard</a>
</div>

<div id="result-fail" class="mt-5 hidden rounded-xl bg-white p-6 text-center shadow-sm">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-2xl text-red-600">&#10007;</div>
    <h3 class="mt-3 text-lg font-bold text-red-700">Wajah Tidak Dikenali</h3>
    <p id="f-msg" class="mx-auto mt-1 max-w-md text-sm text-slate-600">Perbaiki pencahayaan dan posisikan wajah dalam kotak hijau, atau hubungi admin.</p>
    <div class="mt-4 flex justify-center gap-2">
        <button id="btn-retry" class="rounded-lg bg-[#1e3a8a] px-5 py-2 text-sm font-semibold text-white">Coba Lagi</button>
        <a href="/peserta/dashboard" class="rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-600">Kembali ke Dashboard</a>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/peserta-presensi.js') }}"></script>
@endpush
