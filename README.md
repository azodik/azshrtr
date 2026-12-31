# Azshrtr

[![CI](https://github.com/azodik/azshrtr/actions/workflows/main.yml/badge.svg?branch=main)](https://github.com/azodik/azshrtr/actions/workflows/main.yml)
[![License](https://img.shields.io/badge/License-MIT-0f766e.svg)](LICENSE)
[![Sponsor](https://img.shields.io/badge/Sponsor-GitHub%20Sponsors-ea4aaa?logo=githubsponsors&logoColor=white)](https://github.com/sponsors/azodik)

**Open-source URL shortener, QR platform, and API you can own.**
Shorten a link anonymously, claim it into a workspace, or self-host forever. Every API call carries a request ID and a persisted trace with latency, status, and billing classification.

<p align="center">
  <img src="public/images/demo/console-overview-light.png" alt="Azshrtr console overview (light mode)" width="49%" />
  <img src="public/images/demo/console-overview-dark.png" alt="Azshrtr console overview (dark mode)" width="49%" />
</p>

---

## Why Azshrtr

- **No-ceremony shortening** — paste a URL on the homepage, get a short link and a QR code instantly. No account required.
- **Claim or expire** — guest links expire after a configurable window (default 30 minutes). Sign in to claim them into a workspace and keep them forever.
- **QR with every link** — SVG/PNG generated on demand, no third-party QR service.
- **Custom domains + SSL** — bring your own domain with DNS verification and automatic certificates.
- **Scoped API keys** — grant `links:read`, `links:write`, `qr:write`, `domains:read`, `analytics:read`; rotate or revoke without touching other keys.
- **Request-level tracing** — every API call gets an `X-Request-Id` header and a stored trace with organization, key, route, status, latency, response bytes, billable flag, IP, and user agent.
- **Self-host or Cloud** — MIT-licensed Laravel app, or managed Azshrtr Cloud with Free and Pro plans.

## Screenshots

| Links — card view | API request tracing |
| --- | --- |
| ![Links card view](public/images/demo/console-links-light.png) | ![API logs](public/images/demo/console-api-logs-light.png) |

Marketing pages, docs, and the console all ship with light and dark themes.

## Features

| Area | What you get |
| --- | --- |
| Links | Shorten, edit, delete, bulk actions, CSV/JSON import and export, password-protected links |
| QR | Generate per link or custom content, download SVG, size presets, history |
| Domains | Custom hostnames, verification tokens, SSL status, Cloudflare custom hostnames |
| Analytics | Clicks by day, referrers, countries, devices, per-link click history |
| Console | Sidebar dashboard, list/card views, search, filters, date ranges, pagination, i18n, passkeys, MFA |
| API | REST v1, scoped bearer keys, idempotency, request tracing, metrics, OpenAPI |
| Billing | Optional Dodo Payments checkout for Pro, invoices, usage alerts |
| Ops | Audit log, rate limits, cron-friendly scheduler, Docker images, health endpoint |

## API reference and demo

- **Interactive API reference (Scramble / Scalar):** `/docs/api`
- **OpenAPI JSON:** `/docs/api.json`
- **Static spec:** `/openapi.yaml`
- **API guide:** `/docs/api-guide`

Every `/api/v1` response includes `X-Request-Id`. Request traces are available at:

```
GET /api/v1/organizations/{organizationId}/api-request-logs
GET /api/v1/organizations/{organizationId}/api-request-logs/metrics
GET /api/v1/organizations/{organizationId}/api-request-logs/export
```

### Live demo account

Azshrtr can expose a **read-only demo account** for the console:

```bash
# .env
AZSHRTR_DEMO_ENABLED=true
```

```bash
php artisan db:seed --class=ConsoleDemoSeeder
# or
php artisan azshrtr:setup --with-demo
```

Then open `/console/demo` or press **Explore the live demo** on the login page. Credentials: `demo@azshrtr.com` / `password`. Read endpoints work; write requests are rejected with `403`.

## Requirements

- PHP **8.5+** with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `json`, `ctype`, `bcmath`
- Composer 2
- Node.js **26+**
- MariaDB 10.11+ (or MySQL-compatible). SQLite is fine for local demo and PHPUnit.
- Redis is optional — defaults use the database for cache, queue, and session.

## Install

### Laravel Herd (macOS)

```bash
git clone https://github.com/azodik/azshrtr.git
cd azshrtr
herd link azshrtr --secure --isolate=8.5

composer install
cp .env.example .env
# Set APP_URL, DB_*, SANCTUM_STATEFUL_DOMAINS, AZSHRTR_DOMAIN_ROOT in .env
php artisan key:generate
php artisan azshrtr:setup
npm install
npm run build
```

### Docker Compose

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan azshrtr:setup
```

Optional production image:

```bash
docker pull ghcr.io/azodik/azshrtr:0.0.1
```

### Shared hosting

`deploy.sh` covers cPanel-style hosts (PHP CLI path, cron, public_html sync). See `/docs/shared-hosting` or run:

```bash
PHP_CLI=/opt/alt/php85/usr/bin/php ./deploy.sh
```

Local or Herd builds show the SemVer from `VERSION` and build `dev` unless `AZSHRTR_VERSION` / `AZSHRTR_BUILD` / `AZSHRTR_COMMIT` are set.

## Configuration highlights

| Env | Default | Notes |
| --- | --- | --- |
| `APP_URL` | `https://azshrtr.test` | Public base URL |
| `AZSHRTR_DOMAIN_ROOT` | `azshrtr.com` | Primary short-link host |
| `AZSHRTR_GUEST_LINK_TTL_MINUTES` | `30` | Guest link claim window |
| `AZSHRTR_DEMO_ENABLED` | `false` | Enables the read-only demo account |
| `AZSHRTR_BILLING_ENABLED` | `false` | Turn off for unlimited self-hosting |
| `AZSHRTR_USAGE_TIMEZONE` | `UTC` | Calendar month for usage counters |

Full reference: `/docs/configuration` on a running instance or [`.env.example`](.env.example).

## Billing (optional)

Azshrtr Cloud uses [Dodo Payments](https://dodopayments.com) for Pro subscriptions. Self-hosting with billing disabled is unlimited and free.

```bash
php artisan setup:dodo
```

Configure product IDs, API key, and webhook secret in `.env` or run the wizard.

## Tests and quality

```bash
composer test          # PHPUnit feature + integration suite
./vendor/bin/pint      # PHP formatting
npm run typecheck      # TypeScript
npm run lint           # Biome + console locale parity
npm run build          # Vite production build
npm run test:e2e       # Playwright (optional)
```

CI runs on every PR and on pushes to `main` and `dev`.

## Version and releases

`VERSION` is the SemVer source of truth. On merges to `main`, CI tags `vX.Y.Z`, publishes multi-arch images to `ghcr.io/azodik/azshrtr`, and creates a GitHub release. Changelog-only changes skip image publishing. See [`CHANGELOG.md`](CHANGELOG.md).

## Docs and support

- In-app documentation: `/docs`
- API reference: `/docs/api`
- Legal: `/privacy`, `/terms`, `/cookies`
- Issues: [github.com/azodik/azshrtr/issues](https://github.com/azodik/azshrtr/issues)
- Security-sensitive findings: contact Azodik Consulting Private Limited via [azodik.com](https://azodik.com) rather than a public issue.

## Sponsor Azshrtr

**Self-hosting stays free forever.** Sponsorship is optional — it keeps that promise sustainable.

Azshrtr is the short-link layer in front of your campaigns and apps: guest shorten, claim, QR, domains, API keys, and audit. If you run it in production, you already depend on someone shipping fixes, reviewing contributions, and maintaining releases. That work does not pay for itself through license fees.

**Why sponsor**

- **Keep self-host free** — MIT, no forced Cloud upsell, no paywall on core shortening
- **Fund security & maintenance** — dependency updates, CVE response, release engineering
- **Shape the roadmap** — sponsors help prioritize domains, API DX, and self-host ergonomics
- **Say thanks with signal** — stars help discovery; Sponsors keep the lights on

**Who this is for**

| You… | Consider |
|------|----------|
| Self-host Azshrtr for a product or company | A monthly or one-time Sponsor — you rely on the project staying healthy |
| Prefer zero ops | [Azshrtr Cloud](https://azshrtr.com) plans (optional managed hosting) |
| Just exploring | Star the repo and open issues — still valuable |

<p align="center">
  <a href="https://github.com/sponsors/azodik"><img src="https://img.shields.io/badge/Become%20a%20sponsor-ea4aaa?style=for-the-badge&logo=githubsponsors&logoColor=white" alt="Become a sponsor on GitHub Sponsors" /></a>
</p>

→ **[github.com/sponsors/azodik](https://github.com/sponsors/azodik)**

## License

[MIT](LICENSE) · © Azodik Consulting Private Limited
