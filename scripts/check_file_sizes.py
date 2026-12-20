"""
Fail if any tracked file is larger than the limit (default 50 MB).

GitHub warns above 50 MB and rejects files above 100 MB. Run locally or in CI:
    python scripts/check_file_sizes.py            # all tracked files
    python scripts/check_file_sizes.py --limit-mb 20
"""
import argparse
import subprocess
import sys
from pathlib import Path


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--limit-mb", type=float, default=50.0)
    args = parser.parse_args()
    root = Path(subprocess.check_output(["git", "rev-parse", "--show-toplevel"], text=True).strip())
    files = subprocess.check_output(["git", "ls-files", "-z"], cwd=root, text=True).split("\0")
    too_big = []
    for name in filter(None, files):
        path = root / name
        if path.is_file() and path.stat().st_size > args.limit_mb * 1e6:
            too_big.append((name, path.stat().st_size / 1e6))
    for name, size in too_big:
        print(f"TOO LARGE: {name} ({size:.1f} MB > {args.limit_mb:g} MB)")
    if too_big:
        sys.exit(1)
    print(f"OK: {len([f for f in files if f])} tracked files, none over {args.limit_mb:g} MB")


if __name__ == "__main__":
    main()
