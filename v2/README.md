# Nightdestiny Car Rental — v2 (local redesign)

Modern rewrite of rent.nightdestiny.com. It uses the Dark & Gold design (matching estate.nightdestiny.com), PHP 8.1+ with no framework or dependencies, and PDO
(SQLite or MySQL). Booking requests are stored in the database **and** sent to the existing Telegram chat, with delivery status and retry.

**Status: local only. Not committed, not deployed.** The original site in the parent folder is untouched.
A backup of the whole tree is in `../_backup_pre-redesign_2026-11-29.tgz`.

> **Git:** only files the website needs are committed. `docs/`, `tests/`, `tools/`, `bin/dev-server.sh`, `bin/mock-telegram.php`,
> `.env` and `storage/*` stay local (see the root `.gitignore`). Keep a copy of `docs/` and `tests/` elsewhere if you need them.

## Run locally

Requirements: Docker. Google Chrome and Node ≥ 22 are needed only for the browser tests.

```bash
cd v2
bin/dev-server.sh            # PHP 8.4 + Apache + mock Telegram → http://localhost:8090
printf 'choose-a-long-password\n' | docker exec -i -u www-data rent-v2 php /app/bin/create-admin.php admin
#   admin panel: http://localhost:8090/admin/
docker rm -f rent-v2         # stop
```

The local `.env` uses `APP_ENV=development`, `SEO_NOINDEX=true`, and the **mock** Telegram API on 127.0.0.1:8081 inside the container.
Messages that the "bot" received are in `storage/logs/mock-telegram-inbox.jsonl`.
To simulate a Telegram outage: `echo 500 > storage/mock-telegram.fail` (remove the file to recover), then retry from the admin or with
`docker exec -u www-data rent-v2 php /app/bin/retry-telegram.php`.

## Tests

```bash
# from the repository root (the original code is needed for the pricing regression test)
docker run --rm -v "$PWD":/repo -w /repo php:8.4-cli php v2/tests/run.php   # unit + regression (85)
v2/tests/e2e.sh                                                            # HTTP end-to-end (53), dev server must be running
node v2/tests/browser.mjs                                                  # real Chrome
python3 -I v2/tests/seo-audit.py                                           # SEO/GEO crawl audit (needs SEO_NOINDEX=false)
node v2/tests/perf.mjs                                                     # lab Core Web Vitals
```

## Documentation

| | |
|---|---|
| [01-AUDIT](docs/01-AUDIT.md) | Audit of the original site: architecture, security, UX, data |
| [02-ARCHITECTURE](docs/02-ARCHITECTURE.md) | Stack decision, structure, security model, hosting requirements |
| [03-FEATURES-AND-DESIGN](docs/03-FEATURES-AND-DESIGN.md) | Preserved / improved / removed features, design system |
| [04-DATABASE-MIGRATION](docs/04-DATABASE-MIGRATION.md) | Database assessment, schema, migration report |
| [05-SEO-URLS](docs/05-SEO-URLS.md) | Redirect map, on-page SEO, performance |
| [06-TELEGRAM](docs/06-TELEGRAM.md) | Telegram integration, flow, modes, retry |
| [07-TESTING](docs/07-TESTING.md) | Testing report |
| [08-REMAINING-AND-HOSTING](docs/08-REMAINING-AND-HOSTING.md) | Open issues, owner decisions, deploy checklist |
| [seo/SEO-01…04](docs/seo/) | SEO & GEO: audit, keyword map, implementation (structure, local, GEO, schema), measurement & next steps |

## Editing content

* Cars, prices, seasons, locations, extras: `data/*.php` (same format as the old `app/payload/`).
* URL slug, category, premium flag, display name, extra photos: `data/car_meta.php`.
* Terms and reviews: `data/translate.php`. Page copy: `templates/`. Contacts: constants in `src/View.php`.
