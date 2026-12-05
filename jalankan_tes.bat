@echo off
REM AD-13 - Menjalankan tes otomatis (penguji model, kunci skoring, kuesioner, keamanan API)
setlocal
cd /d "%~dp0"
call "%~dp0_setup.bat" || (pause & exit /b 1)
".venv\Scripts\python.exe" -m pytest -v -p no:cacheprovider tests
if "%~1"=="" pause
endlocal
