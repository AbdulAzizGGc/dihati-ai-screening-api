@echo off
REM Dipanggil oleh launcher lain: membuat .venv dan memasang paket bila belum ada.
if exist ".venv\Scripts\python.exe" exit /b 0
echo [setup] Membuat virtual environment pertama kali (butuh internet, 1-3 menit)...
python -m venv .venv || (echo Python tidak ditemukan. Install Python 3.12 atau lebih baru dulu. & exit /b 1)
".venv\Scripts\python.exe" -m pip install --quiet --upgrade pip
".venv\Scripts\python.exe" -m pip install --quiet -r requirements.txt || (echo Gagal install paket. & exit /b 1)
echo [setup] Selesai.
exit /b 0
