"""
Pin ml-service requirements to the versions installed in the environment that TRAINED the model.

A pickled scikit-learn model only loads reliably with the scikit-learn version that created it,
so run this in the same environment as `research/main.py` + `tools/package_model.py`:
    python ml-service/tools/make_requirements.py

Writes:
  ml-service/requirements.txt       runtime packages (installed in the Docker image)
  ml-service/requirements-dev.txt   runtime + test tools (CI / local tests)
"""
from importlib.metadata import version
from pathlib import Path

SERVICE = Path(__file__).resolve().parents[1]
RUNTIME = ["flask", "pandas", "numpy", "scikit-learn", "scipy", "joblib"]
DEV = ["pytest"]

runtime = [f"{name}=={version(name)}" for name in RUNTIME]
dev = ["-r requirements.txt"] + [f"{name}=={version(name)}" for name in DEV]
(SERVICE / "requirements.txt").write_text("\n".join(runtime) + "\n", encoding="utf-8")
(SERVICE / "requirements-dev.txt").write_text("\n".join(dev) + "\n", encoding="utf-8")
print("requirements.txt:\n  " + "\n  ".join(runtime))
print("requirements-dev.txt:\n  " + "\n  ".join(dev))
