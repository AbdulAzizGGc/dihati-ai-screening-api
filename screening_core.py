"""
AD-13 v1.0 - Inti screening ASD (dipakai oleh API, CLI, dan tes).

Metode hibrida:
  - hasil YES/NO = aturan AQ-10 resmi (total skor A1..A10 >= 6) -> selalu konsisten
  - probabilitas  = XGBoost (monotone)                       -> menentukan tingkat risiko
"""
import json
from datetime import datetime, timezone
from pathlib import Path

# Windows: numpy memanggil platform.machine(), yang bertanya ke layanan WMI. Bila WMI macet,
# import ikut macet tanpa batas waktu. Lewati WMI; Python lalu membaca versi Windows dari registry.
import platform
import sys
if sys.platform == "win32" and hasattr(platform, "_wmi"):
    platform._wmi = None

import pandas as pd
from xgboost import XGBClassifier

HERE = Path(__file__).resolve().parent
CONFIG = json.loads((HERE / "model" / "ai_config.json").read_text(encoding="utf-8"))
_MODEL = XGBClassifier()
_MODEL.load_model(HERE / "model" / CONFIG["model_file"])

ITEMS = [f"A{i}" for i in range(1, 11)]
AGE_MIN = CONFIG["scope_age_years"]["min"]
AGE_MAX = CONFIG["scope_age_years"]["max"]


class ScreeningError(ValueError):
    """Input tidak valid; pesan aman ditampilkan ke pengguna."""


def version_for_age(age: int) -> str:
    for name, key in CONFIG["scoring_keys"].items():
        lo, hi = key["age_range"]
        if lo <= age <= hi:
            return name
    raise ScreeningError(f"Umur {age} di luar cakupan model ({AGE_MIN}-{AGE_MAX} tahun).")


def score_answers(answers: list[str], age: int) -> dict:
    """Ubah 10 jawaban kuesioner (sangat_setuju ... sangat_tidak_setuju) menjadi A1..A10 = 0/1."""
    versi = version_for_age(age)
    key = CONFIG["scoring_keys"][versi]
    if not key["agree_scores_1"] and not key["disagree_scores_1"]:
        raise ScreeningError(f"Kunci skoring AQ-10 versi '{versi}' belum diisi di ai_config.json; kirim A1..A10 (0/1).")
    if len(answers) != 10:
        raise ScreeningError("Jawaban harus berisi tepat 10 item.")
    options = CONFIG["answer_options"]
    out = {}
    for i, ans in enumerate(answers, start=1):
        a = str(ans).strip().lower()
        if a not in options:
            raise ScreeningError(f"Jawaban item {i} tidak valid: {ans!r} (pilihan: {', '.join(options)}).")
        agree = a in ("sangat_setuju", "agak_setuju")
        out[f"A{i}"] = int(agree if i in key["agree_scores_1"] else not agree)
    return out


def _encode(resp: dict) -> pd.DataFrame:
    try:
        age = int(resp["Age"])
    except (KeyError, TypeError, ValueError):
        raise ScreeningError("Age wajib diisi berupa angka (tahun).")
    if not AGE_MIN <= age <= AGE_MAX:
        raise ScreeningError(f"Umur {age} di luar cakupan model ({AGE_MIN}-{AGE_MAX} tahun).")

    if resp.get("jawaban") is not None:
        items = score_answers(resp["jawaban"], age)
    else:
        items = {}
        for item in ITEMS:
            if item not in resp:
                raise ScreeningError(f"{item} wajib diisi (0/1), atau kirim 'jawaban' berisi 10 item.")
            try:
                v = int(resp[item])
            except (TypeError, ValueError):
                raise ScreeningError(f"{item} harus 0 atau 1.")
            if v not in (0, 1):
                raise ScreeningError(f"{item} harus 0 atau 1, didapat {v}.")
            items[item] = v

    row = {**items, "Age": age}
    for key, mapping in CONFIG["encoding"].items():
        if key not in resp:
            raise ScreeningError(f"{key} wajib diisi ({'/'.join(mapping)}).")
        val = str(resp[key]).strip().lower()
        if val not in mapping:
            raise ScreeningError(f"{key} tidak valid: {resp[key]!r} (pilihan: {'/'.join(mapping)}).")
        row[key] = mapping[val]
    return pd.DataFrame([row])[CONFIG["feature_order"]]


def _risk(rule: str, p: float) -> str:
    for band, (lo, hi) in CONFIG["risk_rules"][f"rule_{rule}"].items():
        if lo <= p < hi or (hi == 1.0 and p == 1.0):
            return band
    return "sedang"


def screen(resp: dict) -> dict:
    X = _encode(resp)
    score = int(X[ITEMS].sum(axis=1).iloc[0])
    rule = "YES" if score >= CONFIG["aq10_threshold"] else "NO"
    p = float(_MODEL.predict_proba(X)[0, 1])
    age = int(X["Age"].iloc[0])
    return {
        "versi_kuesioner": version_for_age(age),
        "skor_AQ10": score,
        "aturan_AQ10": rule,
        "probabilitas": round(p, 4),
        "tingkat_risiko": _risk(rule, p),
        "hasil": CONFIG["output_label"][rule],
        "item": {k: int(X[k].iloc[0]) for k in ITEMS},
        "versi_model": CONFIG["version"],
        "waktu": datetime.now(timezone.utc).isoformat(timespec="seconds"),
        "catatan": CONFIG["disclaimer"],
    }
