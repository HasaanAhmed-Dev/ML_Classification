"""
End-to-end test of the running stack, through the public frontend URL (nginx -> PHP API -> ML service).

    python scripts/e2e_test.py                         # default http://localhost:4200
    python scripts/e2e_test.py http://<ec2-public-ip> --origin http://<ec2-public-ip>

Standard library only. Prints PASS/FAIL per check and exits with code 1 on the first failure.
"""
import argparse
import json
import sys
import time
import urllib.error
import urllib.request
import uuid

CLASSES = {"Benign", "Exfiltration", "Initial access", "Lateral movement", "Reconnaissance"}


class Client:
    def __init__(self, base, timeout):
        self.base = base.rstrip("/")
        self.timeout = timeout

    def call(self, method, path, body=None, token=None, headers=None):
        data = None if body is None else (body if isinstance(body, bytes) else json.dumps(body).encode())
        req = urllib.request.Request(self.base + path, data=data, method=method)
        req.add_header("Content-Type", "application/json")
        if token:
            req.add_header("Authorization", f"Bearer {token}")
        for k, v in (headers or {}).items():
            req.add_header(k, v)
        try:
            with urllib.request.urlopen(req, timeout=self.timeout) as resp:
                return resp.status, dict(resp.headers), resp.read()
        except urllib.error.HTTPError as err:
            return err.code, dict(err.headers), err.read()

    def json(self, method, path, body=None, token=None):
        status, _, raw = self.call(method, path, body, token)
        try:
            return status, json.loads(raw or b"{}")
        except json.JSONDecodeError:
            return status, {"_raw": raw[:200].decode(errors="replace")}


def check(number, name, condition, detail=""):
    print(f"{'PASS' if condition else 'FAIL'}  {number:>2}. {name}" + ("" if condition else f"  -> {detail}"))
    if not condition:
        sys.exit(1)


def wait_for_health(client, seconds):
    deadline = time.time() + seconds
    while True:
        try:
            status, body = client.json("GET", "/api/health")
            if status == 200:
                return status, body
        except (urllib.error.URLError, ConnectionError, TimeoutError):
            status, body = 0, {}
        if time.time() > deadline:
            return status, body
        time.sleep(2)


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("base_url", nargs="?", default="http://localhost:4200")
    parser.add_argument("--origin", default="http://localhost:4200", help="CORS_ORIGIN configured on the server")
    parser.add_argument("--timeout", type=float, default=20)
    parser.add_argument("--wait", type=float, default=60, help="seconds to wait for /api/health")
    args = parser.parse_args()
    c = Client(args.base_url, args.timeout)
    print(f"E2E against {c.base}")

    status, health = wait_for_health(c, args.wait)
    check(1, "GET /api/health is ok (PHP API + ML service)", status == 200 and health.get("status") == "ok", f"{status} {health}")

    email = f"e2e-{uuid.uuid4().hex[:10]}@example.com"
    password = "e2e-password-1"
    status, body = c.json("POST", "/api/register", {"email": email, "password": password, "name": "E2E"})
    check(2, "POST /api/register returns 201", status == 201 and body.get("user", {}).get("email") == email, f"{status} {body}")

    status, body = c.json("POST", "/api/register", {"email": email, "password": password})
    check(3, "duplicate registration returns 409", status == 409, f"{status} {body}")

    status, body = c.json("POST", "/api/login", {"email": email, "password": password})
    token = body.get("token")
    wrong, _ = c.json("POST", "/api/login", {"email": email, "password": "not-the-password"})
    check(4, "POST /api/login returns a token; wrong password returns 401",
          status == 200 and isinstance(token, str) and len(token) >= 32 and wrong == 401, f"{status} wrong={wrong}")

    status, flows = c.json("GET", "/api/flows", token=token)
    items = flows.get("items", [])
    ok_list = status == 200 and flows.get("total") == 5 and len(items) == 5
    detail_status, detail = c.json("GET", f"/api/flows/{items[0]['id']}", token=token) if items else (0, {})
    flow = detail.get("flow", {})
    check(5, "GET /api/flows returns 5 flows; GET /api/flows/{id} returns features",
          ok_list and detail_status == 200 and len(flow.get("features", {})) >= 60, f"list={status} detail={detail_status}")

    status, pred = c.json("POST", "/api/predict", {"features": flow["features"], "flow_id": flow["id"]}, token)
    result_id = pred.get("result_id")
    check(6, f"POST /api/predict returns a class name and result_id (got {pred.get('prediction')!r} for true {flow.get('label')!r})",
          status == 201 and pred.get("prediction") in CLASSES and isinstance(result_id, int), f"{status} {pred}")

    status, results = c.json("GET", "/api/results", token=token)
    check(7, "GET /api/results contains that result",
          status == 200 and result_id in [r.get("id") for r in results.get("items", [])], f"{status} {results}")

    status, _ = c.json("GET", "/api/results")
    check(8, "unauthenticated call returns 401", status == 401, str(status))

    bad = dict(flow["features"])
    bad[next(iter(bad))] = "not-a-number"
    status, body = c.json("POST", "/api/predict", {"features": bad}, token)
    check(9, "non-numeric input returns 400", status == 400, f"{status} {body}")

    status, headers, _ = c.call("OPTIONS", "/api/predict", headers={
        "Origin": args.origin, "Access-Control-Request-Method": "POST",
        "Access-Control-Request-Headers": "authorization,content-type"})
    allow = {k.lower(): v for k, v in headers.items()}
    check(10, f"CORS preflight returns 204 with origin {args.origin}",
          status == 204 and allow.get("access-control-allow-origin") == args.origin
          and "authorization" in allow.get("access-control-allow-headers", "").lower(), f"{status} {allow}")

    status, headers, html = c.call("GET", "/results")
    check(11, "Angular route /results is served by nginx (SPA fallback)",
          status == 200 and b"<app-root" in html, f"{status}")

    print("All end-to-end checks passed")


if __name__ == "__main__":
    main()
