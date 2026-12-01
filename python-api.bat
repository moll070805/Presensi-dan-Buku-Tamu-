@echo off
REM Nyalakan Python API absensi/registrasi (FastAPI, port 8001).
REM Login tetap via Laravel :8000, token JWT Laravel diverifikasi di sini.
REM Sekali saja: pip install -r requirements.txt
cd /d "%~dp0"
netstat -ano | findstr :8001 | findstr LISTENING >nul
if not errorlevel 1 (
  echo Port 8001 sudah dipakai. Tutup window python-api lama dulu.
  pause
  exit /b 1
)
if "%FACE_MODEL%"=="" set FACE_MODEL=dummy
start "python-api" /min python -m uvicorn python_api.main:app --host 0.0.0.0 --port 8001
echo Python API dinyalakan di jendela terpisah (http://127.0.0.1:8001/py/health).
echo Cek: curl http://127.0.0.1:8001/py/health
pause
