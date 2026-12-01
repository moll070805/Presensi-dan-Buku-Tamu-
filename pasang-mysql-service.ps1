# Mendaftarkan MySQL yang SEDANG DIPAKAI proyek ini sebagai Windows service, supaya
# "jalan otomatis tiap PC menyala" (sistem.bat menu 3) benar-benar lengkap.
# Aman: skrip ini tidak menyentuh isi database, tidak memindahkan folder data, dan tidak
# menghentikan MySQL yang sedang jalan kecuali kamu memakai -MulaiSekarang.
#   pasang-mysql-service.ps1              -> daftarkan service, baru aktif sesudah PC dinyalakan ulang
#   pasang-mysql-service.ps1 -MulaiSekarang -> minta kamu matikan MySQL lama dulu, lalu service yang jalan
#   pasang-mysql-service.ps1 -Hapus         -> buka lagi service yang tadi dipasang

param([switch]$MulaiSekarang, [switch]$Hapus, [string]$NamaService = 'MySQL84')

$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot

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
    $argumen = @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $PSCommandPath, '-NamaService', $NamaService)
    if ($MulaiSekarang) { $argumen += '-MulaiSekarang' }
    if ($Hapus) { $argumen += '-Hapus' }
    try {
        Start-Process -FilePath 'powershell.exe' -ArgumentList $argumen -WorkingDirectory $root -Verb RunAs
        Write-Host 'Jendela administrator dibuka untuk memasang service MySQL.'
    } catch {
        Write-Host ('GAGAL membuka jendela administrator: ' + $_.Exception.Message)
    }
    TahanJendela
    exit 0
}

if ($Hapus) {
    $lama = Get-Service -Name $NamaService -ErrorAction SilentlyContinue
    if (-not $lama) { Write-Host ('Service ' + $NamaService + ' tidak ada, tidak ada yang perlu dibuka.') }
    else {
        & sc.exe delete $NamaService | Out-Null
        Write-Host ('Service ' + $NamaService + ' dihapus. MySQL kembali dijalankan manual seperti sebelumnya.')
    }
    TahanJendela
    exit 0
}

# --- 1. cari mysqld.exe yang benar-benar dipakai sekarang ---
$mysqld = $null
$pemilik3306 = @(Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction SilentlyContinue |
    Select-Object -ExpandProperty OwningProcess -Unique)
foreach ($id in $pemilik3306) {
    $jalan = (Get-Process -Id $id -ErrorAction SilentlyContinue).Path
    if ($jalan -like '*mysqld.exe') { $mysqld = $jalan; break }
}
if ($mysqld) {
    Write-Host ('MySQL yang memegang port 3306 : ' + $mysqld)
} else {
    Write-Host 'Port 3306 tidak dipegang mysqld yang bisa dibaca. Mencari kandidat dari isi folder data.'
    foreach ($kandidat in (Get-ChildItem 'C:\laragon\bin\mysql\*\bin\mysqld.exe', 'C:\xampp\mysql\bin\mysqld.exe' -ErrorAction SilentlyContinue)) {
        $iniCoba = Join-Path $kandidat.DirectoryName 'my.ini'
        if (Test-Path $iniCoba) {
            $dataDirCoba = ''
            foreach ($baris in (Get-Content $iniCoba)) { if ($baris -match '^\s*datadir\s*=\s*(.+)$') { $dataDirCoba = $matches[1].Trim().Trim('"') } }
            if ($dataDirCoba -and (Test-Path (Join-Path $dataDirCoba 'db_absensi'))) {
                $mysqld = $kandidat.FullName
                Write-Host ('  dipilih: ' + $mysqld + ' (punya db_absensi di ' + $dataDirCoba + ')')
                break
            }
        }
    }
}
if (-not $mysqld) {
    Write-Host 'GAGAL: tidak bisa memastikan mysqld.exe mana yang dipakai. Nyalakan MySQL dulu (panel Laragon), lalu ulangi.'
    TahanJendela
    exit 1
}

$basedir = Split-Path -Parent (Split-Path -Parent $mysqld)
$ini = Join-Path $basedir 'my.ini'
if (-not (Test-Path $ini)) {
    Write-Host ('GAGAL: my.ini tidak ada di ' + $basedir + '. Tanpa berkas itu service bisa memakai folder data yang salah.')
    TahanJendela
    exit 1
}

$dataDir = ''
foreach ($baris in (Get-Content $ini)) { if ($baris -match '^\s*datadir\s*=\s*(.+)$') { $dataDir = $matches[1].Trim().Trim('"') } }
if (-not $dataDir) {
    Write-Host ('GAGAL: my.ini di ' + $basedir + ' tidak menyebut datadir. Berhenti, supaya tidak salah folder data.')
    TahanJendela
    exit 1
}
Write-Host ('my.ini yang akan dipakai    : ' + $ini)
Write-Host ('folder data di dalamnya     : ' + $dataDir)
if (-not (Test-Path (Join-Path $dataDir 'db_absensi'))) {
    Write-Host 'GAGAL: folder data itu tidak memuat db_absensi. Ini bukan MySQL milik proyek. Berhenti.'
    TahanJendela
    exit 1
}

# --- 2. daftarkan service ---
$lama = Get-Service -Name $NamaService -ErrorAction SilentlyContinue
if ($lama) {
    Write-Host ('Service ' + $NamaService + ' sudah ada (' + $lama.Status + '). Tidak dipasang ulang.')
} else {
    & $mysqld --install $NamaService | Out-Null
    $baru = Get-Service -Name $NamaService -ErrorAction SilentlyContinue
    if (-not $baru) {
        Write-Host 'GAGAL: mysqld --install selesai tetapi service tidak muncul. Lihat pesan di atas.'
        TahanJendela
        exit 1
    }
    Write-Host ('Service ' + $NamaService + ' terdaftar.')
}
& sc.exe config $NamaService start= auto | Out-Null
Write-Host ('Tipe start sekarang         : ' + (Get-Service $NamaService).StartType)

# --- 3. aktifkan sekarang atau nanti ---
if (-not $MulaiSekarang) {
    Write-Host ''
    Write-Host 'MySQL yang lama TIDAK dihentikan, jadi tidak ada risiko data. Service baru mulai bekerja'
    Write-Host 'pada penyalaan PC berikutnya. Untuk membuktikan sekarang juga:'
    Write-Host '  1) matikan MySQL lewat panel Laragon (tombol Stop), lalu'
    Write-Host '  2) jalankan lagi skrip ini dengan -MulaiSekarang'
    TahanJendela
    exit 0
}

$pidLama = @(Get-Process -Name mysqld -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Id)
if ($pidLama.Count -gt 0) {
    Write-Host ''
    Write-Host ('Masih ada MySQL manual (PID ' + ($pidLama -join ',') + ') yang memegang port 3306.')
    Write-Host 'Service tidak bisa mulai di atas port yang sama. Matikan yang manual lewat panel Laragon dulu,'
    Write-Host 'lalu jalankan lagi skrip ini dengan -MulaiSekarang. Saya tidak mematikannya dari sini.'
    TahanJendela
    exit 1
}
Start-Service $NamaService
Start-Sleep -Seconds 3
$hidup = @(Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction SilentlyContinue).Count -gt 0
Write-Host ('Setelah Start-Service: status=' + (Get-Service $NamaService).Status + ' | port 3306=' + $(if ($hidup) { 'hidup' } else { 'MATI' }))

# --- 4. cek database yang terlihat oleh service baru, tanpa mencetak apa pun yang rahasia ---
$user = BacaEnv 'DB_USERNAME'
$pass = BacaEnv 'DB_PASSWORD'
$mysqlExe = Join-Path $basedir 'bin\mysql.exe'
if ($hidup -and (Test-Path $mysqlExe) -and $user) {
    $env:MYSQL_PWD = $pass
    try {
        $tabel = & $mysqlExe '-h' '127.0.0.1' '-P' '3306' '-u' $user '-N' '-e' 'select count(*) from information_schema.tables where table_schema="db_absensi";' 2>&1
        Write-Host ('Jumlah tabel di db_absensi lewat service baru: ' + ($tabel -join ' '))
    } finally {
        Remove-Item 'Env:MYSQL_PWD' -ErrorAction SilentlyContinue
    }
}
TahanJendela
