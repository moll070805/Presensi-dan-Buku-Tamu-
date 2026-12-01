# Memasang jalan otomatis: sistem menyala sendiri setiap PC dinyalakan, plus penutup absensi harian.
# Pakai: klik ganda sistem.bat lalu pilih 3  (jendela administrator akan terbuka sendiri)
# Uji sekarang tanpa restart: daftar-otomatis.ps1 -Uji
# Hapus lagi:                daftar-otomatis.ps1 -Hapus

param([switch]$Hapus, [switch]$Uji)

$ErrorActionPreference = 'Stop'
$namaTugas = 'Absensi-Server', 'Absensi-AlpaOtomatis', 'Absensi-PruneLogs'

function StatusAdmin {
    $identitas = [Security.Principal.WindowsIdentity]::GetCurrent()
    ([Security.Principal.WindowsPrincipal]::new($identitas)
        ).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

function TahanJendela {
    if ($Host.Name -eq 'ConsoleHost') { Read-Host 'Tekan Enter untuk menutup jendela ini' | Out-Null }
}

if (-not (StatusAdmin)) {
    $argumen = @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $PSCommandPath)
    if ($Hapus) { $argumen += '-Hapus' }
    if ($Uji) { $argumen += '-Uji' }
    try {
        Start-Process -FilePath 'powershell.exe' -ArgumentList $argumen -WorkingDirectory $PSScriptRoot -Verb RunAs
        Write-Host 'Jendela administrator dibuka. Pilih Yes bila Windows bertanya, lalu hasilnya muncul di jendela itu.'
    } catch {
        Write-Host ('GAGAL membuka jendela administrator: ' + $_.Exception.Message)
        Write-Host 'Jalan lain: klik kanan sistem.bat -> Run as administrator, lalu pilih angka 3.'
    }
    TahanJendela
    exit 0
}

if ($Hapus) {
    foreach ($t in $namaTugas) { Unregister-ScheduledTask -TaskName $t -Confirm:$false -ErrorAction SilentlyContinue }
    Write-Host 'Tugas otomatis dihapus. Sistem masih bisa dinyalakan manual lewat menu 1.'
    TahanJendela
    exit 0
}

if ($Uji) {
    Write-Host 'MENJALANKAN TUGAS Absensi-Server SEKARANG (sama seperti saat PC baru menyala)'
    $t0 = Get-Date
    Start-ScheduledTask -TaskName 'Absensi-Server'
    $akhir = $t0.AddSeconds(150)
    while ((Get-Date) -lt $akhir) {
        if (@(Get-NetTCPConnection -State Listen -LocalPort 8001 -ErrorAction SilentlyContinue).Count -gt 0) { break }
        Start-Sleep -Seconds 2
    }
    $info = Get-ScheduledTaskInfo -TaskName 'Absensi-Server'
    Write-Host ('terakhir=' + $info.LastRunTime + ' | hasil=0x' + ('{0:X}' -f $info.LastTaskResult))
    foreach ($p in 8000, 8001, 5001) {
        $hidup = @(Get-NetTCPConnection -State Listen -LocalPort $p -ErrorAction SilentlyContinue).Count -gt 0
        Write-Host ('  port ' + $p + ' : ' + $(if ($hidup) { 'hidup' } else { 'MATI' }))
    }
    if ($info.LastTaskResult -ne 0) {
        Write-Host 'Tugas selesai dengan kode error. Cek storage\logs\sistem.log dan storage\logs\python-api-err.log.'
    }
    TahanJendela
    exit 0
}

$php = (Get-Command php -ErrorAction SilentlyContinue).Source
$python = (Get-Command python -ErrorAction SilentlyContinue).Source
if (-not $php) {
    Write-Host 'php tidak ditemukan di PATH. Masukkan folder PHP ke System PATH (Settings > System > About > Advanced system settings > Environment Variables), lalu ulangi.'
    TahanJendela
    exit 1
}
if (-not $python) {
    Write-Host 'python tidak ditemukan di PATH. Tanpa itu FastAPI (port 8001) tidak bisa disambung oleh kamera. Masukkan folder Python ke System PATH, lalu ulangi.'
    TahanJendela
    exit 1
}

# Tugas dijalankan akun SYSTEM saat PC menyala, sebelum ada yang login. Akun itu punya PATH sendiri
# dan belum tentu sama dengan PATH milik user, jadi folder php/python dikunci sekarang dan disisipkan
# ke PATH di dalam perintah tugas.
$folderPhp = Split-Path -Parent $php
$folderPython = Split-Path -Parent $python
$prefixPath = (@($folderPhp, $folderPython, 'C:\Windows\System32', 'C:\Windows') | Select-Object -Unique) -join ';'

$root = $PSScriptRoot
$mysql = Get-Service -Name 'mysql*' -ErrorAction SilentlyContinue | Select-Object -First 1
Write-Host 'MEMASANG PENJADWALAN OTOMATIS'
if ($mysql) {
    Write-Host ('  [ok ] MySQL terdaftar sebagai service (' + $mysql.Name + ', start type ' + (Get-Service $mysql.Name).StartType + ')')
} else {
    Write-Host '  [!]   MySQL TIDAK terdaftar sebagai service (kelihatan XAMPP/Laragon).'
    Write-Host '        Tanpa service, tiap PC menyala sistem otomatis tapi database mati, jadi semua halaman error.'
    Write-Host '        Supaya benar-benar jalan sendiri: daftarkan mysqld.exe sebagai service (tipe Automatic),'
    Write-Host '        atau aktifkan tombol Service di XAMPP Control Panel. Setelah itu ulangi menu 3 ini.'
}

function Daftar([string]$nama, $pemicu, [string]$perintah, [string]$argumen, [string]$keterangan) {
    $aksi = New-ScheduledTaskAction -Execute $perintah -Argument $argumen -WorkingDirectory $root
    $pengaturan = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries `
        -StartWhenAvailable -MultipleInstances IgnoreNew -ExecutionTimeLimit ([TimeSpan]::Zero)
    try {
        # Akun SYSTEM sudah berjalan dengan hak penuh, jadi RunLevel tidak perlu diset.
        Register-ScheduledTask -TaskName $nama -Action $aksi -Trigger $pemicu -Settings $pengaturan `
            -Description $keterangan -User 'SYSTEM' -Force | Out-Null
        Write-Host ('  [pasang] ' + $nama + ' - ' + $keterangan)
    } catch {
        Write-Host ('  [GAGAL] ' + $nama + ': ' + $_.Exception.Message)
    }
}

$skripServer = "& { `$env:PATH='" + $prefixPath + ";'+`$env:PATH; & '" + (Join-Path $root 'mulai-sistem.ps1') + "' }"
$argumenServer = '-NoProfile -ExecutionPolicy Bypass -Command "' + $skripServer + '"'

Daftar 'Absensi-Server' (New-ScheduledTaskTrigger -AtStartup) 'powershell.exe' $argumenServer `
    'Menyalakan Laravel, FastAPI, dan face-service tiap PC menyala, tanpa perlu login.'
Daftar 'Absensi-AlpaOtomatis' (New-ScheduledTaskTrigger -Daily -At '17:30') $php 'artisan alpa:otomatis' `
    'Menutup absensi harian dan menetapkan alpa bagi yang tidak tap keluar.'
Daftar 'Absensi-PruneLogs' (New-ScheduledTaskTrigger -Weekly -DaysOfWeek Sunday -At '03:00') $php 'artisan logs:prune' `
    'Membuang peristiwa kamera lama sesuai hari simpan di pengaturan.'

Write-Host ''
Write-Host 'MEMERIKSA HASIL PASANGAN'
$semuaBaik = $true
foreach ($t in $namaTugas) {
    $x = Get-ScheduledTask -TaskName $t -ErrorAction SilentlyContinue
    if (-not $x) { $semuaBaik = $false; Write-Host ('  [GAGAL] ' + $t + ' tidak terdaftar.'); continue }
    $info = Get-ScheduledTaskInfo -TaskName $t
    Write-Host ('  [ok ] ' + $t + ' | status=' + $x.State + ' | berikutnya=' + $info.NextRunTime)
}
if ($semuaBaik) {
    Write-Host ''
    Write-Host 'Terpasang. Kalau mau memastikan sekarang tanpa menyalakan ulang PC:'
    Write-Host '  powershell -NoProfile -ExecutionPolicy Bypass -File daftar-otomatis.ps1 -Uji'
}
TahanJendela
