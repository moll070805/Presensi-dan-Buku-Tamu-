# Memeriksa seluruh rantai absensi: MySQL -> Laravel -> FastAPI -> kamera -> catatan hari ini.
# Pakai: powershell -NoProfile -ExecutionPolicy Bypass -File uji-rantai.ps1

Set-Location $PSScriptRoot
$baik = 0
$buruk = 0

function Hasil([bool]$ok, [string]$label, [string]$isi) {
    $script:baik += [int]$ok
    $script:buruk += [int](-not $ok)
    Write-Host ('  ' + $(if ($ok) { '[OK]  ' } else { '[BELUM] ' }) + $label + ' : ' + $isi)
}

function PortHidup([int]$port) {
    (Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue | Measure-Object).Count -gt 0
}

function StatusHttp([string]$url) {
    try { (Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 8).StatusCode }
    catch { if ($_.Exception.Response) { [int]$_.Exception.Response.StatusCode } else { 0 } }
}

Write-Host 'UJI RANTAI SISTEM ABSENSI'
Write-Host '-------------------------'

# 1. MySQL:service resmi, atau port hidup (XAMPP/Laragon dijalankan dari panelnya)
$mysql = Get-Service -Name 'mysql*' -ErrorAction SilentlyContinue | Select-Object -First 1
if ($mysql) {
    Hasil ($mysql.Status -eq 'Running') 'MySQL (service)' $mysql.Status
} elseif (PortHidup 3306) {
    Hasil $true 'MySQL (port 3306)' 'hidup, tetapi tidak terdaftar sebagai service. Saat PC restart, absensi ikut mati.'
} else {
    Hasil $false 'MySQL' 'tidak jalan. Nyalakan lewat XAMPP Control Panel atau instal sebagai service.'
}

# 2. Laravel
$halaman = StatusHttp 'http://127.0.0.1:8000/login-admin'
Hasil ($halaman -eq 200) 'Laravel :8000' "halaman login admin mengembalikan $halaman (harus 200)"

$api = StatusHttp 'http://127.0.0.1:8000/api/admin/pegawai/references'
Hasil ($api -eq 401) 'Laravel API' "tanpa token mengembalikan $api (harus 401, artinya rute dan middleware hidup)"

# 3. FastAPI, tempat kamera mengetuk pintu
$kesehatan = StatusHttp 'http://127.0.0.1:8001/py/health'
Hasil ($kesehatan -eq 200) 'FastAPI :8001' "/py/health mengembalikan $kesehatan (harus 200)"

try {
    $isi = Invoke-RestMethod 'http://127.0.0.1:8001/py/health' -TimeoutSec 8
    Write-Host ('        isinya: ' + ($isi | ConvertTo-Json -Compress -Depth 3))
} catch { }

# 4. face-service: tanpa ini, peserta baru tersimpan tanpa face_embedding
$embed = StatusHttp 'http://127.0.0.1:5001/'
Hasil ($embed -eq 200) 'face-service :5001' "mengembalikan $embed (harus 200). Kalau mati, foto peserta tersimpan tetapi face_embedding tetap NULL."

# 5. Kamera: hanya alamatnya yang dibaca dari .env, tanpa kredensial
$hikHost = ''
foreach ($baris in (Get-Content '.env' -ErrorAction SilentlyContinue)) {
    if ($baris -match '^\s*HIK_HOST\s*=\s*(.+)$') { $hikHost = $matches[1].Trim().Trim('"').Trim("'") }
}
if (-not $hikHost) {
    Hasil $false 'HIK_HOST di .env' 'kosong. Isi dengan alamat IP kamera.'
} else {
    $target = $hikHost -replace '^https?://', '' -replace '/.*$', '' -replace ':80$', ''
    $kabel = Test-NetConnection -ComputerName $target -Port 80 -WarningAction SilentlyContinue
    $kameraHidup = [bool]($kabel -and $kabel.TcpTestSucceeded)
    Hasil $kameraHidup ('Kamera ' + $target + ' port 80') $(if ($kameraHidup) { 'bisa dihubungi dari PC ini' } else { 'tidak bisa dihubungi. Cek kabel, satu segmen jaringan, dan IP kamera.' })
}

# 6. Apakah kamera benar-benar sudah mengirim peristiwa hari ini
$php = "echo DB::table('hikvision_events')->whereDate('created_at', now()->toDateString())->count();"
$peristiwa = (& php artisan tinker "--execute=$php" 2>&1 | Select-Object -Last 1)
if ($peristiwa -match '^\d+$') {
    Hasil ([int]$peristiwa -gt 0) 'Peristiwa kamera hari ini' "$peristiwa peristiwa tersimpan (kalau 0, artinya belum ada satu pun tap masuk)"
} else {
    $pesan = "$peristiwa" -replace '\s+', ' '
    if ($pesan.Length -gt 120) { $pesan = $pesan.Substring(0, 120) + '...' }
    Hasil $false 'Peristiwa kamera hari ini' "tidak bisa dibaca: $pesan"
}

# 7. Penjadwalan otomatis
foreach ($tugas in 'Absensi-Server', 'Absensi-AlpaOtomatis', 'Absensi-PruneLogs') {
    $ada = Get-ScheduledTask -TaskName $tugas -ErrorAction SilentlyContinue
    Hasil ([bool]$ada) "Tugas harian $tugas" $(if ($ada) { 'terdaftar' } else { 'belum dibuat. Jalankan daftar-otomatis.ps1 (perlu Run as administrator).' })
}

Write-Host '-------------------------'
Write-Host ("Hasil: $baik pemeriksaan beres, $buruk perlu tindakan.")
if ($buruk -eq 0) { Write-Host 'Sistem siap dipakai. Suruh satu orang tap wajahnya, lalu buka dasbor admin dan pastikan namanya muncul.' }
