@echo off
REM Menyambungkan kamera Hikvision langsung ke port LAN laptop (tanpa switch).
REM Jendela administrator dibuka sendiri oleh skripnya.
REM Kalau nanti kembali pakai switch kantor, jalankan: sambung-kamera-pulihkan.bat
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File sambung-kamera.ps1
