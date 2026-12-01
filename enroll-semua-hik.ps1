# Enroll semua peserta aktif ke terminal Hikvision (dipanggil cek-hik-live.bat).
param([string]$Base = "http://127.0.0.1:8000/api")
$tokenFile = Join-Path $env:TEMP "hik_token.txt"
if (-not (Test-Path $tokenFile)) { Write-Host "GAGAL: token tidak ada."; exit 1 }
$token = (Get-Content $tokenFile -Raw).Trim()
$list = (Invoke-RestMethod -Uri "$Base/admin/peserta?status=aktif&limit=200" -Headers @{Authorization = "Bearer $token"} -TimeoutSec 20).data
if (-not $list) { Write-Host "Tidak ada peserta aktif di DB."; exit 0 }
$ok = 0; $fail = 0
foreach ($p in $list) {
  $id = $p.peserta_id; $nm = $p.nama; $eno = $p.employee_no
  try {
    $r = Invoke-RestMethod -Method Post -Uri "$Base/admin/peserta/$id/enroll" -Headers @{Authorization = "Bearer $token"} -TimeoutSec 30
    if ($r.success) { $ok++; Write-Host "OK    [$eno] $nm (id=$id): $($r.message)" }
    else { $fail++; Write-Host "GAGAL [$eno] $nm (id=$id): $($r.message)" }
  } catch { $fail++; Write-Host "GAGAL [$eno] $nm (id=$id): $($_.Exception.Message)" }
}
Write-Host ""
Write-Host "Ringkasan: $ok berhasil, $fail gagal dari $($list.Count) peserta aktif."
