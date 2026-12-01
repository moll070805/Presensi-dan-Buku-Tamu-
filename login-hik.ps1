# Login admin Laravel, simpan token ke %TEMP%\hik_token.txt (dipanggil cek-hik-live.bat).
param([string]$Base = "http://127.0.0.1:8000/api")
try {
  $r = Invoke-RestMethod -Method Post -Uri "$Base/auth/login" -ContentType "application/json" -Body '{"username":"admin","password":"password123"}' -TimeoutSec 15
  $r.data.access_token | Out-File -Encoding ascii (Join-Path $env:TEMP "hik_token.txt")
} catch { Write-Host "LOGIN GAGAL: $($_.Exception.Message)"; exit 1 }
