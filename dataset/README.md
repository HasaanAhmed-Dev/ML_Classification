# dataset/

> Placeholder (Phase P1). Full documentation is written in Phase P2.

| File | Status |
|---|---|
| `sample_10k.csv` | stratified 10,000-flow sample of the official Kaggle MedSec-25 file (84 columns, 4.49 MB). The only CSV that `.gitignore` allows. |
| `make_sample.py` | rebuilds it: drop inf/NaN rows (0 in MedSec-25), stratified sample on `Label`, `random_state=42`, original row order kept. Deterministic (same SHA-256 on every run) |
| `sample_flows.json` | 5 example flows (one per class) with the model's prediction; written by `ml-service/tools/make_payload.py` |

The full MedSec-25 CSV (about 250 MB) is never committed. Keep it locally in `full_data/`.

Class counts in the sample: Reconnaissance 7,244 / Initial access 1,841 / Exfiltration 467 / Lateral movement 225 / Benign 223.
