# Menyalakan sistem absensi di PC kantor.
# Pakai: powershell -NoProfile -ExecutionPolicy Bypass -File mulai-sistem.ps1
# Atau klik ganda sistem.bat lalu pilih 1.

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

$folderLog = Join-Path $PSScriptRoot 'storage\logs'
if (-not (Test-Path $folderLog)) { New-Item -ItemType Directory -Path $folderLog -Force | Out-Null }
$fileLog = Join-Path $folderLog 'sistem.log'

function Tulis([string]$pesan) {
    $baris = '{0}  {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $pesan
    Write-Host $baris
    Add-Content -Path $fileLog -Value $baris
}

function PortHidup([int]$port) {
    (Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue | Measure-Object).Count -gt 0
}

# Menunggu sampai port benar-benar membuka. FastAPI butuh belasan detik karena memuat pustaka.
function TungguPort([int]$port, [int]$detik) {
    $akhir = (Get-Date).AddSeconds($detik)
    while ((Get-Date) -lt $akhir) {
        if (PortHidup $port) { return $true }
        Start-Sleep -Seconds 1
    }
    return $false
}

function Jalankan([string]$program, [string]$argumen, [string]$namaLog) {
    Start-Process -FilePath $program -ArgumentList $argumen -WorkingDirectory $PSScriptRoot -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $folderLog ($namaLog + '-out.log')) `
        -RedirectStandardError (Join-Path $folderLog ($namaLog + '-err.log'))
}

# Satu PC bisa punya beberapa kartu jaringan aktif (Wi-Fi + Ethernet + VMware). Yang dibutuhkan
# kamera adalah alamat yang satu segment dengan alamat kamera, jadi itu yang diprioritaskan.
function DaftarIpPc {
    Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
        Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.*' } |
        Sort-Object InterfaceAlias | Select-Object -ExpandProperty IPAddress
}

function BacaHikHost {
    foreach ($baris in (Get-Content (Join-Path $PSScriptRoot '.env') -ErrorAction SilentlyContinue)) {
        if ($baris -match '^\s*HIK_HOST\s*=\s*(.+)$') { return $matches[1].Trim().Trim('"').Trim("'") }
    }
    return ''
}

function Sekawan([string]$ip, [string]$target) {
    if ($ip -notmatch '^\d+\.\d+\.\d+\.\d+$') { return $false }
    if ($target -notmatch '^\d+\.\d+\.\d+\.\d+$') { return $false }
    return (($ip -replace '\.\d+$', '') -eq ($target -replace '\.\d+$', ''))
}

function IpLokalan([string]$target) {
    $semua = @(DaftarIpPc)
    if ($target) {
        $sesama = @($semua | Where-Object { Sekawan $_ $target })
        if ($sesama.Count -gt 0) { return $sesama[0] }
    }
    $berGateway = @(Get-NetIPConfiguration -ErrorAction SilentlyContinue |
        Where-Object { $_.IPv4DefaultGateway -and $_.IPv4Address.IPAddress -notlike '169.*' } |
        Select-Object -ExpandProperty IPv4Address | Select-Object -ExpandProperty IPAddress)
    if ($berGateway.Count -gt 0) { return $berGateway[0] }
    if ($semua.Count -gt 0) { return $semua[0] }
    return $null
}

# --- 1. MySQL ---
$mysql = Get-Service -Name 'mysql*' -ErrorAction SilentlyContinue | Select-Object -First 1
if ($mysql) {
    if ($mysql.Status -ne 'Running') {
        Tulis("MySQL $($mysql.ServiceName) sedang $($mysql.Status), mencoba start (perlu Run as administrator)...")
        try { Start-Service $mysql.ServiceName } catch { Tulis('GAGAL start MySQL: ' + $_.Exception.Message) }
    }
    Tulis('MySQL : ' + (Get-Service $mysql.ServiceName).Status)
} elseif (PortHidup 3306) {
    Tulis('MySQL : hidup, tetapi tidak terdaftar sebagai service (XAMPP/Laragon). Nyalakan panelnya lebih dulu tiap PC menyala.')
} else {
    Tulis('GAGAL: MySQL tidak ditemukan sebagai service dan port 3306 tidak hidup. Instal MySQL 8 sebagai Windows service (lihat INSTALL-PC-KANTOR.md).')
}

# --- 2. Jam mesin, karena status hadir dan terlambat dihitung dari sini ---
# Cek ini hanya laporan. Kalau gagal (misalnya database belum hidup saat PC baru menyala),
# layanan harus tetap jalan, jadi dibungkus try/catch.
try {
    $zonaWindows = [System.TimeZoneInfo]::Local.Id
    $selisihUtc = [System.TimeZoneInfo]::Local.BaseUtcOffset.ToString()
    $kueriZona = "echo config('app.timezone') . '|' . now()->toDateTimeString();"
    $hasilZona = ((& php artisan tinker "--execute=$kueriZona" 2>&1) | Out-String).Trim()
    Write-Host ('Jam aplikasi: ' + $hasilZona + ' (Windows: ' + $zonaWindows + ', UTC' + $selisihUtc + ')')
    if ($hasilZona -notlike 'Asia*') {
        Tulis("PERINGATAN: zona waktu aplikasi = $hasilZona. Harus Asia/Makassar atau Asia/Jakarta sesuai tempat magang (kunci APP_TIMEZONE di .env).")
    } else {
        Tulis('Zona waktu aplikasi sudah Asia. Pastikan zona Windows sama, supaya jam yang tampil di layar sama dengan jam yang tersimpan.')
    }
} catch {
    Tulis('Lewati cek jam aplikasi (gagal membaca Laravel): ' + $_.Exception.Message)
}

# --- 3. Laravel, di 0.0.0.0 supaya PC lain di kantor bisa membuka ---
if (PortHidup 8000) {
    $siapa = (Get-NetTCPConnection -State Listen -LocalPort 8000 -ErrorAction SilentlyContinue | Select-Object -First 1).LocalAddress
    Tulis("Laravel :8000 sudah jalan (mendengar di $siapa).")
    if ($siapa -eq '127.0.0.1') {
        Tulis('CATATAN: yang sekarang berjalan tidak bisa dibuka dari PC lain. Hentikan dulu lewat sistem.bat pilihan 2, lalu nyalakan lagi.')
    }
} else {
    Jalankan 'php' 'artisan serve --host=0.0.0.0 --port=8000' 'laravel'
    Tulis($(if (TungguPort 8000 30) { 'Laravel :8000 dinyalakan (0.0.0.0).' } else { 'GAGAL: Laravel tidak membuka port 8000. Lihat storage\logs\laravel-err.log' }))
}

# --- 4. FastAPI di 0.0.0.0:8001, pintu tempat kamera mengirim peristiwa ---
if (PortHidup 8001) {
    Tulis('FastAPI :8001 sudah jalan.')
} else {
    # Samakan dengan python-api.bat: wajah dicocokkan di kamera, jadi layanan berat tidak perlu dimuat.
    if (-not $env:FACE_MODEL) { $env:FACE_MODEL = 'dummy'; Tulis('FACE_MODEL belum diset, dipakai dummy (sama seperti python-api.bat).') }
    Jalankan 'python' '-m uvicorn python_api.main:app --host 0.0.0.0 --port 8001' 'python-api'
    Tulis($(if (TungguPort 8001 60) { 'FastAPI :8001 dinyalakan.' } else { 'GAGAL: FastAPI tidak membuka port 8001. Lihat storage\logs\python-api-err.log' }))
}

# --- 4b. face-service di 127.0.0.1:5001, tempat Laravel mengambil embedding saat peserta disimpan ---
# Tanpa ini, foto tersimpan tetapi kolom face_embedding tetap NULL (PesertaService::extractEmbedding).
if (PortHidup 5001) {
    Tulis('face-service :5001 sudah jalan.')
} else {
    Jalankan 'python' 'face-service.py' 'face-service'
    Tulis($(if (TungguPort 5001 90) { 'face-service :5001 dinyalakan.' } else { 'GAGAL: face-service tidak membuka port 5001. Lihat storage\logs\face-service-err.log' }))
}

# --- 5. Kesehatan layanan ---
try {
    $kesehatan = Invoke-RestMethod 'http://127.0.0.1:8001/py/health' -TimeoutSec 15
    Tulis('/py/health menjawab: ' + ($kesehatan | ConvertTo-Json -Compress -Depth 3))
} catch {
    Tulis('PERINGATAN: /py/health belum menjawab. ' + $_.Exception.Message)
}

# --- 6. Alamat yang perlu dimasukkan ke kamera ---
$hikHost = BacaHikHost
$ipLan = IpLokalan $hikHost
if ($ipLan) {
    Tulis('Alamat PC ini: http://' + $ipLan + ':8000')
    $sesiSegment = Sekawan $ipLan $hikHost
    if ($hikHost -and (-not $sesiSegment)) {
        $daftar = (@(DaftarIpPc) -join ', ')
        Tulis("PERINGATAN: kamera $hikHost dan PC ini $ipLan beda segment. Kamera tidak akan sampai ke PC. Alamat PC yang tersedia: $daftar. Colok kabel ke jaringan kamera, atau pakai menu 4 dan pilih alamat yang benar.")
    }
    Tulis('Bila kamera belum pernah diarahkan ke PC ini, jalankan: python set-push-hik.py ' + $ipLan)
} else {
    Tulis('PERINGATAN: tidak menemukan alamat LAN. Colok kabel LAN PC ini ke router yang sama dengan kamera.')
}

$ringkasMysql = if ($mysql) { (Get-Service $mysql.ServiceName).Status } elseif (PortHidup 3306) { 'ON (bukan service)' } else { 'OFF' }
Tulis('Ringkas: MySQL=' + $ringkasMysql + ' Laravel=' + $(if (PortHidup 8000) { 'ON' } else { 'OFF' }) + ' FastAPI=' + $(if (PortHidup 8001) { 'ON' } else { 'OFF' }) + ' FaceService=' + $(if (PortHidup 5001) { 'ON' } else { 'OFF' }))
