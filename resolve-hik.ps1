# Resolve employee_no -> peserta id via forwarder Python (dipanggil cek-hik-live.bat mode tunggal).
param([string]$Nim = "", [string]$Py = "http://127.0.0.1:8001")
try {
  $q = [uri]::EscapeDataString($Nim)
  $r = Invoke-RestMethod -Uri "$Py/py/camera/resolve?employee_no=$q" -TimeoutSec 10
  if ($r.data.id) { $r.data.id | Out-File -Encoding ascii (Join-Path $env:TEMP "hik_pid.txt") }
} catch { }
