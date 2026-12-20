# Cleanup log (Phase P1)

Baseline: commit `00b70d8` on `capstone-integration` (= `main` = `origin/main`).
Safety net: branch `backup/pre-cleanup`, tag `pre-cleanup`. Work branch: `feature/p1-cleanup` (from `develop`).
Uncommitted `compose.yaml` edit (`build: ./php_pack/backend-php`) was **stashed**, not committed: `stash@{0}`.
It is obsolete because the committed `compose.yaml` already uses `./backend-php`, which this cleanup creates.

Rule applied (CAPSTONE_PLAN.md section 3): a file stays only if the README, a Dockerfile, compose, a workflow,
a test or the paper uses it. Moves use `git mv` so history is kept.

Tracked files before: **94**.

## 1. Duplicates verified byte-for-byte before deletion

`cmp` showed these pairs are identical, so deleting the first copy loses nothing:

| Deleted copy | Identical to (kept / moved) |
|---|---|
| `Gateway.php` | `php_pack/backend-php/src/Gateway.php` -> `backend-php/src/Gateway.php` |
| `index.php` | `php_pack/backend-php/public/index.php` -> `backend-php/public/index.php` |
| `run_tests.php` | `php_pack/backend-php/tests/run_tests.php` -> `backend-php/tests/run_tests.php` |
| `Dockerfile` (root) | `php_pack/backend-php/Dockerfile` -> `backend-php/Dockerfile` |
| `dockerignore.txt` | `php_pack/backend-php/.dockerignore` -> `backend-php/.dockerignore` |
| `docker-build.yml` (root) | `php_pack/.github/workflows/docker-build.yml` (also deleted) |
| `proxy.conf.docker.json` (root) | `php_pack/frontend/proxy.conf.docker.json` (content reused, see 3) |
| `frontend_overlay/src/app/*` (5 files) | `frontend/src/app/*` (same content) |
| `frontend_overlay/proxy.conf*.json` | `frontend/proxy.conf*.json` |
| `php_pack/frontend_overlay/*` | `php_pack/frontend/*` |

## 2. Moves (`git mv`)

| From | To | Reason |
|---|---|---|
| `php_pack/backend-php/` (Dockerfile, .dockerignore, public/index.php, src/Gateway.php, tests/run_tests.php) | `backend-php/` | the only real PHP code was nested by mistake; PDF layout. Rebuilt with Composer in P4 |
| `backend/app.py`, `requirements.txt`, `Dockerfile`, `.dockerignore` | `ml-service/` | PDF layout |
| `backend/models/model_bundle.joblib` | `ml-service/models/model_bundle.joblib` | still 65 MB; replaced by a small retrained bundle in P3. Old blob stays in history (no rewrite, per plan) |
| `backend/tests/*` | `ml-service/tests/` | tests follow the service |
| `backend/test_pipeline.py` | `ml-service/tests/test_pipeline.py` | it is a pytest test; belongs in tests/ |
| `backend/test_payload.json` | `ml-service/tests/fixtures/test_payload.json` | used by the tests |
| `backend/package_model.py`, `make_payload.py`, `make_requirements.py` | `ml-service/tools/` | model packaging helpers |
| `backend/sample_flows.json` | `dataset/sample_flows.json` | the 5 example flows; seed for the PHP catalog in P4 |
| `main.py`, `config.py`, `requirements.txt`, `src/` (8 files) | `research/` | training and evaluation code |
| `paper_comparison.py`, `reproduce_paper.py`, `time_aware_experiment.py` | `research/experiments/` | the paper's experiments |

## 3. Deletions (`git rm`)

| File | Reason |
|---|---|
| `Gateway.php`, `index.php`, `run_tests.php`, `Dockerfile`, `dockerignore.txt` (root) | loose duplicates of the PHP app (see 1) |
| `docker-build.yml`, `proxy.conf.docker.json` (root) | loose duplicates (see 1) |
| `php_pack/.github/workflows/docker-build.yml` | nested workflow, never active (GitHub only reads the root `.github/`) |
| `php_pack/compose.yaml` | same as root `compose.yaml` except one line; root file is kept |
| `php_pack/README.md` | copy of root README; its newer section 15 (PHP gateway) is merged into the root README |
| `php_pack/frontend/proxy.conf.docker.json`, `proxy.conf.php.json` | content moved into `frontend/proxy.conf.docker.json` / `frontend/proxy.conf.json` |
| `php_pack/frontend_overlay/proxy.conf.docker.json`, `proxy.conf.php.json` | duplicates of the above |
| `frontend_overlay/` (7 files) | regeneration helpers, identical to `frontend/` |
| `setup_frontend.py` | regenerated `frontend/src/app/*` from `frontend_overlay/`; no longer used |
| `.github/workflows/ci.yml` | replaced by `backend-ci.yml` / `frontend-ci.yml` in P7 |
| `.github/workflows/docker-build.yml` | replaced by `integration-e2e.yml` in P7 (it also targets a `backend` service that no longer exists) |
| `.github/workflows/pages.yml` | **user decision**: GitHub Pages demo removed; live demo becomes the EC2 URL |
| `frontend/README.md` | generated Angular default; root README replaces it |
| `backend/feature_schema.json` | only consumer was `setup_frontend.py` (deleted); `frontend/src/app/feature-schema.ts` already holds the data |
| `backend/sample_inputs.csv` | not used by any test, Dockerfile or code |
| `data/.gitkeep`, `models/.gitkeep`, `results/.gitkeep` | root `data/`, `models/`, `results/` replaced by `dataset/`, `research/models/`, `research/results/` (generated, git-ignored) |

Until P7 there is intentionally **no CI workflow** (old ones deleted, new ones not yet written).

## 4. Edits that the moves require (no new features)

| File | Change |
|---|---|
| `research/config.py` | `DATA_DIR` -> `<repo>/dataset`; `MODELS_DIR`/`RESULTS_DIR` -> `research/models`, `research/results` |
| `research/experiments/*.py` | add `research/` to `sys.path` so `import config` / `from src ...` keep working; `reproduce_paper.py` reads `<repo>/full_data/` and writes to `research/results/paper_comparison/` |
| `ml-service/tools/package_model.py` | read `research/models/`, write `ml-service/models/model_bundle.joblib` |
| `ml-service/tools/make_payload.py` | read the bundle from `ml-service/models/`; write `ml-service/tests/fixtures/test_payload.json` and `dataset/sample_flows.json` only (dead outputs `feature_schema.json`, `sample_inputs.csv` removed) |
| `ml-service/tools/make_requirements.py` | write `ml-service/requirements.txt` (tools/ is one level deeper now) |
| `ml-service/tests/*` | new paths (`fixtures/test_payload.json`, `ml-service/app.py`) |
| `ml-service/.dockerignore` | ignore `tools/` instead of the old `make_*.py` / sample files |
| `compose.yaml` | `ml-service` builds `./ml-service`; `php-api` builds `./backend-php` (already in the committed file) |
| `frontend/proxy.conf.json` | dev proxy now targets the PHP API `http://127.0.0.1:8080` (content of `proxy.conf.php.json`) |
| `frontend/proxy.conf.docker.json` | points to `http://php-api:8080` instead of the non-existent `backend:5000`. **Kept until P6**, because the current frontend Dockerfile still runs the dev server; deleted in P6 when nginx replaces it |
| `frontend/src/app/app.ts`, `app.html` | **user decision**: GitHub Pages demo mode removed (`deployedStatic`, `isDemo`, stored-result notice) |
| `frontend/src/app/sample-flows.ts` | header comment no longer claims it is generated by the deleted `setup_frontend.py` |
| `.gitignore` | rewritten once (see file) |
| `README.md` | paths updated, PHP section from `php_pack/README.md` merged, Pages/`frontend_overlay` text removed. Full rewrite in P12 |
| `docs/README.md` | describes `docs/evidence/` instead of GitHub Pages screenshots |

## 5. New files

| File | Reason |
|---|---|
| `docs/CLEANUP_LOG.md` | this log |
| `CAPSTONE_PLAN.md` (root) | the plan, saved where it says it must live |
| `dataset/README.md` | placeholder: tells you where to put your own `sample_10k.csv` (full content in P2) |

## 6. Kept unchanged (explicitly)

`232055_Hasaan.txt` (user decision: identification file, stays at root), `README.md`, `.gitignore` (rewritten),
`docs/README.md`, all of `frontend/` except the items above (`src/`, `public/`, `angular.json`, `package*.json`,
`tsconfig*.json`, `.editorconfig`, `.prettierrc`, `.gitignore`, `.dockerignore`, `Dockerfile`).

## 7. Not in the repository (the plan expects them; to be created later or supplied by you)

| Item | Status |
|---|---|
| `dataset/sample_10k.csv` | owner had no separate sample (the old file was the full dataset); regenerated from the official Kaggle file by the new `dataset/make_sample.py` (owner decision) |
| `make_sample.py` | not in the repo or its history; rewritten as `dataset/make_sample.py` following the documented method (seed 42) |
| `full_time_aware_audit.py` | not in the repo or its history; written in P2 as `research/experiments/full_time_aware_audit.py` (owner decision) |
| `ansible/`, `deploy/`, `scripts/` | do not exist in the repo; created in P8-P10 |

## 8. Local files (not tracked by git, left on disk, not touched by git commands)

| Path | Finding / proposal |
|---|---|
| `data/sample_10k.csv` | **248,987,757 bytes: this is the FULL MedSec-25 file under the sample's name, not a 10k sample.** It is the reason the bundle is 65 MB (the local `models/random_forest_model.joblib` is 51.8 MB). Proposal: move it to `full_data/MedSec-25.csv` (local only) |
| `models/*.joblib`, `results/*` (root) | old generated outputs of that full-file run; orphaned after the move. Delete when you like |
| `__pycache__/`, `.pytest_cache/`, `backend/__pycache__/`, `backend/tests/__pycache__/` | caches: deleted |
| `.venv/`, `frontend/node_modules/`, `frontend/.angular/`, `frontend/.vscode/` | local tooling, git-ignored, kept |

## 9. Result (applied after approval)

- Commits on `feature/p1-cleanup`: `41b7bed` restructure (33 renames, 31 deletions), `1d0932e` path fixes.
- Tracked files: **94 -> 66** (incl. this log, `CAPSTONE_PLAN.md`, `dataset/README.md`).
- `python -m pytest ml-service -v`: 6 passed (scikit-learn InconsistentVersionWarning: bundle pickled with 1.8.0, local 1.9.1; fixed in P3).
- `research/main.py` on `dataset/sample_10k.csv`: completed in 16.1 s, 7,138 train / 1,785 test rows; macro F1 LR 0.7018, RF 0.8408. RF model 2.2 MB (the old 51.8 MB model came from the full 554k-row file).
- Still over 50 MB: `ml-service/models/model_bundle.joblib` (63.4 MB), replaced by a retrained small bundle in P3.
- Full MedSec-25.csv moved (local only) to `full_data/MedSec-25.csv`. The identical local copy `data/sample_10k.csv` and the empty `data/` folder were deleted (owner decision).

## 10. Later phases (P5-P8)

| Item | Action | Reason |
|---|---|---|
| `frontend/src/app/prediction.service.ts` | deleted | replaced by `core/api.service.ts` (typed client of the PHP API) |
| `frontend/src/app/sample-flows.ts` | deleted | example flows now come from the PHP catalog (`GET /api/flows`), no stale copy in the UI |
| `frontend/src/app/app.css` | deleted | styles moved to `src/styles.css` (shared by all pages) |
| `frontend/src/app/feature-schema.ts` | moved to `core/feature-schema.ts` | grouped with the other core files |
| `frontend/proxy.conf.docker.json` | deleted (P6, as planned) | nginx now proxies `/api/` in the frontend image |
| `backend-php/src/Gateway.php`, `tests/run_tests.php` | deleted (P4) | replaced by the Composer application and PHPUnit tests |
