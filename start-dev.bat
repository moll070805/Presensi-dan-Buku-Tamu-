@echo off
cd /d "%~dp0"
echo Starting Sistem Presensi Diskominsa Aceh...

sc query cloudflared

call php artisan optimize:clear

php artisan serve --host=127.0.0.1 --port=8000

pause