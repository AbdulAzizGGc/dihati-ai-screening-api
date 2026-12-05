@echo off
REM AD-13 v1.0 - Menjalankan layanan API screening di http://127.0.0.1:8013
setlocal
cd /d "%~dp0"
call "%~dp0_setup.bat" || (pause & exit /b 1)
echo.
echo Layanan API screening berjalan di http://127.0.0.1:8013
echo Dokumentasi interaktif: http://127.0.0.1:8013/docs
echo Tekan Ctrl+C untuk berhenti.
echo.
".venv\Scripts\python.exe" -m uvicorn api:app --host 127.0.0.1 --port 8013
endlocal
