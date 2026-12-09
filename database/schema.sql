CREATE TABLE settings (
    key   TEXT PRIMARY KEY,
    value TEXT NOT NULL
);

CREATE TABLE players (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    name              TEXT NOT NULL,
    email             TEXT NOT NULL,
    consent_privacy   INTEGER NOT NULL CHECK (consent_privacy = 1),
    consent_marketing INTEGER NOT NULL DEFAULT 0,
    created_at        TEXT NOT NULL
);

-- A card is one pair. Only status = 'aprovada' can be dealt into a game.
CREATE TABLE cards (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    deck         TEXT NOT NULL,
    title        TEXT NOT NULL,
    fact         TEXT NOT NULL,
    image        TEXT,
    status       TEXT NOT NULL DEFAULT 'rascunho' CHECK (status IN ('rascunho', 'aprovada', 'arquivada')),
    origin       TEXT NOT NULL DEFAULT 'manual' CHECK (origin IN ('manual', 'ia', 'demo')),
    source_quote TEXT,
    dealt        INTEGER NOT NULL DEFAULT 0,
    misses       INTEGER NOT NULL DEFAULT 0,
    created_at   TEXT NOT NULL
);
CREATE INDEX cards_deck_status ON cards (deck, status);

CREATE TABLE quiz_questions (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    deck         TEXT NOT NULL,
    question     TEXT NOT NULL,
    options      TEXT NOT NULL, -- JSON array of strings
    answer_index INTEGER NOT NULL,
    status       TEXT NOT NULL DEFAULT 'rascunho' CHECK (status IN ('rascunho', 'aprovada', 'arquivada')),
    origin       TEXT NOT NULL DEFAULT 'manual' CHECK (origin IN ('manual', 'ia', 'demo')),
    source_quote TEXT,
    created_at   TEXT NOT NULL
);

CREATE TABLE games (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    player_id   INTEGER NOT NULL REFERENCES players (id),
    deck        TEXT NOT NULL,
    state       TEXT NOT NULL, -- JSON, see Game::newState()
    status      TEXT NOT NULL DEFAULT 'playing' CHECK (status IN ('playing', 'won', 'lost', 'abandoned')),
    time_limit  INTEGER NOT NULL,
    pairs_total INTEGER NOT NULL,
    pairs_found INTEGER NOT NULL DEFAULT 0,
    errors      INTEGER NOT NULL DEFAULT 0,
    score       INTEGER NOT NULL DEFAULT 0,
    duration_s  INTEGER,
    started_at  TEXT NOT NULL,
    finished_at TEXT
);
CREATE INDEX games_finished ON games (finished_at);
