# Mengarahkan kamera Hikvision supaya mengirim peristiwa absensi ke PC ini.
# Membaca alamat kamera dari .env (hanya HIK_HOST, tanpa kredensial), lalu menjalankan set-push-hik.py
# Pakai: powershell -NoProfile -ExecutionPolicy Bypass -File arah-kamera.ps1

Set-Location $PSScriptRoot

$hikHost = ''
foreach ($baris in (Get-Content '.env' -ErrorAction SilentlyContinue)) {
    if ($baris -match '^\s*HIK_HOST\s*=\s*(.+)$') { $hikHost = $matches[1].Trim().Trim('"').Trim("'") }
}

function DaftarIpPc {
    Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
        Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.*' } |
        Sort-Object InterfaceAlias | Select-Object IPAddress, InterfaceAlias
}

function Sekawan([string]$ip, [string]$target) {
    if ($ip -notmatch '^\d+\.\d+\.\d+\.\d+$') { return $false }
    if ($target -notmatch '^\d+\.\d+\.\d+\.\d+$') { return $false }
    return (($ip -replace '\.\d+$', '') -eq ($target -replace '\.\d+$', ''))
}

if (-not $hikHost) { Write-Host 'HIK_HOST di .env masih kosong. Isi dulu alamat IP kamera.'; exit 1 }

$kandidat = @(DaftarIpPc)
if ($kandidat.Count -eq 0) { Write-Host 'Alamat LAN PC ini tidak ketemu. Colok kabel LAN dulu.'; exit 1 }

# Kalau hanya satu alamat PC yang satu segment dengan kamera, itu jawabannya. Kalau tidak,
# atau kalau ada lebih dari satu, biarkan yang memilih.
$sesama = @($kandidat | Where-Object { Sekawan $_.IPAddress $hikHost })
$ipLan = $null
if ($sesama.Count -eq 1) {
    $ipLan = $sesama[0].IPAddress
} else {
    Write-Host ('Kamera  : ' + $hikHost)
    Write-Host 'Alamat PC yang tersedia:'
    for ($i = 0; $i -lt $kandidat.Count; $i++) {
        $cat = ''
        if (Sekawan $kandidat[$i].IPAddress $hikHost) { $cat = '   <- satu segment dengan kamera' }
        Write-Host ('  [' + ($i + 1) + '] ' + $kandidat[$i].IPAddress + '  (' + $kandidat[$i].InterfaceAlias + ')' + $cat)
    }
    $nomor = Read-Host 'Nomor alamat PC yang akan dipakai kamera'
    if ($nomor -notmatch '^\d+$' -or [int]$nomor -lt 1 -or [int]$nomor -gt $kandidat.Count) {
        Write-Host 'Nomor tidak ada dalam daftar. Dibatalkan.'; exit 1
    }
    $ipLan = $kandidat[[int]$nomor - 1].IPAddress
}

$pilihAlias = (@($kandidat | Where-Object { $_.IPAddress -eq $ipLan })[0]).InterfaceAlias
$alamatSaran = ($hikHost -replace '\.\d+$', '.20')

Write-Host ('Kamera  : ' + $hikHost)
Write-Host ('PC ini  : ' + $ipLan + '  (' + $pilihAlias + ')')
Write-Host ('Tujuan  : http://' + $ipLan + ':8001/py/camera/hik-event')

# Kamera hanya bisa disentuh, dan hanya bisa mengirim balik, kalau PC satu segment dengan kamera.
if (-not (Sekawan $ipLan $hikHost)) {
    Write-Host ''
    Write-Host ('BEDA SEGMENT. Kamera di ' + $hikHost + ', PC ini di ' + $ipLan + '. Kamera tidak akan tersentuh, dan alamat ini juga tidak akan bisa dipakai kamera untuk mengirim absensi.')
    Write-Host ('Perbaiki lewat cmd Administrator, lalu jalankan menu 4 lagi:')
    Write-Host ('  netsh interface ip set address "' + $pilihAlias + '" static ' + $alamatSaran + ' 255.255.255.0')
    exit 1
}

$kabel = Test-NetConnection -ComputerName $hikHost -Port 80 -WarningAction SilentlyContinue
if (-not $kabel.TcpTestSucceeded) {
    Write-Host ''
    Write-Host ('Kamera ' + $hikHost + ' port 80 tidak menjawab, padahal segment sudah benar. Sisanya cuma tiga: kamera belum selesai hidup (tunggu 60 detik dari colok listrik), kabel masuk ke port switch yang salah, atau alamat kamera bukan ' + $hikHost + ' (coba alamat pabrik 192.168.1.64).')
    exit 1
}

$pilih = Read-Host 'Kirim pengaturan ke kamera? (y/N)'
if ($pilih -notmatch '^[Yy]') { Write-Host 'Dibatalkan.'; exit 0 }

& python set-push-hik.py $ipLan
Write-Host ''
Write-Host 'Yang harus terlihat di baris terakhir: VERIFY: OK. Kalau MISMATCH, ulangi setelah kamera hidup dan satu segmen jaringan.'
