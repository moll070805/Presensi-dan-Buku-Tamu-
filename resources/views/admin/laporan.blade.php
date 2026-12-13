@extends('layouts.app')

@section('title', 'Rekapitulasi Presensi Peserta Magang')
@section('page-title', 'Rekapitulasi Presensi Peserta Magang')

@section('content')
<div class="space-y-5">

    <!-- Toolbar filter (tidak dicetak) -->
    <div class="rounded-xl bg-white p-5 shadow-sm no-print">
        <div class="flex flex-wrap items-center justify-between gap-3 md:justify-end">
            <div class="flex flex-wrap items-center gap-3">
                <label class="text-xs font-medium text-slate-600 whitespace-nowrap">Peserta Magang</label>
                <select id="f-peserta" class="min-w-[260px] rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#1e3a8a]/50">
                    <option value="">-- Pilih Peserta Magang --</option>
                </select>

                <label class="text-xs font-medium text-slate-600 whitespace-nowrap">Mode</label>
                <select id="f-mode" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#1e3a8a]/50">
                    <option value="bulan">Per Bulan</option>
                    <option value="tanggal">Per Tanggal</option>
                </select>

                <label class="text-xs font-medium text-slate-600 whitespace-nowrap" id="lbl-bulan">Bulan</label>
                <select id="f-bulan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#1e3a8a]/50"></select>

                <label class="text-xs font-medium text-slate-600 whitespace-nowrap hidden" id="lbl-tanggal">Tanggal</label>
                <input type="date" id="f-tanggal" class="rounded-lg border border-slate-300 px-3 py-2 text-sm hidden">
            </div>
            <div class="flex items-end gap-2">
                <button id="f-tampilkan" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Tampilkan Rekapitulasi</button>
                <button id="btn-print" disabled class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a] opacity-50 cursor-not-allowed">Unduh PDF</button>
                <button id="btn-excel" disabled class="rounded-lg border border-[#1e3a8a] px-4 py-2 text-sm font-semibold text-[#1e3a8a] opacity-50 cursor-not-allowed">Unduh Excel</button>
            </div>
        </div>

        <div id="filter-error" class="mt-3 hidden rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-sm text-red-700"></div>
    </div>

    <!-- Area cetak / rekapitulasi -->
    <div id="print-area" class="rounded-xl bg-white p-6 shadow-sm hidden">
        <!-- Kop Surat -->
        <div class="print-header mb-6 text-center screen-hide">
            <div class="flex items-center justify-center gap-3">
                @php
                    $logoSetting = \Schema::hasTable('settings') ? \App\Models\Setting::where('key', 'app.logo')->first() : null;
                    $logoUrl = $logoSetting ? asset('storage/' . str_replace('public/', '', $logoSetting->value)) : null;
                @endphp
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-14 w-14 object-contain">
                @else
                    <span class="flex h-14 w-14 items-center justify-center rounded-lg bg-[#1e3a8a] text-2xl font-bold text-white">DA</span>
                @endif
                <div class="text-left">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-black">Pemerintah Aceh</h2>
                    <p class="text-xs font-bold text-black">Dinas Komunikasi, Informatika dan Persandian Aceh</p>
                    <p class="text-[10px] text-slate-500">Banda Aceh</p>
                </div>
            </div>
            <hr class="my-3 border-black border-2">
        </div>

        <!-- Judul Laporan -->
        <div class="mb-6 text-center screen-hide">
            <h1 class="text-xl font-bold uppercase tracking-wider text-black">Daftar Hadir</h1>
            <p id="print-subtitle" class="text-sm font-semibold text-black mt-1">Peserta Magang Bidang ...</p>
            <p id="print-periode" class="text-sm font-semibold text-black mt-1">Bulan Tahun</p>
        </div>

        <!-- Tabel Daftar Hadir -->
        <div class="overflow-x-auto mb-5">
            <table id="print-table" class="w-full text-sm border-collapse">
                <thead class="text-left text-black">
                    <tr>
                        <th class="py-2 px-2 border-b border-black text-xs font-bold">No</th>
                        <th class="py-2 px-2 border-b border-black text-xs font-bold">Nama</th>
                        <th class="py-2 px-2 border-b border-black text-xs font-bold">Tanggal</th>
                        <th class="py-2 px-2 border-b border-black text-xs font-bold">Masuk</th>
                        <th class="py-2 px-2 border-b border-black text-xs font-bold">Keluar</th>
                        <th class="py-2 px-2 border-b border-black text-xs font-bold">Status</th>
                        <th class="py-2 px-2 border-b border-black text-xs font-bold">Keterangan</th>
                    </tr>
                </thead>
                <tbody id="print-rows" class="divide-y divide-black/30"></tbody>
            </table>
        </div>

        <div id="print-empty" class="hidden text-center py-8 text-slate-500 text-sm">
            Data presensi peserta pada periode ini belum tersedia.
        </div>

        <!-- Rekapitulasi Kehadiran -->
        <div id="print-ringkasan" class="mt-5 text-sm text-black hidden">
            <p class="font-bold mb-1">Rekapitulasi Kehadiran</p>
            <table class="w-full text-sm border-collapse">
                <tr><td class="w-[35%] font-bold text-black py-1 text-right">Jumlah Kehadiran</td><td class="text-black py-1 pl-2">:</td><td class="text-black py-1 pl-1" id="rekap-jumlah-kehadiran">-</td></tr>
                <tr><td class="w-[35%] font-bold text-black py-1 text-right">Sakit</td><td class="text-black py-1 pl-2">:</td><td class="text-black py-1 pl-1" id="rekap-sakit">-</td></tr>
                <tr><td class="w-[35%] font-bold text-black py-1 text-right">Izin</td><td class="text-black py-1 pl-2">:</td><td class="text-black py-1 pl-1" id="rekap-izin">-</td></tr>
                <tr><td class="w-[35%] font-bold text-black py-1 text-right">Alpa</td><td class="text-black py-1 pl-2">:</td><td class="text-black py-1 pl-1" id="rekap-alpa">-</td></tr>
            </table>
        </div>

        <!-- Tanda Tangan -->
        <div class="mt-8 flex flex-col lg:flex-row justify-between gap-6 page-break-inside-avoid screen-hide">
            <div class="text-center flex-1">
                <p class="text-sm text-black">Mengetahui dan Menyetujui,<br>Kepala Bidang</p>
                <div class="h-24 mt-4 border-t border-black"></div>
                <p class="mt-2 text-sm font-bold text-black underline">Fesrianevalda, ST,M.Cs</p>
                <p class="text-xs text-black">NIP. 198302172006041004</p>
            </div>
            <div class="text-center flex-1">
                <p class="text-sm text-black">Pembimbing Peserta Magang,</p>
                <div class="h-24 mt-4 border-t border-black"></div>
                <p id="ttd-pembimbing-nama" class="mt-2 text-sm font-bold text-black underline">-</p>
                <p id="ttd-pembimbing-nip" class="text-xs text-black">NIP. -</p>
            </div>
        </div>

        <div class="mt-4 text-right text-sm text-black">
            Banda Aceh, <span id="ttd-tanggal-cetak">-</span>
        </div>

        <div class="mt-8 text-center text-[10px] text-slate-500 screen-hide">
            Dokumen laporan presensi peserta magang
        </div>
    </div>

    <!-- Data kosong / belum pilih -->
    <div id="view-empty" class="rounded-xl bg-white p-12 shadow-sm text-center text-slate-500">
        <p>Pilih peserta magang dan periode, lalu klik <strong>Tampilkan Rekapitulasi</strong>.</p>
    </div>

</div>

<style>
@media print {
    body * { visibility: hidden; }
    #print-area, #print-area * { visibility: visible; }
    #print-area { position: absolute; left: 0; top: 0; width: 100%; padding: 0; margin: 0; background: white; box-shadow: none; border: none; }
    .no-print, .print-only { display: none !important; }
    .print-header { display: block !important; }
    #print-area { display: block !important; }
    #view-empty, #filter-error { display: none !important; }
    @page { size: A4 portrait; margin: 12mm; }
    .page-break-inside-avoid { page-break-inside: avoid; }
    #print-table { page-break-after: auto; }
    #print-table tr { page-break-inside: avoid; }
    #print-table thead { display: table-header-group; }
}
.screen-hide { display: none; }
@media print { .screen-hide { display: block !important; } }
</style>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-laporan.js') }}"></script>
@endpush

@endsection
