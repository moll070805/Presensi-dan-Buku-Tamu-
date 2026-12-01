@echo off
REM cek-hik-live.bat [PESERTA_ID] [NIM] — cek absen Hikvision sekali-klik.
REM Tanpa argumen: enroll SEMUA peserta aktif sekali jalan.
REM Contoh semua: cek-hik-live.bat
REM Contoh satu orang: cek-hik-live.bat 12 MG2023573010034
cd /d "%~dp0"
set PID=%1
set NIM=%2
set IP_TERM=192.168.100.10
for /f "tokens=1* delims==" %%A in ('findstr /b "LARAVEL_URL=" .env') do set %%A=%%B
if "%LARAVEL_URL%"=="" set LARAVEL_URL=http://127.0.0.1:8000/api
set PY=http://127.0.0.1:8001

echo [1/7] Ping terminal %IP_TERM% ...
ping -n 2 %IP_TERM% | findstr /i "TTL=" >nul
if errorlevel 1 (
  echo GAGAL: terminal tak terjangkau. Cek kabel LAN, switch sama, IP satu subnet 192.168.100.x.
  pause
  exit /b 1
)
echo OK: terminal terjangkau.

echo [2/7] Cek service :8000 dan :8001 ...
netstat -ano | findstr :8000 | findstr LISTENING >nul
if errorlevel 1 (
  echo Port 8000 kosong, nyalakan Laravel di window baru ...
  start "laravel-live" php artisan serve --host=0.0.0.0 --port=8000
  timeout /t 6 >nul
)
netstat -ano | findstr :8001 | findstr LISTENING >nul
if errorlevel 1 (
  echo Port 8001 kosong, nyalakan Python API di window baru ...
  if "%FACE_MODEL%"=="" set FACE_MODEL=dummy
  start "python-live" /min python -m uvicorn python_api.main:app --host 0.0.0.0 --port 8001
  timeout /t 6 >nul
)
echo Cek bind LAN (wajib 0.0.0.0 agar terminal .10 bisa connect) ...
netstat -ano | findstr "0.0.0.0:8000" | findstr LISTENING >nul
if errorlevel 1 echo PERINGATAN: :8000 tidak bind 0.0.0.0 - cuma 127.0.0.1. Tutup window laravel lalu jalankan:
if errorlevel 1 echo   php artisan serve --host=0.0.0.0 --port=8000
netstat -ano | findstr "0.0.0.0:8001" | findstr LISTENING >nul
if errorlevel 1 echo PERINGATAN: :8001 tidak bind 0.0.0.0 - cuma 127.0.0.1. Terminal TAK BISA kirim tap.
if errorlevel 1 echo Tutup window python-live lalu jalankan:
if errorlevel 1 echo   python -m uvicorn python_api.main:app --host 0.0.0.0 --port 8001
if errorlevel 1 pause
if errorlevel 1 exit /b 1
echo OK: service bind 0.0.0.0.

echo [3/7] Login admin + cek status ...
set TOKEN=
del "%TEMP%\hik_token.txt" 2>nul
powershell -NoProfile -ExecutionPolicy Bypass -File login-hik.ps1 -Base "%LARAVEL_URL%"
if not exist "%TEMP%\hik_token.txt" (
  echo GAGAL: login admin gagal. Cek :8000 jalan dan seeder sudah dijalankan.
  pause
  exit /b 1
)
set /p TOKEN=<%TEMP%\hik_token.txt
if "%TOKEN%"=="" (
  echo GAGAL: login admin gagal. Cek :8000 jalan dan seeder sudah dijalankan.
  pause
  exit /b 1
)
echo --- hik-status:
curl.exe -s -H "Authorization: Bearer %TOKEN%" %PY%/py/camera/hik-status
echo.
echo Harap: configured true + ok true. Jika HIK_HOST kosong, isi .env lalu restart service.

if "%PID%"=="" goto ENROLL_ALL

echo [4/7] Enroll satu peserta (mode tunggal; tanpa argumen = semua) ...
echo %NIM%| findstr /i /b "MG TM PG" >nul
if errorlevel 1 set NIM=MG%NIM%
if "%NIM%"=="" (
  echo Pakai PID=%PID%
  curl.exe -s -X POST %LARAVEL_URL%/admin/peserta/%PID%/enroll -H "Authorization: Bearer %TOKEN%"
  echo.
  goto STEP5
)
powershell -NoProfile -ExecutionPolicy Bypass -File resolve-hik.ps1 -Nim "%NIM%" -Py "%PY%"
if exist "%TEMP%\hik_pid.txt" set /p PID=<%TEMP%\hik_pid.txt
if exist "%TEMP%\hik_pid.txt" del "%TEMP%\hik_pid.txt" 2>nul
echo Pakai PID=%PID% NIM=%NIM%
curl.exe -s -X POST %LARAVEL_URL%/admin/peserta/%PID%/enroll -H "Authorization: Bearer %TOKEN%"
echo.
echo Gagal PESERTA_NOT_FOUND = PID tak ada di DB (daftar dulu di /registrasi lalu Verify di /admin/peserta).
echo Gagal NO_PHOTO = peserta belum punya foto. HIK_SYNC_FAILED = terminal putus.
goto STEP5

:ENROLL_ALL
echo [4/7] Enroll SEMUA peserta aktif (auto-enroll sudah jalan saat registrasi/verify; ini kirim ulang yang kurang) ...
powershell -NoProfile -ExecutionPolicy Bypass -File enroll-semua-hik.ps1 -Base "%LARAVEL_URL%"
echo.
echo Gagal NO_PHOTO = peserta belum punya foto (upload di /admin/peserta dulu). HIK_SYNC_FAILED = terminal putus.

:STEP5
echo [5/7] Cek kesiapan tap (read-only, tanpa tulis DB) ...
echo Bat ini TIDAK menulis presensi. Absen hanya dari tap wajah asli di terminal.

echo [6/7] Presensi hari ini (read-only):
curl.exe -s -H "Authorization: Bearer %TOKEN%" "%LARAVEL_URL%/admin/presensi/today"
echo.

echo [7/7] Set push-event terminal ke laptop ini ...
python set-push-hik.py
echo Selesai. Tap wajah asli di terminal, lalu cek /admin/perangkat (Online + log baru).
del "%TEMP%\hik_token.txt" 2>nul
pause
