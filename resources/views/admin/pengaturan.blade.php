@extends('layouts.app')

@section('title', 'Pengaturan')
@section('page-title', 'Pengaturan')

@section('content')
<div class="rounded-xl bg-white p-5 shadow">
    <div class="mb-5 flex flex-wrap gap-2 border-b border-slate-200 pb-3 text-sm">
        <button data-tab="umum" class="tab-btn rounded-lg bg-[#2563eb] px-4 py-2 font-semibold text-white">Umum</button>
        <button data-tab="perangkat" class="tab-btn rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100">Perangkat Hikvision</button>
        <button data-tab="notif" class="tab-btn rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100">Notifikasi</button>
        <button data-tab="backup" class="tab-btn rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100">Backup Data</button>
        <button data-tab="keamanan" class="tab-btn rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100">Keamanan</button>
        <button data-tab="hari-libur" id="tab-btn-hari-libur" class="tab-btn rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100">Hari Libur</button>
    </div>

    <div id="tab-umum" class="tab-pane grid gap-5 lg:grid-cols-2">
        <div class="space-y-3 text-sm">
            <div><label class="font-medium text-slate-700">Nama Instansi</label><input id="s-instansi" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
            <div><label class="font-medium text-slate-700">Alamat</label><textarea id="s-alamat" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea></div>
            <div><label class="font-medium text-slate-700">Zona Waktu</label>
                <select id="s-timezone" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="Asia/Jakarta">Asia/Jakarta (WIB)</option>
                    <option value="Asia/Makassar">Asia/Makassar (WITA)</option>
                    <option value="Asia/Jayapura">Asia/Jayapura (WIT)</option>
                </select>
            </div>
            <div><label class="font-medium text-slate-700">Format Tanggal</label>
                <select id="s-datefmt" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="d M Y">12 Mei 2025</option>
                    <option value="d/m/Y">12/05/2025</option>
                    <option value="Y-m-d">2025-05-12</option>
                </select>
            </div>
            <div><label class="font-medium text-slate-700">Jumlah Hari Penyimpanan Log</label>
                <select id="s-retensi" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="30">30 hari</option>
                    <option value="90">90 hari</option>
                    <option value="180">180 hari</option>
                    <option value="365">365 hari</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="font-medium text-slate-700">Jam Masuk</label><input id="s-jam-masuk" type="time" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
                <div><label class="font-medium text-slate-700">Jam Pulang</label><input id="s-jam-pulang" type="time" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
            </div>
            <div><label class="font-medium text-slate-700">Toleransi Keterlambatan (menit)</label><input id="s-toleransi" type="number" min="0" max="120" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
            <div class="rounded-xl bg-blue-50 p-4">
                <p class="font-semibold text-[#0f2352]">Jendela Absensi Terminal <span class="font-normal text-slate-500">(berlaku langsung saat tap)</span></p>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    <div><label class="font-medium text-slate-700">Tepat s/d</label><input id="s-masuk-akhir" type="time" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
                    <div><label class="font-medium text-slate-700">Terlambat s/d</label><input id="s-terlambat-akhir" type="time" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
                    <div><label class="font-medium text-slate-700">Checkout mulai</label><input id="s-checkout-awal" type="time" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
                    <div><label class="font-medium text-slate-700">Checkout s/d</label><input id="s-checkout-akhir" type="time" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
                </div>
            </div>
        </div>
        <div>
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center">
                <p class="text-sm font-semibold text-[#0f2352]">Logo Instansi</p>
                <img id="logo-preview" src="" alt="logo" class="mx-auto mt-3 hidden h-28 w-28 rounded-xl bg-white object-contain shadow">
                <div id="logo-empty" class="mx-auto mt-3 flex h-28 w-28 items-center justify-center rounded-xl bg-slate-200 text-xs text-slate-500">Preview</div>
                <div class="mt-3">
                    <button id="btn-logo" class="rounded-lg border border-[#2563eb] px-4 py-2 text-sm font-semibold text-[#2563eb] hover:bg-blue-50">Pilih Logo</button>
                    <input id="logo-file" type="file" accept="image/jpeg,image/png,image/jpg" class="hidden">
                    <p class="mt-1 text-xs text-slate-500">Format JPG/PNG, maks 2MB</p>
                </div>
            </div>
        </div>
    </div>

    <div id="tab-perangkat" class="tab-pane hidden space-y-3 text-sm">
        <div><label class="font-medium text-slate-700">IP Address Kamera</label><input id="s-hik-ip" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="font-medium text-slate-700">Port</label><input id="s-hik-port" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
            <div><label class="font-medium text-slate-700">Model Kamera</label><input id="s-hik-model" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
        </div>
        <div><label class="font-medium text-slate-700">Interval Sinkronisasi (menit)</label><input id="s-hik-interval" type="number" min="1" max="120" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></div>
        <label class="flex items-center gap-2"><input id="s-hik-auto" type="checkbox" class="accent-blue-600"> Sinkronisasi otomatis</label>
        <p class="text-sm">Status koneksi: <span id="cam-status" class="font-semibold text-slate-500">Memeriksa...</span></p>
    </div>

    <div id="tab-notif" class="tab-pane hidden space-y-3 text-sm">
        <label class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3"><span class="font-medium">Email rekap harian</span><input id="n-email" type="checkbox" class="h-5 w-5 accent-blue-600"></label>
        <p class="rounded-lg bg-slate-50 px-4 py-2 text-xs text-slate-500">Tanpa server email: rekap diunduh sebagai CSV lalu dikirim manual via email.</p>
        <div class="flex gap-2 px-1">
            <button id="btn-rekap" class="rounded-lg border border-[#2563eb] px-4 py-2 text-sm font-semibold text-[#2563eb] hover:bg-blue-50">Unduh Rekap Hari Ini</button>
            <button id="btn-rekap-mail" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Kirim via Email</button>
        </div>
        <label class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3"><span class="font-medium">Notifikasi keterlambatan (push)</span><input id="n-push" type="checkbox" class="h-5 w-5 accent-blue-600"></label>
        <p class="rounded-lg bg-slate-50 px-4 py-2 text-xs text-slate-500">Aktif: baris Terlambat disorot di halaman Presensi + dot merah di lonceng dashboard.</p>
        <label class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3"><span class="font-medium">Pengingat presensi otomatis</span><input id="n-remind" type="checkbox" class="h-5 w-5 accent-blue-600"></label>
        <p class="rounded-lg bg-slate-50 px-4 py-2 text-xs text-slate-500">Aktif: lonceng menyala + toast saat ada peserta belum absen lewat batas jam masuk + toleransi.</p>
    </div>

    <div id="tab-backup" class="tab-pane hidden space-y-3 text-sm">
        <label class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3"><span class="font-medium">Backup otomatis harian</span><input id="b-auto" type="checkbox" class="h-5 w-5 accent-blue-600"></label>
        <p class="text-sm text-slate-500">Backup terakhir: <span id="b-last" class="font-semibold text-slate-700">-</span></p>
        <button id="btn-backup" class="rounded-lg border border-[#2563eb] px-4 py-2 text-sm font-semibold text-[#2563eb] hover:bg-blue-50">Unduh Backup Sekarang</button>
    </div>

    <div id="tab-hari-libur" class="tab-pane hidden space-y-4 text-sm">
        <form id="holiday-form" class="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-4">
            <input type="date" id="holiday-date" required class="rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" id="holiday-name" required placeholder="Nama hari libur" class="rounded-lg border border-slate-300 px-3 py-2">
            <select id="holiday-type" class="rounded-lg border border-slate-300 px-3 py-2"><option value="nasional">Nasional</option><option value="cuti_bersama">Cuti Bersama</option><option value="khusus_kantor">Khusus Kantor</option></select>
            <button class="rounded-lg bg-[#2563eb] px-4 py-2 font-semibold text-white">Tambah</button>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr class="border-b text-left text-slate-500"><th class="py-2">Tanggal</th><th class="py-2">Nama</th><th class="py-2">Jenis</th><th class="py-2">Status</th><th class="py-2">Aksi</th></tr></thead><tbody id="holiday-rows"></tbody></table></div>
    </div>

    <div id="tab-keamanan" class="tab-pane hidden space-y-3 text-sm">
        <label class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3"><span class="font-medium">Wajib verifikasi wajah saat presensi</span><input id="k-face" type="checkbox" class="h-5 w-5 accent-blue-600"></label>
        <p class="text-xs text-slate-500">Token JWT kedaluwarsa 60 menit. Ganti password berkala via halaman Profil.</p>
    </div>

    <div class="mt-5 flex justify-end">
        <button id="btn-save" class="rounded-lg bg-[#2563eb] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#1d4ed8]">Simpan Pengaturan</button>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-pengaturan.js') }}"></script>
<script src="{{ asset('js/admin-hari-libur.js') }}"></script>
@endpush
