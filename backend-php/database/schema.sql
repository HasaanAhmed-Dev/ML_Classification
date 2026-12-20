-- SQLite schema for the IoMT PHP API. Idempotent: safe to run on every start.
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    name          TEXT,
    password_hash TEXT    NOT NULL,
    created_at    TEXT    NOT NULL
);

-- Only the SHA-256 hash of a bearer token is stored, never the token itself.
CREATE TABLE IF NOT EXISTS tokens (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT    NOT NULL UNIQUE,
    expires_at TEXT    NOT NULL,
    created_at TEXT    NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_tokens_user ON tokens(user_id);

-- Catalog of example flows (one per class), seeded from dataset/sample_flows.json.
CREATE TABLE IF NOT EXISTS flows (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    label         TEXT    NOT NULL UNIQUE,
    features      TEXT    NOT NULL,          -- JSON object: feature name -> number
    prediction    TEXT    NOT NULL,          -- stored model prediction at seeding time
    confidence    REAL    NOT NULL,
    probabilities TEXT    NOT NULL,          -- JSON object: class -> probability
    created_at    TEXT    NOT NULL
);

-- Saved predictions ("result submission"), owned by a user.
CREATE TABLE IF NOT EXISTS results (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    flow_id       INTEGER REFERENCES flows(id) ON DELETE SET NULL,
    features      TEXT    NOT NULL,
    prediction    TEXT    NOT NULL,
    confidence    REAL    NOT NULL,
    probabilities TEXT    NOT NULL,
    model_version TEXT,
    created_at    TEXT    NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_results_user ON results(user_id, id);
