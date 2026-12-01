# Mematikan Laravel (:8000), FastAPI (:8001) dan face-service (:5001). MySQL tidak disentuh.
# Pakai: powershell -NoProfile -ExecutionPolicy Bypass -File hentikan-sistem.ps1

Set-Location $PSScriptRoot

foreach ($port in 8000, 8001, 5001) {
    $proses = Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue |
        Select-Object -ExpandProperty OwningProcess -Unique
    if (-not $proses) {
        Write-Host "Port $port : tidak ada yang berjalan."
        continue
    }
    foreach ($id in $proses) {
        $nama = (Get-Process -Id $id -ErrorAction SilentlyContinue).ProcessName
        $alasan = ''
        try { Stop-Process -Id $id -Force -ErrorAction Stop } catch { $alasan = $_.Exception.Message }
        Start-Sleep -Milliseconds 800
        $masih = Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue |
            Select-Object -ExpandProperty OwningProcess -Unique
        if ($masih -contains $id) {
            Write-Host "Port $port : PID $id ($nama) MASIH HIDUP, tidak jadi dihentikan."
            if ($alasan) { Write-Host ('        alasan: ' + $alasan) }
            Write-Host '        Proses itu tidak bisa dihentikan dari jendela biasa (dijalankan sebagai Administrator, atau oleh tugas otomatis akun SYSTEM).'
            Write-Host '        Klik kanan sistem.bat -> Run as administrator, lalu pilih angka 2 lagi.'
        } else {
            Write-Host "Port $port : $nama (PID $id) dihentikan."
        }
    }
}

Write-Host 'Selesai. MySQL masih jalan; hentikan lewat services.msc bila memang perlu.'
