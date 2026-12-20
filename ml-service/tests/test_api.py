"""Stage 7 - four automated API tests (run from the repository root: python -m pytest ml-service -v)."""
import json
from pathlib import Path

FIXTURES = Path(__file__).resolve().parent / "fixtures"
PAYLOAD = json.loads((FIXTURES / "test_payload.json").read_text(encoding="utf-8"))


def test_health_ok(client):
    response = client.get("/health")
    assert response.status_code == 200
    body = response.get_json()
    assert body["status"] == "ok" and body["features"] > 0


def test_predict_valid_input(client):
    response = client.post("/predict", json=PAYLOAD["input"])
    assert response.status_code == 200
    body = response.get_json()
    assert body["prediction"] == PAYLOAD["expected_prediction"]
    assert abs(sum(body["probabilities"].values()) - 1.0) < 1e-6


def test_predict_schema_mismatch(client):
    bad = dict(PAYLOAD["input"])
    removed = next(iter(bad))
    bad.pop(removed)
    bad["not_a_feature"] = 1.0
    response = client.post("/predict", json=bad)
    assert response.status_code == 400
    body = response.get_json()
    assert removed in body["missing"] and "not_a_feature" in body["extra"]


def test_predict_rejects_non_numeric(client):
    bad = dict(PAYLOAD["input"])
    first = next(iter(bad))
    bad[first] = "abc"
    response = client.post("/predict", json=bad)
    assert response.status_code == 400
    assert first in response.get_json()["fields"]


def test_health_reports_model_metadata(client):
    body = client.get("/health").get_json()
    assert len(body["classes"]) == 5
    assert body["sklearn_trained"] == body["sklearn_runtime"]


def test_predict_probabilities_cover_all_classes(client):
    body = client.post("/predict", json=PAYLOAD["input"]).get_json()
    classes = client.get("/health").get_json()["classes"]
    assert set(body["probabilities"]) == set(classes)
    assert body["prediction"] in classes
    assert 0.0 <= body["confidence"] <= 1.0
    assert body["confidence"] == max(body["probabilities"].values())


def test_predict_rejects_non_json_body(client):
    response = client.post("/predict", data="not json", content_type="text/plain")
    assert response.status_code == 400
    assert response.get_json()["error"] == "Expected a JSON object"


def test_predict_rejects_json_array(client):
    response = client.post("/predict", json=[1, 2, 3])
    assert response.status_code == 400


def test_predict_rejects_boolean_value(client):
    bad = dict(PAYLOAD["input"])
    first = next(iter(bad))
    bad[first] = True
    response = client.post("/predict", json=bad)
    assert response.status_code == 400
    assert first in response.get_json()["fields"]


def test_predict_rejects_null_value(client):
    bad = dict(PAYLOAD["input"])
    first = next(iter(bad))
    bad[first] = None
    response = client.post("/predict", json=bad)
    assert response.status_code == 400


def test_predict_accepts_integers(client):
    as_int = {k: int(v) if float(v).is_integer() else v for k, v in PAYLOAD["input"].items()}
    response = client.post("/predict", json=as_int)
    assert response.status_code == 200


def test_unknown_route_is_404(client):
    assert client.get("/does-not-exist").status_code == 404
