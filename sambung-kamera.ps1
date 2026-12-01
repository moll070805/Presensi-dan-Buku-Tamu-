# Menyambungkan kamera Hikvision LANGSUNG ke port LAN laptop (tanpa switch/router).
# Aturan pentingnya: port LAN hanya boleh dapat alamat satu segment dengan kamera dan
# TANPA gateway, supaya internet tetap masuk lewat Wi-Fi (hotspot) dan tidak dibelokkan ke kamera.
#   sambung-kamera.ps1               -> set alamat laptop ke <subnet kamera>.20 lalu uji kamera
#   sambung-kamera.ps1 -Pulihkan     -> kembalikan port LAN ke DHCP (keadaan semula di kantor)
#   sambung-kamera.ps1 -AlamatPc 192.168.222.30 -> alamat lain kalau .20 sudah dipakai

param([switch]$Pulihkan, [string]$AlamatPc = '', [string]$Alias = '')

$root = $PSScriptRoot
Set-Location $root

function StatusAdmin {
    $identitas = [Security.Principal.WindowsIdentity]::GetCurrent()
    ([Security.Principal.WindowsPrincipal]::new($identitas)
        ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

function TahanJendela {
    if ($Host.Name -eq 'ConsoleHost') { Read-Host 'Tekan Enter untuk menutup jendela ini' | Out-Null }
}

function BacaEnv([string]$key) {
    foreach ($baris in (Get-Content (Join-Path $root '.env') -ErrorAction SilentlyContinue)) {
        if ($baris -match '^\s*#' -or $baris -match '^\s*$') { continue }
        if ($baris -match ('^\s*' + $key + '\s*=\s*(.+)$')) {
            return $matches[1].Trim().Trim('"').Trim("'")
        }
    }
    return ''
}

if (-not (StatusAdmin)) {
    $argumen = @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $PSCommandPath)
    if ($Pulihkan) { $argumen += '-Pulihkan' }
    if ($AlamatPc) { $argumen += @('-AlamatPc', $AlamatPc) }
    if ($Alias) { $argumen += @('-Alias', $Alias) }
    try {
        Start-Process -FilePath 'powershell.exe' -ArgumentList $argumen -WorkingDirectory $root -Verb RunAs
        Write-Host 'Jendela administrator dibuka sendiri. Lanjutkan di jendela itu.'
    } catch {
        Write-Host ('GAGAL membuka jendela administrator: ' + $_.Exception.Message)
    }
    TahanJendela
    exit 0
}

$hik = BacaEnv 'HIK_HOST'
if (-not $hik) { Write-Host 'HIK_HOST di .env kosong. Tidak ada alamat kamera yang bisa dipakai.'; TahanJendela; exit 1 }
$prefix = ($hik -replace '\.\d+$', '')

if (-not $Alias) {
    $kabel = @(Get-NetAdapter | Where-Object {
        $_.MediaConnectionState -eq 'Connected' -and $_.PhysicalMediaType -eq '802.3' -and
        $_.InterfaceDescription -notmatch 'VMware|Virtual'
    })
    if ($kabel.Count -ne 1) {
        Write-Host 'Port LAN yang tercolok tidak tunggal. Daftar adapter:'
        $kabel | ForEach-Object { Write-Host ('  ' + $_.Name + '  (' + $_.InterfaceDescription + ')') }
        Write-Host 'Jalankan ulang dengan -Alias "NamaPort".'
        TahanJendela
        exit 1
    }
    $Alias = $kabel[0].Name
}

if ($Pulihkan) {
    netsh interface ip set address name="$Alias" dhcp | Out-Null
    netsh interface ip set dns name="$Alias" dhcp | Out-Null
    Write-Host ('Port LAN "' + $Alias + '" dikembalikan ke DHCP. Colok lagi ke switch kantor supaya dapat alamat kantor.')
    TahanJendela
    exit 0
}

if (-not $AlamatPc) { $AlamatPc = $prefix + '.20' }
if ($AlamatPc -eq $hik) { Write-Host 'Alamat PC sama persis dengan alamat kamera. Pilih angka terakhir lain.'; TahanJendela; exit 1 }

$cadangan = Join-Path $root ('ip-lan-sebelum-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.txt')
@(
    'Dibuat: ' + (Get-Date),
    'Untuk memulihkan keadaan semula jalankan: powershell -File sambung-kamera.ps1 -Pulihkan',
    ''
) + (netsh interface ip show config name="$Alias") | Set-Content -Encoding UTF8 $cadangan
Write-Host ('Keadaan sebelum diubah dicatat di: ' + $cadangan)

netsh interface ip set address name="$Alias" static $AlamatPc 255.255.255.0 | Out-Null
netsh interface ip set dns name="$Alias" dhcp | Out-Null
Write-Host ('Port LAN "' + $Alias + '" sekarang ' + $AlamatPc + '/24, tanpa gateway.')
Start-Sleep -Seconds 3

Write-Host ''
Write-Host '--- Rute default (harus tetap milik Wi-Fi, bukan port LAN)'
Get-NetRoute -DestinationPrefix '0.0.0.0/0' -ErrorAction SilentlyContinue |
    Select-Object InterfaceAlias, NextHop, RouteMetric | Format-Table -AutoSize

Write-Host '--- Uji kamera ' + $hik + ' port 80'
$konek = Test-NetConnection -ComputerName $hik -Port 80 -WarningAction SilentlyContinue
if ($konek.TcpTestSucceeded) {
    $tetangga = Get-NetNeighbor -IPAddress $hik -ErrorAction SilentlyContinue | Select-Object -First 1
    Write-Host ('[OK] Kamera menjawab. MAC ' + [string]$tetangga.LinkLayerAddress)
} else {
    Write-Host '[BELUM] Kamera tidak menjawab. Tiga kemungkinan:'
    Write-Host '  1) Kamera belum genap 60 detik sejak dicolok listriknya, tunggu lalu ulangi.'
    Write-Host '  2) Alamat kamera bukan ' + $hik + '. Buka SADP (C:\Program Files (x86)\SADP) dan lihat alamat aslinya.'
    Write-Host '  3) Kamera minta PoE: port LAN laptop tidak memberi listrik, jadi adaptor 12V-nya wajib terpasang.'
}

$namaWifi = (Get-NetAdapter | Where-Object { $_.Name -like 'Wi-Fi*' } | Select-Object -First 1).Name
$wifi = $null
if ($namaWifi) {
    $wifi = (Get-NetIPAddress -InterfaceAlias $namaWifi -AddressFamily IPv4 -PrefixOrigin Dhcp -ErrorAction SilentlyContinue |
        Select-Object -First 1).IPAddress
}

Write-Host ''
Write-Host '--- Langkah berikutnya (urut)'
Write-Host ('  1. sistem.bat menu 5  (firewall; profil "Unidentified network" di port LAN masih Public)')
Write-Host '  2. sistem.bat menu 1  (nyalakan Laravel + FastAPI)'
Write-Host ('  3. sistem.bat menu 4  (arah-kamera). Alamat tujuan yang akan dikirim: http://' + $AlamatPc + ':8001/py/camera/hik-event')
Write-Host '  4. Suruh satu orang tap wajah, cek halaman dasbor admin.'
if ($wifi) {
    Write-Host ''
    Write-Host ('HP yang satu hotspot bisa membuka: http://' + $wifi + ':8000/ (alamat ini berubah kalau Wi-Fi berpindah jaringan)')
} else {
    Write-Host ''
    Write-Host 'Wi-Fi belum dapat alamat dari hotspot. Sambungkan dulu ke hotspot HP, lalu jalankan skrip ini lagi.'
}
TahanJendela
