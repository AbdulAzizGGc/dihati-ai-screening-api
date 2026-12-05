"""
AD-13 - Layanan API screening ASD.

Jalankan:  jalankan_api.bat   (atau: python -m uvicorn api:app --host 127.0.0.1 --port 8013)
Dokumentasi interaktif: http://127.0.0.1:8013/docs

Endpoint:
  GET  /health             cek layanan hidup + versi model (tanpa kunci)
  GET  /config             konfigurasi AI yang aktif          (butuh X-API-Key)
  GET  /kuesioner?umur=7   pertanyaan + pilihan jawaban sesuai umur (butuh X-API-Key)
  POST /screening          1 responden                         (butuh X-API-Key)
  POST /screening/batch    banyak responden, maks 500          (butuh X-API-Key)

Kunci akses: variabel lingkungan ASD_API_KEY, atau isi file api_key.txt
(dibuat otomatis saat pertama dijalankan). Kirim di header: X-API-Key: <kunci>
Setiap screening dicatat di data/screening_log.db (tanpa nama; hanya id_responden).
"""
import hmac
import json
import os
import secrets
import sqlite3
from pathlib import Path
from typing import Literal, Optional

from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from screening_core import CONFIG, ScreeningError, screen, version_for_age

HERE = Path(__file__).resolve().parent
KEY_FILE = HERE / "api_key.txt"
DB_FILE = HERE / "data" / "screening_log.db"
KUESIONER = json.loads((HERE / "model" / "kuesioner.json").read_text(encoding="utf-8"))


def _load_key() -> str:
    key = os.environ.get("ASD_API_KEY", "").strip()
    if key:
        return key
    if not KEY_FILE.exists():
        KEY_FILE.write_text(secrets.token_urlsafe(32), encoding="utf-8")
    return KEY_FILE.read_text(encoding="utf-8").strip()


API_KEY = _load_key()


def _db() -> sqlite3.Connection:
    DB_FILE.parent.mkdir(exist_ok=True)
    con = sqlite3.connect(DB_FILE)
    con.execute("""CREATE TABLE IF NOT EXISTS screening (
        id INTEGER PRIMARY KEY AUTOINCREMENT, waktu TEXT, id_responden TEXT,
        versi_model TEXT, versi_kuesioner TEXT, umur INTEGER, skor INTEGER,
        probabilitas REAL, tingkat_risiko TEXT, hasil TEXT, item TEXT)""")
    return con


def _log(r: dict, age: int) -> None:
    with _db() as con:
        con.execute(
            "INSERT INTO screening (waktu,id_responden,versi_model,versi_kuesioner,umur,skor,"
            "probabilitas,tingkat_risiko,hasil,item) VALUES (?,?,?,?,?,?,?,?,?,?)",
            (r["waktu"], r.get("id_responden"), r["versi_model"], r["versi_kuesioner"], age,
             r["skor_AQ10"], r["probabilitas"], r["tingkat_risiko"], r["hasil"], json.dumps(r["item"])))


def require_key(x_api_key: Optional[str] = Header(None)):
    if not x_api_key or not hmac.compare_digest(x_api_key, API_KEY):
        raise HTTPException(status_code=401, detail="X-API-Key tidak ada atau salah.")


app = FastAPI(title="AD-13 Screening ASD", version=CONFIG["version"], description=CONFIG["disclaimer"])

Bit = Literal[0, 1]


class Responden(BaseModel):
    Age: int = Field(..., description="Umur dalam tahun (4-80)")
    Sex: Literal["m", "f"]
    Jaundice: Literal["yes", "no"]
    Family_ASD: Literal["yes", "no"]
    persetujuan: bool = Field(False, description="Responden/orang tua menyetujui screening dan penyimpanan hasil")
    A1: Optional[Bit] = None
    A2: Optional[Bit] = None
    A3: Optional[Bit] = None
    A4: Optional[Bit] = None
    A5: Optional[Bit] = None
    A6: Optional[Bit] = None
    A7: Optional[Bit] = None
    A8: Optional[Bit] = None
    A9: Optional[Bit] = None
    A10: Optional[Bit] = None
    jawaban: Optional[list[str]] = Field(
        None, description="Alternatif A1..A10: 10 jawaban kuesioner "
                          "(sangat_setuju/agak_setuju/agak_tidak_setuju/sangat_tidak_setuju)")
    id_responden: Optional[str] = Field(None, max_length=64, description="Opsional; jangan isi nama")


def _run(r: Responden) -> dict:
    if CONFIG.get("require_consent") and not r.persetujuan:
        raise ScreeningError("Persetujuan responden wajib (persetujuan: true).")
    data = r.model_dump(exclude_none=True)
    rid = data.pop("id_responden", None)
    data.pop("persetujuan", None)
    result = screen(data)
    if rid is not None:
        result = {"id_responden": rid, **result}
    _log(result, r.Age)
    return result


@app.get("/health")
def health():
    return {"status": "ok", "versi_model": CONFIG["version"]}


@app.get("/config", dependencies=[Depends(require_key)])
def config():
    return CONFIG


@app.get("/kuesioner", dependencies=[Depends(require_key)])
def kuesioner(umur: int):
    """Pertanyaan yang ditampilkan sistem untuk umur ini. Kunci skoring ('arah') tidak dikirim."""
    try:
        versi = version_for_age(umur)
    except ScreeningError as e:
        raise HTTPException(status_code=422, detail=str(e))
    v = KUESIONER["versi"].get(versi)
    if not v:
        raise HTTPException(status_code=404, detail=f"Kuesioner versi '{versi}' belum tersedia.")
    return {
        "versi_kuesioner": versi, "label": v["label"], "diisi_oleh": v["diisi_oleh"],
        "pilihan": KUESIONER["pilihan"],
        "pertanyaan": [{"no": q["no"], "tanya": q["tanya"], "contoh": q["contoh"]} for q in v["pertanyaan"]],
        "catatan": CONFIG["disclaimer"],
    }


@app.post("/screening", dependencies=[Depends(require_key)])
def screening(r: Responden):
    try:
        return _run(r)
    except ScreeningError as e:
        raise HTTPException(status_code=422, detail=str(e))


@app.post("/screening/batch", dependencies=[Depends(require_key)])
def screening_batch(rs: list[Responden]):
    if len(rs) > 500:
        raise HTTPException(status_code=413, detail="Maksimal 500 responden per permintaan.")
    out = []
    for r in rs:
        try:
            out.append({"ok": True, **_run(r)})
        except ScreeningError as e:
            out.append({"ok": False, "id_responden": r.id_responden, "error": str(e)})
    return out
