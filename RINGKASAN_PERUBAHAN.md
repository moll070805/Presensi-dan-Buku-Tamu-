# Ringkasan Perubahan Laporan Kehadiran

> Dibuat: 2026-10-20. Belum di-commit. Untuk melanjutkan pekerjaan.

## Tujuan

Memperbaiki menu **Laporan** agar jumlah kehadiran sinkron antara tampilan layar dan hasil cetak, serta memisahkan pencatatan keterlambatan (check-in) dan kepulangan cepat (check-out) agar bisa dihitung kapan saja.

## Yang Sudah Dikerjakan

### 1. Kolom baru di tabel `presensi`

Migrasi: `database/migrations/2026_10_20_234725_add_late_early_flags_to_presensi_table.php`

| Kolom | Tipe | Fungsi |
|---|---|---|
| `is_terlambat` | boolean | Penanda peserta terlambat saat check-in |
| `terlambat_menit` | int, nullable | Durasi keterlambatan (menit) |
| `is_pulang_cepat` | boolean | Penanda peserta pulang cepat saat check-out |
| `pulang_cepat_menit` | int, nullable | Durasi pulang cepat (menit) |

Migrasi sudah dijalankan di DB remote (`php artisan migrate` = DONE). Migrasi juga backfill data historis dengan parsing `catatan` lama (`Terlambat ...`, `Pulang cepat (...)`).

### 2. Backend

- `app/Models/Presensi.php`: kolom baru masuk `$fillable` + `$casts`.
- `app/Services/PresensiService.php`:
  - `presensiMasuk()`: mengisi `is_terlambat` / `terlambat_menit` saat check-in terlambat.
  - `presensiKeluar()`: mengisi `is_pulang_cepat` / `pulang_cepat_menit` saat pulang sebelum `checkout_akhir`.
  - Status `terlambat` **tidak lagi ditimpa** menjadi `keluar` saat check-out.
  - Catatan "Terlambat X" tidak hilang; digabung dengan "Pulang cepat (...)" jika keduanya terjadi.
- `app/Repositories/PresensiRepository.php`:
  - `todayStats()` menghitung terlambat dari status **atau** catatan (untuk data historis).

### 3. Frontend

- `public/js/dash-common.js`: helper `isAlpa()`, `isIzin()`, `isSakit()`, `isTerlambat()`, `isPulangCepat()`.
- Tabel rekap per peserta di 3 halaman laporan punya kolom:
  **Hadir | Terlambat | Pulang Cepat | Izin | Sakit | Alpa | Total**
  - `admin/laporan.blade.php` + `js/admin-laporan.js`
  - `pembimbing/laporan.blade.php` + `js/pembimbing-laporan.js`
  - `pengelola/laporan.blade.php` + `js/pengelola-laporan.js`
- Kartu statistik (Rata-rata Kehadiran, Kedisiplinan) kini menghitung:
  `hadir = total - terlambat - alpa - izin - sakit`.
- `js/kabid-statistik.js` juga ikut diperbaiki rumus kehadirannya.

## Logika Hitungan

- **Terlambat**: `is_terlambat` ATAU status `terlambat` ATAU `catatan` diawali "Terlambat".
- **Pulang cepat**: `is_pulang_cepat` ATAU `catatan` mengandung "Pulang cepat".
- **Alpa / Izin / Sakit**: `catatan` diawali `ALPA|` / `IZIN|` / `SAKIT|` (semua status putusan dihitung).
- **Hadir**: sisa baris (bukan salah satu dari di atas).

## Status Test

`php artisan test` → 9 test lulus. Baris tabel laporan dicek di `tests/Feature/ExampleTest.php`.

## Yang Belum / Bisa Dilanjut

- [ ] Verifikasi visual halaman laporan di browser (pastikan kolom baru tampil & angka sesuai).
- [ ] Pertimbangkan kartu statistik "Pulang Cepat" di halaman dashboard.
- [ ] Kolom ekspor CSV laporan (saat ini masih format lama, belum termasuk kolom baru).
- [ ] Halaman `kabid/laporan` (tabel detail per-presensi, bukan rekap per peserta) belum ditambah kolomnya.
- [ ] Commit perubahan (belum ada commit sama sekali).

## Cara Melanjutkan Besok

```bash
# 1. Masuk project
cd C:\Users\USER\sistem-absensi-backend

# 2. Lanjutkan obrolan sesi terakhir (opsional)
opencode -c

# 3. Cek status & jalankan test
php artisan test
```
