"""
CORS check of the PHP API through the public URL.

    python scripts/api_cors_test.py [base_url] [--origin http://localhost:4200]

Passes when the preflight answers 204, allows exactly the configured origin (never "*"),
allows the Authorization and Content-Type headers, and a normal response carries the same origin.
"""
import argparse
import sys
import urllib.error
import urllib.request


def request(method, url, headers):
    req = urllib.request.Request(url, method=method, headers=headers)
    try:
        with urllib.request.urlopen(req, timeout=15) as resp:
            return resp.status, {k.lower(): v for k, v in resp.headers.items()}
    except urllib.error.HTTPError as err:
        return err.code, {k.lower(): v for k, v in err.headers.items()}


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("base_url", nargs="?", default="http://localhost:4200")
    parser.add_argument("--origin", default="http://localhost:4200")
    args = parser.parse_args()
    base = args.base_url.rstrip("/")

    status, pre = request("OPTIONS", f"{base}/api/predict", {
        "Origin": args.origin, "Access-Control-Request-Method": "POST",
        "Access-Control-Request-Headers": "authorization,content-type"})
    _, normal = request("GET", f"{base}/api/health", {"Origin": args.origin})
    allowed_headers = pre.get("access-control-allow-headers", "").lower()
    checks = {
        "preflight status 204": status == 204,
        f"allow-origin is {args.origin}": pre.get("access-control-allow-origin") == args.origin,
        "allow-origin is not *": pre.get("access-control-allow-origin") != "*",
        "allows Authorization + Content-Type": "authorization" in allowed_headers and "content-type" in allowed_headers,
        "allows POST": "POST" in pre.get("access-control-allow-methods", ""),
        "normal response has the same origin": normal.get("access-control-allow-origin") == args.origin,
    }
    for name, ok in checks.items():
        print(f"{'PASS' if ok else 'FAIL'}  {name}")
    sys.exit(0 if all(checks.values()) else 1)


if __name__ == "__main__":
    main()
