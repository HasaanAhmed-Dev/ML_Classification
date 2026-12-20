"""
full_time_aware_audit.py - time-aware validity audit on the FULL MedSec-25 file.

The 10k-sample experiment (time_aware_experiment.py) shows that random-split scores drop under a
time-aware split. This script repeats the test on a much larger, systematic subset of the full file
to check that the drop is not an artefact of the small sample.

Data:     full_data/MedSec-25.csv (local only, never committed), sorted by Timestamp,
          then every STEP-th flow (default 4 -> 138,634 flows) to keep the run on a laptop.
Model:    XGBoost (same pipeline and class weighting as paper_comparison.py / time_aware_experiment.py).
Splits:   random stratified 80/20 (seed 42)  vs  time-aware 80/20 (per class: first 80% of its timeline
          for training, last 20% for testing). Timestamp only orders rows; it is never a feature.
Features: two settings - "ports kept" (only IPs, Timestamp, Flow ID excluded) and
          "ports removed" (research/config.py EXCLUDE_COLUMNS, the main pipeline's setting).

Run (from research/):  python experiments/full_time_aware_audit.py [--step 4]
Output: research/results/paper_comparison/full_time_aware/full_time_aware_audit.csv + printed table.
"""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))   # research/ -> config, src
sys.path.insert(0, str(Path(__file__).resolve().parent))       # experiments/ -> shared helpers

import argparse
import time
import warnings

import numpy as np
import pandas as pd
from sklearn.model_selection import train_test_split

import config
from paper_comparison import build_models, make_cfg, metrics_for, prepare
from time_aware_experiment import fit, time_split

warnings.filterwarnings("ignore")
OUT = config.RESULTS_DIR / "paper_comparison" / "full_time_aware"
FEATURE_SETTINGS = {
    "ports kept": ["Src IP", "Dst IP", "Timestamp"],          # Flow ID is dropped automatically as an identifier
    "ports removed": list(config.EXCLUDE_COLUMNS),
}


def load_full(step):
    files = sorted(config.FULL_DATA_DIR.glob("*.csv"))
    if not files:
        raise SystemExit(f"Put the full MedSec-25 CSV in {config.FULL_DATA_DIR} first.")
    raw = pd.read_csv(files[0], low_memory=False)
    raw.columns = [str(c).strip() for c in raw.columns]
    when = pd.to_datetime(raw["Timestamp"], dayfirst=True, utc=True, format="mixed", errors="coerce")
    raw = raw.assign(_when=when).dropna(subset=["_when"]).sort_values("_when", kind="stable")
    raw = raw.drop(columns="_when").reset_index(drop=True)
    print(f"{files[0].name}: {len(raw):,} flows in time order; keeping every {step}th flow")
    return raw.iloc[::step].reset_index(drop=True)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--step", type=int, default=4, help="keep every STEP-th flow in time order")
    args = parser.parse_args()
    OUT.mkdir(parents=True, exist_ok=True)

    raw = load_full(args.step)
    target = config.TARGET_COLUMN
    rows = []
    for setting, exclude in FEATURE_SETTINGS.items():
        cfg = make_cfg(exclude)
        X, y, groups, class_names, _ = prepare(raw, cfg, target)       # row order (time) is preserved
        exf = class_names[[c.lower().startswith("exfil") for c in class_names].index(True)]
        print(f"\n[{setting}] {len(X):,} flows after cleaning, {X.shape[1]} input columns, classes={class_names}")
        splits = {
            "Random stratified 80/20": train_test_split(np.arange(len(y)), test_size=0.2, random_state=42, stratify=y),
            "Time-aware 80/20": time_split(y, 0.8),
        }
        for split_name, (tr, te) in splits.items():
            start = time.time()
            pipe = fit(build_models(groups, cfg)["XGBoost"], "XGBoost", X.iloc[tr], y[tr])
            m = metrics_for(pipe, X.iloc[te], y[te], class_names)
            rows.append({"Features": setting, "Split": split_name, "Flows": len(X), "Train": len(tr), "Test": len(te),
                         **m})
            print(f"  {split_name:<24} macro F1 {m['Macro F1']:.3f}   Exfiltration recall {m[f'Recall: {exf}']:.3f}"
                  f"   ({time.time() - start:.0f} s)")

    result = pd.DataFrame(rows)
    out = OUT / "full_time_aware_audit.csv"
    result.to_csv(out, index=False)
    print(f"\nSaved {out}")


if __name__ == "__main__":
    main()
