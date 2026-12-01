@echo off
REM Mengembalikan port LAN ke DHCP seperti semula (dipakai saat kamera kembali colok ke switch kantor).
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File sambung-kamera.ps1 -Pulihkan
