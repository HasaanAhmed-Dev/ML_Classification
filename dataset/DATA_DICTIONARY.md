# MedSec-25 data dictionary

Generated from `full_data/MedSec-25.csv` (official Kaggle file) and `dataset/sample_10k.csv` with pandas. Column names are listed exactly as in the file (CICFlowMeter naming).

## Summary

| | Full file | 10k sample |
|---|---|---|
| Rows | 554,534 | 10,000 |
| Columns | 84 | 84 |
| Missing values | 0 | 0 |
| Infinite values | 0 | 0 |
| Exact duplicate rows | 0 | 0 |
| Duplicates once identifier/leakage columns are removed | - | 1,077 (removed by `research/main.py`, leaving 8,923) |
| Model input features | - | **65** |

## Classes (`Label`)

| Class | Full file | % | 10k sample | % | Capture window (Timestamp) |
|---|---:|---:|---:|---:|---|
| Reconnaissance | 401,683 | 72.4 | 7,244 | 72.4 | 2025-04-15 13:46 to 2025-04-15 15:14 |
| Initial access | 102,090 | 18.4 | 1,841 | 18.4 | 2025-04-17 15:13 to 2025-04-17 15:59 |
| Exfiltration | 25,915 | 4.7 | 467 | 4.7 | 2025-04-23 10:52 to 2025-04-24 11:37 |
| Lateral movement | 12,498 | 2.3 | 225 | 2.2 | 2025-04-24 15:23 to 2025-04-24 16:12 |
| Benign | 12,348 | 2.2 | 223 | 2.2 | 2022-05-31 00:36 to 2022-05-31 06:22 |

**Leakage warning.** The capture windows do not overlap: every class was recorded in its own session (Benign even in a different year). `Timestamp`, IP addresses and ports therefore almost identify the class, so they are never used as features. Even without them, flows of one class share one session, so random-split scores are optimistic (see the time-aware experiment in `research/experiments/`).

## Feature-set arithmetic

84 columns - 1 target - 6 excluded identifier/leakage columns - 10 constant in the full file - 2 constant in the sample = **65 model features** (the 65-field form of the web UI).

## All columns

| # | Column | Group | Type | Distinct values (full) | Use |
|---:|---|---|---|---:|---|
| 1 | `Flow ID` | Identifiers / context | text | 467,203 | **Excluded**: identifier (IP-IP-port-port-protocol); dropped automatically by main.py |
| 2 | `Src IP` | Identifiers / context | text | 23 | **Excluded**: identifies the capture host; classes were captured in separate sessions |
| 3 | `Src Port` | Identifiers / context | integer | 31,897 | **Excluded**: session-specific (ephemeral ports); excluded by research/config.py |
| 4 | `Dst IP` | Identifiers / context | text | 196 | **Excluded**: identifies the capture host; classes were captured in separate sessions |
| 5 | `Dst Port` | Identifiers / context | integer | 65,536 | **Excluded**: session-specific; excluded by research/config.py |
| 6 | `Protocol` | Identifiers / context | integer | 3 | Model feature |
| 7 | `Timestamp` | Identifiers / context | text | 14,897 | **Excluded**: each class has its own capture window, so time almost identifies the class |
| 8 | `Flow Duration` | Volume and duration | integer | 149,337 | Model feature |
| 9 | `Tot Fwd Pkts` | Volume and duration | integer | 372 | Model feature |
| 10 | `Tot Bwd Pkts` | Volume and duration | integer | 281 | Model feature |
| 11 | `TotLen Fwd Pkts` | Volume and duration | float | 2,117 | Model feature |
| 12 | `TotLen Bwd Pkts` | Volume and duration | float | 2,604 | Model feature |
| 13 | `Fwd Pkt Len Max` | Packet / segment length | float | 360 | Model feature |
| 14 | `Fwd Pkt Len Min` | Packet / segment length | float | 76 | Model feature |
| 15 | `Fwd Pkt Len Mean` | Packet / segment length | float | 4,370 | Model feature |
| 16 | `Fwd Pkt Len Std` | Packet / segment length | float | 4,903 | Model feature |
| 17 | `Bwd Pkt Len Max` | Packet / segment length | float | 539 | Model feature |
| 18 | `Bwd Pkt Len Min` | Packet / segment length | float | 69 | Model feature |
| 19 | `Bwd Pkt Len Mean` | Packet / segment length | float | 3,594 | Model feature |
| 20 | `Bwd Pkt Len Std` | Packet / segment length | float | 3,765 | Model feature |
| 21 | `Flow Byts/s` | Rates | float | 62,347 | Model feature |
| 22 | `Flow Pkts/s` | Rates | float | 163,991 | Model feature |
| 23 | `Flow IAT Mean` | Inter-arrival times (IAT) | float | 165,396 | Model feature |
| 24 | `Flow IAT Std` | Inter-arrival times (IAT) | float | 108,288 | Model feature |
| 25 | `Flow IAT Max` | Inter-arrival times (IAT) | float | 132,583 | Model feature |
| 26 | `Flow IAT Min` | Inter-arrival times (IAT) | float | 78,940 | Model feature |
| 27 | `Fwd IAT Tot` | Inter-arrival times (IAT) | float | 74,054 | Model feature |
| 28 | `Fwd IAT Mean` | Inter-arrival times (IAT) | float | 74,696 | Model feature |
| 29 | `Fwd IAT Std` | Inter-arrival times (IAT) | float | 67,662 | Model feature |
| 30 | `Fwd IAT Max` | Inter-arrival times (IAT) | float | 68,351 | Model feature |
| 31 | `Fwd IAT Min` | Inter-arrival times (IAT) | float | 30,252 | Model feature |
| 32 | `Bwd IAT Tot` | Inter-arrival times (IAT) | float | 126,739 | Model feature |
| 33 | `Bwd IAT Mean` | Inter-arrival times (IAT) | float | 137,183 | Model feature |
| 34 | `Bwd IAT Std` | Inter-arrival times (IAT) | float | 79,785 | Model feature |
| 35 | `Bwd IAT Max` | Inter-arrival times (IAT) | float | 120,354 | Model feature |
| 36 | `Bwd IAT Min` | Inter-arrival times (IAT) | float | 72,085 | Model feature |
| 37 | `Fwd PSH Flags` | TCP flags | integer | 1 | Dropped: constant in full file (always 0) |
| 38 | `Bwd PSH Flags` | TCP flags | integer | 2 | Model feature |
| 39 | `Fwd URG Flags` | TCP flags | integer | 1 | Dropped: constant in full file (always 0) |
| 40 | `Bwd URG Flags` | TCP flags | integer | 2 | Dropped: constant in the 10k sample (full file: 2 values) |
| 41 | `Fwd Header Len` | Header lengths | integer | 759 | Model feature |
| 42 | `Bwd Header Len` | Header lengths | integer | 596 | Model feature |
| 43 | `Fwd Pkts/s` | Rates | float | 100,310 | Model feature |
| 44 | `Bwd Pkts/s` | Rates | float | 158,168 | Model feature |
| 45 | `Pkt Len Min` | Packet / segment length | float | 63 | Model feature |
| 46 | `Pkt Len Max` | Packet / segment length | float | 427 | Model feature |
| 47 | `Pkt Len Mean` | Packet / segment length | float | 6,383 | Model feature |
| 48 | `Pkt Len Std` | Packet / segment length | float | 7,109 | Model feature |
| 49 | `Pkt Len Var` | Packet / segment length | float | 7,266 | Model feature |
| 50 | `FIN Flag Cnt` | TCP flags | integer | 2 | Model feature |
| 51 | `SYN Flag Cnt` | TCP flags | integer | 2 | Model feature |
| 52 | `RST Flag Cnt` | TCP flags | integer | 2 | Model feature |
| 53 | `PSH Flag Cnt` | TCP flags | integer | 2 | Model feature |
| 54 | `ACK Flag Cnt` | TCP flags | integer | 2 | Model feature |
| 55 | `URG Flag Cnt` | TCP flags | integer | 2 | Dropped: constant in the 10k sample (full file: 2 values) |
| 56 | `CWE Flag Count` | TCP flags | integer | 2 | Model feature |
| 57 | `ECE Flag Cnt` | TCP flags | integer | 2 | Model feature |
| 58 | `Down/Up Ratio` | Ratio | float | 15 | Model feature |
| 59 | `Pkt Size Avg` | Packet / segment length | float | 5,782 | Model feature |
| 60 | `Fwd Seg Size Avg` | Packet / segment length | float | 3,686 | Model feature |
| 61 | `Bwd Seg Size Avg` | Packet / segment length | float | 3,386 | Model feature |
| 62 | `Fwd Byts/b Avg` | Bulk transfer | integer | 1 | Dropped: constant in full file (always 0) |
| 63 | `Fwd Pkts/b Avg` | Bulk transfer | integer | 1 | Dropped: constant in full file (always 0) |
| 64 | `Fwd Blk Rate Avg` | Bulk transfer | integer | 1 | Dropped: constant in full file (always 0) |
| 65 | `Bwd Byts/b Avg` | Bulk transfer | integer | 1 | Dropped: constant in full file (always 0) |
| 66 | `Bwd Pkts/b Avg` | Bulk transfer | integer | 1 | Dropped: constant in full file (always 0) |
| 67 | `Bwd Blk Rate Avg` | Bulk transfer | integer | 1 | Dropped: constant in full file (always 0) |
| 68 | `Subflow Fwd Pkts` | Subflow | integer | 372 | Model feature |
| 69 | `Subflow Fwd Byts` | Subflow | integer | 2,117 | Model feature |
| 70 | `Subflow Bwd Pkts` | Subflow | integer | 281 | Model feature |
| 71 | `Subflow Bwd Byts` | Subflow | integer | 2,604 | Model feature |
| 72 | `Init Fwd Win Byts` | TCP window / data packets | integer | 1 | Dropped: constant in full file (always -1) |
| 73 | `Init Bwd Win Byts` | TCP window / data packets | integer | 103 | Model feature |
| 74 | `Fwd Act Data Pkts` | TCP window / data packets | integer | 266 | Model feature |
| 75 | `Fwd Seg Size Min` | Packet / segment length | integer | 1 | Dropped: constant in full file (always 0) |
| 76 | `Active Mean` | Active / idle times | float | 14,039 | Model feature |
| 77 | `Active Std` | Active / idle times | float | 2,400 | Model feature |
| 78 | `Active Max` | Active / idle times | float | 13,816 | Model feature |
| 79 | `Active Min` | Active / idle times | float | 12,897 | Model feature |
| 80 | `Idle Mean` | Active / idle times | float | 21,290 | Model feature |
| 81 | `Idle Std` | Active / idle times | float | 3,062 | Model feature |
| 82 | `Idle Max` | Active / idle times | float | 21,219 | Model feature |
| 83 | `Idle Min` | Active / idle times | float | 21,249 | Model feature |
| 84 | `Label` | Target | text | 5 | **Target** |
