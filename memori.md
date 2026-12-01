# Memori Sesi Opencode

> WAJIB dibaca setiap awal sesi. File ini menyimpan konteks obrolan agar tidak hilang antar sesi.
> Cara kerja: opencode memuat otomatis via `instructions: ["memori.md"]` di `opencode.json`.
> Setiap ada keputusan penting / akhir sesi: UPDATE file ini (tambah log, jangan hapus riwayat lama).

## 1. Konteks Proyek

- Backend absensi **Laravel 13 / PHP 8.3**, auth JWT (`tymon/jwt-auth`), UUID semua model.
- Arsitektur: **Controller → Service → Repository → Model**.
- Roles (6): `admin, petugas, peserta, pembimbing, kabid, pengelola`.
- DB aktif: dual MySQL **lokal `127.0.0.1:3306` root** (`db_absensi` + `db_buku_tamu`); skema legacy lokal dibersihkan, `migrate --force` + `db:seed` 7 user OK. Test: SQLite in-memory.
- File penting: `routes/Api.php` (huruf A kapital), alias auth custom `jwt.app` (JANGAN pakai `jwt.auth`), `config/database.php` jangan dihapus.
- Face service: `http://127.0.0.1:5001` (`GET /` lazy tanpa load model; `/extract` insightface/dummy; `/ocr-ktp` EasyOCR `id,en` + warp quad + grouping spasial). Threshold `0.6`. `OCR_TIMEOUT=25`, `OCR_CONNECT_TIMEOUT=3`, status timeout 4dtk.
- OCR UI: auto-scan 2dtk saat stabil (2 frame), sukses → stop+lock+uncheck, Ulangi reset data+lock; box 4 sudut scanner + garis laser + label NIK/Nama/TTL/Alamat; `raw_lines` tampil otomatis; badge retry 2x + `Cek ulang` + recheck 15dtk.
- Response API: `{ success, data?, message?, error? }`.
- Perintah: `composer setup | composer dev | composer test | ./vendor/bin/pint`.
- Detail lengkap: lihat `AGENTS.md`.

## 2. Preferensi User

- Bahasa: Indonesia.
- Jawaban singkat, langsung (< 4 baris bila bisa).
- Jangan commit otomatis kecuali diminta eksplisit.
- Jangan tambah komentar kode kecuali diminta.

## 3. Log Sesi Obrolan

### 2026-09-23 — Inisialisasi memori
- User minta: "buatkan file memori.md untuk opencode agar mengingat sesi obrolan".
- Aksi: buat `memori.md`, daftarkan di `opencode.json` → `instructions`.
- Status: aktif, belum ada preferensi tambahan.

### 2026-09-23 — NIK/TTL/alamat + tombol tambah peserta
- Migrasi `2026_09_23_000002`: `peserta.nik unique nullable, tempat_lahir, tanggal_lahir, alamat`.
- NIK sensitif: model `$hidden=['nik']` + `nik_masked` (4 awal + **** + 4 akhir); detail `?reveal_nik=1` hanya admin; pembimbing dibatasi binaan (403 bila bukan binaan).
- Tambah peserta admin: `POST /api/admin/peserta` (role admin, langsung verified) + tombol kanan atas + modal di `/admin/peserta`; registrasi publik + profil peserta juga dukung TTL/alamat.
- File: `Peserta.php`, `PesertaService.php`, `PesertaController.php`, `RegisterPesertaRequest.php`, `routes/Api.php`, `admin/peserta.blade.php`, `admin-peserta.js`, `peserta/profil.blade.php`, `peserta-profil.js`, `registrasi-peserta.html`.
- Double-check: `pint --test` passed, `php artisan test` 8/8 passed, `route:list` 7 rute peserta OK, `migrate --pretend` OK. SQLite `migrate:fresh` gagal (no driver, keterbatasan env Windows) — bukan bug kode.

### 2026-09-23 — Scan KTP via webcam (EasyOCR, autofill + manual)
- Konsep: arahkan KTP ke webcam → crop ROI 1.586:1 → `POST /ocr-ktp` → autofill `nik/nama/TTL/alamat` (editable + confidence) → lengkapi manual → simpan seperti biasa.
- Face-service: `POST /ocr-ktp` (EasyOCR `id,en` CPU + OpenCV CLAHE/OTSU + parsing regex; 503 bila easyocr belum install, 422 bila tak terbaca). Install: `pip install easyocr`. `GET /` lazy OCR (tidak preload).
- Laravel: `OcrService.php` + `config/ocr.php` (`OCR_SERVICE_URL`, `OCR_TIMEOUT`); `POST /api/admin/ocr-ktp` (admin) + `POST /api/ocr-ktp-public` (throttle 10/menit, tanpa simpan file). `ValidationException` OCR diteruskan (422).
- Simpan foto KTP: migrasi `2026_09_23_000003` (`peserta.foto_ktp nullable`) + `Storage ktp/...` di `createByAdmin`/`register`; `storeByAdmin` terima multipart + balas mask; foto tampil di modal Detail admin.
- UI: tab Scan KTP di `#modal-tambah` (`ktp-video` tanpa mirror + crop + Ulangi/upload 8MB, kamera dimatikan saat modal tutup) + blok sama di `/registrasi` legacy. Bug closure `$ktpFile` di `register()` diperbaiki.
- Double-check: `pint` passed, test 8/8 passed, `route:list` OCR 2 rute OK, `migrate --pretend` 2 migrasi OK, `py_compile` + `node --check` OK, `view:cache/clear` OK.
- Lanjut berikutnya: `pip install easyocr`, `php artisan migrate`, restart face-service, uji scan KTP asli.

### 2026-09-23 — Auto-scan OCR & Migrasi DB Lokal
- Konteks: User ingin beralih dari database remote ke lokal (`db_absensi`, `db_buku_tamu`) + masalah KTP sulit terbaca & ribet klik manual.
- Keputusan: 
  1. Koneksi diubah ke `127.0.0.1` (`root`), skema legacy dihapus bersih, dan dilakukan `migrate:fresh` + `db:seed`.
  2. OCR dibuat live / auto-scan: frontend me-loop capture video KTP tiap 2 detik saat stabil tanpa perlu klik.
  3. Preprocessing KTP (`face-service.py`) diperbaiki menggunakan *warp perspective* (quad KTP deteksi via kontur) agar hasil lurus dan teks lebih akurat, ditambahkan file `requirements.txt`.
- File diubah: `.env`, `face-service.py`, `config/face.php`.
- Lanjut berikutnya: Coba langsung integrasi face-service dengan `.\face-service.bat` dan buka menu Registrasi/Admin untuk scan KTP.

### 2026-09-23 — Ringankan GET / face-service
- Masalah: `GET /` memanggil `get_model()` sehingga first-open download insightface ±300MB, browser loading lama.
- Perbaikan: `index()` tidak load model, balas `model: lazy/insightface/unavailable` dari state saja; model/OCR hanya diload saat `/extract` atau `/ocr-ktp` dipanggil. Badge admin: `lazy` tampil "standby".
- File: `face-service.py`, `public/js/admin-peserta.js`.
- Double-check: `py_compile` OK, `node --check` OK, `route:list ocr-status` OK, `composer test` 8/8 passed.

### 2026-09-23 — Perbaiki ekstraksi nama/TTL/alamat + stop auto-scan
- Masalah: nama/alamat/TTL salah (label dan nilai terpisah baris, tempat lahir rusak kena fix digit, alamat terpotong di RT/RW) + auto-scan terus motret tiap 8 detik menimpa edit manual.
- Perbaikan: `group_rows()` gabung fragmen sebaris via bbox (tol y 14px), `get_val_after_colon()` ambil kanan `:`, `extract_ttl()` + `norm_date()` validasi tanggal, alamat gabung RT/RW/Kel/Kec; sukses → `stopAutoLoop()` + `ktpLocked` + uncheck auto, Ulangi/buka kamera reset kunci; stabil 2 frame.
- File: `face-service.py`, `public/js/admin-peserta.js`, `public/registrasi-peserta.html`.
- Double-check: `py_compile` OK, `node --check` admin+registrasi OK, uji `parse_ktp` simulasi 4/4 benar, `composer test` 8/8 passed.
- Lanjut: restart `face-service.bat`, uji KTP asli.

### 2026-09-23 — Timeout aman + scan sekali + tombol upload
- Masalah: `OCR_TIMEOUT=120` > limit PHP 30dtk → scan fatal; cek status 10dtk ikut timeout; auto-scan motret terus; tombol upload kurang jelas.
- Perbaikan: `OCR_TIMEOUT=25`, `connect=3`, `status()->timeout(4)`, scan 1x tanpa retry+sleep; sukses → lock+stop loop+uncheck, Ulangi/buka kamera reset; upload (admin tombol `ktp-upload-btn`, registrasi info ukuran) stop loop lalu `sendKtp`.
- File: `.env`, `.env.example`, `config/ocr.php`, `OcrService.php`, `admin-peserta.js`, `registrasi-peserta.html`, `admin/peserta.blade.php`.
- Double-check: `py_compile` OK, `node --check` admin+registrasi OK, `pint` OK, `test` 8/8, `route:list` OCR OK, `view:clear` OK.

### 2026-09-23 — Parsing akurat + box bergaris + Ulangi reset data
- Masalah: nama lari ke header, TTL/alamat kosong (grouping 14px pecah, fuzzy longgar, digit-fix merusak kota, tanggal spasi gagal), Ulangi tak hapus data lama, box polos.
- Perbaikan: `norm_letters`/`month_num` fuzzy, `line_label` jangkar awal + fuzzy kata, `merge_fragments` gabung label-nilai, `group_rows` tol median relatif, `extract_ttl`+`norm_date` terima spasi/compact/bulan fuzzy, `clearKtpFields`+`showRawLines` di admin+registrasi+`OcrService` 422, box `#ktp-guide-box` bergaris NIK/Nama/TTL/Alamat (`aspect-ratio:1.586`, ROI tetap).
- File: `face-service.py`, `OcrService.php`, `admin-peserta.js`, `registrasi-peserta.html`, `admin/peserta.blade.php`.
- Double-check: `py_compile` OK, `node --check` admin+registrasi OK, uji simulasi 5/5 benar (normal, fragmen, label rusak, header ganda), `pint` OK, `test` 8/8, `route:list` 2 rute OK, `view:cache/clear` OK.
- Lanjut: restart `face-service.bat`, uji KTP asli; bila masih salah kirim `raw_lines` dari `#ktp-msg`.

### 2026-09-23 — Badge OCR retry + box sudut scanner
- Masalah: badge `OCR: mati` muncul saat service sibuk/timeout sesaat; box garis penuh menutupi KTP.
- Perbaikan: `checkOcrStatus()` retry 2x + tombol `Cek ulang` + auto-recheck 15dtk saat merah; box jadi 4 sudut scanner abu-abu + garis laser merah + label NIK/Nama/TTL/Alamat (admin + registrasi, ROI crop tetap).
- Uji contoh KTP fiktif: NIK/nama/TTL/alamat 4/4 benar → siap simpan ke `peserta`.
- Double-check: `py_compile` OK, `node --check` admin+registrasi OK, `pint` OK, `test` 8/8, `view:cache/clear` OK.
- Lanjut: pastikan window `face-service.bat` terbuka + `curl 127.0.0.1:5001` instan `ok`, klik `Cek ulang` bila masih merah.

### 2026-09-24 — Eksekusi alur Hikvision + CCTV + identity resolution (4 fase)
- Konteks: User minta alur: registrasi (webcam + OCR KTP autofill/manual) → face enroll → terminal DS-K1TA70MI-T push event → Python/Laravel identity resolution → presensi/kunjungan/unknown; CCTV DS-2CD2063G0-I RTSP monitoring + alert luar jam 08-18. Pilihan: push listener, mapping NIM/NIK via employee_no, CCTV bertahap, tabel tamu_face_data baru.
- Fase 1 fondasi: migrasi `2026_09_25_000001` (`tamu_face_data` di mysql_tamu) + `2026_09_25_000002` (`peserta.employee_no` backfill nim; `tamu.nik/alamat/employee_no`); model `TamuFaceData` + relasi `Tamu::faceData`; repo `TamuFaceRepository`; service `IdentityService` (resolveByEmployeeNo peserta→tamu→unknown + identifyByFace 1:N gabungan threshold 0.6); `FaceService::registerTamuFace`; endpoint `POST /tamu/{id}/face` + `GET /tamu/{id}/faces`; employee_no otomatis (peserta dari nim, tamu dari nik/T-random); form `buku-tamu.html` + validasi `TamuRequest/KunjunganRequest/RegisterPesertaRequest/storeByAdmin` dukung nik/alamat/employee_no.
- Fase 2 Hikvision push: migrasi `2026_09_25_000003` (`hik_event_logs` + `unknown_sightings`); model + `HikEventService::handleTap` (peserta: check-in pertama tepat/terlambat via settings + check-out berikutnya + foto; tamu: buka/tutup kunjungan `kamera_asal=cctv`; unknown: log dua tabel); `POST /api/camera/hik-event` publik throttle + secret `HIK_EVENT_SECRET` (header X-Hik-Secret); `.env.example` tambah secret.
- Fase 3 CCTV: migrasi `2026_09_25_000004` (`camera_sightings` + `alerts`); model + `SightingService` (identifyByFace + alert luar jam `kerja.jam_masuk/jam_pulang` default 08-18); `POST /api/camera/sighting` + `GET /admin/sightings|alerts` + `PUT /admin/alerts/{id}/read`; `cctv-worker.py` tahap 1 (OpenCV RTSP → POST sighting tiap 5dtk, YOLO/tracking tahap 2 nanti); panel alert di `pengelola/monitoring`.
- Fase 4 selaras + uji: `TamuService::inputKunjungan` simpan nik/alamat/employee_no tamu baru; artefak uji dibersihkan dari DB lokal.
- Double-check: `migrate --force` semua OK, `pint` fixed, `test` 8/8, `route:list` 9 camera + 7 tamu + alerts OK, `py_compile cctv-worker` OK, `node --check pengelola-monitoring` OK, uji `resolveByEmployeeNo` unknown OK, uji `hik-event` unknown→200 + log 2 tabel OK, uji tap peserta NIM001 check-in+check-out→200 presensi=1 logs=2 OK, `view:cache/clear` OK.
- Lanjut: konfigurasi terminal push ke `/api/camera/hik-event` + isi RTSP CCTV + enroll wajah tamu + uji perangkat asli.

### 2026-09-24 — Pasang HIK_EVENT_SECRET + launcher CCTV
- Secret dibuat via `random_bytes(24)` dan dipasang di `.env` (`HIK_EVENT_SECRET`, + `CCTV_ID/INTERVAL/LARAVEL_URL/CCTV_RTSP_URL` kosong); `cctv-worker.bat` baru baca `.env` otomatis + validasi RTSP kosong.
- Verifikasi: tanpa secret→401, salah→401, benar via `X-Hik-Secret`→200 unknown; artefak uji dibersihkan; `config:clear` + `route:list` 2 listener OK.

### 2026-09-24 — Tambah Peserta + OCR jelas + box KTP polos
- OCR: tolak gambar kecil/blur di `face-service.py` (422 jelas); `OcrService` balas `partial/missing/raw_lines`; UI tandai field kosong merah + fokus + `raw_lines` otomatis; Ulangi reset data.
- Box: `92% + aspect 1.586`, sudut polos tanpa teks, laser merah (admin + registrasi, ROI tetap).
- Double-check: `py_compile` OK, `node` admin+registrasi OK, parse 3/3 OK, `pint` OK, `test` 8/8, `route` 3 OCR OK, `view:cache/clear` OK.
- Lanjut: restart `face-service.bat`, uji KTP asli di `/admin/peserta`.

### 2026-09-24 — Upload KTP auto-isi + scan pertama langsung
- Upload error karena 422 tanpa `raw_lines` + pesan generik + validasi tipe longgar; scan menunggu stabil 2x sehingga terasa tidak langsung.
- Perbaikan: Python downscale >2400px + selalu sertakan `raw_lines` saat 422; `OcrService` teruskan `raw_lines` tanpa duplikasi pesan; controller balas `data.raw_lines` saat gagal; admin+registrasi scan pertama otomatis + ambang stabil 600 + `doAutoCapture`; upload stop loop + info ukuran + `sendKtp` langsung; pesan gagal bedakan kecil/blur/umum.
- Double-check: `py_compile` OK, `node` admin+registrasi OK, parse 4/4 OK, `pint` OK, `test` 8/8, route 3 OCR OK, `view:clear` OK.
- Lanjut: restart `face-service.bat`, uji upload + scan KTP asli.

### 2026-09-24 — Webcam mati + box presisi + NIK jujur
- Masalah: `UNREADABLE [ARSIL/Nm MAANA]` dari blur; NIK salah rekonstruksi dari gabungan; webcam tidak mati; box tidak presisi (letterbox); panel data kurang jelas.
- Perbaikan: NIK jujur (anchor baris NIK, grup dominan digit, validasi dd/mm, tanpa rangkai lintas baris; rusak→null bukan tebak); `fix_nik_chars` per-token dominan digit; webcam mati total (`stopKtpCamera`) + Ulangi nyalakan lagi (admin+registrasi); crop koreksi letterbox + guard box; panel `#ktp-result` per-field + box `aspect 1.586` polos.
- Double-check: `py_compile` OK, `node` admin+registrasi OK, parse normal 4/4 + rusak jujur null, `pint` OK, `test` 8/8, route 3 OCR OK, `view:clear` OK.
- Lanjut: restart `face-service.bat`, uji KTP asli terang + penuhi 90% box.

### 2026-09-24 — Migrasi dominan Python (FastAPI :8001), PHP hanya DB/migrasi
- Konteks: user setuju FastAPI + PHP hanya migrasi + JWT kompatibel Laravel + scope registrasi/presensi dulu.
- Hasil: `python_api/` (main + core/config,db,security + models/tables + services/face_embed + routers health,registrasi,face,presensi,hik,ocr) 15 rute `/py/*`; login tetap Laravel `:8000`, token HS256 diverifikasi Python (claims iss/iat/exp/nbf/sub/jti + cek users.is_active + role); wajah in-process (insightface bila ada, dummy via `FACE_MODEL=dummy`); OCR reuse parsing `face-service.py`; response envelope `{success,data,message,error}` sama; launcher `python-api.bat`; `requirements.txt` + dep FastAPI.
- Bug diperbaiki: FK SQLAlchemy (tambah ForeignKey + `db.flush()`), status_code 201 via decorator, hash `$2b$`→`$2y$` agar `Hash::check` Laravel lolos, skip unduh insightface bila model belum ada (cek onnx, bukan zip 0-byte).
- Double-check: `py_compile` ALL OK, `openapi` 15 rute, JWT admin→list OK, registrasi PYT001→Hik check-in/out→presensi keluar OK, wajah dummy register/recognize OK, OCR sintetik nik/nama/TTL/alamat 4/4 OK, guard 401/403/422 OK, `composer test` 8/8, `pint --test` hanya fail line_ending file lama (pre-existing), `route:list` + `migrate pretend` OK; data uji + file storage dibersihkan (7 users, 0 peserta).
- Lanjut: geser JS frontend ke `:8001/py/*` bertahap, unduh model buffalo_l bila ingin wajah real, bekukan controller PHP terkait bila sudah stabil.

### 2026-09-25 — Python middleware + Laravel tetap (Fase B+A, forwarder JSON)
- Konteks: user pilih middleware + Laravel tetap, push JSON, CCTV langsung lengkap nanti. Laravel `HikEventService::handleTap` sudah final (peserta→tamu→unknown + check-in/out), jadi Python jadi forwarder murni.
- Hasil: `python_api/core/config.py` + `db_tamu/LARAVEL_URL/TIMEOUT`; `core/db.py` dual engine + `get_db_tamu`; `models/tables.py` + `Tamu/TamuFaceData`; baru `services/identity.py` (`resolve_by_employee_no` peserta→tamu→unknown + `identify_by_face` 1:N threshold 0.6); rombak `routers/hik.py` terima JSON flat+nested (`AccessControllerEvent`), parser `_flatten/_parse_occurred` naive, unduh `picURL` bila ada, dedup `device+employee+occurred`, forward ke `POST /api/camera/hik-event` + audit `hik_event_logs`; baru `GET /py/camera/resolve`; `main.py` handler HTTPException agar envelope `{success,error,data}` konsisten; `requirements.txt` + `requests`; `.env.example` + `LARAVEL_URL/TIMEOUT`.
- Double-check: `py_compile` OK, nested `employeeNoString` + waktu `+0700/Z` OK, OpenAPI 16 rute, forward dummy 200 (nested+flat), duplikat→`duplicate`, secret salah→401, Laravel down→502 envelope benar, `composer test` 8/8, `pint --test` hanya fail file lama, `route:list camera` OK; MySQL lokal mati saat uji jadi DB di-mock, tanpa artefak DB.
- Lanjut: butuh `HIK user/pass ISAPI + CCTV_RTSP_URL + 1 contoh JSON asli` untuk kunci parser; lalu Fase C (tamu+OCR extend) + D (sync ISAPI) + E (YOLO+ByteTrack di cctv-worker).

### 2026-09-25 — Fase C+D+E: tamu + OCR extend + sync ISAPI + CCTV lengkap
- Hasil: `face-service.py` parse tambah `jenis_kelamin/agama/pekerjaan/status_kawin/rt/rw` + `routers/ocr.py` balas `missing_extra`; baru `routers/tamu.py` (`POST/GET /py/tamu`, faces) selaras `TamuRequest`; `core/config` + `HIK_HOST/USER/PASS/TIMEOUT/FACE_SERVICE_URL`; `services/hik_sync.py` enroll `FDLib/FaceDataRecord` digest + `routers/hik_sync.py` (`/hik-status`, sync peserta/upload); `cctv-worker.py` YOLO orang + tracker IoU + crop → `POST /sighting` (fallback frame utuh bila ultralytics absen); `.env.example` + HIK_*; `requirements.txt` + ultralytics.
- Double-check: `py_compile` OK, OCR sintetik 8/8, OpenAPI 23 rute, forward tamu 200, duplikat/401/502 benar, tracker ID stabil, sync tanpa host gagal rapi, `composer test` 8/8, `pint` hanya fail lama, `route:list camera` OK.
- Lanjut: butuh `HIK_HOST/USER/PASS + CCTV_RTSP_URL + 1 JSON asli + pip install ultralytics` untuk uji perangkat; lalu uji enroll + RTSP asli.

### 2026-09-25 — Uji dummy hik-event + perbaiki 3 bug waktu
- Uji: `migrate --force` + `db:seed`, buat `NIM001/T-001`, tap a-g: 401 tanpa secret OK, unknown→2 tabel OK, check-in `masuk`/check-out `keluar`/terlambat OK, tamu in/out toggle OK, format native `employeeNoString/occurTime` OK.
- Bug ketemu & diperbaiki: (1) kolom `timestamp DEFAULT current_timestamp() ON UPDATE` bikin `waktu_in/occurred_at` berubah saat check-out → migrasi `2026_09_26_000001` ubah 6 tabel ke `DATETIME`; (2) repo tanpa `config/app.php` → timezone UTC → buat `config/app.php` + `APP_TIMEZONE=Asia/Jakarta` (`.env.example`); (3) check-out lintas tanggal salah tutup → `findOpenByPeserta/findOpenByTamuId` + guard same-day & out≥in + batas toleransi per-tanggal di `HikEventService`.
- Double-check: uji ulang bersih `in=07:55 out=16:05 st=keluar` + tamu `10:00→11:00 asal=cctv` tepat, `pint` passed file diubah, `test` 8/8, `route:list camera` + `migrate:status` OK; data dummy NIM001/T-001 dipertahankan untuk uji terminal besok.
- Lanjut besok: colok LAN terminal+ laptop ke switch sama (`192.168.100.x`), `ping` + buka web terminal, set `HIK_HOST`, uji enroll via `/py/camera/hik-sync`, lalu tap wajah asli.

### 2026-09-28 — Uji live 1-3: Laravel + forwarder Python + tamu/OCR
- Konteks: 3 service jalan (`:8000:5001:8001`), CCTV skip, terminal fisik besok. Data `NIM001/T-001` dipertahankan.
- Uji 1 Laravel (`2026-09-28`): 401 tanpa secret OK, unknown→2 tabel OK, `NIM001 07:55→masuk`, `16:05→keluar` id sama + `waktu_in` stabil, besok `08:30→terlambat`, `T-001 10:00→11:00 asal=cctv` toggle OK, native `employeeNoString/occurTime+07:00` OK.
- Uji 2 Python: nested `AccessControllerEvent`→`forwarded:true laravel:200`, kirim ulang→`duplicate forwarded:false`, tanpa secret→401.
- Uji 3 tamu/OCR: `POST /py/tamu` wajib form-data (JSON→422), face dummy 512 OK + `resolve=tamu`, OCR sintetik `nik/nama/alamat` benar (`tanggal_lahir` ngaco karena gambar uji tanpa tanggal + `missing_extra` tampil), EasyOCR lazy first-call ~60dtk.
- Double-check: `py_compile` OK, OpenAPI 23, `composer test` 8/8, `route:list+migrate:status` OK; artefak uji hari ini dibersihkan (3 presensi, 2 kunjungan, 13 hik log, 3 unknown, 1 tamu PY + 1 file + 2 gambar temp), master `NIM001/T-001` dipertahankan.
- Lanjut besok: LAN same-subnet `192.168.100.x` + `ping`/web terminal, isi `HIK_HOST/USER/PASS`, `GET /py/camera/hik-status`, enroll `/py/camera/hik-sync/peserta/{id}`, tap wajah asli.

### 2026-09-28 — OCR V6 Tesseract+Paddle + adapter kontrak lama
- Kode user diperbaiki: hapus dead code fallback/sweep, Paddle terima RGB, health cek exe+lang asli, allow `image/jpg`, gate kecil/blur 422, budget 22dtk, isi `tempat/tanggal_lahir` Y-m-d, tambah `OCR_PYTHON_URL` (Laravel auto→V6 `:8001`, fallback `:5001` legacy), `OcrService` kirim field `file` + status gabungan, UI tampil engine+warning.
- Bug diperbaiki: `ocr.py:106 return ocr_ktp(foto)` undefined → seek+pass UploadFile; `OcrService` baca `data.*` padahal V6 balas envelope → normalisasi via `to_legacy`.
- Double-check: `py_compile` OK, parser TTL/bulan/date/JK/agama/labels/legacy 7/7, OpenAPI 26 rute, endpoint 422/413/health benar, `pint` passed, `test` 8/8, route OCR 3 OK; Tesseract+Paddle belum install di mesin ini jadi V6 503/fallback — install: `pip install pytesseract paddleocr paddlepaddle` + tesseract.exe + `TESSERACT_CMD`.
- Lanjut: install dep + uji KTP asli via `/py/ocr/ktp?target=auto` dan `/api/admin/ocr-ktp`.

### 2026-09-28 — OCR V6 live: install dep + verifikasi akurat + fix envelope
- Verifikasi: `pytesseract 0.3.13 + paddleocr 3.7.0 + paddlepaddle 3.3.1` terinstall, `tesseract v5.5.3 + ind/eng` ada, `/py/ocr/health online:true tess+paddle`, KTP sintetik V6 `nik/nama/TTL/alamat/JK/agama` 7/7 (`0.49dtk`, validasi silang OK), adapter `/ocr-ktp-v6` legacy 7/7, edge kecil/blur→422 + oversize→413 benar.
- Bug diperbaiki saat uji: `/ocr/ktp` balas envelope ganda (`data.data`) → `OcrService::normalizeResponse` unwrap + mapping `nama→nama_lengkap`, `nik.objek→string`, `L/P→LAKI-LAKI/PEREMPUAN`; adapter `request` tanpa type → 422 `query.request`; fallback `ocr_ktp(foto)` undefined → seek+pass UploadFile.
- Double-check: `py_compile` OK, OpenAPI 26, `node --check` OK, `pint` passed, `test` 8/8, route OCR 3 OK; gambar temp dibersihkan; `:8001` direstart via Start-Process (PID 31164), `:8000` mati saat uji Laravel jadi cek `/api/admin/ocr-*` tunda.
- Lanjut: nyalakan `composer dev`, uji `/api/admin/ocr-ktp` + `/ocr-ktp-public` KTP asli, lalu uji terminal fisik besok.

### 2026-09-28 — Hapus ikon dashboard
- Keputusan: sidebar tanpa ikon (27 menu 5 role di `routes/web.php` tanpa key `icon`), `layouts/app.blade.php` tanpa span ikon + logout polos, tombol presensi peserta tanpa kamera (`peserta/dashboard.blade.php` + `peserta-dashboard.js` pakai textContent).
- Double-check: grep `icon`/`&#` di routes+layouts+peserta bersih, `view:clear` OK, `node --check` OK, `pint --test` passed, `composer test` 8/8, filter sidebar+staff passed.
- Lanjut: refresh browser dashboard semua role untuk cek visual.

### 2026-09-28 — Tanggal selesai di tambah peserta
- Keputusan: form `#modal-tambah` admin ada input `tanggal_selesai` opsional (validasi `after_or_equal:tanggal_mulai` di Laravel + Python + JS); tampil di kolom tabel + modal Detail; `createByAdmin/register` simpan ke DB; konsisten di registrasi publik Laravel+Python.
- Double-check: `pint` passed, `py_compile` OK, `node --check` OK, `view:clear` OK, `composer test` 8/8, route peserta 8 OK.
- Lanjut: refresh `/admin/peserta`, uji simpan dengan tanggal selesai terisi + kosong.

### 2026-09-29 — Eksekusi penuh: absensi Python + DB PHP + UI 3 peran
- Aturan absensi di Python (`services/aturan_absensi.py` baru: 08:00-08:30 masuk, 08:31-12:30 terlambat, else tolak; checkout same-day+out>=in); `routers/hik.py` putuskan dulu baru forward `pre_decided/keputusan_*`; `core/config` + `ABSEN_*`; PHP `HikEventService` store-only (terima status Python, fallback jam lama), `HikEventController` validasi field keputusan, `PresensiService::presensiMasuk` manual selaras 08:30/12:30; `.env` + `.env.example` tambah `ABSEN_*/LARAVEL_TIMEOUT/HIK_HOST-USER-PASS/TESSERACT_CMD` (forward-slash agar dotenv valid).
- Pengajuan izin/sakit/alpa reuse tabel `presensi.catatan` format `JENIS|Status|ket` (tanpa tabel baru): `PresensiRepository::paginateByCatatan` + `PresensiService catat/putusan` + `PresensiController pengajuan/catat/putusan` + `routes/Api.php` (GET read semua peran, POST admin+pengelola, PUT admin+kabid+pengelola).
- UI design system: `layouts/app.blade.php` sidebar ikon SVG + highlight biru + header putih (judul+lonceng+jam live) + widget profil bawah; `dash-common` badge semantik (hadir/izin/sakit/alpa/menunggu/disetujui); menu baru (admin 10: perangkat/log/profil; pengelola 10: izin/sakit/alpa/riwayat/profil; kabid 7: peserta/status/pengaturan/profil; pembimbing+peserta ikon); dashboard 3 peran (banner gradient + 4/6 kartu + bar hijau 7 hari + donat + 2 tabel + aksi ✓/✕ kabid); halaman baru `admin/perangkat|log|profil`, `pengelola/status|riwayat|profil`, `kabid/peserta|status|pengaturan|profil`; JS baru `admin-perangkat|log, profile, status-pengajuan, pengelola-riwayat, kabid-peserta|pengaturan`; `app-shell` profile/clock/bell per-role.
- Freeze `2026_09_30_align` jadi guard+early-return (tanpa DROP/ALTER destruktif); `SightingService` null-safe; `SightingController` null-safe `sighting_id`.
- Bug diperbaiki: `TESSERACT_CMD` spasi+escape bikin `.env` invalid → forward-slash + quote; route pengajuan sempat menelan kunjungan/sightings dalam grup salah → dipisah grup benar.
- Double-check: `py_compile` ALL OK, aturan 5 batas (07:59/08:00/08:30/08:31/12:30/12:31) benar, `pint` passed file diubah (fail hanya file lama pre-existing), `composer test` 8/8 (103 assertions), `route:list` 67 API + 3 pengajuan OK, `node --check` 15 JS OK, `view:cache/clear` OK, OpenAPI 26 rute, `migrate --pretend` Nothing.
- Lanjut: isi `HIK_HOST/USER/PASS + CCTV_RTSP_URL`, nyalakan `:8000/:8001/:5001`, uji tap wajah asli + enroll `/py/camera/hik-sync/peserta/{id}` + KTP asli.

### 2026-09-30 — Revisi dashboard admin 8 halaman + backend
- Keputusan: menu 10 (8 spek + Riwayat + Laporan dipertahankan); perangkat UI-multi/data-single (`+ Tambah` toast tahap-berikutnya); user CRUD penuh; settings DB + profil backend sekalian.
- Backend: migrasi `2026_10_01_000001` (users: nama_lengkap/foto/no_telp/alamat/last_login_at + tabel settings); `GET/POST/PUT/DELETE /admin/users` + status; `users_total` + stats izin/sakit/alpa di dashboard; filter `instansi` presensi + `start/end/employee/result` sightings; `Setting` model + keys baru + `POST /settings/logo` (disk public); `PUT /auth/profile|password`; login set last_login_at + payload profil.
- Frontend: layout navy + logo 3 kotak + 10 ikon + widget Online + header WIB + konten `#eef3fb`; `Dash.badge/roleBadge/avatar/aksi3/pager-angka/esc`; dashboard 7 kartu+% + chart 5 warna + 2 tabel Lihat Semua; pengguna/peserta banner+toolbar+tabel No+Foto+3 kotak (+modal user, OCR KTP dipertahankan); perangkat info+uji+sinkron+tabel 1 baris+log; presensi range+export biru; log read-only; pengaturan 5 tab+logo; profil kartu+2 tab.
- Double-check: migrasi real DONE; `pint` passed file sentuhan; `composer test` 8/8 (104 assertions, selaraskan ExampleTest teks baru); `node --check` 11 JS OK; `view:cache/clear` + `migrate --pretend` OK.
- Lanjut: refresh visual 10 halaman admin + uji CRUD user + upload logo + ganti password; `php artisan migrate` sudah jalan di lokal (jangan ulang di prod tanpa backup).

### 2026-10-02 — Fallback adaptif pembimbing_user_id (Pilihan 1)
- Konteks: DB tim tanpa `pembimbing_user_id`, kode lama 500 Unknown column. Sepakat pembimbing lihat semua bila kolom absen.
- Hasil: Laravel `PesertaMagang::hasPembimbingCol()` cache + skip `with/where pembimbing`, `assign→501 FEATURE_DISABLED`; Python hapus kolom dari ORM + raw SQL `has/get_binaan_ids/get_pembimbing_map`; migrasi guard `ALIGN_ADD_PEMBIMBING=false`; JS sembunyikan assign bila disabled.
- Double-check: `pint` fixed, `composer test` 8/8, `py_compile` + `node --check` OK, `route:list` peserta 8 + camera OK.
- Lanjut: set `ALIGN_ADD_PEMBIMBING=false` di DB tim sebelum migrate, uji list/assign/profile dua skema.

### 2026-10-02 — Registrasi 3 foto wajah (depan/kiri/kanan)
- Konteks: user mau isi data → ambil depan+kiri+kanan sesuai `wajah_peserta`.
- Hasil: Python `/registrasi + /admin/peserta` terima `foto_wajah_depan/kiri/kanan` (fallback `foto`), simpan 3 path + embedding depan; `registrasi-peserta.html` 3 tombol+preview+upload; modal admin 3 input + `admin-peserta.js` deteksi file + tampil 3 foto di detail; `AuthController` cegah double-face bila service sudah buat.
- Double-check: `pint` passed, `composer test` 8/8, `py_compile` OK, `node --check admin` OK, OpenAPI param 3 foto OK, `route:list + view:clear + migrate pretend` OK.
- Lanjut: uji webcam 3 capture + upload di `/registrasi` dan `/admin/peserta`, cek `wajah_peserta` terisi 3 kolom.

### 2026-10-02 — Wizard admin 2 langkah (data → wajah)
- Konteks: `/admin/peserta` bisa Simpan tanpa wajah karena foto opsional. Pilih wizard: simpan data dulu lalu wajib capture wajah.
- Hasil: modal `step-1/step-2` + dot; `POST /admin/peserta` simpan data lalu kunci tutup modal; step-2 webcam Depan/Kiri/Kanan + upload fallback + `POST /admin/peserta/{id}/wajah` (depan wajib, reuse `saveFacesAndCaptures` + update `foto_profil`); kamera KTP dimatikan saat pindah step.
- Double-check: `pint` passed, `composer test` 8/8, `node --check admin` OK, `route:list` 9 peserta OK, `view:cache/clear + migrate pretend` OK.
- Lanjut: uji `/admin/peserta` tambah → tutup diblokir sampai depan ada → selesai cek `wajah_peserta` 3 kolom + `capture_wajah_absensi`.

### 2026-10-04 — Skrip cek-hik-live.bat sekali-klik
- Konteks: persiapan absen live terminal `192.168.100.10`, login pakai `username` (bukan email), NIM uji `2023573010027`.
- Hasil: `cek-hik-live.bat [PESERTA_ID=1] [NIM]` — ping .10 → auto-start `:8000/:8001` dgn `--host 0.0.0.0` (default bind 127 tak bisa dijangkau terminal) → login admin → `hik-status` → `hik-sync/peserta/{id}` → simulasi tap + `presensi/today`; token disimpan di `%TEMP%` lalu dihapus.
- Lanjut: jalankan besok di LAN .10 + set push-event manual di web terminal.

### 2026-10-04 — Q&A siap live .10 + arti enroll/push
- Konteks: absen Hikvision dummy lolos, tambah peserta existing (wizard admin + registrasi 3 foto), NIM 13-digit lolos (`min:5|max:20`, DB 30).
- Keputusan: besok tes mandiri tambah peserta baru → enroll → tap → cek `presensi`+`hik_event_logs`; enroll = daftarkan wajah+NIM ke terminal via `hik-sync`; push-event = URL `http://IP-laptop:8001/py/camera/hik-event` di web terminal; rencana detail + `cek-hik-live.bat` disetujui; eksekusi ditunda sampai terminal dicolok.
- Lanjut: `ping .10` + `cek-hik-live.bat 1 2023573010027` + set push manual, lalu tap wajah asli.

### 2026-10-05 — Fix hapus peserta cascade penuh (1451 identitas_hikvision)
- Konteks: hapus peserta gagal 1451 FK `identitas_hikvision_ibfk_2`; `saveFacesAndCaptures` selalu buat baris identitas saat ada wajah, tapi `delete()` hanya hapus users→peserta (urutan kebalik) tanpa sentuh anak.
- Keputusan: cascade penuh + DB saja (terminal hapus manual); `PesertaRepository::delete()` transaksi: identitas→wajah(+file)→captures(+file)→presensi(+foto_in/out)→file profil/ktp→peserta→login_log(guard `Schema::hasTable`)→user terakhir; `PesertaController::deletePeserta` petakan 1451/23000 → 409 FK_CONSTRAINT; kewenangan tetap `role:admin` tulis peserta.
- Double-check: `pint --test` 2 file passed, `composer test` 8/8 (104 assertions), `route:list` 9 rute peserta OK, `migrate:status` 9 Ran; cek `login_log` tak ada migrasi → guard skema agar delete tak gagal total.
- Lanjut: uji hapus peserta beranak via UI → 200 + detail 404, tambah ulang NIM sama → 201.

### 2026-10-05 — Live-tap 1 peserta: bypass IP .10 + face_id unik
- Konteks: total aktif baru 1, batch ditunda; terminal asli tak kirim secret (401); enroll lama `face_id=1` rawan timpa massal.
- Keputusan: `HIK_TRUSTED_IPS=192.168.100.10` (bypass hanya IP itu, Python→Laravel tetap secret); `_client_ip` via XFF/X-Real-IP/client.host + flag `trusted_bypass` di audit/respons; `sync_peserta` pakai `face_id=str(pid)` + `ensure_fdlib()` + kompres auto ≤200KB (cv2, fallback pesan jelas) + update `identitas_hikvision(status_sync, synced_at)`; `.env` isi `HIK_HOST/HIK_TRUSTED_IPS` (HIK_PASS masih kosong — isi password admin terminal).
- File: `core/config.py`, `routers/hik.py`, `services/hik_sync.py`, `routers/hik_sync.py`, `.env`, `.env.example`.
- Double-check: `py_compile` ALL OK, OpenAPI 26 rute, `pint` passed, `composer test` 8/8, aturan jam 6 batas benar, guard callable OK, config trusted terbaca.
- Lanjut: restart `:8001`, `GET hik-status ok:true`, `POST hik-sync/peserta/{id}` → `ok:true`, tap 1x → `presensi` + log; isi `HIK_PASS` bila `HIK_SYNC_FAILED`.

### 2026-10-06 — Eksekusi lapis 2-5 ID 8 / NIM 2023573010027 / LAN .20
- Hasil: `.env HIK_PASS=Magangpnl26` terisi; restart `:8000/:8001 --host 0.0.0.0` OK (LISTENING 0.0.0.0); `resolve NIM→peserta 8 Nadia verified aktif` + foto `8_depan 50KB` OK; simulasi `hik-event` check-in→check-out id sama `status=keluar`, tanpa secret→401, `today` + `hikvision_events=2` OK.
- Blocker live: `Ethernet Disconnected` (IP .20 APIPA), `ping .10 unreachable via .22`, `hik-status configured:true ok:false timeout ISAPI`, enroll `hik-sync/peserta/8` timeout; audit log aktif = `hikvision_events` (bukan `hik_event_logs` yang tak ada tabel/migrasi).
- Lanjut: colok kabel LAN ke switch sama-subnet .100.x sampai `ping .10 TTL=`, lalu `hik-status ok:true` → enroll → tap asli.

### 2026-10-06 — Wajah-kamera-identitas + prefix MG/TM/PG
- Skema (`2026_10_07_000001` DONE): `pegawai.employee_no unique`, `identitas.jenis+pegawai` (`pegawai_id` FK nullOnDelete, enum tambah `pegawai`), `hikvision_events(wajah_id,peserta_id,tamu_id,pegawai_id,result+pegawai)`, `presensi(camera_id,wajah_id,hik_event_id)`, `kunjungan(camera_id,face_data_id)`; relasi Eloquent + ORM Python selaras; capture sementara tap dibuang (hanya yang cocok via `capture_wajah_absensi`).
- Pilah `if-else` prefix: `MG→peserta, TM→tamu, PG→pegawai` + fallback exact-match (`IdentityId.php` + `identity_id.py`); `PG→hikvision_events(result=pegawai)` saja; event simpan `peserta/tamu/pegawai_id`, presensi simpan `camera+wajah+event`, kunjungan simpan `camera+face`.
- Registrasi ber-prefix: `MG{nim}`, `TM{nik/random}`, `PG{nip/id}` (Laravel+Python); enroll kirim ID ber-prefix + `face_id=MG{pid}/PG{pid}/TMxxx` + `hik-sync/pegawai/{id}` baru; migrasi data: `8→MG2023573010027, 9,10→MG..., T-001→TM6920CDF1`; Pak Ari `pegawai 1 PG001`.
- UI `/registrasi`: dropdown `peserta|tamu` + field kondisional (tamu: instansi/telp/tujuan/bertemu, tanpa auth; peserta: nim/divisi/tgl seperti semula).
- Uji: `resolve MG/TM/PG/unknown` 4/4, tap `MG→check-in/out`, `TM→kunjungan`, `PG→rekap`, `401` tanpa secret, `pint` passed, `composer test` 8/8, OpenAPI 27 rute, artefak hari ini dibersihkan (0 presensi/events).
- Lanjut: enroll ulang terminal dgn ID baru (face_id lama basi) → uji 3 magang + 3 tamu + Pak Ari + kacamata (tanpa↔pakai, threshold 0.6 → `tidak_dikenal` bila gagal).

### 2026-10-06 — Dashboard buku tamu operator (file baru, nol sentuh absensi)
- Baru: `public/buku-tamu-operator.html` (37KB) + route `GET /buku-tamu-operator` (blok LEGACY `routes/web.php`); `operator-dashboard.html/buku-tamu.html/registrasi-peserta.html` utuh (mtime lama), backend nol migrasi/endpoint.
- Isi spek: grid `15:65:20`, header `BUKU TAMU OPERATOR` + jam real-time, sidebar logo `DA DISKOMINSA ACEH` + strict 5 menu + `Cut Putri, S.Kom. 08:00-16:00` + status CAM1-3/AI, 3 feed (`LOBBY/DEPAN KANTOR/RUANG TUNGGU`, badge Live, `640x360`, bbox canvas, statbar), tabel `Waktu|Nama|Keperluan|Kamera|Status|Foto|+Aksi`, kanan 3 ring KPI + 4 breakdown + alerts max 20, warna exact 8 hex, storage `op2_*` terpisah.
- API hanya jalur tamu: `/auth/login, /kunjungan(+laporan/active-today/keluar), /cameras(+cctv/snapshot)`; statistik via `/kunjungan/laporan` hari ini (bukan `/admin/*` yang 403 untuk petugas); bbox hijau/kuning/merah + blacklist/VIP `localStorage`; export CSV klien + print.
- Double-check temukan & perbaiki: sintaks `}` ganda, typo `Kegagalan039`, `limit=1` bikin active salah hitung, `/admin/kunjungan/today` 403 petugas → ganti sumber laporan; checklist spek 11/11 OK, `node --check` OK, `pint` passed, `composer test` 8/8, tulis-hapus dummy kunjungan OK (absensi tetap `0 presensi/0 events`).
- Lanjut: buka `/buku-tamu-operator` → login petugas → input cepat → keluar → KPI/alerts update; CCTV live bila `.env HIK_CCTV_*` terisi.

### 2026-10-06 — Portal satu atap absensi + buku tamu
- Portal `/` tetap satu web: kartu Absensi→`/absensi` utuh, kartu Buku Tamu→`/buku-tamu-operator` (judul+copy disesuaikan, `gateway.blade.php`).
- `/buku-tamu` lama redirect 302 → `/buku-tamu-operator` (`routes/web.php`); file `buku-tamu.html` tetap di disk; `/operator` lama tetap hidup (no-touch absensi).
- Tautan silang minimal: tombol `← Portal` di topbar operator + link `Kembali ke Portal` di `absensi/landing.blade.php`; hub `/dashboard/petugas` tombol utama → `/buku-tamu-operator`. Sidebar dashboard + route absensi lain byte-identik.
- Double-check: portal/absensi/operator/hub 200 + redirect 302 benar, `pint` passed, `view:cache/clear` OK, `composer test` 8/8 (108 assertions, `ExampleTest` diselaraskan ekspektasi redirect).
- Lanjut: buka `/` → pilih dua sistem; uji login tiap peran dari portal.

### 2026-10-06 — Portal spek Diskominsa + auth tamu terpisah + dashboard /tamu/*
- Landing `/` rombak penuh: header navy `#0F172A` + nama dinas + badge `LOGIN→/login`, hero gradient + pill `PLATFORM PELAYANAN PUBLIK` + H1 + subtitle, kanan card isometrik, grid 2 kartu (`#EFF6FF` face-scan → `/absensi`, `#F0FDF4` buku → `/login`), footer navy `© 2026 + Layanan Digital Terpadu`. Halaman mandiri (CDN tailwind browser) tanpa ketergantungan Vite/absensi.
- Auth terpisah: migrasi `2026_10_07_000002` (`mysql_tamu.tamu_operators`: nama/username unique/email/password/is_active/last_login_at, DONE batch 11); model `TamuOperator` (JWTSubject claim `guard=tamu`); middleware `jwt.tamu` (alias baru, cek claim + is_active, di luar grup `jwt.app` agar token tidak bentrok); `TamuOperatorController` (register bootstrap sekali + 403 setelahnya, login/logout/me); `/login` + `/daftar-operator` sesuai spek (card `max-w-md rounded-2xl p-8`, token `tamu_token`).
- Register tamu publik: `GET /tamu/daftar` + `POST /api/tamu/kunjungan-publik` (throttle 10/mnt, reuse `TamuService::inputKunjungan` + `KunjunganRequest`: nama/no_telp/tujuan min-10 + nik/alamat/instansi/email/bertemu/foto).
- Dashboard `/tamu/*`: layout `layouts/tamu.blade.php` (sidebar `w-64 #0B2545`, `RUANG KERJA: Buku Tamu`, 8 menu, dot hijau + Logout; header breadcrumb + date badge + avatar; konten `#F8FAFC`); `GET /tamu/dashboard` (4 metrik + 3 feed + tabel avatar/jam `HH.MM`/badge `#DCFCE7/#F1F5F9` + pagination + ekspor CSV) via `TamuDashboardController` (stats/today/cameras) + `todayStats` tambah `diff_yesterday/with_appointment`; 7 menu lain placeholder tahap-2; `/admin/dashboard` absensi utuh.
- Double-check: `pint --test` passed, `node --check` 4 JS OK (perbaiki Blob `]` kurang), `composer test` 9/9 (122 assertions, `ExampleTest` +2 rute tamu), `migrate --force` DONE, live `:8099` 5 halaman 200 + guard 401 + register→403 kedua + login→me→stats + publik 201/422 OK, data uji dibersihkan (0 sisa), `route:list` tamu/dashboard 4 rute OK.
- Lanjut: buka `/` → `/login` → daftar operator pertama → `/tamu/dashboard`; isi modul 7 placeholder + kamera live bila `.env HIK_*` terisi.

### 2026-10-06 — Buku tamu tanpa daftar operator + scan KTP + 7 modul lengkap
- Tanpa daftar publik: `register-operator.blade.php` + rute `/daftar-operator` + `POST /api/tamu/auth/register` dihapus (grep bersih, `/daftar-operator→404`); metode `register()` di `TamuOperatorController` dibuang; akun via `TamuOperatorSeeder` (`operator/password123`, dipanggil `DatabaseSeeder`) — login `/login` saja.
- Scan KTP registrasi: `POST /api/tamu/ocr-ktp` publik (throttle 10/mnt, `TamuController::ocrKtpTamu` reuse `OcrService::scanKtp(target=tamu)` V6/legacy); `/tamu/daftar` tambah blok webcam (video+`ktp-guide-box` 1.586+auto-scan 2dtk+upload 8MB) + `tamu-daftar.js` baru (autofill nik/nama/alamat, kotak merah field kurang, kamera mati setelah sukses); validasi 422 bila tanpa foto.
- 7 modul fungsional: `data-tamu` (CRUD tamu+modal), `proses` (active-today+selesaikan+catat walk-in), `riwayat` (filter tanggal+cari+ekspor), `kelola` (cari+filter status+selesaikan), `monitoring` (snapshot+start/stop via `GET/POST /tamu/operator/cameras*` baru), `laporan` (rentang+ringkasan+ekspor+cetak), `pengaturan` (profil+password via `PUT /tamu/auth/profile|password` baru); view+JS baru 14 file, `placeholder.blade.php` tetap di disk tak terpakai.
- Double-check: `pint` passed, `node --check` 11 JS OK, `composer test` 9/9 (135 assertions), live `:8099` 10 halaman 200 + `/daftar-operator` 404 + login→me→profil OK + password salah→422 + OCR tanpa foto→422 + stats/cameras/kunjungan-publik OK, data uji dibersihkan, `view:clear` OK.
- Lanjut: uji scan KTP asli di `/tamu/daftar` (butuh `:8001`+`:5001` jalan); isi `.env HIK_*` untuk snapshot monitoring.

### 2026-10-06 — Foto tamu 3 sisi (depan/kiri/kanan, depan=profil+absensi)
- Skema (`2026_10_08_000001` DONE batch 12): `tamu.foto_wajah_kiri/kanan` + `tamu_face_data.foto_wajah_kiri/kanan` (guard `hasColumn`, `foto` lama = depan, tanpa hapus data); model fillable + `$hidden embedding` di face; ORM Python selaras; `TamuRepository::paginate/findById` + `KunjunganRepository` eager `tamu.faceData` agar foto tampil di semua tabel.
- Backend: `FaceService::registerTamuFaces` (depan wajib 422, embedding hanya dari depan, updateOrCreate 1 baris/tamu, depan→`tamu.foto` profil); `TamuService` (`pullFaceFiles` alias depan/kiri/kanan + fallback `foto`, `storeFaceFiles`, `saveWajahFiles`, create/update/kunjungan simpan 3 sisi + fallback file bila face-service mati, delete hapus 6 file); `TamuRequest/KunjunganRequest` terima 3 field 2MB; `TamuController` (create/update/kunjungan oper file 3 sisi, `registerFace` 422 rapi); rute operator baru `POST/GET .../tamu/{id}/face(s)`; binding eksplisit `FaceService+TamuService` di `AppServiceProvider` (tanpanya DI null → foto tanpa embedding).
- Python: `tamu.py` (`create_tamu` + `register_tamu_face` terima depan/kiri/kanan, depan→`t.foto`, embedding depan, `_face_out/_tamu_out` 3 sisi); `tables.py` tambah 4 kolom.
- UI: `/tamu/daftar` blok webcam wajah (Depan*/Kiri/Kanan + upload fallback, submit wajib depan); `/tamu/data-tamu` kolom Foto profil + modal 3 upload + tombol Wajah + edit tampilkan 3 preview; `/tamu/proses` 3 input file; dashboard/riwayat/kelola/proses render foto profil (fallback inisial).
- Bug saat uji: DI `FaceService::$tamuRepo` null → register 404 + create tanpa embedding → binding eksplisit perbaiki; wajah sintetis `wajah tidak terdeteksi` (wajar) → uji pakai `faces/8_*` asli; tap curl `-d` string PowerShell bikin employee_no NULL → pakai file `--data @tap.json`.
- Double-check: `pint` passed, `node --check` 6 JS OK, `py_compile` OK, `composer test` 9/9 (138 assertions), live `:8099` tamu 3 foto tersimpan + `registerFace` embedding 512 + faces 3 path + GET `foto/kiri/kanan` OK + tap `TM→check-in/out` kunjungan sama + wajah lama `[]` OK; data uji + 6 file storage dibersihkan (0 sisa).
- Lanjut: uji webcam 3 capture di `/tamu/daftar` + `/tamu/data-tamu` KTP/wajah asli; enroll terminal bila perlu (`face_id` tamu).

### 2026-10-06 — Simpan percakapan sesi portal + buku tamu
- User minta simpan percakapan; memori sudah mutakhir (portal spek Diskominsa, tanpa daftar operator + scan KTP + 7 modul, foto tamu 3 sisi).
- Status kerja: `pint` passed, `composer test` 9/9 (138 assertions), migrasi batch 12 DONE, data uji 0 sisa.
- Lanjut berikutnya: uji webcam/KTP asli + isi `.env HIK_*` bila perlu.

### 2026-10-07 — Auto-enroll verify + tujuan tamu dari form
- Alur final: registrasi (`/registrasi` dropdown peserta|tamu, `/tamu/daftar`, `/api/auth/register`, `/api/tamu/kunjungan-publik`) → verify/admin / kunjungan → auto-enroll terminal → tap `MG→presensi in/out`, `TM→kunjungan`, unknown→log.
- Auto-enroll peserta: `PesertaService::verifyPeserta()` + `saveWajahFiles()` (verified) + `storeByAdmin` via controller → `HikEnrollService::enrollPeserta()` → `POST :8001/py/camera/hik-sync/peserta/{id}` header `X-Sync-Secret` (=`HIK_EVENT_SECRET`); tanpa foto → verified sukses tanpa enroll; respons verify bawa `data.enroll`.
- Auto-enroll tamu: `TamuService::inputKunjungan()` → `HikEnrollService::enrollTamu()` → `POST :8001/py/camera/hik-sync/tamu/{tid}` baru (prefix `TM`, `face_id=TM+6char`, `status_sync` menunggu/berhasil/gagal); respons kunjungan bawa `enroll`.
- Python: `security.require_roles_or_sync()` (JWT admin ATAU `X-Sync-Secret` via `hmac.compare_digest`); `config.sync_secret` = `SYNC_SECRET` fallback `HIK_EVENT_SECRET`; 3 endpoint sync pakai guard baru.
- Tap tamu: baris form (`webcam/null`) yang masih open dikonversi jadi `check-in cctv` (bukan check-out); tap tanpa open pakai `tujuan/bertemu` dari form terakhir hari itu (`findLastFormByTamuId`), fallback default lama; check-out hanya bila `kamera_asal=cctv`.
- Portal `registrasi-peserta.html` jalur tamu → `POST /api/tamu/kunjungan-publik` (dulu `/py/tamu` tanpa tujuan) + kirim 3 sisi wajah; `tujuan/bertemu` tidak hilang lagi.
- Catatan: `:8001` yang jalan masih kode lama (openapi tanpa `/tamu/{tid}`) — restart via `python-api.bat`; enroll Laravel→Python 30dtk sinkron (bisa antre bila terminal lambat).
- Double-check: `pint --test` passed, `composer test` 9/9 (138 assertions), OpenAPI 5 rute hik-sync+resolve OK, `py_compile` OK, `node --check tamu-daftar` OK; `route:list` verify+camera OK.
- Lanjut: restart `:8001`, uji verify→enroll→tap 1 peserta + 1 tamu (cek `tujuan` ikut form).

### 2026-10-07 — Q&A + step uji auto-enroll + konfirmasi siap
- User tanya: apa project sudah auto-registration (registrasi→kirim kamera→tap pilih tamu/peserta, tamu catat buku+tujuan, peserta check-in/out). Jawab: belum full-auto waktu itu; enroll masih manual `POST /py/camera/hik-sync/*`, tap tamu pakai default.
- User pilih via question-tool: enroll saat admin verifikasi (bukan langsung saat daftar), tujuan tamu dari form daftar (bukan koreksi operator), pilihan tamu/peserta di portal registrasi (bukan di kamera). Terminal tak bisa tampilkan pilihan — pilihnya tetap di web sebelum tap.
- Eksekusi lapis 1-2 selesai (lihat log 2026-10-07 auto-enroll di atas). User minta step-by-step pengujian → diberikan 0-4 (siapkan service, uji MG, uji TM, simulasi tanpa tap, bersih-bersih).
- User tanya ulang: apakah daftar admin → tap langsung check-in/out + deteksi peserta, dan tamu registrasi → tap terdeteksi berkunjung. Diverifikasi ulang kode: `verifyPeserta+saveWajahFiles+storeByAdmin→HikEnrollService`, `inputKunjungan→enrollTamu`, `sync_tamu TM+6char`, `resolveByEmployeeNo MG/TM/PG` → jawab YA sudah bisa, syarat restart `:8001` + `hik-status ok:true`.
- Status kerja sesi ini: tanpa ubah kode (read-only), `memori.md` dicatat.
- Lanjut: restart `:8001`, uji verify→enroll→tap 1 peserta + 1 tamu.

### 2026-10-08 — Live-tap 1 peserta: bypass IP .10 + face_id unik
- Konteks: total aktif baru 1, batch ditunda; terminal asli tak kirim secret (401); enroll lama `face_id=1` rawan timpa massal.
- Keputusan: `HIK_TRUSTED_IPS=192.168.100.10` (bypass hanya IP itu, Python→Laravel tetap secret); `_client_ip` via XFF/X-Real-IP/client.host + flag `trusted_bypass` di audit/respons; `sync_peserta` pakai `face_id=str(pid)` + `ensure_fdlib()` + kompres auto ≤200KB (cv2, fallback pesan jelas) + update `identitas_hikvision(status_sync, synced_at)`; `.env` isi `HIK_HOST/HIK_TRUSTED_IPS` (HIK_PASS masih kosong — isi password admin terminal).
- File: `core/config.py`, `routers/hik.py`, `services/hik_sync.py`, `routers/hik_sync.py`, `.env`, `.env.example`.
- Double-check: `py_compile` ALL OK, OpenAPI 26 rute, `pint` passed, `composer test` 8/8, aturan jam 6 batas benar, guard callable OK, config trusted terbaca.
- Lanjut: restart `:8001`, `GET hik-status ok:true`, `POST hik-sync/peserta/{id}` → `ok:true`, tap 1x → `presensi` + log; isi `HIK_PASS` bila `HIK_SYNC_FAILED`.

### 2026-10-08 — Fix PESERTA_NOT_FOUND + tap unknown (bat + fallback prefix)
- Akar: bat default PID=1 basi (seeder tanpa peserta, ID valid 8); tap kirim NIM telanjang, resolve exact-match MG saja.
- Fallback telanjang→MG/TM/PG di `IdentityService.php` + `identity.py` (prefix tetap diutamakan, kanonis tak berubah).
- Bat: default NIM=MG..., auto-prefix bila telanjang + auto-lookup PID via `/py/camera/resolve` sebelum enroll.
- Double-check: `pint` passed, `py_compile` OK, `composer test` 9/9 (138 assertions).
- Lanjut: restart `:8001`, `.\cek-hik-live.bat` lalu tap wajah asli.

### 2026-10-08 — Enroll DS-K1TA70MI-T tembus (UserInfo + FPID + faceLibType)
- Akar tak dikenal: wajah belum pernah masuk terminal (enroll lama XML tanpa FPID selalu 400 `badJsonFormat`).
- Format benar: `POST UserInfo/Record` dulu, lalu `FaceDataRecord` JSON (`FDID/faceLibType=blackFD/FPID=employee_no/faceID/employeeNo`) + foto; `ensure_fdlib` skip bila sudah ada; `alreadyExists` → 200 bukan 502.
- Peserta 11 `MG2023573010027` (Maulana) enroll `ok:true`; presensi simulasi dibersihkan (0) agar tap asli jadi check-in pertama.
- File: `python_api/services/hik_sync.py`, `cek-hik-live.bat` (fix kurung resolve).
- Double-check: `py_compile` OK, `pint` passed, `composer test` 9/9 (138 assertions); `:8001` direstart, enroll ulang via API 200.
- Lanjut: tap wajah asli → `presensi` + cek `/admin/perangkat`; pastikan push-event terminal ke `http://IP-laptop:8001/py/camera/hik-event`.

### 2026-10-08 — Tap asli tak masuk presensi: push-event kosong + heartbeat spam + check-in terkendali OK
- Akar: push `httpHosts` terminal masih `0.0.0.0` → tap hijau lokal tapi nol HTTP; setelah diset ke `192.168.100.20:8001/py/camera/hik-event` (via ISAPI PUT, 200 OK), terminal spam heartbeat kosong (`e:34→364`, `employee_no=null`).
- Eksekusi: filter heartbeat di `routers/hik.py` (`ignored, forwarded:false`, tanpa tulis DB, `:8001` direstart); uji simulasi `MG2023573010027→check-in terlambat (10:02>08:30)`, `presensi=1 result=presensi`, tampil di `today` + `sightings`; sampah+uji dibersihkan (`p:0 e:0`), push dinyalakan lagi.
- Note: `/admin/perangkat` tanpa polling (F5 manual), sumber `sightings=hikvision_events`; badge Online hanya cek settings.
- File: `python_api/routers/hik.py`.
- Double-check: `pint` passed, `py_compile` OK, `composer test` 9/9 (138 assertions), enroll `already_exists:true` 200.
- Lanjut: tap wajah asli 1x → `presensi` + F5 `/admin/perangkat`; bila spam kosong masuk lagi, filter `minorEvent 0x1` perlu format tambahan (`eventMode=list` sempat 400).

### 2026-10-08 — Verifikasi end-to-end peserta + tamu (simulasi, terminal putus)
- Hasil: `MG2023573010027→check-in terlambat→check-out` (presensi sama, `today`+`sightings` OK); `TM1122334455667788 (Nauval)→check-in→check-out` kunjungan sama `cctv` + `tujuan/bertemu` ikut form terakhir (`mau jumpa sama adit/maulana`), log `hikvision_events result=tamu/presensi` OK; data uji dibersihkan (`p:0 e:0`, form lama Nauval ditutup agar tap asli buat baru).
- Catatan: Ethernet `.20` hilang saat sesi → enroll tamu fisik `HIK_SYNC_FAILED timeout .10`; enroll+tap asli tamu tunda sampai kabel `.100.x` normal; logika server 100% lolos tanpa ubah kode.
- Double-check: `resolve MG/TM` OK, simulasi `in→out` 4/4 OK.
- Lanjut: colok LAN sampai `ping .10 TTL=`, enroll `hik-sync/tamu/{id}` → tap wajah tamu asli → cek `/tamu/dashboard`.

### 2026-10-09 — Aturan absen baru (08:00-08:15 tepat, 08:16-12:30 telat+menit, 12:31-16:30 pulang)
- Aturan: `<08:00 masuk Check-in awal`; `08:00-08:15 masuk` null; `08:16-12:30 terlambat Terlambat X jam Y menit` (dari 08:15); check-in window + open → `already-checked-in` (waktu_in paling awal dipertahankan); `12:31-16:30 + open → check-out Pulang cepat (X dari 16:30)`; tap ulang jendela → `update-out` (waktu_out paling lama); `>16:30 + open → check-out` tanpa catatan; `<12:31+open → tolak Checkout mulai 12:31`; tanpa record di luar check-in → `Belum check-in / Di luar jam`.
- File: `aturan_absensi.py` (rewrite + `fmt_durasi/catatan_cepat/putuskan 4-arg closed)`, `core/config.py` + `.env` + `.env.example` (`ABSEN_MASUK_AKHIR=08:15` + `CHECKOUT_AWAL/AKHIR`), `routers/hik.py` (`closed_ref` + audit `already/update→presensi`), `HikEventService.php` (`fmtDurasi/absenTimes/catatanCepat` + cabang tercepat/terlama), `PresensiService.php` (masuk+keluar selaras), `routers/presensi.py` (manual selaras), `PresensiRepository::findClosedToday`.
- Uji: batas Python 17/17 benar (`08:15 masuk`, `08:16 Telat 1 mnt`, `10:20 Telat 2j5m`, `15:00 Cepat 1j30m`, `16:00 Cepat 30mnt`); Laravel 6 skenario (`08:10 in → 08:45/10:00 already → 15:00 out → 16:00/16:30 update-out`, catatan null di 16:30); Python fresh `10:20 Terlambat 2 jam 5 menit` tersimpan; `pint` passed, `composer test` 9/9; DB bersih (`p:0 e:0`).
- Lanjut: tap wajah asli ikut aturan baru; rev `ABSEN_*` bila jam berubah (restart `:8001`).

### 2026-10-09 — Auto-enroll wajah ke kamera (tanpa input manual terminal)
- Masalah: wajah dikenali = lokal terminal saja; peserta 9 `status_sync=menunggu` tak pernah `hik-sync ok:true` → tap nol presensi; push `httpHosts` bisa menunjuk IP laptop lama (DHCP `.20/.22`).
- Hasil: `PesertaMagang::identitas()` + eager di repo; `PesertaService::enrollToTerminal()` terpusat (verify + `saveWajahFiles` + `storeByAdmin`, tulis `berhasil/gagal+synced_at`, `lastEnroll` jujur); `POST /admin/peserta/{id}/enroll` baru; `sync_peserta` tulis `gagal` saat 502; UI `/admin/peserta` kolom Terminal (OK/Menunggu/Gagal) + tombol kirim ulang + status di detail; `set-push-hik.py` (auto-IP LAN + verify) + langkah `[7/7]` di `cek-hik-live.bat` (via endpoint Laravel baru).
- Double-check: `pint` fixed, `composer test` 9/9, `py_compile+node --check` OK, enroll 9/11 `already_exists:true` + status `berhasil`, list/detail bawa identitas, tap 9 `already-checked-in` (aturan tercepat), `set-push VERIFY:OK .20`, `route:list` enroll OK; data uji dibersihkan (`p:0 e:0`).
- Lanjut: buka `/admin/peserta` cek badge Terminal; tap wajah asli (bukan input manual) → `presensi` + F5 `/admin/perangkat`.

### 2026-10-09 — Tap peserta baru 12: bind localhost + proses basi + spam heartbeat
- Gejala: peserta 12 (`MG2023573010034`, aktif+verified, sync `berhasil`) tap wajah tak masuk DB/web.
- Akar: (1) `:8000/:8001` bind `127.0.0.1` → terminal tak bisa jangkau (push ke `.20:8001` mati); (2) PID basi `9880` (Laravel) duduki `:8001` → `hik-sync` 404 HTML + enroll Laravel gagal `cek koneksi`; (3) spam heartbeat kosong masih lolos bila ada `device_id` (filter lama butuh ketiganya kosong).
- Eksekusi: restart `:8000/:8001 --host 0.0.0.0` (LISTENING `0.0.0.0` OK), bunuh PID basi, filter heartbeat jadi `if not employee_no` (tanpa syarat snapshot/pic), `set-push VERIFY:OK .20`, enroll 12 `already_exists:true` via Laravel+Python OK, tap simulasi `check-in Terlambat 4 jam 12 menit` masuk (`today`+`sightings` OK), data uji dibersihkan (sisa `p:1 e:1` = presensi 11 asli, heartbeat null dibuang).
- File: `python_api/routers/hik.py` (filter), restart service.
- Double-check: `py_compile` OK, `pint` passed.
- Lanjut: tap wajah asli 12 → `presensi` + F5 web; jalankan service selalu dgn `--host 0.0.0.0` (lihat `cek-hik-live.bat`); bila enroll Laravel gagal lagi cek PID basi via `netstat -ano`.

### 2026-10-09 — Registrasi langsung absen + kunci checkout manual
- Registrasi berwajah langsung verified+enroll: `PesertaService::register` auto `verified=true` bila depan ada + `enrollAfterRegister()`; `AuthController::register` panggil enroll + pesan jujur; Python `registrasi.py` verified=ada wajah + auto `hik_sync.enroll_face` + `identitas menunggu/berhasil/gagal`; tanpa wajah tetap `verified=false`.
- Kunci checkout: `PresensiService::presensiKeluar` + `routers/presensi.py keluar` tolak `<12:31` (422 `Checkout mulai 12:31`); cegah duplikat masuk bila `closed today` (409); `HikEventService` samakan `Check-in awal`.
- Tap tetap: `08:00-08:15 masuk`, `08:16-12:30 terlambat+menit`, open+tap window→`already` (in paling awal), `12:31-16:30+open→checkout` (out paling lama), tanpa record di checkout→tolak.
- Double-check: `pint` passed, `py_compile` OK, `composer test` 9/9; uji tap `08:10 in → 10:00/11:00 already → 15:00 out Cepat 1j30m` benar.
- Lanjut: daftar peserta baru berwajah → tap langsung `check-in`; tap 2x pagi tetap `already`, checkout baru `12:31+`.

### 2026-10-09 — Fix cuma Maulana yang masuk: enroll ulang 3/3 + bind 0.0.0.0
- Akar: DB 3 peserta semua aktif+verified, tapi 7 hari cuma `MG2023573010027` ada event; service bind `127.0.0.1` (terminal tak jangkau) + wajah lain belum tentu di terminal → tap jadi heartbeat `ignored` tanpa jejak.
- Eksekusi: push-event `set-push-hik.py VERIFY:OK .20`; restart `:8000/:8001` bind `0.0.0.0` (bunuh PID basi 2860/3604/22024, `FACE_MODEL=dummy` via `$env:`); `hik-status ok:true DS-K1TA70MI-T`; enroll `9/11/12 already_exists:true` → `status_sync=berhasil` semua, presensi lama utuh (11: 1 terlambat hari ini + 1 keluar kemarin).
- Tanpa ubah kode; file cek sementara dibersihkan.
- Lanjut: tap wajah asli Sofia (9) + Nauval (12) 1x → `presensi` + F5 `/admin/perangkat`; tambah peserta baru → verify+enroll otomatis ikut.

### 2026-10-14 — Pengajuan Izin/Sakit/Alpa Fungsional
- Konteks: Admin/Pengelola perlu mencatat & menyetujui izin/sakit/alpa via web.
- Keputusan: Implementasi modal catat pengajuan + aksi putusan, sinkronisasi menu sidebar untuk Admin/Kabid/Pengelola, perbaikan rute, dan null-safe query `settings` di laporan (fix error `pdo_sqlite` missing table di test).
- File diubah: `routes/web.php`, `resources/views/pengelola/status.blade.php`, `public/js/status-pengajuan.js`, `resources/views/admin/laporan.blade.php`, `resources/views/pengelola/laporan.blade.php`.
- Lanjut berikutnya: -

### 2026-10-14 — Konsolidasi Menu Izin/Sakit/Alpa Jadi 1 (Pengajuan)
- Konteks: 3 menu redundan digabung jadi 1 menu "Pengajuan".
- Keputusan: Ganti menu izin/sakit/alpa di admin, kabid, pengelola jadi 1 menu `Pengajuan` (`/{role}/pengajuan`); tambah filter `f-jenis` di view status pengelola; buang kolom Bukti palsu di kabid; selaraskan tabel 5 kolom di JS; ExampleTest asserting 9/9 passed.
- File diubah: `routes/web.php`, `resources/views/pengelola/status.blade.php`, `resources/views/kabid/status.blade.php`, `public/js/status-pengajuan.js`, `resources/views/kabid/dashboard.blade.php`, `tests/Feature/ExampleTest.php`.
- Lanjut berikutnya: -

<!-- TEMPLATE — salin untuk sesi baru:
### YYYY-MM-DD — Judul singkat
- Konteks: ...
- Keputusan: ...
- File diubah: ...
- Lanjut berikutnya: ...
-->


### 2026-10-10 — Diagnosa Nauval/Sofia hijau tapi nol presensi
- Fakta: DB 3 peserta aktif+verified, `identitas.status_sync=berhasil` semua; 7 hari cuma Maulana ada event (6x `presensi`), Nauval/Sofia nol baris. Akar: tap hijau = match lokal terminal, push tak sampai server.
- Penyebab saat cek: kabel LAN `.100.x` putus (`ping .10 timeout`, tanpa Ethernet fisik), `:8000` mati, `:8001` hidup PID 18272 (bind 0.0.0.0). Resolve Python Nauval/Sofia OK (peserta/aktif/verified), simulasi tap Nauval `forwarded:true` → tolak wajar `Belum check-in hari ini` (sore tanpa open, aturan 08:00-12:30/12:31-16:30). Artefak simulasi dibersihkan (Nauval `0 events/0 presensi`).
- Service kini: `:8000` dinyalakan `--host 0.0.0.0` (PID 14304), `:8001` PID 18272 bind 0.0.0.0. Tanpa ubah kode.
- Lanjut: colok LAN sampai `ping .10 TTL=`, `python set-push-hik.py` (IP laptop berubah, DHCP lama .20/.22 basi), enroll ulang bila ragu, tap wajah asli Nauval/Sofia pagi hari → cek `hikvision_events` + `/admin/perangkat`.

### 2026-10-12 — Buang simulasi tulis DB dari cek-hik-live.bat
- Akar absen palsu: `[5/6] curl POST /camera/hik-event` dgn secret asli → `HikEventService::handleTap` tulis `presensi` tanpa bukti wajah.
- Eksekusi: hapus POST simulasi + baca `HIK_EVENT_SECRET` di bat; `[5/7]` jadi `GET /py/camera/resolve` read-only + pesan tegas bat tak tulis DB; penomoran `[1-4,6-7]` diluruskan; `cctv-worker.bat` aman (jalur CCTV sah).
- Enroll tetap otomatis (register/verify/upload → `enrollToTerminal`), bat `[4/7]` cuma kirim ulang manual.
- File: `cek-hik-live.bat`.
- Lanjut: tap wajah asli → `presensi` + F5 `/admin/perangkat`; tahap berikut bila diminta: wajib snapshot + tolak `pre_decided!=1` di server.

### 2026-10-12 — Kunci server: tolak POST langsung tanpa pre_decided
- `HikEventController::tap` tolak `pre_decided!=1` → `403 NOT_VIA_FORWARDER`, tanpa tulis DB. Hanya forwarder `:8001` (`pre_decided=1`) yang bisa tulis `presensi`.
- Bat `cek-hik-live.bat` terverifikasi read-only: tanpa `POST hik-event`, tanpa `HIK_EVENT_SECRET`; `[5/7] resolve + [6/7] today` GET saja.
- Double-check: `pint` passed, `composer test` 9/9 (138 assertions).
- Lanjut: tap wajah asli → `presensi` + F5 `/admin/perangkat`; tahap berikut bila diminta: wajib snapshot di server + forwarder.

### 2026-10-12 — Registrasi stuck: enroll gantung 42dtk saat terminal putus
- Akar: `HikEnrollService::post timeout 30` + Python `hik-sync` nunggu terminal `.10` 42dtk → PHP fatal `Maximum execution time 30s` di `CurlHandler` → `500`, frontend `Mengirim...` selamanya.
- Eksekusi: timeout enroll `connect 3 + response 12`; pesan enroll dirapikan (timeout → `terminal tak terjangkau, kirim ulang via tombol Terminal`, potong 150 char); frontend `registrasi-peserta.html`: `apiBase` ikut origin, helper `send()` (AbortController 45dtk, tombol disabled, pesan 422/429/jaringan jelas); register kini `201` meski terminal putus (`verified=true`, `status_sync=gagal`).
- File: `HikEnrollService.php`, `PesertaService.php`, `registrasi-peserta.html`.
- Double-check: `pint` passed, `composer test` 9/9 (138), `node --check` JS-OK; data uji `9990001111/2222/3333` + file storage dibersihkan.
- Lanjut: uji `/registrasi` tambah peserta baru → `Terminal Gagal` → colok LAN → kirim ulang hijau → tap wajah asli.

### 2026-10-12 — Fix checkout hilang: samakan detik + retry forward + aksi di log
- Fakta: server `14:33 WIB` jendela checkout, Maulana open `in=08:36 out=NULL`, nol event checkout hari ini.
- Akar: (1) dedup `serial detik` blokir retry forward-gagal permanen (`commit lalu 502`, retry sama = `duplicate`); (2) celah detik `12:30:01-59` (Python truncate, Laravel presisi); (3) Log Perangkat cuma `Waktu|Employee|Hasil` — check-out tak bisa dibedakan dari check-in.
- Eksekusi: `hik.py`: `forward-failed` boleh retry (update baris dup, `retry_of`), `duplicate` asli tetap ditolak; deteksi `forward-failed` via `in` (prefix `bypass-ip;`); `HikEventService`: timezone `Asia/Jakarta` + `$cmp` truncate detik untuk 3 jendela (serial/storage tetap presisi); 11 `logEvent` prefix aksi (`check-out:`, `already-checked-in:`, `rejected:`, `update-out` ikut `check-out`); `perangkat.blade.php` + `admin-perangkat.js` tambah kolom `Aksi` dari `error_message`.
- Aturan kemarin dipertahankan: open+`12:31-16:30`→`check-out`, `>16:30`+open→`check-out` tanpa catatan, tap ulang→`update-out` (out paling lama), tanpa record→`Belum check-in`, pagi 2x→`already` (in paling awal).
- File: `python_api/routers/hik.py`, `app/Services/HikEventService.php`, `resources/views/admin/perangkat.blade.php`, `public/js/admin-perangkat.js`.
- Double-check: self-check aturan 6/6 OK, `py_compile` OK, `node --check` OK, `pint` passed, `composer test` 9/9 (138); tanpa migrasi/tanpa artefak DB.
- Lanjut: restart `:8001`, tap wajah asli sore `12:31-16:30` → `waktu_out` terisi + kolom Aksi `check-out` di `/admin/perangkat`.

### 2026-10-12 — Checkout 17:00 + auto-open sore 12:31
- Keputusan: checkout `12:31-17:00` (8 titik: `.env`, `.env.example`, `HikEventService`, `PresensiService` gate+akhir, `aturan_absensi`, `presensi.py`, `config.py`); tap sore tanpa check-in pagi → auto-open `in=12:31:00 out=NULL status=masuk catatan=Check-in sore` aksi `check-in-sore`, tap berikutnya baru `check-out/update-out`; `>17:00` tanpa record tetap tolak.
- File: `python_api/services/aturan_absensi.py` (`check-in-sore` ganti `Belum check-in` di `in_checkout`), `app/Services/HikEventService.php` (cabang `inCheckoutWindow` tanpa open/closed).
- Double-check: aturan 9/9 OK (`15:00→check-in-sore`, `16:59→update-out`, `17:00→check-out null`, `17:01→check-out`), `py_compile` OK, `pint` passed, `composer test` 9/9 (138); tanpa migrasi/artefak; wajib restart `:8001` (konstanta baca saat import).
- Lanjut: restart `:8001`, tap Nauval sore → `check-in-sore in=12:31` → tap lagi → `check-out waktu_out` terisi.

### 2026-10-12 — Tap jam 15 nol event: :8001 mati, bukan aturan
- Fakta: tap Nauval+Maulana jam 15 nol baris `hikvision_events` hari ini (cuma check-in pagi Maulana 08:36 event 476). Push URL terminal benar (`.20:8001/py/camera/hik-event`), `hik-status ok:true DS-K1TA70MI-T`, resolve MG27/MG34 OK aktif+verified.
- Akar: `:8001` mati saat tap (netstat cuma `:8000`) — check-in pagi 08:36 masih sempat masuk sebelum service padam; terminal tap hijau lokal tapi push gagal connect. `:8000` juga bind `127.0.0.1` (tak bisa dijangkau LAN bila perlu) + 2 proses `:8001` ganda di `127.0.0.1` (PID basi).
- Eksekusi: nyalakan `:8001 --host 0.0.0.0` (LISTENING 0.0.0.0 OK), restart `:8000 --host 0.0.0.0`, bunuh PID basi, `set-push VERIFY:OK .20`. Tanpa ubah kode, tanpa artefak DB (open Maulana 2 baris: 09-10 + hari ini, query desc ambil terbaru — aman).
- Lanjut: tap ulang Maulana 1x → langsung `check-out`; Nauval 2x (tap-1 `check-in-sore in=12:31`, tap-2 `check-out`); cek `hikvision_events` + `/admin/perangkat` kolom Aksi.

### 2026-10-12 — Bat enroll massal semua peserta + kunci bind 0.0.0.0
- Fakta: bat lama default `PID=11` (cuma Maulana); log `python-live` bind `127.0.0.1:8001` (terminal `.10` tak bisa connect, nol `POST hik-event`, cuma `GET ocr/health` lokal).
- Eksekusi: `:8000/:8001` restart `--host 0.0.0.0` + bunuh PID basi, `set-push VERIFY:OK .20`; bat tanpa argumen → enroll SEMUA aktif via `enroll-semua-hik.ps1` baru + ringkasan ok/gagal; mode tunggal `bat PID NIM` dipertahankan; guard bind `0.0.0.0` + `login/resolve` pindah ke `login-hik.ps1/resolve-hik.ps1` (cmd pecah bila inline).
- Verifikasi: massal `4/4 OK` (19/12/11/9), tunggal `MG2023573010034→PID 12` OK; tanpa tulis presensi, tanpa artefak DB.
- File: `cek-hik-live.bat`, `enroll-semua-hik.ps1`, `login-hik.ps1`, `resolve-hik.ps1` (baru).
- Lanjut: `.\cek-hik-live.bat` (tanpa argumen) → tap ulang semua → cek `/admin/perangkat` kolom Aksi.

### 2026-10-12 — Plan A real-fix: open hari-ini + check-in-sore paritas
- Akar: `findOpenByPeserta` tanpa filter tanggal + `open_ref hik.py` tanpa filter → open basi (`out NULL` kemarin) bikin auto check-in / tolak `beda tanggal`; Nauval sore tak pernah jadi `check-in-sore`.
- Eksekusi: `PresensiRepository::findOpenByPeserta($id, $at)` filter `waktu_in` hari itu + `HikEventService` oper `$occurredAt`; `hik.py open_ref` filter `day_start..day_end`; `check-in-sore` tanpa open/closed hari itu + `12:31-17:00` → tap-1 `in=12:31:00`, tap-2 `check-out` jam asli (Laravel+Python paritas, `:8001` wajib restart).
- Tanpa simulasi palsu (pilihan A): bat tetap read-only + enroll massal; absen fisik tetap antri 1-1.
- Double-check: aturan 8 batas + tap-2 sore 2/2 OK, `py_compile` OK, `pint` passed, `composer test` 9/9 (138); tanpa migrasi/artefak DB.
- Lanjut di kantor: `ping .10` → `:8000/:8001 --host 0.0.0.0` → `set-push VERIFY:OK` → `hik-status ok:true` → `cek-hik-live.bat` → antri 1-1 tap wajah asli → cek `/admin/perangkat` kolom Aksi.

### 2026-10-12 — Q&A perintah jalan harian vs sekali
- Fakta: user tanya perintah jalan + apakah semua bat/artisan harus tiap hari.
- Keputusan: sekali saja `composer setup + jwt:secret + db:seed`; harian `composer dev` saja (sudah termasuk serve, jangan dobel `php artisan serve`); `face-service.bat` (:5001) + `python-api.bat` (:8001) wajib bila pakai wajah/KTP/Hikvision.
- Tanpa ubah kode; read-only (cek composer.json + 2 bat + DevCommand).

### 2026-10-12 — Perangkat jujur + Pengaturan fungsional (A→C)
- A perangkat: `cameraStatus` tembak ISAPI langsung (`digest hik.username+HIK_PASS`, timeout 3dtk, cache 15dtk) → `connected` hanya bila 2xx + `reason/latency_ms/last_ok_at`; UI `Terhubung (ip:port, Xms)` hijau vs `Terputus (alasan)` merah + polling 15dtk + `last_ok_at` (bukan tap terakhir); dashboard+pengaturan kabid ikut jujur; default `hik.port=80, model=DS-K1TA70MI-T, ip=HIK_HOST`.
- B jam DB: `SettingService::jamKerja/get/requireFace/markHikOk` + key baru `absen.*` (whitelist PUT); `HikEventService::absenTimes` + `PresensiService` masuk/keluar + Python `aturan_absensi` (baca tabel settings, fallback env) + `presensi.py` manual ikut DB; form Pengaturan tambah blok Jendela Absensi Terminal (berlaku langsung tanpa restart, `:8001` perlu restart krn konstanta import-time).
- B2 terpakai: `require_face=0` → lewati wajah (`peserta_id` langsung, foto opsional); `app.timezone/date_format` di `Dash fmt`; logo+instansi di sidebar (`app-shell brand()`); `logs:prune` + schedule 02:00 ikut `log_retention_days`.
- C notif/backup: bell dot + toast via `GET /settings/reminder` (pengingat lewat batas+toleransi); push=highlight baris terlambat di presensi; email=rekap CSV + mailto (jujur tanpa SMTP); `GET /settings/backup/download` dump JSON + tulis `last_at`.
- Double-check: `node --check` 7 JS OK, `py_compile` OK, `pint` fixed 2 file, `composer test` 9/9 (138), `route:list` 6 settings + camera OK, `tinker jamKerja` 8 key benar, `view:cache` OK; listener logo sempat rusak saat edit → diperbaiki.
- Lanjut: copot LAN → merah `Terputus`; colok → hijau + latency; ubah jam di UI → tap ikut aturan baru (restart `:8001`).

### 2026-10-13 — Live kantor: bunuh proses ganda + enroll 4/4 + siap tap
- Akar nol presensi: `composer dev` salah tempati `:8001` (PHP serve di 8001 → openapi/docs 404, rute kamera hilang); duplikat `:8001` (127 lama PID 15176 vs 0.0.0.0 PID 9028) + `:8000` bind 127 (terminal tak jangkau).
- Eksekusi: bunuh `composer dev` + serve ganda + python basi, start ulang `:8000/:8001 --host 0.0.0.0` (18288/13152 LISTENING); openapi 200 + 7 rute kamera; `ping .10 TTL` + IP laptop `.20`; `set-push VERIFY:OK .20`; `hik-status ok:true DS-K1TA70MI-T E99677281`; enroll massal `4/4 OK` (19/12/11/9); resolve MG27→peserta 11; `today` read-only `[]` (belum ada tap hari ini).
- Tanpa ubah kode, tanpa tulis presensi, tanpa artefak DB; token temp dibersihkan; `py_compile` OK.
- Lanjut: tap wajah asli 1-1 → cek `hikvision_events` + `/admin/perangkat` kolom Aksi; jangan jalankan `composer dev` bareng live (rebutan port).

### 2026-10-13 — Kunci ketat tap: wajib foto + fresh 5mnt + anti dobel
- Masalah: wajah Maulana hijau tapi `check-in` tercatat tanpa tap (phantom), user mau wajah ke kamera dulu baru tercatat sesuai jam.
- Eksekusi: Python `hik.py` tolak tanpa `snapshot_bytes` + `delta>300dtk` (audit `gagal rejected` 1 baris, tanpa forward), anti tap-ganda `HIK_MIN_GAP=30dtk` + serial `dev_norm-YmdHi-employee` (retry hanya bila `gagal`), `_parse_occurred` konversi tz benar (dulu strip buta), log `print` jujur per tap; Laravel `HikEventController` `snapshot required` + terima `serial`, `HikEventService` tolak tanpa foto/basi + dedup serial + audit penolakan (tanpa `presensi` palsu); Python audit-cermin (tulis hanya bila forward gagal, Laravel penulis tunggal); `SightingController with(presensi)` + log perangkat kolom Foto/Delay (thumbnail `foto_in/out` + selisih `processed-occurred`); `.env/.env.example HIK_FRESH_SECONDS=300/HIK_MIN_GAP=30`.
- Double-check: `py_compile` OK, `pint` passed, `node --check` OK, `test` 9/9 (138), aturan 3/3 benar, guard tanpa-foto→`rejected Tanpa foto`, basi 3 hari→`rejected Event basi`, artefak `TESTVERIFY01` dibersihkan, rute `camera` OK, `view:clear` OK, `:8001` restart PID 24960 bind 0.0.0.0; DB utuh (`3 presensi/7 events`).
- Lanjut: tap wajah asli 1-1 → `presensi + hikvision_events` 1 baris berfoto + log kolom Foto/Delay terisi; replay/basi/dobel → `gagal rejected` 0 presensi baru.

### 2026-10-14 — Tap 4/4 berkali-kali nol event: push kirim heartbeat tanpa employee_no
- Fakta: enroll massal `4/4 OK` (21/19/12/9), push `VERIFY:OK .20`, `hik-status ok:true DS-K1TA70MI-T`, tapi tap berkali-kali `events-today=0 presensi-today=0` (terakhir event 12-Okt). Log `:8001` puluhan `POST hik-event 200` tanpa baris `hik-event MG... forwarded=` → semua `ignored` (tanpa `employee_no`).
- Eksekusi: bunuh duplikat `:8000 127.0.0.1` (PID 28596) + hantu `:8001 127.0.0.1` (PID 16640, php -S nyasar); tambah log `hik-raw ip/keys/employee_no/snap` di `hik.py` + restart `:8001` PID 20904 bind 0.0.0.0; bat diperbaiki (LF→CRLF semua bat, kurung echo `:8000/:8001` di `cek-hik-live.bat`, `python-api.bat` → `0.0.0.0`).
- Double-check: `py_compile` OK, `pint` hanya fail file lama pre-existing, `test` 9/9 (138), health `:8000/:8001/:5001` OK, `events-today=0` (tanpa artefak); token temp dibersihkan.
- Lanjut: tap 1x → salin baris `hik-raw ...` dari window `:8001` (isi `keys` tentukan fix: subscription `AccessControllerEvent` + kirim foto + jam WIB di web terminal); bila `keys` kosong = heartbeat murni.


### 2026-10-20 ? Ringkasan Perubahan Hari Ini
- Perbaikan Lupa Password Buku Tamu: Membungkus rute `/tamu/auth/forgot-password/*` dengan middleware `web` di `routes/Api.php` agar sesi verifikasi dan token CSRF berjalan normal.
- Perbaikan Error 500 Pengaturan Admin: Memperbaiki `SettingController.php` dengan mengambil data via `('settings')` langsung.
- Live Update Aturan Jam Absensi (Python): Memperbarui `aturan_absensi.py` dan `presensi.py` agar membaca tabel `settings` secara live (cache TTL 10 detik), sehingga perubahan jam di web langsung berlaku.
- Sinkronisasi Data Pengguna ? Peserta Magang: Membuat observer `booted()` di model `User` dan `PesertaMagang` untuk sinkronisasi otomatis nama/alamat/foto antara kedua tabel.
- Sinkronisasi Foto Tabel Admin: Menambahkan prefix `/storage/` di `public/js/dash-common.js` untuk menampilkan foto profil di kolom tabel.
- Perbaikan Logika Pulang Cepat: Mengubah perhitungan `Pulang cepat` agar menggunakan `jam_pulang` (16:30) dari settings, bukan lagi `checkout_akhir` (16:00).

## 4. Aturan Update Memori

1. Baca file ini + `AGENTS.md` di awal setiap sesi.
2. Setelah perubahan penting / user beri fakta baru, langsung append ke `## 3 Log Sesi Obrolan`.
3. Simpan hanya fakta tahan lama (keputusan, konvensi, bug, struktur) ? bukan chat basa-basi.
4. Maksimal ringkas, hapus duplikat bila menumpuk.
