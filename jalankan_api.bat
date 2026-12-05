@echo off
REM AD-13 - Menjalankan layanan API screening.
REM Bawaan http://127.0.0.1:8013 (hanya komputer ini). Untuk dibagi ke teman satu WiFi:
REM   set ASD_API_HOST=0.0.0.0   lalu jalankan file ini dari jendela yang sama.
REM Port bisa diganti dengan: set ASD_API_PORT=8020
setlocal
cd /d "%~dp0"
if "%ASD_API_HOST%"=="" set "ASD_API_HOST=127.0.0.1"
if "%ASD_API_PORT%"=="" set "ASD_API_PORT=8013"
call "%~dp0_setup.bat" || (pause & exit /b 1)
echo.
echo Layanan API screening berjalan di http://%ASD_API_HOST%:%ASD_API_PORT%
echo Dokumentasi interaktif: http://127.0.0.1:%ASD_API_PORT%/docs
if not "%ASD_API_HOST%"=="127.0.0.1" echo PERHATIAN: API terbuka untuk perangkat lain di jaringan. Bagikan kunci hanya lewat chat pribadi.
echo Tekan Ctrl+C untuk berhenti.
echo.
".venv\Scripts\python.exe" -m uvicorn api:app --host %ASD_API_HOST% --port %ASD_API_PORT%
endlocal
