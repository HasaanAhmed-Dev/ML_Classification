# dataset/

Research data for the IoMT intrusion-detection project.

| File | Content |
|---|---|
| `sample_10k.csv` | stratified random sample of 10,000 flows from MedSec-25 (all 84 columns, 4.49 MB) |
| `make_sample.py` | rebuilds the sample from the full file (deterministic) |
| `DATA_DICTIONARY.md` | all 84 columns: group, type, which ones are excluded and why, class counts, capture windows |
| `sample_flows.json` | 5 example flows (one per class) with the model's prediction; written by `ml-service/tools/make_payload.py`, used as UI examples and catalog seed |

## Source

- **Dataset:** MedSec-25: IoMT Cybersecurity Dataset, official file `MedSec-25.csv` downloaded from Kaggle.
  <!-- TODO(owner): paste the Kaggle dataset URL and the dataset authors' citation here. -->
- **Content:** 554,534 network flows, 84 columns (CICFlowMeter flow features), no missing or infinite values.
  Target column `Label` with 5 attack stages: Reconnaissance, Initial access, Exfiltration, Lateral movement, Benign.
- **Licence:** <!-- TODO(owner): copy the "License" field from the Kaggle page. --> The owner has confirmed the dataset may
  be used for this project. The sample is redistributed here as the "documented sample subset" that the assignment
  allows for datasets over 100 MB.
- **Baseline paper using this dataset:** Hananto et al., "Characterization of Network Traffic Features for Intrusion
  Detection in IoMT Cybersecurity", INFORMATIK: Jurnal Ilmu Komputer 22(2), 2026.

## Why a sample

The full file is about 250 MB; GitHub rejects files over 100 MB. The full file is therefore **never committed**: keep it
locally at `full_data/MedSec-25.csv` (git-ignored). Only `research/experiments/reproduce_paper.py` (and the full-file
audit) need it; everything else (training, ML service, tests, CI) uses `sample_10k.csv`.

## How the sample was drawn

`python dataset/make_sample.py` (from the repository root):

1. read `full_data/MedSec-25.csv`, strip whitespace from column names;
2. drop rows containing inf/-inf/NaN (MedSec-25 has none, so 0 rows are dropped);
3. stratified random sample of 10,000 rows on `Label` (`sklearn.model_selection.train_test_split`, `random_state=42`);
4. restore the full file's row order and write `dataset/sample_10k.csv`.

The output is byte-identical on every run (same SHA-256), so anyone with the Kaggle file can rebuild it.
Class counts in the sample: Reconnaissance 7,244 / Initial access 1,841 / Exfiltration 467 / Lateral movement 225 /
Benign 223 (same proportions as the full file).

## Getting the full file

1. Download `MedSec-25.csv` from the Kaggle page above.
2. Put it at `full_data/MedSec-25.csv` (create the folder if needed).
3. Optional check: 554,534 rows and 84 columns (`python -c "import pandas as pd; print(pd.read_csv('full_data/MedSec-25.csv').shape)"`).

## Important: columns that must not be features

Every class was captured in a separate session, so `Timestamp`, `Src IP`, `Dst IP`, `Src Port`, `Dst Port` and
`Flow ID` almost identify the class (data leakage). They are excluded from training; see `DATA_DICTIONARY.md`.
