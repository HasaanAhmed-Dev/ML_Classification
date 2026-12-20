"""
Draw the documented 10,000-flow sample of MedSec-25.

Source: the official Kaggle file "MedSec-25: IoMT Cybersecurity Dataset" (MedSec-25.csv,
554,534 flows, 84 columns). It is about 250 MB, so it is never committed: keep it in full_data/.

Method:
  1. read every column (Timestamp is kept: the time-aware experiment uses it to order rows)
  2. strip column-name whitespace
  3. drop rows with any inf / -inf / NaN value
  4. stratified random sample of 10,000 rows on `Label` (sklearn train_test_split, random_state=42)
  5. keep the original row order of the full file, write dataset/sample_10k.csv

Run from the repository root:
    python dataset/make_sample.py
    python dataset/make_sample.py --input full_data/MedSec-25.csv --output dataset/sample_10k.csv --size 10000
"""
import argparse
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.model_selection import train_test_split

ROOT = Path(__file__).resolve().parents[1]
LABEL = "Label"
SEED = 42


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--input", type=Path, default=ROOT / "full_data" / "MedSec-25.csv")
    parser.add_argument("--output", type=Path, default=ROOT / "dataset" / "sample_10k.csv")
    parser.add_argument("--size", type=int, default=10_000)
    args = parser.parse_args()

    if not args.input.exists():
        raise SystemExit(f"Full dataset not found: {args.input}\n"
                         "Download MedSec-25.csv from Kaggle and put it in full_data/.")

    df = pd.read_csv(args.input, low_memory=False)
    df.columns = [c.strip() for c in df.columns]
    print(f"Full file: {len(df):,} rows, {df.shape[1]} columns")

    numeric = df.select_dtypes(include="number").columns
    bad = df[numeric].isin([np.inf, -np.inf]).any(axis=1) | df.isna().any(axis=1)
    df = df[~bad]
    print(f"Rows removed for inf/NaN: {int(bad.sum()):,}  ->  {len(df):,} rows")

    sample, _ = train_test_split(df, train_size=args.size, stratify=df[LABEL], random_state=SEED)
    sample = sample.sort_index()   # keep the full file's row order
    args.output.parent.mkdir(parents=True, exist_ok=True)
    sample.to_csv(args.output, index=False)

    print(f"Saved {args.output.relative_to(ROOT)}: {len(sample):,} rows, {sample.shape[1]} columns, "
          f"{args.output.stat().st_size / 1e6:.2f} MB")
    print(sample[LABEL].value_counts().to_string())


if __name__ == "__main__":
    main()
