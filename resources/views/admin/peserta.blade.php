@extends('layouts.app')

@section('title', 'Data Peserta Magang')
@section('page-title', 'Data Peserta Magang')

@section('content')
<div class="space-y-5">
<div class="overflow-hidden rounded-2xl bg-[#0f2352] p-6 text-white shadow">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold">Data Peserta Magang</h2>
            <p class="mt-1 max-w-xl text-sm text-blue-100">Kelola data peserta magang, verifikasi pendaftaran, dan pantau periode serta statusnya.</p>
        </div>
        <svg class="hidden h-20 w-28 shrink-0 text-white/80 md:block" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 120 80"><path stroke-linejoin="round" d="M28 22 52 32 28 42 4 32z"/><path stroke-linecap="round" d="M20 38v12c0 5 4 8 8 8s8-3 8-8V38M52 32v14M68 24l24 10-24 10-16-7"/><circle cx="90" cy="52" r="4"/><path stroke-linecap="round" d="M82 66c2-6 5-8 8-8s6 2 8 8"/></svg>
    </div>
</div>
<div class="rounded-xl bg-white p-5 shadow">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input id="f-search" type="text" placeholder="Cari nama / NIM / jurusan..." class="min-w-52 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select id="f-instansi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Instansi</option>
        </select>
        <select id="f-status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="selesai">Selesai</option>
            <option value="nonaktif">Tidak Aktif</option>
        </select>
        <button id="f-apply" class="rounded-lg bg-[#0f2352] px-4 py-2 text-sm font-semibold text-white">Filter</button>
        <button id="btn-tambah" class="hidden rounded-lg bg-[#2563eb] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1d4ed8]">+ Tambah Peserta</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b text-left text-slate-500">
                <th class="py-2 pr-3">No</th><th class="py-2 pr-3">Foto</th><th class="py-2 pr-3">Nama Lengkap</th><th class="py-2 pr-3">NIM/ID</th>
                <th class="py-2 pr-3">Instansi</th><th class="py-2 pr-3">Periode</th><th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Terminal</th><th class="py-2">Aksi</th>
            </tr></thead>
            <tbody id="rows" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>
    <p id="empty" class="hidden py-6 text-center text-sm text-slate-500">Tidak ada data peserta.</p>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
        <span id="page-info" class="text-slate-500">Halaman 1</span>
        <div class="flex items-center gap-1.5">
            <button id="prev" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">&laquo; Sebelumnya</button>
            <span id="page-numbers" class="flex items-center gap-1.5"></span>
            <button id="next" class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600">Berikutnya &raquo;</button>
        </div>
    </div>
</div>

<div id="modal-tambah" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 id="modal-title" class="text-base font-bold text-[#172554]">Tambah Peserta Magang — Langkah 1: Data</h3>
            <button id="modal-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <div class="mb-4 flex items-center gap-2 text-xs font-semibold">
            <span id="step-dot-1" class="rounded-full bg-[#1e3a8a] px-2.5 py-0.5 text-white">1. Data</span>
            <span class="text-slate-300">→</span>
            <span id="step-dot-2" class="rounded-full bg-slate-200 px-2.5 py-0.5 text-slate-500">2. Wajah</span>
        </div>
        <div id="step-1">
        <div class="mb-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
            <p class="text-sm font-semibold text-[#172554]">Scan KTP via Webcam <span class="font-normal text-slate-500">(otomatis saat KTP dipaskan kotak — tetap bisa diedit manual)</span>
                <span id="ocr-badge" class="ml-2 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">OCR: mengecek...</span>
                <button type="button" id="ocr-recheck" class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600 hover:bg-slate-300">Cek ulang</button>
            </p>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                <div class="relative">
                    <video id="ktp-video" autoplay playsinline class="w-full rounded-lg bg-black" style="max-height:320px"></video>
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                        <div id="ktp-guide-box" class="relative" style="width:92%;max-width:100%;aspect-ratio:1.586/1">
                            <div class="absolute left-0 top-0 h-9 w-9 rounded-tl-md border-l-4 border-t-4 border-slate-300"></div>
                            <div class="absolute right-0 top-0 h-9 w-9 rounded-tr-md border-r-4 border-t-4 border-slate-300"></div>
                            <div class="absolute bottom-0 left-0 h-9 w-9 rounded-bl-md border-b-4 border-l-4 border-slate-300"></div>
                            <div class="absolute bottom-0 right-0 h-9 w-9 rounded-br-md border-b-4 border-r-4 border-slate-300"></div>
                            <div class="absolute inset-x-8 top-1/2 h-px bg-red-500/70"></div>
                        </div>
                    </div>
                    <canvas id="ktp-canvas" class="hidden"></canvas>
                    <img id="ktp-preview" alt="hasil scan KTP" class="mt-2 hidden w-full rounded-lg border border-slate-200">
                </div>
                <div class="flex flex-col gap-2 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="ktp-start" class="rounded-lg bg-[#1e3a8a] px-3 py-1.5 text-xs font-semibold text-white">Nyalakan Kamera</button>
                        <button type="button" id="ktp-capture" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Scan Manual</button>
                        <button type="button" id="ktp-retake" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600">Ulangi</button>
                        <label class="flex items-center gap-1 text-xs text-slate-600"><input id="ktp-auto" type="checkbox" checked class="accent-emerald-600"> Auto-scan 2 dtk</label>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="ktp-upload-btn" class="rounded-lg bg-slate-600 px-3 py-1.5 text-xs font-semibold text-white">Upload Foto KTP</button>
                        <span class="text-xs text-slate-500">JPG/PNG, maks 8MB — otomatis dibaca</span>
                        <input id="ktp-file" type="file" accept="image/jpeg,image/png,image/jpg" class="hidden">
                    </div>
                    <p id="ktp-msg" class="text-xs text-slate-500">Nyalakan kamera, paskan KTP dalam kotak — data otomatis terisi.</p>
                    <p id="ktp-conf" class="hidden text-xs text-slate-500"></p>
                    <div id="ktp-result" class="hidden rounded-lg border border-emerald-200 bg-emerald-50 p-2 text-xs text-slate-700"></div>
                </div>
            </div>
        </div>
        <form id="form-tambah" class="grid gap-3 sm:grid-cols-2">
            <div><label class="text-xs font-medium text-slate-700">Username *</label><input name="username" required minlength="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Email *</label><input name="email" type="email" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Password *</label><input name="password" type="password" required minlength="6" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Nama Lengkap *</label><input name="nama_lengkap" required minlength="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">NIM / ID *</label><input name="nim" required minlength="5" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">NIK (16 digit, sensitif)</label><input name="nik" maxlength="16" inputmode="numeric" placeholder="opsional" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Tempat Lahir</label><input name="tempat_lahir" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Tanggal Lahir</label><input name="tanggal_lahir" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div class="sm:col-span-2"><label class="text-xs font-medium text-slate-700">Alamat</label><textarea name="alamat" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></div>
            <div><label class="text-xs font-medium text-slate-700">Divisi *</label><input name="divisi" required minlength="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Jurusan</label><input name="jurusan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Bidang</label><input name="bidang" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Universitas</label><input name="universitas" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Jenis Kelamin</label><select name="jenis_kelamin" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
            <div><label class="text-xs font-medium text-slate-700">Agama</label><select name="agama_id" id="f-agama" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">-- Pilih Agama --</option></select></div>
            <div><label class="text-xs font-medium text-slate-700">Pembimbing</label><select name="pembimbing_user_id" id="f-pembimbing" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">-- Pilih Pembimbing --</option></select></div>
            <div><label class="text-xs font-medium text-slate-700">Pembimbing Lembaga</label><input name="pembimbing_lembaga" id="f-pembimbing_lembaga" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Nama pembimbing dari kampus/lembaga"></div>
            <div><label class="text-xs font-medium text-slate-700">Tanggal Mulai *</label><input name="tanggal_mulai" type="date" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Tanggal Selesai</label><input name="tanggal_selesai" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <input type="hidden" name="notify_email" value="0">
            <input type="hidden" name="notify_whatsapp" value="0">
            <div class="sm:col-span-2 flex items-start gap-2 mt-2">
                <div class="flex items-center">
                    <input type="checkbox" name="notify_email" id="notify_email" checked class="mt-0.5 accent-emerald-600">
                    <label for="notify_email" class="ml-1 text-xs text-slate-600">Kirim notifikasi melalui Gmail</label>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="notify_whatsapp" id="notify_whatsapp" checked class="mt-0.5 accent-emerald-600">
                    <label for="notify_whatsapp" class="ml-1 text-xs text-slate-600">Kirim notifikasi melalui WhatsApp</label>
                </div>
            </div>
            <div class="sm:col-span-2 mt-2 flex justify-end gap-2">
                <button type="button" id="modal-batal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600">Batal</button>
                <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Simpan & Lanjut →</button>
            </div>
        </form>
        </div>
        <div id="step-2" class="hidden">
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                <p class="text-sm font-semibold text-[#172554]">Ambil Wajah — Depan, Kiri, Kanan <span class="font-normal text-slate-500">(depan wajib)</span></p>
                <video id="wajah-video" autoplay playsinline class="mt-2 w-full rounded-lg bg-black" style="max-height:320px"></video>
                <canvas id="wajah-canvas" class="hidden"></canvas>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button type="button" id="wajah-start" class="rounded-lg bg-[#1e3a8a] px-3 py-1.5 text-xs font-semibold text-white">Nyalakan Kamera</button>
                    <button type="button" id="wajah-depan" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Ambil Depan</button>
                    <button type="button" id="wajah-kiri" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Ambil Kiri</button>
                    <button type="button" id="wajah-kanan" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Ambil Kanan</button>
                </div>
                <div class="mt-2 flex gap-2">
                    <img id="wajah-prev-depan" alt="depan" class="hidden h-24 w-32 rounded-lg border border-slate-200 object-cover">
                    <img id="wajah-prev-kiri" alt="kiri" class="hidden h-24 w-32 rounded-lg border border-slate-200 object-cover">
                    <img id="wajah-prev-kanan" alt="kanan" class="hidden h-24 w-32 rounded-lg border border-slate-200 object-cover">
                </div>
                <div class="mt-2 grid gap-2 text-xs text-slate-600 sm:grid-cols-3">
                    <div><label>atau upload Depan<input id="wajah-file-depan" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full"></label></div>
                    <div><label>atau upload Kiri<input id="wajah-file-kiri" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full"></label></div>
                    <div><label>atau upload Kanan<input id="wajah-file-kanan" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full"></label></div>
                </div>
                <p id="wajah-msg" class="mt-2 text-xs text-slate-500">Nyalakan kamera, ambil Depan dulu lalu Kiri dan Kanan.</p>
                <div class="mt-3 flex justify-end gap-2">
                    <button type="button" id="wajah-selesai" class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Simpan Wajah & Selesai</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="modal-detail" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl bg-white p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-[#172554]">Detail Peserta</h3>
            <button id="detail-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <div id="detail-body" class="space-y-3 text-sm"></div>
    </div>
</div>

<div id="modal-edit" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-[#172554]">Edit Data Peserta Magang</h3>
            <button id="edit-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>
        <form id="form-edit" class="grid gap-3 sm:grid-cols-2">
            <input type="hidden" name="edit_id" id="edit-id">
            <div><label class="text-xs font-medium text-slate-700">Nama Lengkap *</label><input name="nama_lengkap" id="edit-nama_lengkap" required minlength="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Email *</label><input name="email" id="edit-email" type="email" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">NIM / ID *</label><input name="nim" id="edit-nim" required minlength="5" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">NIK (16 digit, sensitif)</label><input name="nik" id="edit-nik" maxlength="16" inputmode="numeric" placeholder="opsional" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Tempat Lahir</label><input name="tempat_lahir" id="edit-tempat_lahir" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Tanggal Lahir</label><input name="tanggal_lahir" id="edit-tanggal_lahir" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div class="sm:col-span-2"><label class="text-xs font-medium text-slate-700">Alamat</label><textarea name="alamat" id="edit-alamat" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></div>
            <div><label class="text-xs font-medium text-slate-700">Divisi *</label><input name="divisi" id="edit-divisi" required minlength="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Jurusan</label><input name="jurusan" id="edit-jurusan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Bidang</label><input name="bidang" id="edit-bidang" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Universitas</label><input name="universitas" id="edit-universitas" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Jenis Kelamin</label><select name="jenis_kelamin" id="edit-jenis_kelamin" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
            <div><label class="text-xs font-medium text-slate-700">Agama</label><select name="agama_id" id="edit-agama" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">-- Pilih Agama --</option></select></div>
            <div><label class="text-xs font-medium text-slate-700">Pembimbing</label><select name="pembimbing_user_id" id="edit-pembimbing" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">-- Pilih Pembimbing --</option></select></div>
            <div><label class="text-xs font-medium text-slate-700">Pembimbing Lembaga</label><input name="pembimbing_lembaga" id="edit-pembimbing_lembaga" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Nama pembimbing dari kampus/lembaga"></div>
            <div><label class="text-xs font-medium text-slate-700">Tanggal Mulai *</label><input name="tanggal_mulai" id="edit-tanggal_mulai" type="date" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="text-xs font-medium text-slate-700">Tanggal Selesai</label><input name="tanggal_selesai" id="edit-tanggal_selesai" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div class="sm:col-span-2 mt-2 flex justify-end gap-2">
                <button type="button" id="edit-batal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600">Batal</button>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-peserta.js') }}?v=sinkron-1"></script>
@endpush
