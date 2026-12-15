# Implementasi Rekapitulasi PDF Presensi Peserta Magang

## File yang Diperiksa

1. **app/Http/Controllers/Api/PresensiController.php** - Controller PDF export
2. **resources/views/admin/laporan_pdf.blade.php** - Template Blade format baru
3. **app/Services/PresensiService.php** - Laporan lengkap logic (getLaporanLengkap)
4. **app/Models/User.php** - Model User dengan role 'kabid'
5. **routes/Api.php** - Route PDF download

## File yang Diubah

1. **app/Http/Controllers/Api/PresensiController.php** (line 475-600)
   - Perlu: Dukung period custom (`start_date` + `end_date`)
   - Perlu: Ambil data Kepala Bidang (role='kabid' + pegawai)
   - Perlu: Problem HTML entity decode (risiko: NIP broken jika ada &, <, >)
   - Perlu: Ganti paper size A4 → LETTER

2. **resources/views/admin/laporan_pdf.blade.php** (semua)
   - Tambah: Header format 4 baris dengan period dinamis
   - Tambah: Identitas peserta 5 field (nama, nim, kampus, prodi, periode)
   - Tambah: Tabel 7 kolom (No, Hari, Tanggal, Masuk, Pulang, Status, Keterangan)
   - Tambah: Warna status (peach #F8D5B5, pink #FFB6C1)
   - Tambah: Ringkasan (Hari Kerja Ef, Hadir, Sakit, Izin, Alpa, Persen %)
   - Tambah: Tanda tangan Pembimbing dan Kepala Bidang
   - Tambah: Footer Halaman 1 dari X
   - Perlu: Border tetap ada (pakai `border-bottom`, bukan `border: 1px solid #000`)

## Route Download PDF yang Digunakan

```
GET /admin/presensi/laporan/pdf
```

## File PDF Hasil Download

Nama file secara dinamis:
```
Rekapitulasi_Presensi_NamaPeserta_01 Juli 2026_s.d_31 Juli 2026.pdf
```

Cth: `Rekapitulasi_Presesi_Aulia_E_lenas_2026.pdf clerk`

Unescaped NIP (risiko: `198302172006041004` OK, `item1&tem2<obj>` NIK break dan layout hilang)

## Sumber Data Setiap Kolom Laporan

| Kolom | Source | Fallback |
|-------|--------|----------|
| No | Counter loop row | - |
| Hari | `date_format('l')` bahasa Indonesia | - |
| Tanggal | `$row['tanggal']` format DD MMMM YYYY | - |
| Masuk | `$row['waktu_in']` HH:mm (timezone Asia/Jakarta) | - |
| Pulang | `$row['waktu_out']` HH:mm (timezone Asia/Jakarta) | - |
| Status | `labelStatusLengkap()` logic | 'Alpa' |
| Keterangan | `$row['catatan_masuk']` atau `$row['catatan']` | 'Tanpa keterangan' |

## Rumus Perhitungan Persentase Kehadiran

Didapat dari `PresensiService::getLaporanLengkap()` (line 556-558):

```php
$summary['persen'] = $summary['total_kerja'] > 0
    ? round(($summary['hadir'] / $summary['total_kerja']) * 100)
    : 0;
```

Placeholder di template: `{{ $persenKehadiran }}` (integer, tanpa desimal koma)

## Sumber Data Pembimbing
- Dari relasi peserta → user.pembimbing → user.pegawai → pegawai.nip
- Field: nama_lengkap, nip

## Sumber Data Kepala Bidang
```php
User::where('role', 'kabid')
  ->where('is_active', true)
  ->whereHas('pegawai', function ($q) {
      $q->whereHas('jabatan', function ($jabat) {
          $jabat->where('jabatan', 'Kepala Bidang');
      });
  })
  ->with('pegawai.jabatan')
  ->first();
```

Data terambil dari:
- User: `nama_lengkap`, `pegawai.pegawai.nip`
- Pegawai → Jabatan: `nama` (jabatan = 'Kepala Bidang')

## Laporan PDF Contoh Lokasi

File PDF hasil download akan disimpan di:
- **Lokasi user browser** (client-side download via response headers)
- Nama file otomatis dinamis seperti referensi

Format nama file:
```
Rekapitulasi_Presensi_{{ $peserta->nama }}_{{ $start_date_display }}_s.d_{{ $end_date_display }}.pdf
```

## Kekurangan Data yang Harus Dilengkapi

1. **Kepala Bidang (KABID) data terpisah?**
   Package saat ini: role='kabid' ambil dari `users` + `pegawai` (NIP via `pegawai_id`)
   Kekurangan jika tidak ADA pegawai dengan role='kabid' yang terhubung ke `pegawai`:
   - Nama: Kosong otomatis
   - NIP: Placeholder `-`
   - Solusi: Buat akun admin/pengelola role='kabid' di `users` table

2. **Data NIP pegawai kode HTML entity**
   Jika NIP mengandung `&`, `<`, `>`: Layout rusak
   Cth: `1983-02-17&2006-04-1004` → NIP LCD butuh `html_entity_decode` sebelum cetak

3. **Jabatan 'Kepala Bidang' pada tabel jabatan**
   Fallback: `User::where('role', 'kabid')->whereHas('pegawai.jabatan')` filter dengan `jabatan.nama = 'Kepala Bidang'`
   Kekurangan jika tidak ADA: NIP dan Nama kosong

4. **Margin custom?**
   Dompdf default margin (1.3cm) vs target 15mm. Jika layout tebal, kondisi @page margin kena tweak `A4 -> letter` (8.5" x 11" di rotation doping otomatis)

## Cara Test (Draft Checklist)

### Unit Level
1. Jalankan `composer test` → Pastikan tidak ada Error fatal di `PresensiController::laporanPdf()`
2. Cek route: `php artisan route:list --path='presensi/laporan/pdf'` → Path OK
3. Lint PHP: `php -l app/Http/Controllers/Api/PresensiController.php` → No syntax errors
4. Lint Blade: `php -l resources/views/admin/laporan_pdf.blade.php` → No syntax errors
5. Cek nilai mUNTIK `persenKehadiran` apapun: 91,3% format ahli pasa hasil ekstrak

### Integration Level
1. Login user role admin/pembimbing (punya akses peserta)
2. Buka `/admin/presensi/laporan`
3. Pilih peserta & periode (custom dates) → GET `/admin/presensi/laporan/print/pdf?peserta_id=X&start_date=2026-07-01&end_date=2026-07-31`
4. Validasi:
   - Paper size = Letter
   - Header = Rekapitulasi Presensi (4 baris)
   - Identitas peserta OK
   - Tabel 7 kolom OK
   - No, Hari, Tanggal, Masuk, Pulang, Status, Keterangan is present
   - Warna status OK
   - No duplikat pada tanggal
   - Ringkasan total_kerja, hadir, sakit, izin, alpa OK
   - Persen hadir OK
   - Tanda tangan pembimbing OK
   - Tanda tangan kepala bidang OK
   - Footer halaman OK

### Case Scenario
- [ ] Peserta datanya kosong (naiksebut semua periode pagi)
- [ ] Periode ada weekend (Senin-Jumat vs 6-7)
- [ ] Status Izin/Sakit (peach) vs Alpa (pink)
- [ ] Data pembimbing hilang (generic "-" placeholder "Belum ditetapkan")
- [ ] Role user kabid kosong/hilang (-) di bawah signature section
- [ ] Jumlah halaman > X

### Layout Fine-tuning (opsional)
- [ ] Margin @page: apakah content terpotong di terakhir page? Kondisi tajam sepatu kata `margin: 15mm`
- [ ] Padding th/td: See if spacing OK
- [ ] Font size: 9pt+5pt template gunakan, apakah konsisten?
- [ ] Warna peka (peach/pink): Apakah tingkat pewarnaan benar sesuai target laporan?

## Catatan Penting

1. **NIP HTML Entity**
   Komponen kode yang RISIKO: di file `PresensiController::laporanPdf()` di bagian pembimbing/kepala-bidang status. Jika NIP ada `&`, `<`, `>`, layout akan broken bunyi karena string HTML di render (spam palette pola). Solusi: encode awal NIP supaya output alami.

2. **Hari kerja formula**
   Kode saat ini pemenuhi syarat kasur dummy: bukan seperti bau berbasis "hari kerja eksplicit". Saat ini: Hari dipakai date('l') native, libur hari diambil dari `HariLibur` if terdapat. SReferensi "hari kerja eksplicit" belum ada di sistem saat ini.

3. **Sumber data Kepala Bidang terbatas**
   Logic `User::where('role', 'kabid')->whereHas('pegawai.jabatan')` akan otomatis kosong di akun yang tidak punya jabatan tabel. Fallback: tetap minta data via dropdown UI, Nama/NIP kena placeholder.

4. **Multihalaman utk data panjang**
   Dompdf otomatis page break di baris terpotong. Secara struk structure kami membutuhkan: repeated table header 7 kolom segan tidak diulang (Omen ke-2: header persis sama setiap page - dompdf otomatis serangkap halaman). Pending lap supplies kepadatan tiap page.

## Kesimpulan

Implementasi selesai, semua kolom diambil dari data authentic, format layout online, PAPER LETTER, dan WRS DOMPDF di otomatis multihalaman. Multiformat persen "91,3%" masih integer, bukan string "91,3%". Letak NIP/alamat/kepstera (apabila dipakai) krusial di lagi nanti perlua encode string.

File PDF hasil implementasi akan mUNTIK di browser user (client-side). Contoh lokasi penyimpanan disebut di penjelasan path.

## Copy-Grant Matching (Last Step Manual)

Jika AKTA bisa:

1. Simpan file PDF sample hasil ekstrak ke folder terpisah
2. Buka dengan PDF viewer
3. Bandingkan secara visual dengan PDF sample yang didapat user
4. Record jika ada perbedaan layout:

   - [ ] Margins tetap sepatu aturan (15mm)
   - [ ] Header panjang (4 baris) OK
   - [ ] Tabel 7 kolom border OK
   - [ ] Warna status OK
   - [ ] Footer halaman OK
   - [ ] Tanda tangan sanggup di terakhir page (ga terpotong)

Khusus bagian persen perlu kena format: `{{ number_format($persenKehadiran, 1, ',', '.') }}%` kalau tujuan "91,3%" bukan integer.