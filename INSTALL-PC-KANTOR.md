# Panduan Menyiapkan PC Kantor untuk Sistem Absensi

Sasaran: satu PC di tempat magang, kamera wajah ditancapkan ke jaringan yang sama, dan
absensi berjalan dari pagi sampai sore tanpa ada yang perlu mengetik perintah.

Perkiraan waktu pemasangan: 2 sampai 3 jam. Tidak perlu internet, tidak perlu hosting,
tidak perlu akun cloud apa pun. Sistem ini sengaja dirancang berjalan di jaringan lokal.

Berkas yang sudah tersedia di proyek ini. Nomor menu di dalam kurung merujuk pada angka yang
dipilih di `sistem.bat`:

| Berkas | Fungsi |
|---|---|
| `sistem.bat` | Menu klik ganda. Mulai dari sini. |
| `mulai-sistem.ps1` | (menu 1) Menyalakan MySQL (bila berupa service), Laravel di `:8000`, FastAPI di `:8001`, face-service di `:5001`, lalu menulis log ke `storage/logs/sistem.log`. Menu 1 juga langsung membuka `http://127.0.0.1:8000/` |
| `hentikan-sistem.ps1` | (menu 2) Mematikan Laravel, FastAPI, dan face-service. MySQL tidak disentuh |
| `daftar-otomatis.ps1` | (menu 3) Memasang 3 tugas Windows Task Scheduler sehingga semuanya menyala sendiri. Jendela administrator dibuka sendiri bila belum elevate. `-Hapus` untuk membuka lagi, `-Uji` untuk mencoba tanpa restart |
| `arah-kamera.ps1` | (menu 4) Mengirim alamat PC ini ke kamera (`set-push-hik.py`), harus berakhir dengan `VERIFY: OK` |
| `buka-firewall.ps1` | (menu 5) Aturan masuk TCP 8000 dan 8001 plus profil jaringan Private. `-Hapus` untuk membuka lagi |
| `uji-rantai.ps1` | Tidak ada di menu. Jalankan sendiri bila perlu: `powershell -File uji-rantai.ps1` |

---

## 0. Yang dibawa ke kantor

1. Flashdisk berisi: folder proyek ini, berkas hasil nomor 3 di bawah, dan installer pada nomor 1.
2. Kabel LAN secukupnya. PC dan kamera harus berada pada satu switch/router yang sama.
3. Alamat IP kamera dan alamat IP yang akan dipakai PC kantor (tanyakan ke petugas IT di sana).

---

## 1. Sistem operasi dan perangkat lunak

PC kantor: Windows 10 atau 11 64-bit, RAM minimal 8 GB, SSD, satu port LAN. Processor tidak
perlu kencang dan kartu grafis tidak diperlukan, karena pengenalan wajah dikerjakan oleh
kamerasnya sendiri, bukan oleh PC.

Pasang berurutan, matikan PC lalu nyalakan ulang sebelum lanjut bila diminta:

1. **PHP 8.3 atau lebih baru**, versi x64 Thread Safe. Ekstrak ke `C:\php`, lalu tambahkan
   `C:\php` ke System PATH (Settings > System > About > Advanced system settings > Environment
   Variables). Buka `php.ini` hasil `php.ini-development` dan hilangkan tanda `;` pada
   `extension_dir = "ext"` serta ekstensi berikut: `pdo_mysql`, `mbstring`, `fileinfo`, `curl`,
   `openssl`, `gd`, `zip`, `intl`, `sqlite3`, `dom`, `tokenizer`. Ekstensi `gd` wajib karena
   proyek mengolah foto dengan `intervention/image`.
2. **Composer** (installer Windows, ia menemukan PHP di PATH).
3. **MySQL 8 Community**, pilih tipe *Server Machine* dan **centang "Configure MySQL Server as a
   Windows Service"** dengan tipe start *Automatic*. Inilah langkah yang paling sering dilewat:
   MySQL dari XAMPP yang dijalankan lewat panelnya **tidak** ikut menyala saat PC dinyalakan.
4. **Python 3.11** versi 64-bit, centang *Add Python to PATH*.
5. **Tesseract OCR** di `C:\Program Files\Tesseract-OCR\tesseract.exe`, hanya bila fitur baca KTP
   dipakai. Jalurnya sudah menjadi alamat bawaan di `python_api/core/config.py`.

Node.js **tidak perlu**. Hasil build tampilan sudah ada di `public/build/assets`.

Setelah semuanya terpasang, buka PowerShell biasa dan periksa:

```powershell
php -v
composer -V
python --version
```

Ketiga perintah harus menampilkan versi. Kalau tidak, PATH-nya belum benar; perbaiki sekarang,
bukan nanti.

Pasang pustaka Python yang benar-benar dipakai untuk absensi:

```powershell
pip install fastapi uvicorn requests sqlalchemy pymysql pyjwt python-multipart pydantic-settings numpy opencv-python pytesseract
```

Daftar `requirements.txt` juga memuat `easyocr`, `paddleocr`, `paddlepaddle`, `ultralytics`,
`insightface`, dan `onnxruntime`. **Jangan dipasang di tahap awal.** Modul-modul itu diimpor di
dalam fungsi, jadi FastAPI tetap hidup tanpa mereka, dan pemasangannya makan waktu serta ruang
penyimpanan besar. `insightface` dan `onnxruntime` baru Anda pasang nanti bila pengenalan wajah
juga ingin dikerjakan di PC, bukan di kamera.

---

## 2. Menyetel jam

Dua jam harus disetel, dan keduanya mempengaruhi status terlambat:

```powershell
[System.TimeZoneInfo]::Local.Id                 # zona Windows, sebaiknya diawali Asia/
php artisan tinker --execute="echo config('app.timezone');"   # zona aplikasi
```

Aplikasi mengambil zona dari kunci `APP_TIMEZONE` di `.env`, dan bawaan kode adalah
`Asia/Jakarta` (UTC+7). **Kalau tempat magang Anda di wilayah WITA seperti Makassar, ubah isinya
menjadi `Asia/Makassar`**, lalu setel juga zona Windows ke zona yang sama. Tanpa ini, orang yang
datang pukul 08.05 bisa tercatat pukul 07.05 dan dianggap tepat waktu, atau sebaliknya.

Periksa hasil akhirnya:

```powershell
php artisan tinker --execute="echo now()->toDateTimeString();"   # harus sama dengan jam dinding
```

Seluruh aturan hadir, terlambat, dan alpa dihitung dari jam mesin ini. Zona waktu yang salah
membuat orang yang datang tepat waktu tercatat terlambat.

---

## 3. Memindahkan data dari komputer sekarang

Di komputer yang sekarang (masih hidup), jalankan:

```bat
"C:\xampp\mysql\bin\mysqldump.exe" -u root -p --routines --triggers db_absensi > db_absensi.sql
"C:\xampp\mysql\bin\mysqldump.exe" -u root -p --routines --triggers db_buku_tamu > db_buku_tamu.sql
```

Pindah `db_absensi.sql` dan `db_buku_tamu.sql` ke flashdisk. Di PC kantor, buat dua database
kosong dengan nama yang sama lalu impor:

```bat
"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p -e "create database db_absensi; create database db_buku_tamu;"
"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p db_absensi < db_absensi.sql
"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p db_buku_tamu < db_buku_tamu.sql
```

Bawa serta seluruh isi folder `storage/app/public` (foto wajah, foto peserta, snapshot kamera).
Database saja tidak cukup: wajah yang tersimpan di kamera merujuk berkas foto yang ada di folder ini.

Menyalakan `mysqldump` dengan opsi `--routines --triggers` itu penting: proyek ini memakai
pemicu untuk merapatkan nomor ID pada tabel master.

---

## 4. Menyalin proyek dan mengisi .env

Salin folder proyek ke `C:\absensi` di PC kantor (jangan di dalam OneDrive atau Desktop ber-sinkron).
Salin juga `.env` dari komputer lama. Di PC baru, yang perlu ditelaah isinya hanyalah:

| Kunci | Isi yang benar di PC kantor |
|---|---|
| `APP_URL` | `http://<ip-pc-kantor>:8000` |
| `APP_DEBUG` | `false` |
| `DB_HOST`, `DB_PORT` | `127.0.0.1` dan `3306` |
| `DB_USERNAME`, `DB_PASSWORD` | samakan dengan user MySQL yang dibuat di PC kantor |
| `DB_TAMU_*` | sama seperti di atas, tetapi untuk database buku tamu |
| `HIK_HOST` | alamat IP kamera |
| `HIK_TRUSTED_IPS` | alamat IP kamera |
| `HIK_EVENT_SECRET` | terisi, sama dengan yang terpasang di kamera |
| `LARAVEL_URL` | `http://127.0.0.1:8000/api` |

Lanjut di PowerShell dari dalam folder proyek:

```bat
cd C:\absensi
composer install --no-dev --optimize-autoloader
php artisan key:generate --show
php artisan storage:link
```

`key:generate --show` hanya menampilkan kunci; **jangan** jalankan `php artisan key:generate`
tanpa opsi `--show` di PC baru, karena `.env` yang Anda salin sudah membawa kunci lama dan
seluruh token login tersimpan dengannya. Kalau kunci itu diganti, semua sesi login menjadi rusak.

---

## 5. Buka port pada firewall

Firewall Windows membiarkan koneksi dari dalam PC sendiri, tetapi menahan PC lain. Izinkan dua
port ini hanya pada profil Private:

```powershell
New-NetFirewallRule -DisplayName "Absensi 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Profile Private -Action Allow
New-NetFirewallRule -DisplayName "Absensi 8001" -Direction Inbound -Protocol TCP -LocalPort 8001 -Profile Private -Action Allow
```

Jangan pernah meneruskan kedua port ini ke internet. Di dalamnya ada data wajah dan hasil
pembacaan KTP.

---

## 6. Nyalakan dan uji

Klik ganda `sistem.bat`, pilih **1** (nyalakan). Peramban terbuka sendiri ke halaman pilihan
**Absensi / Buku Tamu**. Untuk pemeriksaan jalur kamera sampai database, jalankan sendiri secara
terpisah:
`powershell -NoProfile -ExecutionPolicy Bypass -File uji-rantai.ps1` — semua baris harus berwarna
`[OK]`; bila masih ada `[BELUM]`, tabel gangguan di bagian bawah menjelaskan penyebabnya.

Buka di peramban dari PC ini: `http://127.0.0.1:8000/`, atau dari PC lain di kantor:
`http://<ip-pc-kantor>:8000/`. Kalau di PC itu sendiri bisa tetapi dari PC lain tidak, penyebabnya
firewall (menu 5) atau Laravel masih mendengar di `127.0.0.1`.

---

## 7. Sambungkan kamera

Urutannya begini, dan tidak boleh dibalik:

1. Kamera satu kabel LAN dengan PC, satu router/switch. Cek dari PC: `ping <ip-kamera>`.
2. Samakan `HIK_HOST` dan `HIK_TRUSTED_IPS` di `.env` dengan alamat kamera, lalu jalankan
   `sistem.bat` pilihan **1** ulang agar nilainya dipakai.
3. `sistem.bat` pilihan **4** (arah-kamera). Baris terakhir wajib `VERIFY: OK`.
4. Daftar wajah: buka dasbor admin, kirim seluruh wajah pegawai lewat tombol **Enroll** pada
   halaman pegawai, dan seluruh peserta lewat alur peserta. Wajah yang tidak terkirim ke kamera
   akan selalu ditolak, walaupun datanya lengkap di database.
5. Suruh satu orang tap wajahnya. Nama orang itu harus muncul di dasbor dan tercatat di
   `hikvision_events`. Ini bukti seluruh rantai hidup, bukan sekadar kamera yang menyala.
6. Aktifkan NTP di kamera (WebUI > Security > Basic System > Time) dan arahkan ke IP PC kantor
   atau server NTP jaringan.

Bila nomor 5 gagal, yang rusak hampir selalu salah satu dari tiga ini: `HIK_EVENT_SECRET` tidak
sama, kamera dan PC tidak satu segmen, atau `HIK_TRUSTED_IPS` belum berisi IP kamera.

---

## 8. Agar menyala sendiri setiap pagi

Klik ganda `sistem.bat` lalu pilih **3**. Jendela administrator terbuka sendiri (Windows bertanya,
pilih Yes), dan tiga tugas ini dipasang:

| Nama tugas | Kapan | Isi |
|---|---|---|
| `Absensi-Server` | setiap PC dinyalakan | `mulai-sistem.ps1` |
| `Absensi-AlpaOtomatis` | setiap hari 17:30 | `php artisan alpa:otomatis` |
| `Absensi-PruneLogs` | setiap Minggu 03:00 | `php artisan logs:prune` |

Tugas terakhir wajib ada. Perintah `alpa:otomatis` memang terdaftar di proyek, tetapi tidak punya
penjadwal apa pun, sehingga tanpa tugas ini rekap alpa harian tidak akan pernah terbentuk sendiri.
Ubah jamnya mengikuti jam pulang kantor.

Nyalakan juga **Task Scheduler** service menjadi Automatic (ia biasanya begitu secara bawaan),
dan matikan tidur PC: Settings > System > Power > Screen and sleep > *Never* ketika tersambung
ke listrik. PC yang tertidur adalah penyebab paling sering absensi siang hari hilang.

---

## 9. Backup harian

Tambahkan satu tugas lagi, misalnya pukul 04:00, menjalankan:

```bat
"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe" -u root -pLAMBDB --routines --triggers db_absensi > D:\backup\db_absensi-%date:~-4%%date:~-7,2%%date:~-10,2%.sql
```

Simpan hasilnya di disk lain atau flashdisk yang ditukar tiap minggu, jangan di disk yang sama
dengan database. Isi `LAMBDB` dengan kata sandi MySQL; jangan menaruhnya di berkas yang dibagikan.

---

## 10. Tabel gangguan umum

| Gejala | Penyebab paling mungkin | Perbaikan |
|---|---|---|
| Kamera mengenali wajah tapi tidak ada catatan | FastAPI :8001 mati, atau `set-push-hik` belum `VERIFY: OK` | `sistem.bat` 1 lalu 4 |
| Catatan muncul tapi status selalu salah | jam PC atau jam kamera melenceng | setel zona waktu dan NTP (bagian 2 dan 7.6) |
| Wajah dikenal di PC tapi kamera menolak | wajah belum di-enroll ke perangkat | Enroll dari dasbor admin (bagian 7.4) |
| Halaman tidak bisa dibuka dari PC lain | firewall, atau Laravel masih di `127.0.0.1` | bagian 5; `mulai-sistem.ps1` sudah memakai `0.0.0.0` |
| Semua mati setelah listrik padam | PC tidak menyala sendiri | BIOS: AC Power Loss > Power On, plus bagian 8 |
| Rekap alpa kosong | tugas harian belum dipasang | bagian 8 |
| `/py/health` menjawab tapi OCR KTP gagal | Tesseract / paddleocr belum dipasang | bagian 1.5, atau memang tidak dipakai |
| Sesi admin logout sendiri di tengah hari | masa berlaku token JWT 60 menit | perpanjang `JWT_TTL` di `.env` bila mengganggu |

---

## 11. Yang tidak perlu Anda lakukan

- Tidak perlu membeli hosting atau VPS. Kamera mengirim peristiwa ke alamat lokal; kalau PC
  dipindah ke internet, alamat itu harus ikut diubah dan data wajah menjadi bisa dijangkau dari luar.
- Tidak perlu HTTPS selama semua perangkat berada di jaringan kantor.
- Tidak perlu `npm install`, karena berkas tampilan sudah hasil build.
- Tidak perlu menjalankan `composer dev`, `uvicorn`, atau menyetel `FACE_MODEL` satu per satu.
  Skrip `mulai-sistem.ps1` mengerjakan semuanya, dan penjadwal otomatis mengerjakan skrip itu.
