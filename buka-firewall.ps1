# Membuka Windows Firewall supaya PC lain dan kamera bisa menghubungi PC ini,
# serta menyetel profil jaringan ke Private (Public memblokir semua koneksi masuk).
# Perlu "Run as administrator". Pasang: buka-firewall.ps1 ; Batalkan: buka-firewall.ps1 -Hapus
param([switch]$Hapus)

$namaAturan = @('Absensi-8000', 'Absensi-8001')

$identitas = [Security.Principal.WindowsIdentity]::GetCurrent()
$perluAdmin = [Security.Principal.WindowsPrincipal]::new($identitas)
if (-not $perluAdmin.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    Write-Host 'Perlu hak administrator. Klik kanan sistem.bat -> Run as administrator, lalu pilih angka 5.'
    exit 1
}

if ($Hapus) {
    Remove-NetFirewallRule -DisplayName $namaAturan -ErrorAction SilentlyContinue
    Write-Host 'Aturan Absensi-8000 dan Absensi-8001 dihapus. Koneksi masuk ke dua port itu diblokir lagi.'
    exit 0
}

Write-Host '--- Sebelum ---'
Get-NetConnectionProfile | Select-Object Name, InterfaceAlias, NetworkCategory | Format-Table -AutoSize

foreach ($a in $namaAturan) {
    Remove-NetFirewallRule -DisplayName $a -ErrorAction SilentlyContinue
}

# Port 8000 = halaman web, 8001 = pintu tempat kamera mengirim peristiwa absensi.
New-NetFirewallRule -DisplayName 'Absensi-8000' -Direction Inbound -Action Allow -Protocol TCP -LocalPort 8000 `
    -Profile Any | Out-Null
New-NetFirewallRule -DisplayName 'Absensi-8001' -Direction Inbound -Action Allow -Protocol TCP -LocalPort 8001 `
    -Profile Any | Out-Null
Write-Host 'Aturan masuk untuk TCP 8000 dan 8001 dibuat.'

# Profil Private lebih benar untuk jaringan kantor; Public membuat Windows menolak hampir semua
# koneksi masuk, termasuk dari kamera.
foreach ($p in (Get-NetConnectionProfile | Where-Object { $_.NetworkCategory -ne 'Private' })) {
    try {
        Set-NetConnectionProfile -InterfaceAlias $p.InterfaceAlias -NetworkCategory Private
        Write-Host ('Profil "' + $p.Name + '" (' + $p.InterfaceAlias + ') diubah ke Private.')
    } catch {
        Write-Host ('GAGAL mengubah ' + $p.InterfaceAlias + ': ' + $_.Exception.Message)
    }
}

Write-Host '--- Sesudah ---'
Get-NetConnectionProfile | Select-Object Name, InterfaceAlias, NetworkCategory | Format-Table -AutoSize
foreach ($a in $namaAturan) {
    $r = @(Get-NetFirewallRule -DisplayName $a -ErrorAction SilentlyContinue)
    if ($r.Count -eq 0) {
        Write-Host ($a + ' : TIDAK ADA')
        continue
    }
    # Enabled/Action adalah enum, jadi harus diubah ke teks dulu sebelum digabung dengan string.
    Write-Host ($a + ' : aktif=' + [string]$r[0].Enabled + ' | tindakan=' + [string]$r[0].Action + ' | profil=' + [string]$r[0].Profile)
}
Write-Host ''
Write-Host 'Uji dari PC lain: http://<alamat-pc-ini>:8000/ (halaman pilihan Absensi / Buku Tamu). Kalau masih gagal, yang salah bukan firewall lagi, melainkan Laravel yang mendengar di 127.0.0.1 (pakai sistem.bat pilihan 1, bukan composer dev).'
