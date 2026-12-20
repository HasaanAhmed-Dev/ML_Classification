# ML Classification Project (Logistic Regression vs Random Forest)

## How to run the project (Docker Desktop)

Start Docker Desktop and wait until it says "Engine running". Then, in PowerShell in the project folder:

```powershell
cd D:\ML_Classification_Project
copy .env.example .env                 # first time only (skip if .env already exists)
docker compose up -d --build --wait    # build (if needed) and start all 3 containers
```

Open **http://localhost:4200**, click "Need an account? Register" the first time, then sign in.

| Task | Command |
|---|---|
| Check that everything is healthy | `docker compose ps` |
| Run the end-to-end test | `python scripts/e2e_test.py` |
| See the logs | `docker compose logs -f` (Ctrl+C to leave) |
| Stop the project (accounts and results are kept) | `docker compose down` |
| Stop and delete all saved accounts/results | `docker compose down -v` |
| Start again later (no code changes) | `docker compose up -d --wait` |

If the build fails with a Docker Desktop storage error, build one image at a time:
`docker compose build ml-service`, `docker compose build php-api`, `docker compose build frontend`, then `docker compose up -d --wait`.

> **Repository layout (restructured in Phase P1, see `docs/CLEANUP_LOG.md`; this README is fully rewritten in P12):**
>
> | Folder | Content |
> |---|---|
> | `research/` | training pipeline (`main.py`, `config.py`, `src/`) and `experiments/` |
> | `dataset/` | the 10,000-flow MedSec-25 sample and example flows |
> | `ml-service/` | Flask inference microservice (`app.py`, `models/`, `tools/`, `tests/`) |
> | `backend-php/` | PHP API gateway |
> | `frontend/` | Angular UI |
> | `docs/` | cleanup log, deployment notes, evidence |

A reusable, ready-to-run machine-learning project for **any CSV classification dataset**.
You put one CSV file in the `dataset/` folder and run `python main.py` inside `research/`. The program inspects the
file, finds the target column, cleans the data, trains **Logistic Regression** and
**Random Forest**, and writes a full set of results (metrics, plots, reports) to `research/results/`.

Nothing in the code depends on a particular dataset: column names, types, class names and
cleaning decisions all come from inspecting your CSV.

---

## 1. Quick start (Windows + VS Code)

1. Install **Python 3.9+** from python.org (tick *"Add Python to PATH"*).
2. Clone the repository and open its folder in VS Code (**File -> Open Folder...**).
3. **Copy your CSV into the `dataset/` folder** (for MedSec-25: `dataset/sample_10k.csv`).
   Keep only one CSV there (or set `CSV_FILE_NAME` in `research/config.py`).
4. Open a terminal in VS Code (**Terminal -> New Terminal**) at the repository root.
5. Create the environment:

```powershell
python -m venv .venv
```

Activate the environment:

- PowerShell: `.venv\Scripts\Activate.ps1`
- CMD: `.venv\Scripts\activate`

> If PowerShell blocks the script, run once:
> `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned` (or use CMD instead).
> When VS Code asks "use this environment?", choose **Yes**.

```powershell
pip install -r research/requirements.txt
cd research
python main.py
```

Results appear in `research/results/` and trained models in `research/models/` (both git-ignored).

---

## 2. What the project does (in order)

| Step | What happens |
|------|--------------|
| 1 | Load the CSV (tries several encodings and delimiters) |
| 2 | Inspect it: shape, dtypes, duplicates, missing values, unique values, numeric summary |
| 3 | Detect the target column |
| 4 | Clean the data and log every removed column with a reason |
| 5 | Detect feature types (numeric, boolean, categorical, datetime) |
| 6 | Analyse class distribution and handle classes that are too small |
| 7 | Split 80/20 (`random_state=42`, stratified) **before** any preprocessing |
| 8 | Run leakage checks on the training data |
| 9 | Train both models (preprocessing is inside each Pipeline) |
| 10 | Evaluate, plot, compare, and save everything |

## 3. Target detection

1. If `TARGET_COLUMN` in `research/config.py` is set, that column is used.
2. Otherwise every column is scored and the highest score wins. Ties go to the column that
   appears later in the file. Columns are rejected if they are empty, constant, continuous,
   have more than `MAX_TARGET_CLASSES` (20) values, have too many unique values for the number
   of rows, or look like an identifier/date by name.

| Signal | Score |
|--------|-------|
| text/boolean column | +1.5 |
| integer column with few values | +1.0 |
| 2 classes / 3-10 classes / more | +1.0 / +0.7 / +0.2 |
| name contains a word like target, label, class, outcome, status, churn... | +2.0 |
| last column in the file | +2.0 |
| class balance (0 to 1) | +0 to +1 |
| a class with fewer than 2 rows | -0.5 |

The top 5 candidates and the selected target are printed before training.
**This is a heuristic, not magic.** If the wrong column is chosen (for example when the true label is
in the middle of the file and another small categorical column looks more "target-like"),
set `TARGET_COLUMN = "your_column"` in `config.py` and run again.

## 4. Cleaning, missing values and feature detection

Safe, general rules only (nothing dataset-specific):

- Whitespace is stripped; blank cells and `?` become missing; `inf` becomes missing.
- Text columns that are at least 90% numeric are converted to numbers (invalid entries become missing).
- Empty rows, empty columns, rows with a missing target, and duplicate rows are removed.
- Constant columns are removed.
- Every removed column is saved with its reason in `results/removed_features.csv`.
- Missing numeric values: `SimpleImputer(strategy="median")`. Missing categorical/boolean values:
  `SimpleImputer(strategy="most_frequent")`. Both are fitted **on training data only**.
- **Boolean** columns (true/false, yes/no, y/n, t/f) are converted to 0/1.
- **Datetime** columns (text that looks like dates) are replaced by year, month, day, day-of-week
  (and hour if it varies). Components that never change are dropped.
- **Numeric** columns are scaled with `StandardScaler` for Logistic Regression only.

### Identifier detection
A column is removed as identifier-like only when **several signals agree**, for example:
an ID-like name (`id`, `customer_id`, `ref`...) with mostly unique values; sequential integers;
a `prefix + digits` pattern; or nearly unique free-text. A continuous numeric column with many
unique values is **not** removed just for that. Columns with weak signals are kept and listed in the log.
Duplicate detection runs after identifiers are removed, so the same record stored under two
different ids is also caught.

### Categorical encoding and high cardinality
- Up to `HIGH_CARDINALITY_THRESHOLD` (30) categories: `OneHotEncoder(handle_unknown="ignore")`.
- More categories: one-hot encoding with rare categories grouped into an "infrequent" column
  (`MAX_ONEHOT_CATEGORIES`, `RARE_CATEGORY_MIN_FREQUENCY`), learned on training data only.
- Extremely high cardinality (over 1000 values, or more than 50% of rows are distinct) is removed
  and logged.

## 5. Class distribution and rare classes

`results/class_distribution.csv/.png` show counts and percentages. Rare classes (under 1%) are
reported but **never** removed. A class with only 1 row cannot be stratified (the split cannot
put one row in both train and test), so if `REMOVE_SINGLETON_CLASSES = True` only those rows
are removed and documented (dataset summary and leakage report); if `False` they are kept and
the split is not stratified.

## 6. Train/test split and data-leakage prevention

- 80% / 20%, `random_state=42`, stratified when possible. The split happens first.
- Imputers, scalers and encoders are inside the Pipeline, fitted only on the training split.
- No hyperparameter tuning is done, so the test set is never used for decisions.
- The target is never a feature.
- Suspicious features are **flagged, not removed**: names containing the target name, a single
  feature that predicts the target almost perfectly, near-perfect correlation with a binary target.
  See `results/data_leakage_report.txt`. Very high scores usually deserve a look at this file.

## 7. Models

- **Logistic Regression**: `max_iter=1000`, `class_weight="balanced"`, scaled numeric features.
- **Random Forest**: `n_estimators=200`, `random_state=42`, `class_weight="balanced"`,
  `n_jobs=-1`, `min_samples_leaf=2` (mild regularisation).
- Class imbalance is handled with `class_weight="balanced"` (set `USE_CLASS_WEIGHT = False` to turn off).

## 8. Evaluation outputs

- **Metrics**: accuracy, macro and weighted precision/recall/F1 (`zero_division=0`). In the terminal,
  "Precision", "Recall" are the *weighted* averages.
- **Confusion matrices**: counts and row-normalised side by side, with class labels.
- **ROC/AUC** from `predict_proba`: binary problems use one ROC curve (positive class = the class sorted last);
  multiclass problems use One-vs-Rest per class plus a macro average. Classes absent from the test set
  are skipped (AUC is undefined for them). Results are in `auc_results.csv`.
- **Feature importance**: Random Forest uses impurity importance (can favour features with many
  distinct values). Logistic Regression uses the mean of absolute coefficients over classes
  (for two classes, simply the absolute coefficient).
- **Overfitting analysis**: train vs test accuracy and weighted F1, with gaps. Wording is cautious:
  *relatively small / moderate / substantial gap / possible overfitting*. A train score above the test
  score is normal and is not called overfitting by itself.
- **Model comparison**: models are **not** ranked by accuracy alone. Macro F1 is the primary criterion
  (it treats every class equally), with weighted F1, AUC and gaps as supporting evidence.

## 9. Generated files

`research/results/`: `dataset_summary.txt`, `feature_summary.csv`, `missing_values.csv/.png`, `removed_features.csv`,
`preprocessing_decisions.txt`, `class_distribution.csv/.png`, `data_leakage_report.txt`,
`classification_report_*.txt`, `*_confusion_matrix.png`, `*_roc_curve.png`, `auc_results.csv`,
`*_feature_importance.csv/.png`, `overfitting_analysis.csv`, `model_comparison.csv/.png`,
`per_class_f1.png` (multiclass only), `final_results.txt`.

`research/models/`: `logistic_regression_model.joblib`, `random_forest_model.joblib`, `model_metadata.joblib`
(class names, feature list, target name).

Use a saved model:

```python
import joblib, pandas as pd
model = joblib.load("models/random_forest_model.joblib")
meta = joblib.load("models/model_metadata.joblib")
new_rows = pd.read_csv("new_data.csv")[meta["feature_columns"]]   # same cleaned column types as training
codes = model.predict(new_rows)
labels = [meta["class_names"][c] for c in codes]
```

## 10. Configuration (`research/config.py`)

`TARGET_COLUMN`, `CSV_FILE_NAME`, `EXCLUDE_COLUMNS`, `TEST_SIZE`, `RANDOM_STATE`, `USE_CLASS_WEIGHT`,
`N_ESTIMATORS`, `TOP_FEATURES`, and the cleaning thresholds, all documented inside the file.

## 11. Large files and speed

A 40 MB CSV (about 300,000 rows) took roughly 4 minutes in testing, almost all of it Random Forest training,
and produced a Random Forest model of about 165 MB. To make it faster/smaller, lower `N_ESTIMATORS`, set
`RF_MAX_DEPTH = 20`, or raise `RF_MIN_SAMPLES_LEAF` in `research/config.py`.

## 12. Troubleshooting

| Message | Fix |
|---------|-----|
| `No CSV file found` | Put the CSV in the `dataset` folder |
| `Several CSV files found` | Keep one, or set `CSV_FILE_NAME` |
| `TARGET_COLUMN ... is not a column` | Check spelling against the column list shown |
| Wrong target auto-detected | Set `TARGET_COLUMN` |
| Scores near 100% | Read `data_leakage_report.txt`; exclude suspicious columns via `EXCLUDE_COLUMNS` |
| `pip` or `python` not found | Reinstall Python with "Add to PATH", or use `py -m venv .venv` |

---

## 13. MedSec-25 / paper comparison (extra)

This project was also used to compare against Hananto et al., "Characterization of Network Traffic
Features for Intrusion Detection in IoMT Cybersecurity" (INFORMATIK 22(2), 2026).

**IMPORTANT - capture-time leakage in MedSec-25.** Each attack stage was recorded in a different
session, so the `Timestamp` column (and to a lesser degree IP addresses and ports) almost identifies the class.
With these columns included, every model scores about 99.9-100% and the top features are timestamp parts.
`research/config.py` therefore excludes `Src IP`, `Dst IP`, `Src Port`, `Dst Port` and `Timestamp`
(`Flow ID` is removed automatically). The leakage report now also flags every date/time-derived feature
and softer "strong single-feature predictor" cases.

Steps (10,000-flow stratified sample as in the paper; run every command from `research/`):

1. Put the sample CSV at `dataset/sample_10k.csv`.
2. `python main.py` - the standard Logistic Regression vs Random Forest project.
3. `python experiments/paper_comparison.py` - adds XGBoost, MCC, AUPRC, ANOVA/MI rankings, Kruskal-Wallis,
   repeated splits, the compact "MI intersect ANOVA" feature core, and the leakage demonstration.
   Outputs: `research/results/paper_comparison/` (CSV tables, `summary.txt`, 3 figures).

4. `python experiments/reproduce_paper.py` - tries to reproduce the paper's sample statistics (class mix, max MI,
   max ANOVA F) with several sampling methods. Needs the FULL MedSec-25 CSV in `full_data/` at the repository root
   (local only, never committed). Output: `research/results/paper_comparison/reproduction_attempt.csv`.
5. `python experiments/time_aware_experiment.py` - our extension: time-aware split (first 80% of each class's
   timeline for training, last 20% for testing; Timestamp is used only to order rows, never as a feature) and
   Exfiltration threshold tuning (threshold chosen on a validation block, never on the test block).
   Needs the 10,000-flow sample (with its `Timestamp` column) in `dataset/`.
   Output: `research/results/paper_comparison/time_aware/`.
6. `python experiments/full_time_aware_audit.py` - the same random vs time-aware comparison on the FULL file
   (`full_data/MedSec-25.csv`, every 4th flow in time order), XGBoost, with ports kept and with ports removed.
   Output: `research/results/paper_comparison/full_time_aware/full_time_aware_audit.csv`.

---

## 14. Full-stack: Angular + PHP API + Flask ML service

```mermaid
flowchart LR
  B[Browser] -->|":4200 (80 on EC2)"| N["frontend<br/>nginx + Angular"]
  N -->|"/api/* (prefix stripped)"| P["php-api<br/>PHP 8.3 + Apache<br/>SQLite volume"]
  P -->|"POST /predict<br/>http://ml-service:5000"| M["ml-service<br/>Flask + scikit-learn"]
  subgraph iomt-net [Docker bridge network iomt-net]
    N
    P
    M
  end
```

- **frontend** (Angular 22): login/register, flow catalog, flow details with "Run prediction", custom 65-field
  prediction form, my saved results. Bearer token added by an HTTP interceptor; pages behind a route guard.
- **php-api** (`backend-php/`): REST API with users, bearer tokens, catalog, predictions and saved results (SQLite).
  PHP cannot load the scikit-learn model, so it validates the request and calls the ML service over the Docker network.
- **ml-service** (`ml-service/`): Flask `GET /health`, `POST /predict`; the only place that knows the feature list.
- Only the frontend port is published; php-api and ml-service are reachable only inside `iomt-net`.

| Method + route (browser uses `/api/...`) | Auth | Purpose |
|---|---|---|
| `GET /health` | - | 200 ok / 503 degraded (database + ML service) |
| `POST /register`, `POST /login` | - | create account (201 / 409 / 422); get `{token, expires_at}` (401 on bad credentials) |
| `POST /logout`, `GET /me` | bearer | end session; current user |
| `GET /flows?class=&page=`, `GET /flows/{id}` | bearer | catalog listing and details (features + stored prediction) |
| `POST /predict` | bearer | features (or `{features, flow_id}`) -> ML service -> saved result -> prediction + `result_id` |
| `GET /results`, `GET /results/{id}` | bearer | the user's saved predictions |

## 15. Local and Docker Compose guide

**One command (Docker Desktop running), from the repository root:**

```powershell
copy .env.example .env               # every variable is documented inside
docker compose up -d --build --wait  # builds 3 images, starts them in order, waits until all are healthy
docker compose ps                    # iomt-ml-service, iomt-php-api, iomt-frontend: Up (healthy)
python scripts/e2e_test.py           # 11 end-to-end checks through http://localhost:4200
docker compose down                  # stop (add -v to also delete the SQLite volume)
```

Open http://localhost:4200, register, open a flow and click "Run prediction".
If Docker Desktop is unstable, build one image at a time: `docker compose build ml-service`, then `php-api`, then `frontend`.
Images are tagged `iomt-<service>:1.0.0` (`IMAGE_TAG` in `.env`) and `iomt-<service>:latest`.

**Debugging:** `docker compose -f compose.yaml -f compose.dev.yaml up -d` also publishes ml-service on
127.0.0.1:5000 and php-api on 127.0.0.1:8080.

**Frontend development with live reload:** start the two back-end services with the debug override
(`docker compose -f compose.yaml -f compose.dev.yaml up -d ml-service php-api`), then in `frontend/`:
`npm ci` and `npm start` (the dev proxy `proxy.conf.json` forwards `/api/*` to the PHP API on 127.0.0.1:8080).

**Tests per tier:**

| Tier | Command |
|---|---|
| ML service | `pip install -r ml-service/requirements-dev.txt`; `python -m pytest ml-service -v` |
| PHP API | `docker build --target test ./backend-php` (runs `php -l`, PHPStan level 6, PHPUnit) or, with PHP 8.3 + Composer: `cd backend-php; composer install; composer lint; composer stan; composer test` |
| Frontend | `cd frontend; npm ci; npm run lint; npm test; npm run build -- --configuration production` |
| Whole stack | `python scripts/e2e_test.py [base_url]` and `python scripts/api_cors_test.py [base_url]` |

| File | Purpose |
|---|---|
| `ml-service/Dockerfile` | multi-stage: wheel build -> `python:3.12-slim` runtime, non-root, healthcheck |
| `backend-php/Dockerfile` | multi-stage: composer -> `test` (lint, PHPStan, PHPUnit) -> `php:8.3-apache` runtime (non-root, port 8080) |
| `frontend/Dockerfile`, `frontend/nginx.conf` | `node:24-alpine` build -> `nginx:1.27-alpine`; SPA fallback; `/api/` proxied to `php-api:8080` |
| `compose.yaml` | 3 services, custom bridge network `iomt-net`, named volume `iomt-php-data`, healthchecks, start order |
| `.env.example` | `FRONTEND_PORT`, `CORS_ORIGIN`, `ML_SERVICE_URL`, `DB_PATH`, `TOKEN_TTL_HOURS`, `IMAGE_TAG`, `APP_ENV` |

## 16. CI/CD (three independent pipelines)

| Workflow | Runs when | What it does |
|---|---|---|
| `.github/workflows/backend-ci.yml` | only `backend-php/**`, `ml-service/**` change | PHP: `composer validate`, `php -l`, PHPStan, PHPUnit (JUnit artifact); ML: pytest |
| `.github/workflows/frontend-ci.yml` | only `frontend/**` changes | ESLint, Vitest unit tests, production build (artifact) |
| `.github/workflows/integration-e2e.yml` | every push / PR to `main` and `develop` | file-size check, `docker compose build` + `up --wait`, `scripts/e2e_test.py`, CORS check, logs on failure; then `deploy` (needs `e2e`, `main` only, skipped when the EC2 secrets are not set) |

No workflow calls another: a backend-only change does not start `frontend-ci`, and the other way round.
What the pipelines prove: the code passes its checks and the images build and work together. They do not prove model
accuracy on new networks.
