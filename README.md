# KVSpeed Multiplier

**A personal speed operating system.** Turn the skills, projects, and businesses you want to accelerate into focused AI speed plans — then feed yourself the automation breakthroughs that make them real.

KVSpeed is a self-hosted PHP + MySQL app with no build step, no Node server, and no vendor lock-in. It runs on ordinary reseller hosting with cron, or locally for a quick look.

---

## What it does

| Area | What you get |
| --- | --- |
| **Speed profiles** | A structured brief for each thing you want to accelerate: goal, current state, category, tags, target date, status. |
| **AI speed plans** | Send a profile through a strategist lens to any OpenRouter model. Every response is saved with model, token usage, and estimated cost. |
| **Prompt presets** | 12 built-in lenses (80/20 & 99/1, automation audit, delegation brief, 30-day sprint, constraint removal…) plus your own reusable prompt buttons. |
| **Model catalogue** | Live OpenRouter models with search, A–Z, newest, and free-first sorting. Bring your own key or set a workspace key. |
| **Automation newsroom** | 15 curated RSS/Atom feeds across automation, AI, productivity, and builder signals. Headlines, summaries, source links, filters, and search. |
| **Signals, matched** | Each profile watches the newsroom for its own keywords, so relevant ideas show up inside the profile workspace. |
| **Membership gating** | Optional Stripe Checkout for one recurring plan, with a Billing Portal and signed webhooks. Off by default. |
| **Cron** | Refresh feeds from the CLI or a token-protected web endpoint. |
| **Exports** | Copy any plan or download it as Markdown. |

The app ships with sensible defaults and stays useful from the first profile. It is deliberately not a todo app, a CRM, or a chat interface — the output is a plan, the input is context, and the loop is closed by curated news.

---

## Requirements

- PHP **8.1+** with `pdo_mysql`, `curl`, `openssl`, `mbstring`, `SimpleXML` (all standard on most hosts)
- MySQL **5.7+** or MariaDB **10.3+** (utf8mb4)
- A web server (Apache with `.htaccess`, or point a virtual host at `/public`)
- Cron access (recommended) for the newsroom
- An [OpenRouter](https://openrouter.ai) API key to generate plans (free models work)
- Optional: a Stripe account for membership gating

No Composer, Node, npm, or build tools are required.

---

## Quick start (local preview)

```bash
cp config.example.php config.php
# Generate a key and paste it into app_key:
php -r "echo bin2hex(random_bytes(32));"

# For the fastest local start, set db.driver to "sqlite" in config.php,
# then install:
php bin/install.php

# Serve the public folder:
php -S 127.0.0.1:8000 -t public public/router.php
```

Open <http://127.0.0.1:8000>, create the first account (it becomes the workspace admin), and add your OpenRouter key under **Settings → AI & models**.

SQLite support exists only so you can try the app without provisioning MySQL. Production should use MySQL/MariaDB.

---

## Install on shared hosting

1. **Upload** the project. Either:
   - point the domain/subdomain's document root at `/public` (recommended), or
   - upload to the web root and use the included root `.htaccess` to route into `/public`.

2. **Create a database** in cPanel and a MySQL user with full privileges on it.

3. **Configure**:
   ```bash
   cp config.example.php config.php
   ```
   Set `db.*`, a random `app_key`, your `app_url` (e.g. `https://speed.example.com`), `timezone`, and optionally `cron.token`.
   `config.php` is git-ignored.

4. **Import the schema**:
   - phpMyAdmin: import `database/schema.mysql.sql`, or
   - CLI on the server: `php bin/install.php`

   The installer creates the database if the user is allowed to, creates all tables, and seeds the prompt library and feeds. Defaults are also seeded lazily on first page load if you imported the schema manually.

5. **Permissions**: make `storage/` writable by PHP (`chmod 775 storage`). It holds the model cache, the seed lock, and optional logs. Nothing there is web-accessible thanks to the included `.htaccess`.

6. **Open the site** and register. The first account automatically becomes the workspace admin.

7. **Add your OpenRouter key** in Settings → AI & models. Then refresh the model catalogue and create your first speed profile.

> If you see the friendly setup page instead of the app, it is one of: `config.php` missing, database credentials wrong, schema not imported, or `storage/` not writable. The page tells you which step to fix; set `debug => true` temporarily for the exact error.

---

## OpenRouter setup

1. Create a key at <https://openrouter.ai/keys>.
2. Paste it into **Settings → AI & models**. It is encrypted with AES-256-GCM using your `app_key` before it touches the database, and is never rendered back in full.
3. Choose a default model. The catalogue can be refreshed at any time and includes free models; they are marked in the browser and in the profile model picker.
4. Per-user daily request limits protect your credits (`ai.max_requests_per_day`, default 30). Each generated plan counts as one request, even if the upstream call fails.

You can also set a workspace-wide key in `config.php` (`openrouter.api_key`). A user key always takes precedence. Leave the site key blank to require every user to bring their own.

**Errors you may see:** `401` means the key is rejected; `402` means the OpenRouter account has no credits (use a free model); `429` is rate limiting. These are surfaced in the UI rather than swallowed.

Cost figures are estimates from the cached model list prices. Router models with variable pricing can differ, so treat the numbers as a signal rather than an invoice.

---

## Prompt presets

Presets are prompt templates with placeholders:

| Placeholder | Replaced with |
| --- | --- |
| `{profile}` | Full profile brief: title, category, status, goal, current state, tags, target date |
| `{title}` | Profile name |
| `{goal}` | Goal |
| `{current}` | Current state |
| `{category}` | Skill / project / business / content / health / other |
| `{tags}` | Comma-separated tags |
| `{deadline}` | Target date, or “No fixed deadline” |
| `{date}` | Today's date |

If a template contains no known placeholder, the full profile brief is appended automatically, so a bare prompt still has context. The original brief's `(CurrentSpeedProfile}` style is accepted as an alias for `{profile}`.

Built-in presets are shared and read-only; duplicate one to edit it. Custom presets appear as buttons on every speed profile. All prompts can be edited in the textarea before sending — the preset only pre-fills it.

---

## Newsroom and cron

15 feeds are seeded across four categories:

- **Automation** — n8n, Zapier
- **AI & Breakthroughs** — The Rundown AI, MIT Technology Review, Google AI, OpenAI, Hugging Face, WIRED, MarkTechPost, AI News (smol.ai)
- **Productivity** — Lenny's Newsletter, Buffer
- **Builder Signals** — Hacker News, Simon Willison, Ars Technica

Feeds are fetched in parallel, parsed as RSS 2.0 / Atom / RSS 1.0, deduplicated per source, summarised (HTML stripped), and stored in your database. Items link back to the source and are never re-published as full content.

Sources can be added, renamed, recategorised, disabled, or deleted in **Settings → News feeds** (admin only). “Refresh feeds” works from the newsroom, with a short client-side cooldown.

### CLI cron (recommended)

```cron
0 * * * * /usr/local/bin/php /path/to/project/cron/fetch_feeds.php >> /path/to/project/storage/feed-cron.log 2>&1
```

Hourly is plenty. The job skips sources fetched within `feeds.interval_minutes`.

### Web cron

Set a long random `cron.token` in `config.php`, then call:

```
https://your-site.example/index.php?r=cron&token=YOUR_TOKEN
```

Add `&force=1` to ignore the interval. The endpoint returns JSON. Treat the URL as a password.

---

## Stripe membership (optional)

One recurring plan, one price. Gating is **off by default**, so the app is fully usable without Stripe.

1. In Stripe, create a recurring **Price** and copy its `price_...` ID.
2. In `config.php`:
   ```php
   'stripe' => [
       'secret'         => 'sk_live_...',
       'publishable'    => 'pk_live_...', // display only
       'price_id'       => 'price_...',
       'webhook_secret' => 'whsec_...',
   ],
   'membership' => [
       'required'    => true,
       'plan_name'   => 'KVSpeed Pro',
       'price_label' => '$9 / month',
   ],
   ```
3. Add a Stripe webhook endpoint pointing to:
   `https://your-site.example/index.php?r=stripe/webhook`
   Enable at least:
   `checkout.session.completed`, `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted`, `invoice.payment_failed`, `invoice.paid`.
4. Paste the signing secret into `stripe.webhook_secret`. Signatures and timestamp tolerance are verified in-app.
5. Set `membership.required` to `true`. Non-members are redirected to **Membership**; the Billing Portal handles cancellations and payment methods.

Admins always keep access. Subscription status is also synced when the user returns from Checkout, so access works even before the webhook lands.

---

## Configuration reference (`config.php`)

| Key | Purpose |
| --- | --- |
| `app_name`, `app_url`, `timezone` | Branding, absolute URLs for Stripe, display timezone |
| `app_key` | **Required** for encrypting stored API keys. 64 random hex chars. Rotating it invalidates saved user keys (they must be re-entered). |
| `debug` | Shows detailed errors. Keep `false` in production. |
| `db.driver` | `mysql` (production) or `sqlite` (local preview) |
| `openrouter.api_key` | Optional site-wide OpenRouter key |
| `openrouter.default_model` | Fallback model, default `openrouter/auto` |
| `ai.max_requests_per_day` | Per-user daily AI request cap |
| `ai.max_tokens`, `ai.timeout`, `ai.temperature` | Generation controls |
| `feeds.interval_minutes` | Minimum time between fetches for a source |
| `feeds.max_items_per_source` | Items kept per fetch |
| `cron.token` | Enables the web cron endpoint |
| `membership.required` | Turn gating on or off |
| `stripe.*` | Secret key, price ID, webhook secret |

---

## How it is built

```
public/              document root (front controller, assets, .htaccess)
app/
  bootstrap.php      config, session, DB, seeding, error handling
  helpers.php        views, URLs, escaping, auth gates, formatting
  Database.php       PDO wrapper (MySQL + SQLite preview)
  Auth.php           registration, sign-in, sessions
  Router.php         tiny exact-match router (?r=...)
  Crypto.php         AES-256-GCM for stored secrets
  Seed.php           idempotent defaults with a file lock
  Controllers/       auth, dashboard, profiles/runs, news, settings, billing, cron
  Services/          OpenRouter, Feeds (RSS/Atom), Stripe, Markdown
  views/             server-rendered templates (no JS framework)
  data/defaults.php  12 presets + 15 feeds
database/            schema.mysql.sql, schema.sqlite.sql
cron/fetch_feeds.php CLI feed refresh
bin/install.php      schema import + seed
storage/             writable runtime folder (git-ignored contents)
marketing/           standalone sales page + WordPress snippets
```

Routing uses `index.php?r=...` so it works without `mod_rewrite`. Assets are the only static files. The front end is one CSS file and one small vanilla JS file; the landing page is public, everything else requires an account.

### Sales page

`marketing/` holds a standalone copy of the public landing page for use outside the
app — for example as a WordPress sales page. It is one self-contained HTML file with
inline, scoped CSS and no external assets, plus variants ready to paste into a
WordPress Custom HTML block. See [`marketing/README.md`](marketing/README.md).

### Security notes

- Prepared statements everywhere; output escaped with `htmlspecialchars`.
- CSRF tokens on every POST except the Stripe webhook (signature-verified).
- `HttpOnly`, `SameSite=Lax` session cookies; `Secure` automatically on HTTPS; session ID regenerated on sign-in.
- Password hashing with `PASSWORD_DEFAULT`; login throttling per session.
- API keys encrypted at rest; never printed back to the browser.
- Ownership checks on every profile, run, preset, and download.
- Feed URLs restricted to http/https; AI output rendered as escaped Markdown, never raw HTML.
- `config.php`, `/app`, `/bin`, `/database`, `/cron`, and `/storage` are denied by the supplied `.htaccess` when the project root is the web root. Pointing the document root at `/public` is still the safer setup.

---

## Troubleshooting

**The setup page appears.**
Check `config.php` exists, DB credentials are right, the schema was imported, and `storage/` is writable. Set `debug => true` for details.

**“Could not load models from OpenRouter.”**
The server may block outbound HTTPS or `curl`. Verify with `php -r "var_dump(curl_version());"`. You can still paste a model ID manually.

**Feeds show HTTP 403 / 429 / 502.**
Some publishers block datacenter IPs or rate-limit RSS. Disable the source in Settings and keep the rest. The fetch summary reports per-source status.

**AI request fails immediately.**
Check the key, OpenRouter credits, and the selected model ID. `402` means credits; `401` means the key; `429` means rate limiting.

**Stripe checkout redirects to the wrong host.**
Set `app_url` to the public base URL, including any subfolder, without a trailing slash.

**Cron never adds items.**
Run `php cron/fetch_feeds.php` manually and inspect the output. The job respects the refresh interval; use `force=1` on the web endpoint or wait.

---

## Ideas for the next pass

- Per-profile action checklists generated from plan runs
- Weekly “leverage review” email digest
- Tags-based saved searches in the newsroom
- Multiple workspace members with shared profiles
- More granular model preferences per preset

---

Built from the original KVSpeedMultiplierApp brief: speed profiles, OpenRouter prompt presets, curated automation news, MySQL/cron hosting, and optional Stripe membership gating.
