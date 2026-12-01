@echo off
REM live-hik.bat — nyalakan :8000 + :8001 bind 0.0.0.0 sekali-klik.
REM Lanjut manual: python .\set-push-hik.py  lalu  .\cek-hik-live.bat
cd /d "%~dp0"
set IP_TERM=192.168.100.10

echo [1/3] Ping terminal %IP_TERM% ...
ping -n 2 %IP_TERM% | findstr /i "TTL=" >nul
if errorlevel 1 (
  echo PERINGATAN: terminal tak terjangkau - wajar bila kamera di kantor.
  echo Lanjut nyalakan service; besok pastikan TTL= sebelum tap wajah.
) else (
  echo OK: terminal terjangkau.
)

echo [2/3] Nyalakan service :8000 dan :8001 bind 0.0.0.0 ...
netstat -ano | findstr :8000 | findstr LISTENING >nul
if errorlevel 1 (
  echo Port 8000 kosong, nyalakan Laravel ...
  start "laravel-live" php artisan serve --host=0.0.0.0 --port=8000
) else (
  echo Port 8000 sudah LISTENING.
)
netstat -ano | findstr :8001 | findstr LISTENING >nul
if errorlevel 1 (
  echo Port 8001 kosong, nyalakan Python API ...
  if "%FACE_MODEL%"=="" set FACE_MODEL=dummy
  start "python-live" /min python -m uvicorn python_api.main:app --host 0.0.0.0 --port 8001
) else (
  echo Port 8001 sudah LISTENING.
)

echo [3/3] Tunggu health service ...
set /a TRY=0
:WAITLOOP
set /a TRY+=1
curl.exe -s -o nul http://127.0.0.1:8000/api/auth/login --max-time 2 >nul 2>&1
curl.exe -s http://127.0.0.1:8001/py/health --max-time 2 | findstr /i "ok" >nul
if not errorlevel 1 goto HEALTHY
if %TRY% GEQ 10 goto TIMEOUTWARN
timeout /t 2 >nul
goto WAITLOOP
:TIMEOUTWARN
echo PERINGATAN: :8001 belum jawab /py/health setelah ~20 detik. Cek window python-live.
goto BINDCHECK
:HEALTHY
echo OK: :8001 jawab health.

:BINDCHECK
netstat -ano | findstr "0.0.0.0:8000" | findstr LISTENING >nul
if errorlevel 1 echo PERINGATAN: :8000 tidak bind 0.0.0.0. Tutup window laravel lalu jalankan: php artisan serve --host=0.0.0.0 --port=8000
netstat -ano | findstr "0.0.0.0:8001" | findstr LISTENING >nul
if errorlevel 1 echo PERINGATAN: :8001 tidak bind 0.0.0.0. Tutup window python-live lalu jalankan: python -m uvicorn python_api.main:app --host 0.0.0.0 --port 8001

echo.
echo Selesai. Lanjut manual - jangan digabung agar IP LAN dicek dulu:
echo   python .\set-push-hik.py
echo   .\cek-hik-live.bat
pause
