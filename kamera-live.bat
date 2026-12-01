@echo off
REM Nyalakan capture kamera Hikvision terus-menerus (jalan di background).
REM Jalankan file ini sekali setelah kabel LAN kamera tercolok.
cd /d "%~dp0"
start "camera-absen" /min php artisan camera:capture absen --interval=2
echo Capture CAM1 absen dinyalakan di jendela terpisah.
echo Buka dashboard: http://localhost:8000/operator
pause
