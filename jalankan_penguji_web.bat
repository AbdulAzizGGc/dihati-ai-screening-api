@echo off
REM PENGUJI AD-13 - halaman uji asisten di http://127.0.0.1:8014 (butuh XAMPP PHP dan API sudah jalan)
setlocal
cd /d "%~dp0"
echo Halaman uji: http://127.0.0.1:8014   (mode demo: http://127.0.0.1:8014/?demo=1)
"C:\xampp\php\php.exe" -S 127.0.0.1:8014 -t penguji\web
pause
endlocal
