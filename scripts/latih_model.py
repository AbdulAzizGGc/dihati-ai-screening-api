"""
AD-13 v1.1 - Validasi data terhadap formulir resmi AQ-10 lalu latih ulang.

Sumber aturan (formulir resmi ARC Cambridge, NICE CG142, (c) SBC/CA/BA/ARC 1/5/12):
  - Anak 4-11, Remaja 12-15, Dewasa 16+ ; tiap item bernilai 0/1
  - "If the individual scores 6 or above, consider referring them for a specialist diagnostic assessment."
Dataset Kaggle memberi label YES pada skor >= 7, sehingga dilabel ulang dengan aturan resmi >= 6.

Output: output/clean_data_v11.csv, output/validation_v11.json, output/asd_xgb_model_v11.json
"""
import itertools
import json
from pathlib import Path

import pandas as pd
from sklearn.metrics import confusion_matrix, roc_auc_score
from sklearn.model_selection import StratifiedKFold, cross_val_score, train_test_split
from xgboost import XGBClassifier

ROOT = Path(__file__).resolve().parent.parent
# Unduh dataset Kaggle "fabdelja/asd-screening-data-toddler-child-adoles-adult", taruh CSV-nya di data_raw/.
RAW = ROOT / "data_raw" / "Autism_Screening_Data_Combined.csv"
OUT = ROOT / "output"  # salin output/asd_xgb_model_v11.json ke model/ bila hasilnya disetujui
ITEMS = [f"A{i}" for i in range(1, 11)]
FEATS = ITEMS + ["Age", "Sex", "Jaundice", "Family_ASD"]
THRESHOLD = 6
SEED = 42
PARAMS = dict(
    n_estimators=400, max_depth=3, learning_rate=0.05, subsample=0.9,
    objective="binary:logistic", eval_metric="logloss", random_state=SEED, n_jobs=-1,
    monotone_constraints="(" + ",".join(["1"] * 10 + ["0"] * 4) + ")",
)


def version(age):
    if age <= 3:
        return "balita"
    if age <= 11:
        return "anak"
    if age <= 15:
        return "remaja"
    return "dewasa"


def main():
    raw = pd.read_csv(RAW).rename(columns={"Jauundice": "Jaundice"})
    rep = {"rows_raw": len(raw), "official_threshold": THRESHOLD}

    # --- Pemeriksaan validitas kolom ---
    checks = {
        "items_binary": bool(raw[ITEMS].isin([0, 1]).all().all()),
        "age_range": [int(raw.Age.min()), int(raw.Age.max())],
        "sex_values": sorted(raw.Sex.str.lower().unique().tolist()),
        "jaundice_values": sorted(raw.Jaundice.str.lower().unique().tolist()),
        "family_values": sorted(raw.Family_ASD.str.lower().unique().tolist()),
        "missing_values": int(raw.isna().sum().sum()),
    }
    rep["checks"] = checks
    assert checks["items_binary"] and checks["missing_values"] == 0

    df = raw.copy()
    df["Sex"] = (df.Sex.str.lower() == "m").astype(int)
    df["Jaundice"] = (df.Jaundice.str.lower() == "yes").astype(int)
    df["Family_ASD"] = (df.Family_ASD.str.lower() == "yes").astype(int)
    df["label_kaggle"] = (df.Class.str.upper() == "YES").astype(int)
    df["versi"] = df.Age.apply(version)
    df["score"] = df[ITEMS].sum(axis=1)

    # --- Konsistensi label Kaggle per versi ---
    per_version = {}
    for v, g in df.groupby("versi"):
        per_version[v] = {
            "rows": len(g),
            "label_kaggle_YES": int(g.label_kaggle.sum()),
            "match_rule_ge7": round(float(((g.score >= 7).astype(int) == g.label_kaggle).mean()), 4),
            "match_official_ge6": round(float(((g.score >= 6).astype(int) == g.label_kaggle).mean()), 4),
            "rows_score_6": int((g.score == 6).sum()),
        }
    rep["label_check_per_version"] = per_version

    # --- Data valid: buang balita (instrumen Q-CHAT-10, label rusak), label ulang dengan aturan resmi ---
    df = df[df.versi != "balita"].copy()
    df["Class"] = (df.score >= THRESHOLD).astype(int)
    rep["relabelled_rows_score6_NO_to_YES"] = int(((df.score == 6) & (df.label_kaggle == 0)).sum())
    before = len(df)
    df = df.drop_duplicates(subset=FEATS + ["Class"])
    rep["duplicates_removed"] = before - len(df)
    rep["rows_clean"] = len(df)
    rep["class_balance"] = {"NO": int((df.Class == 0).sum()), "YES": int(df.Class.sum())}
    rep["rows_per_version"] = df.versi.value_counts().to_dict()
    df[FEATS + ["versi", "score", "label_kaggle", "Class"]].to_csv(OUT / "clean_data_v11.csv", index=False)

    # --- Latih + evaluasi ---
    X, y = df[FEATS], df.Class
    X_tr, X_te, y_tr, y_te = train_test_split(X, y, test_size=0.2, stratify=y, random_state=SEED)
    w = float((y_tr == 0).sum() / (y_tr == 1).sum())
    cv = cross_val_score(XGBClassifier(**PARAMS, scale_pos_weight=w), X_tr, y_tr,
                         cv=StratifiedKFold(5, shuffle=True, random_state=SEED), scoring="f1")
    m = XGBClassifier(**PARAMS, scale_pos_weight=w).fit(X_tr, y_tr)
    p = m.predict_proba(X_te)[:, 1]
    tn, fp, fn, tp = confusion_matrix(y_te, p >= 0.5).ravel()
    rep["test"] = {"accuracy": round((tp + tn) / len(y_te), 4), "sensitivity": round(tp / (tp + fn), 4),
                   "specificity": round(tn / (tn + fp), 4), "roc_auc": round(roc_auc_score(y_te, p), 4),
                   "cv5_f1": round(float(cv.mean()), 4),
                   "confusion": {"TN": int(tn), "FP": int(fp), "FN": int(fn), "TP": int(tp)}}

    final = XGBClassifier(**PARAMS, scale_pos_weight=float((y == 0).sum() / (y == 1).sum())).fit(X, y)
    final.save_model(OUT / "asd_xgb_model_v11.json")

    # --- Konsistensi di semua kombinasi jawaban ---
    rows = []
    for bits in itertools.product([0, 1], repeat=10):
        for age in (5, 9, 13, 20, 45, 70):
            for sex, jd, fam in itertools.product([0, 1], repeat=3):
                rows.append(dict(zip(ITEMS, bits), Age=age, Sex=sex, Jaundice=jd, Family_ASD=fam))
    c = pd.DataFrame(rows)[FEATS]
    c["score"] = c[ITEMS].sum(axis=1)
    c["p"] = final.predict_proba(c[FEATS])[:, 1]
    rep["all_combos"] = {
        "n": len(c),
        "below_threshold_p_ge_0.5": int(((c.score < THRESHOLD) & (c.p >= 0.5)).sum()),
        "at_or_above_threshold_p_lt_0.5": int(((c.score >= THRESHOLD) & (c.p < 0.5)).sum()),
        "prob_range_by_score": {int(s): [round(float(g.p.min()), 4), round(float(g.p.max()), 4)]
                                for s, g in c.groupby("score")},
    }
    rep["params"] = PARAMS
    (OUT / "validation_v11.json").write_text(json.dumps(rep, indent=2, ensure_ascii=False), encoding="utf-8")
    print(json.dumps(rep, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()
