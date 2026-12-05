@echo off
REM PENGUJI AD-13 - uji 4 persona + kasus batas lewat API, lalu buka halaman uji mode demo.
REM Jalankan dulu jalankan_api.bat dan jalankan_penguji_web.bat.
setlocal
cd /d "%~dp0"
"C:\xampp\php\php.exe" penguji\demo\uji_demo.php
if errorlevel 1 (echo. & echo Pemeriksaan demo GAGAL. Pastikan API sudah jalan. & pause & exit /b 1)
start "" "http://127.0.0.1:8014/?demo=1"
pause
endlocal
