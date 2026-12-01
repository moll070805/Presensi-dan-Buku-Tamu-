@echo off
REM Worker CCTV tahap 1: RTSP DS-2CD2063G0-I -> POST /camera/sighting tiap 5 detik.
REM Isi dulu di .env: CCTV_RTSP_URL, HIK_EVENT_SECRET (sudah terisi), CCTV_ID, CCTV_INTERVAL.
cd /d "%~dp0"
for /f "tokens=1* delims==" %%A in ('findstr /b "CCTV_RTSP_URL= CCTV_ID= CCTV_INTERVAL= LARAVEL_URL= HIK_EVENT_SECRET=" .env') do set %%A=%%B
if "%CCTV_RTSP_URL%"=="" (
  echo CCTV_RTSP_URL masih kosong di .env. Isi dulu RTSP CCTV, contoh:
  echo   CCTV_RTSP_URL=rtsp://admin:pass@192.168.1.20:554/Streaming/Channels/101
  pause
  exit /b 1
)
python cctv-worker.py
pause
