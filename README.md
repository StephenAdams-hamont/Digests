# Digests

This release is a **debugged** maintenance fork by BrassageAmateur of the **official** Digests extension by **phpbbservices** — it is **not** a rewrite. It also includes community fixes by **Ellias ([ECYaz](https://github.com/ECYaz))** (UTF-8 digest HTML and ACP report `ORDER BY` hardening).

Based on phpBBServices Digests 3.3.17.  
Version **3.4.1** for phpBB 3.3.x (target **3.3.17**), PHP 8.x — maintained by BrassageAmateur.com — Jean-Luc, with contributions from Ellias (ECYaz)

phpBB extension that emails daily, weekly, or monthly digests of posts to subscribers.

## Extension identity

| Item | Value |
|------|--------|
| Path | `ext/phpbbservices/digests` |
| Composer name | `phpbbservices/digests` |
| PHP namespace | `phpbbservices\digests` |

Drop-in replacement for official Digests: same path and ACP identifier `phpbbservices/digests`.

## Changes in 3.4.1

- **UTF-8 in digest HTML** and **ACP report ORDER BY** hardening by **Ellias ([ECYaz](https://github.com/ECYaz))** (community Digests patch).
- Version marker `release_3_4_1` only — no schema change. Keep `migrations/` free of old Digests 3.3.x migration files when deploying.

## 3.4.x approach

- **No legacy migration chain** (phpBB 3.0 MOD, releases 3.0.x–3.3.x removed).
- **Install migration**: `release_3_4_0` — **idempotent**; patch marker `release_3_4_1`.
- **User preferences are preserved** when upgrading from Digests 3.3.x: subscriptions (`user_digest_type` and other `user_digest_*` columns), selected forums (`phpbb_digests_subscribed_forums`), and ACP settings (`phpbbservices_digests_*`) are **not** overwritten — only missing columns / tables / config keys are added.
- Works on an **empty board** or with the **3.3.x extension already installed**.
- **Out of scope for 3.4.x**: automatic import from the old phpBB 3.0 MOD (`digests_subscriptions`, `digests_subscribed_forums` without table prefix). Those subscribers must re-subscribe via the UCP; MOD tables may remain in the database or be removed manually later.

## Requirements

- phpBB **3.3.0** to **3.3.x** (tested target: **3.3.17**)
- PHP **7.4** to **8.x** (`ext-dom`, `ext-libxml`)

## Schema created or completed on enable

### `phpbb_users` columns (22)

Per-user subscription preferences — **existing values are kept** if the columns are already present.

`user_digest_type`, `user_digest_format`, `user_digest_send_hour_gmt`, `user_digest_popular`, etc. (see `migrations/release_3_4_0.php`).

### Tables

| Table | Purpose |
|-------|---------|
| `phpbb_digests_subscribed_forums` | Forums included per user |
| `phpbb_digests_report` | Send statistics (optional) |
| `phpbb_digests_report_details` | Per-user / per-send detail |

### Config

`phpbbservices_digests_*` keys — **only missing keys** get a default; existing ACP settings are not overwritten.

Version marker: `phpbbservices_digests_version = 3.4.1`.

## Existing data — blocking or not?

| Data | Blocks enable? | Notes |
|------|----------------|-------|
| `user_digest_*` columns already present | **No** | Missing columns only are added |
| Rows in `phpbb_digests_subscribed_forums` | **No** | Kept; orphans (deleted users) purged on install |
| `phpbbservices_digests_*` config | **No** | Existing values kept |
| Subscribers (`user_digest_type` ≠ `NONE`) | **No** | Kept (existing 3.3.x extension use) |
| Legacy MOD tables (`digests_subscriptions`, `digests_subscribed_forums` without prefix) | **No** | **Not imported** in 3.4.0 — informational only |
| Legacy `phpbb_migrations` entries | **Yes, often** | Removed classes → clean up (see SQL below) |
| Inconsistent `phpbb_ext` state | **Sometimes** | Disable / delete the row, then re-enable |
| Old `digests_*` config (no vendor prefix) | **No** | Obsolete; optional removal |

### Recognised install profiles

| Profile | Signals | 3.4.0 behaviour |
|---------|---------|-----------------|
| **Fresh** | no Digests columns / tables | schema + default config |
| **Extension 3.3.x** | subscribers in `phpbb_users`, forums in `phpbb_digests_subscribed_forums` | idempotent, data kept |
| **Residual 3.0 MOD** | unprefixed tables with rows, all users `NONE` | schema + config; **no MOD import** — manual re-subscribe |

Export your schema and a sample of the tables above if you want to validate before production.

## Installation

1. Copy this repository into `ext/phpbbservices/digests`
2. If a previous Digests attempt left the board inconsistent: run `docs/sql/cleanup_legacy_digests.sql` (after a backup)
3. ACP → Maintenance → Purge the cache
4. ACP → Extensions → **Digests** → Enable

## Origin

Mark D. Hamill (phpBBServices) — base **3.3.17** (2022-09-06).  
License: GPL-2.0-only.

## System cron

Recommended: [phpBB FAQ — system cron](https://www.phpbb.com/customise/db/extension/digests_extension/faq/2716)

## Translations

`language/fr/` is included. Community packs: see phpBBServices history / upstream README links.

## phpBB.com / EPV submission

- This 3.4.0 package **passed EPV**. Remaining notices are mainly **SQL-related warnings** (typical false positives on trusted table-name concatenation and `sql_in_set` fragments); queries use phpBB DB APIs with `(int)` casts and escaping where required.
- Composer id / EPV path: `phpbbservices/digests` — run EPV with `--dir` on the **parent** that contains `phpbbservices/digests/` (not on the `digests` folder alone).
- Line endings: **UNIX LF** (`.gitattributes` sets `eol=lf` for text sources).
- **Do not** include `docs/sql/` in the phpBB.com zip (optional maintenance SQL). Those files are `export-ignore`; `git archive` already omits them. Manual zip: exclude all of `docs/sql/`.
