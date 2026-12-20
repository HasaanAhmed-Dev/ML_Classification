"""
Create safe sample inputs from the training sample.

Run from the repository root:   python ml-service/tools/make_payload.py

Creates (all contain ONLY the model's feature columns - no IP addresses, no timestamps):
  ml-service/tests/fixtures/test_payload.json   one valid input + expected class, used by the tests
  dataset/sample_flows.json                     one example flow per class + the model's prediction
  backend-php/database/seed_flows.json          identical copy: the PHP API seeds its flow catalog from it
                                                (inside its own Docker build context)
"""
import json
import sys
from pathlib import Path

import joblib
import numpy as np
import pandas as pd

ROOT = Path(__file__).resolve().parents[2]          # repository root
SERVICE = ROOT / "ml-service"
BUNDLE = joblib.load(SERVICE / "models" / "model_bundle.joblib")
FEATURES = BUNDLE["features"]
CLASSES = BUNDLE["class_names"]
TARGET = BUNDLE["target"]
TEST_PAYLOAD = SERVICE / "tests" / "fixtures" / "test_payload.json"
SAMPLE_FLOWS = ROOT / "dataset" / "sample_flows.json"
PHP_SEED = ROOT / "backend-php" / "database" / "seed_flows.json"


def find_sample_csv():
    sys.path.insert(0, str(ROOT / "research"))
    import config
    name = config.CSV_FILE_NAME
    return config.DATA_DIR / name if name else next(config.DATA_DIR.glob("*.csv"))


def main():
    df = pd.read_csv(find_sample_csv(), low_memory=False)
    df.columns = [c.strip() for c in df.columns]
    df = df.replace([np.inf, -np.inf], np.nan).dropna(subset=FEATURES + [TARGET])
    df[TARGET] = df[TARGET].astype(str)

    # one example per class, chosen among rows the model classifies correctly
    pipeline = BUNDLE["pipeline"]
    names = [CLASSES[int(c)] for c in pipeline.classes_]
    rng = np.random.RandomState(42)
    flows = []
    for cls in CLASSES:
        pool = df[df[TARGET].str.lower() == cls.lower()]
        proba = pipeline.predict_proba(pool[FEATURES])
        predicted = np.array(names)[proba.argmax(axis=1)]
        ok = pool[predicted == cls]
        source = ok if len(ok) else pool
        pick = source.iloc[[rng.randint(len(source))]]
        p = pipeline.predict_proba(pick[FEATURES])[0]
        values = {f: float(pick.iloc[0][f]) for f in FEATURES}
        flows.append({"label": cls, "values": values, "prediction": names[int(p.argmax())],
                      "confidence": float(p.max()),
                      "probabilities": {n: float(v) for n, v in zip(names, p)}})
    for target in (SAMPLE_FLOWS, PHP_SEED):
        target.write_text(json.dumps(flows, indent=2), encoding="utf-8")

    # the test payload = the Reconnaissance (or first) example + its expected result
    test = next((f for f in flows if f["label"].lower().startswith("recon")), flows[0])
    payload = {"input": test["values"], "expected_prediction": test["prediction"]}
    TEST_PAYLOAD.parent.mkdir(parents=True, exist_ok=True)
    TEST_PAYLOAD.write_text(json.dumps(payload, indent=2), encoding="utf-8")
    print(f"Wrote {SAMPLE_FLOWS.relative_to(ROOT)}, {PHP_SEED.relative_to(ROOT)} and {TEST_PAYLOAD.relative_to(ROOT)}")
    for f in flows:
        print(f"  {f['label']:<18} -> predicted {f['prediction']:<18} ({f['confidence']:.2f})")


if __name__ == "__main__":
    main()
