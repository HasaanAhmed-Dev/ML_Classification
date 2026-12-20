# dataset/

> Placeholder (Phase P1). Full documentation is written in Phase P2.

| File | Status |
|---|---|
| `sample_10k.csv` | **to be supplied by the owner**: the stratified 10,000-flow sample of MedSec-25 (seed 42). Put it at `dataset/sample_10k.csv`. It is the only CSV that `.gitignore` allows. |
| `sample_flows.json` | 5 example flows (one per class) with the model's prediction; written by `ml-service/tools/make_payload.py` |

The full MedSec-25 CSV (about 250 MB) is never committed. Keep it locally in `full_data/`.
