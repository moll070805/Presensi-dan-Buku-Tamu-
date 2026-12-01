@echo off
REM Memasang MySQL yang dipakai proyek ini sebagai Windows service supaya ikut menyala saat PC dinyalakan.
REM Jendela administrator dibuka sendiri oleh skripnya.
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File pasang-mysql-service.ps1
