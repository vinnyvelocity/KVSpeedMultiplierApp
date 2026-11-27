-- KVSpeed Multiplier — SQLite schema (local preview and testing only)

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  password_hash TEXT NOT NULL,
  is_admin INTEGER NOT NULL DEFAULT 0,
  api_key_enc TEXT NULL,
  default_model TEXT NULL,
  membership_status TEXT NOT NULL DEFAULT 'inactive',
  stripe_customer_id TEXT NULL,
  stripe_subscription_id TEXT NULL,
  current_period_end TEXT NULL,
  ai_calls_date TEXT NULL,
  ai_calls_count INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);

CREATE UNIQUE INDEX IF NOT EXISTS uniq_users_email ON users (email);
CREATE INDEX IF NOT EXISTS idx_users_customer ON users (stripe_customer_id);

CREATE TABLE IF NOT EXISTS profiles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  title TEXT NOT NULL,
  category TEXT NOT NULL DEFAULT 'project',
  status TEXT NOT NULL DEFAULT 'active',
  goal TEXT NULL,
  current_state TEXT NULL,
  tags TEXT NULL,
  deadline TEXT NULL,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_profiles_user ON profiles (user_id, status);

CREATE TABLE IF NOT EXISTS prompt_presets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NULL,
  label TEXT NOT NULL,
  template TEXT NOT NULL,
  is_system INTEGER NOT NULL DEFAULT 0,
  sort_order INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_presets_user ON prompt_presets (user_id);

CREATE TABLE IF NOT EXISTS plan_runs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  profile_id INTEGER NOT NULL,
  preset_id INTEGER NULL,
  preset_label TEXT NULL,
  model TEXT NOT NULL,
  prompt TEXT NOT NULL,
  response TEXT NULL,
  prompt_tokens INTEGER NOT NULL DEFAULT 0,
  completion_tokens INTEGER NOT NULL DEFAULT 0,
  cost_usd REAL NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'completed',
  error TEXT NULL,
  created_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_runs_profile ON plan_runs (profile_id, created_at);
CREATE INDEX IF NOT EXISTS idx_runs_user ON plan_runs (user_id);

CREATE TABLE IF NOT EXISTS feed_sources (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  url TEXT NOT NULL,
  category TEXT NOT NULL DEFAULT 'Automation',
  enabled INTEGER NOT NULL DEFAULT 1,
  last_fetched_at TEXT NULL,
  last_status TEXT NULL,
  created_at TEXT NOT NULL
);

CREATE UNIQUE INDEX IF NOT EXISTS uniq_feed_sources_url ON feed_sources (url);
CREATE INDEX IF NOT EXISTS idx_feed_sources_enabled ON feed_sources (enabled);

CREATE TABLE IF NOT EXISTS feed_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  source_id INTEGER NOT NULL,
  fingerprint TEXT NOT NULL,
  title TEXT NOT NULL,
  summary TEXT NULL,
  url TEXT NOT NULL,
  published_at TEXT NULL,
  created_at TEXT NOT NULL
);

CREATE UNIQUE INDEX IF NOT EXISTS uniq_feed_items ON feed_items (source_id, fingerprint);
CREATE INDEX IF NOT EXISTS idx_feed_items_published ON feed_items (published_at);

CREATE TABLE IF NOT EXISTS app_meta (
  k TEXT PRIMARY KEY,
  v TEXT NULL
);
