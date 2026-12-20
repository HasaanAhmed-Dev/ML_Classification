# CAPSTONE_PLAN.md - End-to-End Multi-Technology DevOps & Reproducible Research Capstone

> **Save this file as `D:\ML_Classification_Project\CAPSTONE_PLAN.md` (repository root) BEFORE starting Claude Code.** If it cannot find it, it must stop and ask.
> Owner: Hasaan Ahmed (GitHub: HasaanAhmed-Dev). Repository: https://github.com/HasaanAhmed-Dev/ML_Classification
> Assignment PDF: `DevOps_Lab_SemesterVII_Project_Final.pdf` (5 modules x 20% = 100 marks).
> Deadline written in the PDF: **11:59 PM, 19 December 2026**. Confirm any extension with the instructor.

---

## 0. PROMPT TO PASTE INTO CLAUDE CODE

```text
You are the lead DevOps + research software engineer for this repository. Read CAPSTONE_PLAN.md completely
before touching anything, then execute it phase by phase (P0 to P12).

IMPORTANT - THE REPOSITORY IS MESSY. It grew over many iterations and contains duplicated, generated,
nested and obsolete files (for example a nested php_pack/ folder, frontend_overlay/ helpers, old workflows,
old proxy configs, generated results, stray zips). Do NOT build on top of the mess. In phase P1:
  1. Audit every tracked file (git ls-files) and classify it KEEP / MOVE / DELETE using section 3.
  2. Delete everything that is junk, generated, duplicated or superseded. Do not keep "just in case" files.
  3. Rebuild the repository into the exact layout in section 4, moving files with `git mv` to keep history.
  4. Record every deletion and move with a reason in docs/CLEANUP_LOG.md.
  Ask me before deleting only the files marked ASK in section 3. Create a backup branch first.
The current branch is `capstone-integration` (not main) and it has one uncommitted change in compose.yaml: use
this branch as the base, show me `git diff compose.yaml` and ask me what to do with it before the backup branch.

Rules: Windows 11 + PowerShell + Docker Desktop (it has had storage errors: build images one at a time and fall
back to GitHub Actions / the EC2 server if the local build fails). Work on branches (main, develop, feature/*),
commit small and often with clear messages, never force-push, never commit secrets, .env, the full dataset or
files over 50 MB. After every phase run its verification commands and show me the real output. Never invent
numbers, screenshots or results: if something needs my AWS account, GitHub secrets, a screenshot or a journal
choice, stop and tell me exactly what to do (section 9). Finish by running the final audit in section 10.
```

---

## 1. Mission and grading

Turn the semester research project into a containerized, CI-validated, cloud-hosted multi-technology system plus a journal-format paper.

| Module | % | What the grader checks | Evidence required |
|---|---|---|---|
| 1 Git, dataset, separate CI | 20 | repo with dataset, branching, **independent** `backend-ci.yml` (PHP/Composer/PHPUnit) and `frontend-ci.yml` (Node/lint/build) | repo link, `dataset/`, green CI screenshots |
| 2 Docker and Compose | 20 | separate Dockerfiles + `.dockerignore`, semantic tags, one-command `compose.yaml`, bridge network, `.env` | Dockerfiles, `compose.yaml`, `docker compose ps` output |
| 3 Integration and E2E | 20 | REST + CORS, end-to-end flows (register/login, catalog list/detail, research prediction, result submission), third pipeline `integration-e2e.yml` that **blocks deployment** on failure | workflow logs, UI screenshots of live PHP + model responses |
| 4 AWS EC2 | 20 | EC2 + Docker/Compose, least-privilege Security Group, public IP/DNS | live URL, Security Group screenshot, browser demo |
| 5 Ansible and paper | 20 | idempotent `install_monitoring.yml` across all running containers; Overleaf LaTeX paper in a real journal template | inventory + playbook + output log, `paper/` source + PDF |

Mandatory stack: **PHP backend** (Composer, `php -l`/PHPStan, PHPUnit) + **Angular** frontend + the existing **Python ML model** as an internal microservice called by PHP over the Docker network.

---

## 2. Context Claude Code must know

### 2.1 Research project
- Domain: IoMT (Internet of Medical Things) intrusion detection, dataset **MedSec-25** (Kaggle, "MedSec-25: IoMT Cybersecurity Dataset").
- File: `MedSec-25.csv`, about 250 MB, **554,534 flows, 84 columns**, no missing/infinite values. Target column `Label`, 5 classes:
  Reconnaissance 401,683 (72.4%), Initial access 102,090 (18.4%), Exfiltration 25,915 (4.7%), Lateral movement 12,498 (2.3%), Benign 12,348 (2.2%).
- The file is **sorted by label in blocks**. Each class was captured in a separate session (different dates), so **`Timestamp` almost identifies the class** (data leakage).
  Never use `Flow ID`, `Src IP`, `Dst IP`, `Timestamp` as features. The main pipeline also excludes `Src Port`, `Dst Port`.
- Baseline paper: Hananto et al., "Characterization of Network Traffic Features for Intrusion Detection in IoMT Cybersecurity", INFORMATIK: Jurnal Ilmu Komputer 22(2), 2026. It is a **characterization study with no classifier results** (class balance, ANOVA/MI rankings, Kruskal-Wallis, violin plots on a 10,000-flow sample).
- Our work: Logistic Regression and Random Forest pipelines (`main.py`), XGBoost, MCC/AUPRC, ANOVA/MI/Kruskal-Wallis reproduction, **novel contribution = time-aware validity audit of MedSec-25** (random-split scores of about 94-98% macro F1 fall to about 67% under a time-aware split; Exfiltration recall falls from about 0.96 to about 0.04). Optional extras: unknown-stage warning, feature-group robustness.
- The dataset sample used everywhere is `sample_10k.csv`: a stratified random 10,000-flow sample of `MedSec-25.csv` (inf/NaN rows removed first, `random_state=42`, created by the user's own `make_sample.py`). It exists because the full file exceeds GitHub's 100 MB limit and the PDF allows "a documented sample subset if >100 MB".
- Models are trained on the cleaned sample (about 8,900 flows after de-duplication, about 65-67 numeric features). The saved model bundle is a scikit-learn Pipeline (preprocessing + Random Forest), loaded by Flask.

### 2.2 Results already obtained (re-run and re-verify before putting any number in the paper or README)
These came from an assistant's sandbox, **not yet reproduced by the user for the final numbers**:
- 10k sample, random 80/20 split, leakage columns excluded: Random Forest macro F1 about 0.85-0.86, XGBoost about 0.86-0.88, Logistic Regression about 0.68-0.70.
- Time-aware split (first 80% of each class's timeline = train, last 20% = test): macro F1 about 0.69-0.71; Exfiltration recall about 0.08.
- Larger run (every 4th flow in time order, 138,634 flows, XGBoost, ports kept): random macro F1 0.937 / Exfiltration recall 0.959; time-aware macro F1 0.670 / Exfiltration recall 0.044. Without ports: 0.878 / 0.826 random, 0.672 / 0.047 time-aware.
- Reproduction of the paper's sample: its class mix can be reproduced exactly (counts 5092/2013/1457/971/467) but its very low relevance scores (MI max about 0.008, ANOVA F about 1-2) only appear with **shuffled labels** (a hypothesis, not proof).
- Reproduce with: `reproduce_paper.py`, `paper_comparison.py`, `time_aware_experiment.py`, `full_time_aware_audit.py` (these need the full CSV in `full_data/`, never committed).

### 2.3 What exists in the repo today (all of it needs cleanup, section 3)
- ML training pipeline: `main.py`, `config.py`, `src/` (data_loader, data_preprocessing, target_detection, train_models, evaluate_models, visualizations, utils), `requirements.txt`.
- `backend/`: Flask model service (`app.py`: `GET /health`, `POST /predict`), `package_model.py`, `make_payload.py`, `make_requirements.py`, tests, `models/model_bundle.joblib`, generated JSON/CSV samples.
- `backend-php/` (or inside the nested `php_pack/`): a small PHP gateway (`public/index.php`, `src/Gateway.php`, `tests/run_tests.php` - **no Composer, PHPUnit or PHPStan yet**, no users/catalog/results).
- `frontend/`: Angular 22 app with a 65-field form, 5 example flows, result bars, static "demo mode" for GitHub Pages. **No routing pages, login, lint or unit tests yet.**
- `compose.yaml` (3 services), `frontend/Dockerfile`, `.github/workflows/` (`ci.yml`, `pages.yml`, `docker-build.yml`), `ansible/`, `deploy/`, `scripts/` (from a previous "capstone pack"; only partly tested), GitHub release `v1.0.0`.
- Verified earlier **without real Docker**: Flask API, PHP gateway, Angular proxy chain, nginx production serving of the Angular build, CORS checks, an Ansible playbook run twice against localhost (second run `changed=0`).
- Findings of Claude Code's read-only audit (94 tracked files): loose copies at the repo root (`Gateway.php`, `index.php`, `run_tests.php`, `docker-build.yml`, `dockerignore.txt`, `proxy.conf.docker.json`), duplicated Python scripts at the root next to `src/` and `backend/`, the nested `php_pack/` (12 files) and `frontend_overlay/` (7 files).
- **`backend/models/model_bundle.joblib` is about 65 MB and already committed.** That explains the 66 MB Docker build context. GitHub accepts it (limit 100 MB) but warns above 50 MB.
- **Never verified**: a successful local `docker compose build`, any GitHub Actions run of the new workflows, EC2, Ansible against live containers.

### 2.4 Gap analysis against the PDF (what is still missing)
1. PHP backend must be a real application: Composer, PSR-4 classes, **user registration/login, record/catalog listing and details, result submission**, persistence, PHPUnit tests, PHPStan, `php -l`.
2. Workflows named exactly `backend-ci.yml`, `frontend-ci.yml`, `integration-e2e.yml`, with **path filters** for failure isolation, and a deploy gate.
3. Frontend: lint (ESLint), unit tests, login/catalog/prediction/history pages.
4. Docker: PHP image with Composer deps (multi-stage), semantic tags (`1.0.0` and `latest`), custom bridge network, everything configured via `.env`.
5. Repository layout must match section 4 (`dataset/`, `ml-service/`, `paper/`, ...).
6. README with the six required parts, EC2 + Ansible proof, LaTeX paper + PDF in `paper/`.

---

## 3. Cleanup protocol (do this first; the structure is messy)

Principle: **keep a file only if the README map, a Dockerfile, compose, a workflow, a test or the paper uses it.** Everything else is junk. Do not keep generated output, duplicates, nested copies or "maybe later" files.

Steps:
1. `git status` must be clean. Create `git branch backup/pre-cleanup` and tag `pre-cleanup`.
2. `git ls-files` and list directories; also list untracked-but-present junk (`__pycache__`, `.pytest_cache`, `node_modules`, `dist`, `.angular`, `*.zip`, `*.joblib` outside `ml-service/models/`, `results/`).
3. Classify with the table below, write the plan into `docs/CLEANUP_LOG.md`, then apply it with `git mv` / `git rm`.
4. Fix every path that the moves break (Python imports/config paths, Dockerfiles, compose build contexts, workflows, README), then run all tests.

| Current item | Action | New location / reason |
|---|---|---|
| `php_pack/` (nested copy of the PHP code, compose, workflow, proxy files) | **DELETE** after making sure `backend-php/` at the root has the code | nested by mistake; its workflow/proxy files were never active |
| `.github/workflows/ci.yml`, `docker-build.yml` | **DELETE** | replaced by `backend-ci.yml`, `frontend-ci.yml`, `integration-e2e.yml` |
| `.github/workflows/pages.yml` | **ASK / probably DELETE** | static Pages demo cannot work once login/catalog need the PHP API; the live demo becomes the EC2 URL |
| `frontend_overlay/`, `setup_frontend.py` | **DELETE** | helpers for regenerating the Angular app; the real source lives in `frontend/` |
| `frontend/proxy.conf.docker.json`, `proxy.conf.php.json` | **DELETE** (keep one dev `proxy.conf.json` pointing to the PHP API) | Docker now uses nginx for proxying |
| `frontend/README.md` (generated default) | **DELETE** | root README replaces it |
| `backend/` (Flask) | **MOVE** to `ml-service/` | PDF layout |
| `backend/make_payload.py`, `package_model.py`, `make_requirements.py` | **MOVE** to `ml-service/tools/` | model packaging helpers |
| generated `backend/sample_flows.json`, `sample_inputs.csv`, `feature_schema.json`, `test_payload.json` | **KEEP only what tests/seeding use**, move to `dataset/` or `ml-service/tests/fixtures/` | small, non-sensitive |
| root `main.py`, `config.py`, `src/`, `requirements.txt` | **MOVE** to `research/` | training and evaluation code |
| `paper_comparison.py`, `reproduce_paper.py`, `time_aware_experiment.py`, `full_time_aware_audit.py` | **MOVE** to `research/experiments/` | the paper's experiments |
| `data/sample_10k.csv`, `make_sample.py` | **MOVE** to `dataset/` | PDF layout |
| `full_data/` (the 250 MB CSV) | **never commit**; local only, git-ignored | exceeds 100 MB |
| root `models/`, `results/` | **DELETE from git** (regenerated); keep in `research/results/` only the few small CSV/PNG files cited by the paper | generated output |
| `docs/` | **KEEP**, use for `docs/evidence/` screenshots, `CLEANUP_LOG.md`, `aws_ec2_deploy.md` | |
| `scripts/`, `deploy/` (from the previous pack) | **KEEP after review**, remove anything unused | |
| root `Gateway.php`, `index.php`, `run_tests.php`, `docker-build.yml`, `dockerignore.txt`, `proxy.conf.docker.json` | **DELETE** | loose copies of files that belong in `backend-php/`, `.github/workflows/` or `frontend/`; confirm the real versions exist in their proper folders first |
| root `compose.yaml` uncommitted edit | **ASK** | show `git diff compose.yaml`; it is probably the old `./php_pack/backend-php` path fix, obsolete because compose is rewritten in P6 |
| `232055_Hasaan.txt` | **ASK** | probably an identification file; do not delete without asking |
| any `*.zip`, `*.pem`, `.env`, `__pycache__/`, `.pytest_cache/`, `node_modules/`, `dist/`, `.angular/`, `venv/` | **DELETE / git-ignore** | not source |
| duplicated `.gitignore` entries | **REWRITE** one clean `.gitignore` | keep `!.env.example` |

**Large file already in history (decision, do not deviate):** do NOT rewrite history and do NOT force-push (the repo has tags, a release and open work). The 65 MB `model_bundle.joblib` blob stays in history. Going forward, retrain a smaller model from the committed sample (P3), commit that instead, and add a size check so no new file over 50 MB is committed.

Also remove dead code and unused imports found during the move, and any README text that describes deleted things.

---

## 4. Target repository layout (must match the PDF)

```text
ML_Classification/                      # repo root (rename on GitHub optional: semester-research-devops)
├── backend-php/                        # MANDATORY PHP API
│   ├── composer.json  composer.lock    # require php ^8.3; dev: phpunit/phpunit, phpstan/phpstan
│   ├── phpunit.xml    phpstan.neon     # phpstan level 6+
│   ├── public/index.php                # front controller
│   ├── src/                            # PSR-4 namespace App\ (Router, Controllers, Services, Repositories, Auth, Http)
│   ├── database/schema.sql  seed.php   # SQLite schema + catalog seed
│   ├── tests/                          # PHPUnit unit + integration tests
│   ├── Dockerfile  .dockerignore
├── ml-service/                         # Flask inference microservice (internal)
│   ├── app.py  requirements.txt  Dockerfile  .dockerignore
│   ├── models/model_bundle.joblib      # small enough to commit (<50 MB)
│   ├── tools/                          # package_model.py, make_payload.py, make_requirements.py
│   └── tests/
├── frontend/                           # Angular UI
│   ├── src/  package.json  package-lock.json  eslint config
│   ├── nginx.conf  Dockerfile  .dockerignore
│   └── (unit tests + optional e2e/)
├── dataset/                            # research data
│   ├── sample_10k.csv                  # documented 10,000-flow sample
│   ├── DATA_DICTIONARY.md              # all 84 columns, which are excluded and why
│   ├── make_sample.py                  # how the sample was drawn (seed 42)
│   └── README.md                       # source (Kaggle link), licence note, how to obtain the full file
├── research/                           # training + experiments (extra folder, documented in README)
│   ├── main.py  config.py  src/  requirements.txt
│   ├── experiments/                    # reproduce_paper.py, paper_comparison.py, time_aware_experiment.py, full_time_aware_audit.py
│   └── results/                        # only the small tables/figures the paper cites
├── ansible/                            # ansible.cfg, inventory.ini, inventory.local.ini, requirements.yml, install_monitoring.yml, README.md
├── deploy/                             # ec2_setup.sh, deploy.sh
├── scripts/                            # e2e_test.py, api_cors_test.py, tag_images.sh
├── .github/workflows/
│   ├── backend-ci.yml                  # Pipeline 1 (path-filtered)
│   ├── frontend-ci.yml                 # Pipeline 2 (path-filtered)
│   └── integration-e2e.yml             # Pipeline 3 (combined quality gate + gated deploy)
├── paper/                              # Overleaf project: main.tex, references.bib, figures/, Journal_Manuscript.pdf
├── docs/                               # evidence/, CLEANUP_LOG.md, aws_ec2_deploy.md
├── compose.yaml                        # one-command stack
├── .env.example                        # every variable documented, no secrets
├── .gitignore
└── README.md                           # the six required parts (section 8)
```

---

## 5. Work plan (phases, tasks, acceptance criteria)

Branching: `main` (protected, always green), `develop`, and `feature/<phase>-<topic>`. One pull request per phase into `develop`; merge `develop` into `main` at the end of P7 and P12. Use meaningful commit messages (`feat:`, `fix:`, `chore:`, `docs:`, `ci:`).

### P0 - Safety and baseline
- [ ] Clean `git status`, backup branch `backup/pre-cleanup`, tag `pre-cleanup`.
- [ ] Create `develop`. Read the PDF and this file. Write down which files you will delete (list first, then apply).
- Done when: backup exists and `git log --oneline` shows the baseline.

### P1 - Cleanup and restructure (section 3 and 4)
- [ ] Apply the table in section 3 with `git mv`/`git rm`; create the folders in section 4.
- [ ] Consolidate `.gitignore`: Python caches, venv, `node_modules`, `dist`, `.angular`, `vendor/`, `.env`, `*.pem`, `full_data/`, root `models/`, `research/results/*` except cited files, `*.zip`; keep `!.env.example`, `!dataset/sample_10k.csv` only if the licence allows (see P2), `!ml-service/models/model_bundle.joblib`.
- [ ] Update every moved path (research `config.py` paths, `ml-service/tools/*` roots, tests, README).
- [ ] Write `docs/CLEANUP_LOG.md` (item, action, reason).
- Verify: `git ls-files | wc -l` drops; `git ls-files | Select-String "php_pack|frontend_overlay|\.zip$|\.pem$"` returns nothing; `python -m pytest ml-service` passes; `cd research; python main.py` still runs against `../dataset/sample_10k.csv`.

### P2 - Dataset module (`dataset/`)
- [ ] Place `sample_10k.csv` (the user's own file, not a regenerated one) and `make_sample.py`.
- [ ] `DATA_DICTIONARY.md`: all 84 columns grouped (identifiers/context, volume, rates, inter-arrival times, TCP flags, headers, subflow, active/idle, Label), with a column marking **excluded** features (Flow ID, Src IP, Dst IP, Timestamp, Src Port, Dst Port) and the leakage reason; the 10 constant columns; class counts.
- [ ] `dataset/README.md`: Kaggle source, "MedSec-25" paper citation, licence note, how to rebuild the sample, how to get the full file into `full_data/`.
- Verify: sample has 10,000 rows, 5 classes, file size under 10 MB; row counts quoted in docs match `pandas` output.

### P3 - ML service (`ml-service/`)
- [ ] Keep the Flask contract: `GET /health`, `POST /predict` (JSON object of feature name -> number; returns `prediction`, `confidence`, `probabilities`; 400 on schema mismatch or non-numeric values).
- [ ] Multi-stage Dockerfile (wheel build stage + slim runtime), `python:3.12-slim`, `FLASK_HOST=0.0.0.0`, healthcheck.
- [ ] **Retrain the model from the committed sample** so it is reproducible and small: record the exact command (`cd research; python main.py` with `CSV_FILE_NAME = "sample_10k.csv"`), lower `N_ESTIMATORS` (for example 100) and/or set `RF_MAX_DEPTH`/`RF_MIN_SAMPLES_LEAF` until `ml-service/models/model_bundle.joblib` is **under 20 MB**, re-run `ml-service/tools/package_model.py` and `make_payload.py`, then check the tests and the macro F1 still look reasonable. Report the old and new size. Find out which CSV produced the 65 MB bundle (it is far bigger than a 10k-sample model, which is about 3 MB) and tell me.
- [ ] Pin `requirements.txt` to the versions the model was trained with (scikit-learn version must match the pickle). Regenerate the bundle with `tools/package_model.py` if needed.
- Verify: `python -m pytest ml-service -v`.

### P4 - PHP backend (`backend-php/`) - the largest module
Rebuild as a proper Composer application (PHP 8.3, PSR-4 `App\`, strict types, no framework required; a micro-router is fine).
- [ ] `composer.json`: `require` php ^8.3, ext-curl, ext-json, ext-pdo; `require-dev` phpunit/phpunit, phpstan/phpstan; scripts `lint`, `stan`, `test`.
- [ ] Persistence: SQLite via PDO in a Docker volume (`DB_PATH`); `database/schema.sql`, idempotent seed of the catalog.
- [ ] Endpoints (browser calls them as `/api/<route>`; nginx strips `/api`):

| Method + route | Auth | Purpose |
|---|---|---|
| `GET /health` | no | gateway + ml-service status (200 ok / 503 degraded) |
| `POST /register` | no | `{email, password(>=8), name?}` -> 201; 409 duplicate; 422 invalid; password stored with `password_hash` |
| `POST /login` | no | -> `{token, expires_at}`; 401 invalid; token stored hashed, TTL from env |
| `POST /logout`, `GET /me` | bearer | session management |
| `GET /flows?class=&page=` | bearer | **catalog listing** of the example flows (seeded from `dataset`/sample flows) |
| `GET /flows/{id}` | bearer | **catalog details** (features + stored model prediction) |
| `POST /predict` | bearer | validate -> call ml-service -> **store a result row** -> return prediction + `result_id` |
| `GET /results`, `GET /results/{id}` | bearer | **result submission verification**: the user's saved predictions |

- [ ] Input validation, JSON error format, body-size limit, CORS from `CORS_ORIGIN` (allow `Authorization`, `Content-Type`, OPTIONS preflight 204), no logging of feature values or passwords.
- [ ] Tests: PHPUnit unit tests (validation, auth, repositories with in-memory SQLite, an ML client stub) and an HTTP-level test with a fake ml-service. Target at least 25 meaningful tests.
- [ ] Quality: `php -l` on every PHP file, PHPStan level 6 or higher with zero errors.
- [ ] Dockerfile (multi-stage): `composer:2` stage (`composer install --no-dev --optimize-autoloader`) -> `test` stage (dev deps; runs `php -l`, phpstan, phpunit) -> `runtime` `php:8.3-apache` (mod_rewrite, DocumentRoot `public/`, non-root user if feasible, healthcheck).
- Verify: `composer install; composer lint; composer stan; composer test`; `docker build --target test ./backend-php` succeeds.

### P5 - Frontend (`frontend/`)
- [ ] Pages (Angular Router, standalone components, signals): Login/Register, Catalog list, Flow details (+ "Run prediction"), Prediction form (the existing 65-field form as "custom input"), My results.
- [ ] Auth service + HTTP interceptor (Bearer token), route guard, clear error messages, loading states, accessible labels.
- [ ] Remove the static GitHub-Pages demo mode unless the user decides to keep it.
- [ ] ESLint (`ng add angular-eslint`), `npm run lint`; unit tests for services/guard/components (use the test runner the installed Angular version provides, run non-interactively); `npm run build -- --configuration production`.
- [ ] Dev proxy `proxy.conf.json` -> PHP API for `ng serve`.
- Verify: `npm ci; npm run lint; npm test (non-watch); npm run build`.

### P6 - Docker and Compose
- [ ] `frontend/Dockerfile`: stage 1 `node:24-alpine` build, stage 2 `nginx:1.27-alpine` serving `dist/frontend/browser` and proxying `/api/` to `php-api` (SPA fallback `try_files ... /index.html`).
- [ ] `.dockerignore` in every service (vendor, node_modules, venv, caches, `.env`, tests where not needed).
- [ ] `compose.yaml`: services `ml-service`, `php-api`, `frontend`; **custom bridge network** `iomt-net`; named volume for SQLite; healthchecks and `depends_on: condition: service_healthy`; all config from `.env`; only the frontend port published by default (a `compose.dev.yaml` may publish 5000/8080 for debugging).
- [ ] **Semantic tags**: each service has `image: iomt-<name>:${IMAGE_TAG:-1.0.0}` and `build.tags: ["iomt-<name>:latest"]`.
- [ ] `.env.example`: `FRONTEND_PORT`, `CORS_ORIGIN`, `ML_SERVICE_URL`, `DB_PATH`, `TOKEN_TTL_HOURS`, `IMAGE_TAG`, `APP_ENV`, each with a comment.
- Verify (one image at a time if Docker Desktop is unstable): `docker compose build ml-service; docker compose build php-api; docker compose build frontend; docker compose up -d --wait; docker compose ps; docker images`.

### P7 - CI/CD workflows (three independent pipelines)
- [ ] `backend-ci.yml` - `on: push/pull_request` with `paths: ['backend-php/**', 'ml-service/**', '.github/workflows/backend-ci.yml']`. Jobs: **php** (checkout, `shivammathur/setup-php`, composer cache, `composer install`, `php -l` on all files, PHPStan, PHPUnit with JUnit report, upload artifact) and **ml-service** (pytest). Its own `concurrency` group.
- [ ] `frontend-ci.yml` - `paths: ['frontend/**', '.github/workflows/frontend-ci.yml']`. checkout, setup-node 24, `npm ci`, lint, unit tests, production build, upload artifact.
- [ ] `integration-e2e.yml` - runs on push/PR to `main` and `develop` (no path filter): create `.env` from `.env.example`, `docker compose build`, `docker compose up -d --wait`, run `scripts/e2e_test.py` (P8) and a CORS check, dump `docker compose logs` on failure, `docker compose down -v` always. Add a **`deploy` job with `needs: e2e`**, `if: github.ref == 'refs/heads/main'`, that SSHes to EC2 and runs `deploy/deploy.sh`; it must be skipped (not failed) if the secrets `EC2_HOST`, `EC2_USER`, `EC2_SSH_KEY` are absent. A failing E2E assertion must block it.
- [ ] Strict isolation: no workflow may call another; a backend-only change must not run or mark the frontend workflow.
- [ ] Ask the user to enable branch protection on `main` requiring the three checks.
- Verify: push a backend-only change and a frontend-only change on feature branches and confirm only the matching workflow runs (screenshot evidence for the README).

### P8 - End-to-end tests (`scripts/e2e_test.py`, optional Playwright in `frontend/e2e/`)
Standard-library Python script (base URL as argument) that asserts, in order:
1. `GET /api/health` ok. 2. `POST /api/register` 201. 3. duplicate register 409. 4. `POST /api/login` returns a token; wrong password 401. 5. `GET /api/flows` returns 5 flows; `GET /api/flows/{id}` returns features. 6. `POST /api/predict` with a catalog flow's features returns one of the 5 class names and a `result_id`. 7. `GET /api/results` contains that result. 8. unauthenticated call returns 401. 9. non-numeric input returns 400. 10. CORS preflight returns 204 with the configured origin. Exit code 1 on any failure.
- Optional UI smoke test with Playwright: log in, open a flow, click predict, see the class name.

### P9 - AWS EC2 (the user performs the console steps; Claude Code prepares and checks)
- [ ] Review `deploy/ec2_setup.sh`, `deploy/deploy.sh`, `docs/aws_ec2_deploy.md` (Ubuntu 24.04, t3.small, 20 GB, swap, Docker Engine + Compose plugin, `FRONTEND_PORT=80`, `CORS_ORIGIN=http://<public-ip>`).
- [ ] Security Group, least privilege: SSH 22 from "My IP" only; HTTP 80 from anywhere; 443 only if TLS is configured; **do not open 5000/8080/4200**.
- [ ] After deployment: `curl http://<public-ip>/api/health`, open the site, log in, run a prediction. Save evidence in `docs/evidence/`.
- [ ] Optional: GitHub secrets for the gated deploy job. Remind the user to stop/terminate the instance and never commit `.pem`.

### P10 - Ansible (Module 5)
- [ ] `ansible/inventory.ini` listing all running containers (`iomt-ml-service`, `iomt-php-api`, `iomt-frontend`) with `ansible_connection=community.docker.docker`; `requirements.yml` for `community.docker`.
- [ ] `ansible/install_monitoring.yml`: idempotent; installs and verifies `curl` and `htop` in every container (Alpine via `apk`, Debian via `apt-get`; `gather_facts: false` and the `raw` module because Alpine has no Python); a second play checks the public endpoints. The first run reports `changed>0`, the second run **`changed=0`**.
- [ ] Run it on the EC2 host (or WSL) and keep both outputs in `docs/evidence/ansible_run1.txt` and `ansible_run2.txt`. Test locally first with `inventory.local.ini`.

### P11 - Journal paper (`paper/`)
- [ ] Ask the user for the **target journal/template** (IEEE, Springer, Elsevier or ACM). If undecided, use `IEEEtran` (journal mode). Put the official class/template files in `paper/`.
- [ ] Files: `main.tex`, `references.bib`, `figures/`, compiled `Journal_Manuscript.pdf` (the user compiles in Overleaf if no TeX distribution is installed; commit both source and PDF).
- [ ] Sections: Abstract, Introduction, Related Work (baseline paper and the 2026 MedSec-25 study by Jaiswal et al. that uses random splits), Dataset (MedSec-25, leakage columns), Methodology (baseline LR/RF, XGBoost, MCC/AUPRC, random vs time-aware split), Results (tables/figures regenerated from `research/results`), **"System Architecture, DevOps Pipeline & Reproducibility"** (required title: PHP/Angular/ML architecture diagram, Docker Compose, the three pipelines, EC2 deployment metrics, Ansible), Discussion and Limitations, Conclusion, References.
- [ ] Honest claims only: this is an evaluation/validity contribution, not a new algorithm; each class comes from one capture session so even time-aware scores are optimistic; Docker workflows prove images build and run, not model accuracy.
- Verify: no number in the paper without a source file; compile without errors or undefined references.

### P12 - README, evidence and final audit
- [ ] Root `README.md` with the six required parts (section 8) and an architecture diagram (Mermaid or PNG).
- [ ] `docs/evidence/` with named screenshots (section 9) linked from the README.
- [ ] Run the final audit (section 10), merge `develop` into `main`, tag `v2.0.0`, publish a GitHub release with the live URL.

---

## 6. Environment variables (documented in `.env.example`)

| Variable | Default | Used by |
|---|---|---|
| `FRONTEND_PORT` | 4200 (80 on EC2) | published port of the nginx frontend |
| `CORS_ORIGIN` | `http://localhost:4200` | PHP CORS header (set to `http://<public-ip>` on EC2) |
| `ML_SERVICE_URL` | `http://ml-service:5000` | PHP -> Flask |
| `DB_PATH` | `/var/www/data/app.db` | PHP SQLite file (named volume) |
| `TOKEN_TTL_HOURS` | 12 | bearer token lifetime |
| `IMAGE_TAG` | `1.0.0` | semantic image tag (plus `latest`) |
| `APP_ENV` | `production` | error verbosity |

---

## 7. Known pitfalls (learned the hard way)

- **Docker Desktop storage errors** (`read-only file system`, `input/output error`) happened on the user's PC. Build images **one at a time**, update Docker Desktop, keep 15-20 GB free, limit WSL memory (`%UserProfile%\.wslconfig`: `[wsl2]` / `memory=4GB`), `docker builder prune -af`. If local builds still fail, rely on GitHub Actions and build on the EC2 server (plain Linux Docker).
- The user's earlier backend build context was **66 MB**: check `ml-service/models/` size; lower `N_ESTIMATORS` or set `RF_MAX_DEPTH` in `research/config.py` and re-package if the bundle is large (GitHub rejects files over 100 MB).
- Local Python is 3.14; Docker/CI use **3.12**. A pickled scikit-learn model needs the same scikit-learn version everywhere: pin it.
- PowerShell: `curl` is an alias (use `Invoke-RestMethod`); `.env` must be copied with `copy .env.example .env`.
- `.gitignore` pattern `.env.*` also hides `.env.example`: keep the `!.env.example` exception.
- Angular 22 needs Node 22.22.3+ or 24.15+. `nginx` resolves `php-api` at start-up, so use `depends_on: service_healthy`.
- The paper's own figure numbering is inconsistent; do not copy its figure references.
- Never describe the old GitHub Pages page as a live model: it only showed stored results.

---

## 8. README.md requirements (PDF section 4) - exact outline

1. Research Contribution & Dataset (title, problem, baseline paper citation, novel contribution, dataset details, metrics)
2. Multi-Technology Architecture (diagram + how Angular, PHP and the ML service communicate)
3. Local & Docker Compose Guide (copy `.env.example`, run commands, test commands for each tier)
4. Decoupled & Combined CI/CD Evidence (green screenshots of `backend-ci.yml`, `frontend-ci.yml`, `integration-e2e.yml`)
5. AWS EC2 & Ansible Proof-of-Work (instance specs, Security Group rules, live URL screenshot, Ansible output)
6. Research Manuscript & Citation (link to `paper/Journal_Manuscript.pdf`, journal details)

---

## 9. What only the user can do (Claude Code must stop and ask)

- [ ] Confirm which files marked ASK may be deleted (`232055_Hasaan.txt`, `pages.yml`).
- [ ] Decide what happens to the uncommitted `compose.yaml` edit (default: discard after viewing the diff).
- [ ] Large model blob in history: default is to leave it (no history rewrite). Only change this if the user explicitly asks.
- [ ] Choose the **target journal/template** and compile the PDF on Overleaf.
- [ ] Run Docker Desktop builds locally and paste real output; fix Docker Desktop if it fails.
- [ ] AWS: create the EC2 instance, key pair and Security Group; SSH in; run the deploy scripts; take screenshots; stop the instance afterwards.
- [ ] GitHub: enable branch protection, add Actions secrets for the gated deploy, create pull requests/merge if not automated.
- [ ] Take the evidence screenshots, named exactly: `01_backend_ci_green.png`, `02_frontend_ci_green.png`, `03_integration_e2e_green.png`, `04_compose_ps.png`, `05_docker_images.png`, `06_app_login_catalog.png`, `07_prediction_result.png`, `08_ec2_instance.png`, `09_security_group.png`, `10_public_url.png`, `11_ansible_run1.png`, `12_ansible_run2_changed0.png`.
- [ ] Re-run the experiments on the user's machine so the paper's numbers are the user's own.
- [ ] Disclose AI assistance as required by the course.

---

## 10. Final audit (run before submission; show the output)

- [ ] `git ls-files` contains no `.csv` except `dataset/sample_10k.csv` (+ tiny fixtures), no `.pem`, `.env`, `.zip`, `node_modules`, `vendor`, `__pycache__`, `php_pack`.
- [ ] Tree matches section 4; `docs/CLEANUP_LOG.md` exists.
- [ ] Module 1: three branches exist; `backend-ci.yml` and `frontend-ci.yml` are path-filtered and green; a backend-only commit does not run the frontend workflow.
- [ ] Module 2: `docker compose up -d --build` starts everything from a clean clone with only `.env` copied; `docker compose ps` shows all services healthy; images tagged `1.0.0` and `latest`; custom network visible in `docker network ls`.
- [ ] Module 3: `scripts/e2e_test.py` passes locally and in `integration-e2e.yml`; deploy job needs `e2e`; UI screenshots exist.
- [ ] Module 4: public URL works; Security Group only 22 (my IP), 80 (and 443 if used).
- [ ] Module 5: Ansible second run `changed=0`; `paper/` contains `.tex`, `.bib`, figures and `Journal_Manuscript.pdf`; the reproducibility section exists.
- [ ] README has all six parts with working links; the release `v2.0.0` is published.
