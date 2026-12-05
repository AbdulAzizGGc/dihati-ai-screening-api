# Lewati kueri WMI Windows yang bisa macet (lihat catatan di screening_core.py).
import platform
import sys

if sys.platform == "win32" and hasattr(platform, "_wmi"):
    platform._wmi = None
