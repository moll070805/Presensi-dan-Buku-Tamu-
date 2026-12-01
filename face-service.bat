@echo off
REM Nyalakan face recognition + OCR KTP service (port 5001).
REM Sekali saja: pip install -r requirements.txt
cd /d "%~dp0"
netstat -ano | findstr :5001 | findstr LISTENING >nul
if not errorlevel 1 (
  echo Port 5001 sudah dipakai. Tutup window face-service lama dulu, atau:
  echo   netstat -ano ^| findstr 5001
  pause
  exit /b 1
)
start "face-service" /min python face-service.py
echo Face-service dinyalakan di jendela terpisah (http://127.0.0.1:5001).
echo Cek: curl http://127.0.0.1:5001/
pause
