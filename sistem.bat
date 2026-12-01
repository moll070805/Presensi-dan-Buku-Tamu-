@echo off
REM Menu sistem absensi. Klik ganda berkas ini di PC kantor.
cd /d "%~dp0"

:menu
echo.
echo  ================= SISTEM ABSENSI =================
echo   1. Nyalakan sekarang   (Laravel + FastAPI + buka halamannya)
echo   2. Matikan             (Laravel + FastAPI)
echo   3. Pasang jalan otomatis tiap PC menyala (perlu administrator)
echo   4. Arahkan kamera ke PC ini
echo   5. Buka firewall (perlu administrator)
echo   0. Keluar
echo  ==================================================
set /p pilih= Pilih angka:

if "%pilih%"=="1" powershell -NoProfile -ExecutionPolicy Bypass -File mulai-sistem.ps1
if "%pilih%"=="1" start "" "http://127.0.0.1:8000/"
if "%pilih%"=="2" powershell -NoProfile -ExecutionPolicy Bypass -File hentikan-sistem.ps1
if "%pilih%"=="3" powershell -NoProfile -ExecutionPolicy Bypass -File daftar-otomatis.ps1
if "%pilih%"=="4" powershell -NoProfile -ExecutionPolicy Bypass -File arah-kamera.ps1
if "%pilih%"=="5" powershell -NoProfile -ExecutionPolicy Bypass -File buka-firewall.ps1
if "%pilih%"=="0" exit /b 0

set pilih=
pause
goto menu
