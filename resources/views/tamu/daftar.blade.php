<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi Kunjungan Tamu - Diskominsa Kota Banda Aceh</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="min-h-screen bg-[#F8FAFC] font-sans text-slate-800 antialiased">
    <header class="bg-[#0F172A] text-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
            <span class="text-sm font-semibold">Buku Tamu - Diskominsa Kota Banda Aceh</span>
            <a href="/" class="text-xs font-semibold text-slate-200 hover:text-white">&larr; Portal</a>
        </div>
    </header>
    <main class="mx-auto max-w-3xl px-4 py-8">
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-center text-2xl font-bold text-[#0F172A]">REGISTRASI KUNJUNGAN</h1>
            <p class="mt-1 text-center text-sm text-slate-500">Scan KTP via webcam, atau isi manual lalu lapor ke resepsionis</p>
            <div id="daftar-error" class="mt-4 hidden rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-red-200"></div>
            <div id="daftar-success" class="mt-4 hidden rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200"></div>
            <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                <p class="text-sm font-semibold text-[#0F172A]">Scan KTP via Webcam <span class="font-normal text-slate-500">(otomatis saat KTP dipaskan kotak — tetap bisa diedit manual)</span></p>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <div class="relative">
                        <video id="ktp-video" autoplay playsinline class="w-full rounded-lg bg-black" style="max-height:300px"></video>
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
                            <button type="button" id="ktp-start" class="rounded-lg bg-[#0F172A] px-3 py-1.5 text-xs font-semibold text-white">Nyalakan Kamera</button>
                            <button type="button" id="ktp-capture" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Scan Manual</button>
                            <button type="button" id="ktp-retake" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600">Ulangi</button>
                            <label class="flex items-center gap-1 text-xs text-slate-600"><input id="ktp-auto" type="checkbox" checked class="accent-emerald-600"> Auto-scan 2 dtk</label>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="ktp-upload-btn" class="rounded-lg bg-slate-600 px-3 py-1.5 text-xs font-semibold text-white">Upload Foto KTP</button>
                            <span class="text-xs text-slate-500">JPG/PNG, maks 8MB — otomatis dibaca</span>
                            <input id="ktp-file" type="file" accept="image/jpeg,image/png,image/jpg" class="hidden">
                        </div>
                        <p id="ktp-msg" class="text-xs text-slate-500">Nyalakan kamera, paskan KTP dalam kotak — nama/NIK/alamat otomatis terisi.</p>
                        <p id="ktp-conf" class="hidden text-xs text-slate-500"></p>
                        <div id="ktp-result" class="hidden rounded-lg border border-emerald-200 bg-emerald-50 p-2 text-xs text-slate-700"></div>
                    </div>
                </div>
            </div>
            <form id="tamu-daftar-form" class="mt-6 grid gap-4 sm:grid-cols-2" enctype="multipart/form-data">
                <div>
                    <label for="nama" class="text-sm font-medium text-slate-700">Nama Lengkap *</label>
                    <input id="nama" name="nama" type="text" required minlength="3" maxlength="100" placeholder="Nama sesuai KTP"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>
                <div>
                    <label for="no_telp" class="text-sm font-medium text-slate-700">No. Telepon *</label>
                    <input id="no_telp" name="no_telp" type="tel" required minlength="10" maxlength="20" placeholder="08xxxxxxxxxx"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>
                <div>
                    <label for="nik" class="text-sm font-medium text-slate-700">NIK</label>
                    <input id="nik" name="nik" type="text" maxlength="30" placeholder="Nomor induk kependudukan"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>
                <div>
                    <label for="instansi" class="text-sm font-medium text-slate-700">Instansi</label>
                    <input id="instansi" name="instansi" type="text" maxlength="100" placeholder="Asal instansi/perusahaan"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>
                <div class="sm:col-span-2">
                    <label for="alamat" class="text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="2" placeholder="Alamat domisili"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"></textarea>
                </div>
                <div>
                    <label for="email" class="text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" placeholder="email@contoh.com"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>
                <div>
                    <label for="bertemu" class="text-sm font-medium text-slate-700">Pegawai Tujuan / Janji Temu</label>
                    <input id="bertemu" name="bertemu" type="text" maxlength="100" placeholder="Nama pegawai yang dituju"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>
                <div class="sm:col-span-2">
                    <label for="tujuan" class="text-sm font-medium text-slate-700">Tujuan Kunjungan * (min. 10 karakter)</label>
                    <textarea id="tujuan" name="tujuan" rows="3" required minlength="10" placeholder="Contoh: Koordinasi jaringan internet antar dinas"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium text-slate-700">Foto Wajah (seperti registrasi absensi: depan wajib untuk profil + absensi, kiri/kanan opsional)</label>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <div class="relative">
                            <video id="wajah-video" autoplay playsinline class="w-full rounded-lg bg-black" style="max-height:240px"></video>
                            <canvas id="wajah-canvas" class="hidden"></canvas>
                        </div>
                        <div class="flex flex-col gap-2 text-sm">
                            <div class="flex flex-wrap gap-2">
                                <button type="button" id="wajah-start" class="rounded-lg bg-[#0F172A] px-3 py-1.5 text-xs font-semibold text-white">Nyalakan Kamera</button>
                                <button type="button" id="wajah-depan" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Ambil Depan *</button>
                                <button type="button" id="wajah-kiri" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Ambil Kiri</button>
                                <button type="button" id="wajah-kanan" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Ambil Kanan</button>
                                <button type="button" id="wajah-ulangi" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-600">Ulangi</button>
                            </div>
                            <p id="wajah-msg" class="text-xs text-slate-500">Depan wajib (jadi foto profil + absensi). Kiri/kanan opsional.</p>
                            <div class="grid grid-cols-3 gap-2">
                                <div><img id="wajah-prev-depan" class="hidden w-full rounded-lg border border-slate-200" alt="depan"><input id="wajah-file-depan" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full text-xs"></div>
                                <div><img id="wajah-prev-kiri" class="hidden w-full rounded-lg border border-slate-200" alt="kiri"><input id="wajah-file-kiri" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full text-xs"></div>
                                <div><img id="wajah-prev-kanan" class="hidden w-full rounded-lg border border-slate-200" alt="kanan"><input id="wajah-file-kanan" type="file" accept="image/jpeg,image/png,image/jpg" class="mt-1 w-full text-xs"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8]">Kirim Kunjungan</button>
                    <a href="/" class="mt-2 block w-full rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</a>
                </div>
            </form>
        </div>
    </main>
    <script src="/js/tamu-daftar.js"></script>
</body>
</html>
