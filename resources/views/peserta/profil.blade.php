@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')

@section('content')
<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5">
        <div class="rounded-xl bg-white p-6 text-center shadow-sm">
            <div class="relative mx-auto h-28 w-28">
                <img id="p-photo" alt="foto profil" class="hidden h-full w-full rounded-full bg-slate-200 object-cover">
                <span id="p-photo-awal" class="flex h-full w-full items-center justify-center rounded-full bg-[#0f2352] text-3xl font-bold text-white">P</span>
            </div>
            <h2 id="p-name" class="mt-3 text-lg font-bold text-[#172554]">...</h2>
            <p id="p-nim" class="text-sm text-slate-500">-</p>
            <div class="mt-3 flex flex-wrap justify-center gap-2">
                <span id="p-status" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">-</span>
                <span id="p-verifikasi" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">-</span>
            </div>
        </div>

        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#0f2352] text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.8 9.2h1.9l1.1-1.8h4.5l1.1 1.8h1.9a1.6 1.6 0 0 1 1.6 1.6v6.1a1.6 1.6 0 0 1-1.6 1.6H6.8a1.6 1.6 0 0 1-1.6-1.6v-6.1a1.6 1.6 0 0 1 1.6-1.6Z"/>
                        <circle cx="12" cy="14.4" r="2.6"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-semibold text-[#172554]">Ganti Foto Profil</h3>
                    <p class="mt-0.5 text-xs leading-5 text-slate-500">Format JPG atau PNG, ukuran maksimal 2 MB. Foto ini dipakai sebagai tampilan awal Anda.</p>
                </div>
            </div>
            <label for="foto-input" style="cursor:pointer" class="mt-4 flex items-center justify-between gap-3 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-500 transition hover:bg-[#1e3a8a]/5">
                <span id="foto-nama" class="truncate">Belum ada file dipilih</span>
                <span class="shrink-0 rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Pilih</span>
            </label>
            <input id="foto-input" type="file" accept="image/jpeg,image/png,image/jpg" class="hidden">
            <button id="btn-foto" class="mt-3 w-full rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#172554]">Upload Foto</button>
            <p id="foto-msg" class="mt-2 text-xs text-slate-500"></p>
        </div>
    </div>
    <div class="rounded-xl bg-white p-6 shadow-sm lg:col-span-2">
        <form id="profile-form">
            <h3 class="border-b border-slate-200 pb-2 text-sm font-semibold uppercase tracking-wide text-[#172554]">Data Diri</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-slate-700">Nama Lengkap</label>
                    <input id="f-nama" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">NIM / ID Mahasiswa</label>
                    <p id="r-nim" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-600">-</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">NIK <span class="font-normal text-slate-400">(sensitif, hanya tampil untuk Anda)</span></label>
                    <p id="r-nik" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-600">-</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Employee No</label>
                    <p id="r-employee" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-600">-</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Jenis Kelamin</label>
                    <select id="f-jk" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Belum diisi -</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Agama</label>
                    <select id="f-agama" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Belum diisi -</option>
                        <option value="1">Islam</option>
                        <option value="2">Kristen</option>
                        <option value="3">Katolik</option>
                        <option value="4">Hindu</option>
                        <option value="5">Buddha</option>
                        <option value="6">Konghucu</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Tempat Lahir</label>
                    <input id="f-tempat" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Tanggal Lahir</label>
                    <input id="f-tgllahir" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="f-alamat" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Email</label>
                    <p id="r-email" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">-</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Username</label>
                    <p id="r-username" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">-</p>
                </div>
            </div>

            <h3 class="mt-6 border-b border-slate-200 pb-2 text-sm font-semibold uppercase tracking-wide text-[#172554]">Data Magang</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-slate-700">Universitas / Lembaga</label>
                    <input id="f-universitas" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Program Studi / Jurusan</label>
                    <input id="f-jurusan" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Bidang Magang</label>
                    <input id="f-bidang" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Pembimbing Lembaga</label>
                    <input id="f-pembimbing-lembaga" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Periode Mulai</label>
                    <p id="r-mulai" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">-</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Periode Selesai</label>
                    <p id="r-selesai" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">-</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Pembimbing Dinas</label>
                    <p id="r-pembimbing" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">-</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Data Wajah</label>
                    <p id="r-wajah" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">-</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Terdaftar Sejak</label>
                    <p id="r-dibuat" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">-</p>
                </div>
            </div>

            <p class="mt-4 text-xs text-slate-500">Kolom berlatar abu-abu dibaca langsung dari basis data dan tidak dapat diubah dari halaman ini.</p>

            <div class="mt-5">
                <button type="submit" class="rounded-lg bg-[#1e3a8a] px-6 py-2 text-sm font-semibold text-white transition hover:bg-[#172554]">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/peserta-profil.js') }}?v=simpan-3"></script>
@endpush
