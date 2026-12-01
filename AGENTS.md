# AGENTS.md

## Gambaran Umum

Backend sistem absensi berbasis **Laravel 13** (PHP 8.3). Autentikasi JWT (`tymon/jwt-auth`), role-based access (`admin`, `petugas`, `peserta`, `pembimbing`, `kabid`). Semua model pakai UUID. Arsitektur: **Controller → Service → Repository → Model**.

## Perintah Penting

```bash
# Setup awal (install, .env, key, migrate, npm)
composer setup

# Jalankan dev server
composer dev

# Jalankan test (config:clear otomatis)
composer test

# Lint (Laravel Pint, tanpa konfigurasi kustom)
./vendor/bin/pint

# Generate JWT secret (wajib untuk auth)
php artisan jwt:secret

# Migrasi database
php artisan migrate

# Seed data awal (6 user: admin, petugas, peserta1, peserta2, pembimbing, kabid — password: password123)
php artisan db:seed
```

## Database

- `.env` aktif: **dual MySQL remote** `192.168.222.147:3306` user `laravel_app`
  - Default `mysql` → `db_absensi`: `users, peserta, face_data, presensi` + `sessions, cache, cache_locks, jobs, migrations`
  - `mysql_tamu` (`DB_TAMU_*`) → `db_buku_tamu`: `tamu, kunjungan` (model `Tamu`, `Kunjungan` pakai `protected $connection = 'mysql_tamu'`)
- `config/database.php` WAJIB ada (dibuat manual 2026-09-17, berisi koneksi `mysql` + `mysql_tamu`) — jangan hapus
- Tabel legacy remote yang kosong dan tabrakan nama di-rename (reversibel, 2026-09-17): `presensi_legacy_backup`, `users_legacy_backup`, `tamu_legacy_backup`, `kunjungan_legacy_backup`
- Validasi `tamu_id` wajib `exists:mysql_tamu.tamu,id` (lihat `KunjunganRequest`)
- FK `kunjungan.user_id → users.id` TIDAK dibuat (lintas database) — integritas dijaga di service layer
- Kolom `kunjungan.kamera_asal` (`webcam|cctv|upload`) dibuat langsung di migrasi create — migrasi `2026_09_17_000001` jadi no-op guard
- `.env.example` default: **SQLite**
- `phpunit.xml`: test pakai **SQLite in-memory**
- Tabel Laravel pakai UUID sebagai primary key (tabel legacy remote pakai int — jangan dicampur)

## Struktur Direktori

```
app/
├── Http/Controllers/Api/   # Semua controller API
├── Http/Middleware/         # JwtMiddleware, RoleMiddleware, CorsMiddleware
├── Http/Requests/          # Form request validation
├── Models/                 # Eloquent models (semua HasUuids)
├── Repositories/           # Data access layer
├── Services/               # Business logic layer
└── Providers/              # Hanya AppServiceProvider
routes/Api.php              # Semua endpoint API (HURUF KAPITAL "A")
config/jwt.php              # Konfigurasi JWT (ttl 60 menit)
```

## Hal yang Perlu Diperhatikan

- **File route:** `routes/Api.php` pakai huruf kapital "A" — bukan `api.php` default Laravel. Sudah di-register di `bootstrap/app.php` secara eksplisit.
- **Rute web Fase 2 (2026-09-22):** `/` gateway chooser (Absensi vs Buku Tamu), `/absensi` landing, `/absensi/login` login peserta, `/login-admin` login admin, `/dashboard/{role}` placeholder per role. Legacy statis (`/operator`, `/webcam-test`, `/registrasi`, `/buku-tamu`) dipertahankan. JS auth: `public/js/auth.js` (token di `localStorage`/`sessionStorage` key `absensi_token`).
- **Rute web Fase 3 (2026-09-22):** `/peserta/dashboard|presensi|riwayat|profil` (layout `layouts/app.blade.php`: sidebar navy + header navy + konten putih; guard role di JS via `Absensi.guard(['peserta'])`). `/dashboard/peserta` redirect ke `/peserta/dashboard`. JS: `app-shell.js` (guard/toast/logout), `peserta-dashboard|presensi|riwayat|profil.js`. Catatan: `face_match` backend hanya berisi ID/akurasijarak — panel deteksi tidak menampilkan gender.
- **Middleware auth:** Alias `jwt.auth` bawaan package `tymon/jwt-auth` menimpa alias custom, sehingga middleware JWT milik kita tidak pernah jalan (cek `is_active` hilang). Solusi 2026-09-22: alias custom diganti `jwt.app` (`bootstrap/app.php`, dipakai di `routes/Api.php`). Jangan pakai nama `jwt.auth` lagi.
- **Rute web Fase 4 (2026-09-23):** `/admin/*` (7 hal), `/pembimbing/*` (5 hal), `/kabid/*` (5 hal), `/pengelola/*` (6 hal). `/dashboard/{role}` redirect ke dasbor penuh (kecuali `petugas` → placeholder). JS: `dash-common.js` (badge/format/pager/CSV/chart) + 23 modul per halaman. Chart.js via CDN (butuh internet). Export = CSV client-side, cetak = `window.print()`.
- **Settings API (2026-09-23, migrasi `2026_09_23_000001`):** tabel `settings` key-value. `GET /settings` + `GET /settings/camera-status` (read: 3 peran absensi), `PUT /settings` (admin). `PresensiService::presensiMasuk` pakai jam+toleransi dari settings.
- **Assign pembimbing:** `PUT /admin/peserta/{id}/pembimbing` (admin, validasi role pembimbing). `GET /admin/presensi/today` auto-filter binaan untuk pembimbing. `GET /admin/presensi/laporan` dukung filter `status, peserta_id, bidang, search`.
- **Isolasi buku tamu (2026-09-23):** `/buku-tamu` murni tamu (tanpa endpoint/link absensi, token manual terpisah) + tombol kembali ke portal. `/operator` legacy pakai key `op_*` terpisah dari `absensi_*` — tidak bentrok. `/dashboard/petugas` = hub petugas (link buku tamu + operator). Guard JS redirect langsung ke home map (tanpa 2-hop). Layout `app` responsif (sidebar jadi topbar di mobile).
- **Roles (5, per 2026-11-13):** `admin, petugas, peserta, pembimbing, kabid` (`User::ROLES`, enum `users.role`). Role `pengelola` dihapus (migrasi `2026_11_13_000001_hapus_role_pengelola`: akun lama dipindah ke `admin`, view & JS `/pengelola/*` dibuang). Endpoint read absensi (`/admin/dashboard`, `/admin/peserta`, `/admin/presensi/*`) boleh diakses `admin,pembimbing,kabid`; kelola users khusus `admin`; aksi tulis peserta khusus `admin`. Pembimbing otomatis difilter ke binaannya (`pembimbing_id`) di `PesertaController::listPeserta`.
- **Jebakan view bersama:** `resources/views/pengelola/status.blade.php` BUKAN halaman pengelola — file ini dipakai route `/admin/pengajuan` dan `/pembimbing/pengajuan` (lihat `routes/web.php`). Jangan hapus/pindah tanpa mengubah kedua mapping view itu.
- **Kolom peserta baru (migrasi `2026_09_22_000002`):** `jurusan, bidang, universitas nullable`, `pembimbing_id nullable UUID → users.id (nullOnDelete)`. `divisi` dipertahankan untuk kompatibilitas.
- **Catatan bug lama (sudah bersih 2026-09-22):** `getPesertaByUserId()` ada, import `Peserta` di `FaceRepository` ada — tidak perlu diperbaiki lagi.
- **Face recognition:** Memanggil service eksternal HTTP di `http://localhost:5001/extract` (configurable via `config('face.service_url')`). Threshold cosine distance: `0.6`.
- **Konvensi response API:** `{ success: boolean, data?, message?, error?: { code, message } }` dengan HTTP status code standar.

## Konvensi Kode

- Indentasi 4 spasi, line ending LF (lihat `.editorconfig`)
- snake_case untuk kolom database, camelCase untuk method PHP
- Validasi via Form Request class di `app/Http/Requests/`
- Upload file: `Storage::putFileAs('public', ...)` untuk foto
- Format response konsisten: selalu return JSON dengan key `success`

## Testing

```bash
composer test          # Cara utama (config:clear lalu artisan test)
php artisan test       # Langsung tanpa clear config
```

Test environment otomatis pakai SQLite in-memory (diatur di `phpunit.xml`). Saat ini hanya ada test boilerplate default Laravel.
