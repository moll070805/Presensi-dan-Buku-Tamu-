@extends('layouts.app')
@section('title', 'Data Pegawai')
@section('page-title', 'Data Pegawai')
@section('content')
<div class="rounded-xl bg-white p-5 shadow">
    <div class="mb-4 flex flex-wrap gap-2">
        <input id="pegawai-search" placeholder="Cari nama/NIP..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button id="pegawai-add" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">+ Tambah Pegawai</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500"><th class="py-2">NIP</th><th class="py-2">Nama</th><th class="py-2">Jabatan</th><th class="py-2">Unit</th><th class="py-2">Akun</th><th class="py-2">Aksi</th></tr></thead>
            <tbody id="pegawai-rows"></tbody>
        </table>
    </div>
</div>

<div id="pegawai-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-5 flex items-center justify-between border-b border-slate-200 pb-4">
            <div><h3 id="pegawai-title" class="text-lg font-bold text-slate-800">Tambah Pegawai</h3><p class="text-xs text-slate-500">Lengkapi data pegawai dengan benar.</p></div>
            <button id="pegawai-close" class="rounded-lg px-2 py-1 text-2xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <form id="pegawai-form" class="space-y-5">
            <input type="hidden" id="pegawai-id">
            <section><h4 class="mb-3 border-b pb-2 text-sm font-bold uppercase tracking-wide text-blue-800">Identitas Pegawai</h4><div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-sm font-medium text-slate-700">NIP *<input id="pegawai-nip" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                <label class="text-sm font-medium text-slate-700 lg:col-span-2">Nama Lengkap *<input id="pegawai-nama" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                <input type="hidden" id="pegawai-employee">
                <label class="text-sm font-medium text-slate-700">Jenis Kelamin<select id="pegawai-jk" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select></label>
            </div></section>
            <section><h4 class="mb-3 border-b pb-2 text-sm font-bold uppercase tracking-wide text-blue-800">Data Pribadi</h4><div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-sm font-medium text-slate-700">Tempat Lahir<input id="pegawai-tempat" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                <label class="text-sm font-medium text-slate-700">Tanggal Lahir<input id="pegawai-tanggal" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                <label class="text-sm font-medium text-slate-700">Agama<select id="pegawai-agama" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Memuat...</option></select></label>
                <label class="text-sm font-medium text-slate-700">NPWP<input id="pegawai-npwp" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            </div></section>
            <section><h4 class="mb-3 border-b pb-2 text-sm font-bold uppercase tracking-wide text-blue-800">Kontak</h4><div class="grid gap-3 sm:grid-cols-3">
                <label class="text-sm font-medium text-slate-700">Telepon<input id="pegawai-phone" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                <label class="text-sm font-medium text-slate-700">Email<input id="pegawai-email" type="email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                <label class="text-sm font-medium text-slate-700">Metode Notifikasi<select id="pegawai-notif" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="email">Email</option><option value="whatsapp">WhatsApp</option></select></label>
            </div></section>
            <section><h4 class="mb-3 border-b pb-2 text-sm font-bold uppercase tracking-wide text-blue-800">Data Kepegawaian</h4><div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-sm font-medium text-slate-700">Jabatan<select id="pegawai-jabatan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Memuat...</option></select></label>
                <label class="text-sm font-medium text-slate-700">Unit Organisasi<select id="pegawai-unit" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Memuat...</option></select></label>
                <label class="text-sm font-medium text-slate-700">Status Pegawai<select id="pegawai-status" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Memuat...</option></select></label>
                <label class="text-sm font-medium text-slate-700">Pangkat/Golongan<select id="pegawai-pangkat" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Memuat...</option></select></label>
            </div></section>
            <section><h4 class="mb-3 border-b pb-2 text-sm font-bold uppercase tracking-wide text-blue-800">Foto Wajah Pegawai</h4><div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4"><div class="flex flex-wrap gap-2"><button type="button" id="pegawai-camera-start" class="rounded-lg bg-slate-700 px-3 py-2 text-xs font-semibold text-white">Nyalakan Kamera</button><button type="button" id="pegawai-camera-capture" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">Ambil Foto</button></div><div class="mt-3 grid gap-4 md:grid-cols-2"><div><video id="pegawai-camera" autoplay playsinline class="hidden w-full rounded-lg bg-black"></video><canvas id="pegawai-canvas" class="hidden"></canvas><img id="pegawai-photo-preview" class="hidden h-40 w-full rounded-lg object-cover" alt="Preview foto pegawai"></div><div><label class="text-sm font-medium text-slate-700">Atau unggah file<input id="pegawai-photo" type="file" accept="image/jpeg,image/png" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label><p class="mt-2 text-xs text-slate-500">Foto kamera menjadi prioritas jika digunakan.</p></div></div></div></section>
            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4"><button type="button" id="pegawai-cancel" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</button><button class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white">Simpan Pegawai</button></div>
        </form>
    </div>
</div>
@endsection
@push('scripts')<script src="{{ asset('js/dash-common.js') }}"></script><script src="{{ asset('js/admin-pegawai.js') }}?v=5"></script>@endpush
