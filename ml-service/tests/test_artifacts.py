"""Checks of the service's own artefacts (no other tier is touched, so backend CI stays isolated)."""
import re
from pathlib import Path

import joblib
import pytest
import sklearn

SERVICE = Path(__file__).resolve().parents[1]
BUNDLE_PATH = SERVICE / "models" / "model_bundle.joblib"
MAX_BUNDLE_MB = 20      # CAPSTONE_PLAN P3 target; GitHub warns above 50 MB and rejects above 100 MB


def _pins(path):
    pins = {}
    for line in path.read_text(encoding="utf-8").splitlines():
        line = line.split("#")[0].strip()
        if line and not line.startswith("-r"):
            name, sep, ver = line.partition("==")
            assert sep, f"{path.name}: '{line}' is not pinned with =="
            pins[name.strip().lower()] = ver.strip()
    return pins


def test_source_files_exist():
    for name in ("app.py", "requirements.txt", "requirements-dev.txt", "Dockerfile", ".dockerignore"):
        assert (SERVICE / name).exists(), name


def test_bundle_is_small_enough():
    size_mb = BUNDLE_PATH.stat().st_size / 1e6
    assert size_mb < MAX_BUNDLE_MB, f"model bundle is {size_mb:.1f} MB"


@pytest.fixture(scope="module")
def bundle():
    return joblib.load(BUNDLE_PATH)


def test_bundle_contents(bundle):
    assert {"pipeline", "features", "class_names", "target", "sklearn_version"} <= set(bundle)
    assert len(bundle["features"]) == len(set(bundle["features"])) > 0
    assert len(bundle["class_names"]) == 5
    assert hasattr(bundle["pipeline"], "predict_proba")


def test_requirements_pin_training_sklearn(bundle):
    pins = _pins(SERVICE / "requirements.txt")
    assert pins["scikit-learn"] == bundle["sklearn_version"], "requirements.txt must pin the training version"


def test_installed_sklearn_matches_training(bundle):
    assert sklearn.__version__ == bundle["sklearn_version"], (
        f"installed scikit-learn {sklearn.__version__} != training version {bundle['sklearn_version']}: "
        "pip install -r ml-service/requirements-dev.txt")


def test_dev_requirements_are_pinned():
    pins = _pins(SERVICE / "requirements-dev.txt")
    assert "pytest" in pins


def test_dockerfile_contract():
    text = (SERVICE / "Dockerfile").read_text(encoding="utf-8")
    assert len(re.findall(r"^FROM python:3\.12-slim", text, re.M)) == 2, "multi-stage python:3.12-slim expected"
    assert "FLASK_HOST=0.0.0.0" in text
    assert "HEALTHCHECK" in text
    assert re.search(r"^USER\s+\S+", text, re.M), "runtime must not run as root"
