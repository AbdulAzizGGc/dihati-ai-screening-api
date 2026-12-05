"""
Kasus uji wajib dari dokumen spesifikasi AD-13 (ambang resmi AQ-10: skor >= 6) + uji API.
Jalankan: jalankan_tes.bat  (atau: python -m pytest -q)
"""
import itertools
import os
import sqlite3
import sys
from pathlib import Path

import pytest

os.environ["ASD_API_KEY"] = "kunci-uji"
sys.path.insert(0, str(Path(__file__).resolve().parent.parent))
from screening_core import CONFIG, ScreeningError, screen  # noqa: E402

DEMO = {"Sex": "m", "Jaundice": "no", "Family_ASD": "no"}
AGES = (5, 9, 13, 25, 40, 70)
T = CONFIG["aq10_threshold"]


def combos(score):
    for ones in itertools.combinations(range(1, 11), score):
        yield {f"A{i}": int(i in ones) for i in range(1, 11)}


def resp(items, age=25, **kw):
    return {**items, "Age": age, **DEMO, **kw}


def test_0_ambang_resmi():
    assert T == 6


# 1. Tepat di bawah ambang: semua kombinasi skor 5 -> tidak terindikasi, risiko tidak 'tinggi'
def test_1_di_bawah_ambang_semua_kombinasi():
    for items in combos(T - 1):
        for age in AGES:
            r = screen(resp(items, age))
            assert r["hasil"] == "Tidak terindikasi"
            assert r["tingkat_risiko"] in ("rendah", "sedang")


# 2. Tepat di ambang: semua kombinasi skor 6 -> indikasi ASD, risiko tidak 'rendah'
def test_2_di_ambang_semua_kombinasi():
    for items in combos(T):
        for age in AGES:
            r = screen(resp(items, age))
            assert r["hasil"].startswith("Indikasi ASD")
            assert r["tingkat_risiko"] in ("sedang", "tinggi")


# 3. Skor maksimum
def test_3_skor_10():
    r = screen(resp({f"A{i}": 1 for i in range(1, 11)}, age=8))
    assert r["skor_AQ10"] == 10 and r["tingkat_risiko"] == "tinggi" and r["hasil"].startswith("Indikasi")


# 4. Skor nol
def test_4_skor_0():
    r = screen(resp({f"A{i}": 0 for i in range(1, 11)}, age=40))
    assert r["skor_AQ10"] == 0 and r["tingkat_risiko"] == "rendah" and r["hasil"] == "Tidak terindikasi"


# 5 & 6. Umur di luar cakupan
@pytest.mark.parametrize("age", [2, 3, 81])
def test_5_6_umur_di_luar_cakupan(age):
    with pytest.raises(ScreeningError, match="di luar cakupan"):
        screen(resp({f"A{i}": 1 for i in range(1, 11)}, age=age))


# 7. Nilai item tidak valid
def test_7_item_tidak_valid():
    items = {f"A{i}": 0 for i in range(1, 11)}
    items["A3"] = 2
    with pytest.raises(ScreeningError, match="A3"):
        screen(resp(items))


# 8. Kunci skoring resmi per versi (formulir AQ-10 ARC Cambridge)
@pytest.mark.parametrize("age,versi,setuju_1", [
    (4, "anak", {1, 5, 7, 10}), (11, "anak", {1, 5, 7, 10}),
    (12, "remaja", {1, 5, 8, 10}), (15, "remaja", {1, 5, 8, 10}),
    (16, "dewasa", {1, 7, 8, 10}), (80, "dewasa", {1, 7, 8, 10}),
])
def test_8_kunci_skoring_resmi(age, versi, setuju_1):
    for setuju in ("sangat_setuju", "agak_setuju"):
        r = screen({"jawaban": [setuju] * 10, "Age": age, **DEMO})
        assert r["versi_kuesioner"] == versi
        assert r["item"] == {f"A{i}": int(i in setuju_1) for i in range(1, 11)}
    for tidak in ("agak_tidak_setuju", "sangat_tidak_setuju"):
        r = screen({"jawaban": [tidak] * 10, "Age": age, **DEMO})
        assert r["item"] == {f"A{i}": int(i not in setuju_1) for i in range(1, 11)}


def test_8b_jawaban_tidak_valid():
    with pytest.raises(ScreeningError, match="item 3"):
        screen({"jawaban": ["sangat_setuju", "agak_setuju", "mungkin"] + ["agak_setuju"] * 7, "Age": 30, **DEMO})
    with pytest.raises(ScreeningError, match="tepat 10"):
        screen({"jawaban": ["agak_setuju"] * 9, "Age": 30, **DEMO})


# 9. Responden contoh (dengan ambang resmi >= 6)
@pytest.mark.parametrize("items,age,sex,jd,fam,hasil", [
    ([1, 1, 0, 1, 1, 1, 0, 1, 1, 1], 25, "m", "no", "yes", "Indikasi ASD - rujuk ke profesional"),
    ([1, 0, 0, 1, 0, 0, 1, 0, 0, 1], 8, "f", "no", "no", "Tidak terindikasi"),
    ([1, 1, 1, 0, 1, 1, 0, 0, 0, 1], 14, "m", "yes", "no", "Indikasi ASD - rujuk ke profesional"),
    ([1, 1, 1, 1, 1, 0, 0, 0, 0, 0], 35, "f", "no", "no", "Tidak terindikasi"),
])
def test_9_responden_contoh(items, age, sex, jd, fam, hasil):
    r = screen({**{f"A{i}": v for i, v in enumerate(items, 1)}, "Age": age, "Sex": sex,
                "Jaundice": jd, "Family_ASD": fam})
    assert r["hasil"] == hasil


# Uji API: kunci akses, persetujuan, log
@pytest.fixture
def client(tmp_path, monkeypatch):
    from fastapi.testclient import TestClient
    import api
    monkeypatch.setattr(api, "DB_FILE", tmp_path / "log.db")
    return TestClient(api.app), tmp_path / "log.db"


def test_api(client):
    c, db = client
    H = {"X-API-Key": "kunci-uji"}
    body = resp({f"A{i}": 1 for i in range(1, 11)}, id_responden="R-1", persetujuan=True)
    assert c.get("/health").json()["status"] == "ok"
    assert c.post("/screening", json=body).status_code == 401
    assert c.post("/screening", json=body, headers={"X-API-Key": "salah"}).status_code == 401
    no_consent = c.post("/screening", json={**body, "persetujuan": False}, headers=H)
    assert no_consent.status_code == 422 and "Persetujuan" in no_consent.json()["detail"]
    ok = c.post("/screening", json=body, headers=H)
    assert ok.status_code == 200 and ok.json()["id_responden"] == "R-1"
    assert c.post("/screening", json={**body, "Age": 2}, headers=H).status_code == 422
    batch = c.post("/screening/batch", headers=H, json=[
        resp({f"A{i}": 0 for i in range(1, 11)}, persetujuan=True),
        resp({f"A{i}": 0 for i in range(1, 11)}, age=90, persetujuan=True)]).json()
    assert batch[0]["ok"] is True and batch[1]["ok"] is False
    rows = sqlite3.connect(db).execute("SELECT id_responden, skor, hasil FROM screening").fetchall()
    assert rows[0] == ("R-1", 10, "Indikasi ASD - rujuk ke profesional") and len(rows) == 2


def test_arah_kuesioner_sama_dengan_kunci_skoring():
    """Pertanyaan bahasa sederhana di model/kuesioner.json harus searah dengan kunci skoring model."""
    import json as _json
    k = _json.loads((Path(__file__).resolve().parent.parent / "model" / "kuesioner.json").read_text(encoding="utf-8"))
    for versi in ("anak", "remaja"):
        butir = k["versi"][versi]["pertanyaan"]
        assert [b["no"] for b in butir] == list(range(1, 11)), versi
        kunci = CONFIG["scoring_keys"][versi]
        for b in butir:
            harap = "setuju" if b["no"] in kunci["agree_scores_1"] else "tidak_setuju"
            assert b["arah"] == harap, f"{versi} butir {b['no']}: {b['arah']} != {harap}"
            assert b["tanya"].strip()
    assert [p["nilai"] for p in k["pilihan"]] == list(CONFIG["answer_options"])


def test_api_kuesioner(client):
    c, _ = client
    H = {"X-API-Key": "kunci-uji"}
    assert c.get("/kuesioner?umur=7").status_code == 401
    anak = c.get("/kuesioner?umur=7", headers=H).json()
    assert anak["versi_kuesioner"] == "anak" and len(anak["pertanyaan"]) == 10
    assert "arah" not in anak["pertanyaan"][0]          # kunci skoring tidak bocor ke pengguna
    assert c.get("/kuesioner?umur=13", headers=H).json()["versi_kuesioner"] == "remaja"
    assert c.get("/kuesioner?umur=30", headers=H).status_code == 404   # versi dewasa belum ada teksnya
    assert c.get("/kuesioner?umur=2", headers=H).status_code == 422
