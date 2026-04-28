# SMRFT Order — Backend

**Overall: 5/10 | Grade: D | Foundation: 🟠 Scope Validated | Progress: ~5%**

> Laravel 8 / PHP 7.4 healthcare and delivery order management backend for the SMRFT platform. Owner: @pargat | Last updated: 2026-04-28

---

## Overview

Order management backend for the SMRFT platform. Handles customer orders, vendor portals, consultant API, and the Super Admin God Panel. Built on Laravel 8 with JWT authentication, multi-DB coupling with the dispatch backend via `ConnectDbFromDispatcher` middleware, and 13+ payment gateway integrations. ~1,574 routes across all route files. Foundation phase in progress — active sprint is sprint-001.

> ⚠ PHP 7.4 and Laravel 8 are approaching EOL. Upgrade planned after Foundation Phase.

---

## Health Summary

| Dimension | Score | Grade |
|---|---|---|
| Auth & Access Control | 5/10 | C |
| Database & Data Resilience | 5/10 | C |
| API Quality & Security | 4/10 | D |
| Admin Panel & Internal Tools | 6/10 | C |
| Security Practices | 6/10 | C |
| Code Quality & DX | 5/10 | C |
| Testing & Validation | 4/10 | D |
| DevOps & Deployment | 3/10 | F |
| Frontend Quality | 5/10 | C |
| Documentation & Knowledge Mgmt | — | Pending |
| Project Structure & Conventions | 5/10 | C |
| Database Conventions | 5/10 | C |
| API Conventions | 4/10 | D |
| **Overall** | **5/10** | **D** |

> 🔴 F-grade trigger active: No CI/CD pipeline (DevOps & Deployment). Full health report: `../smrft-knowledge-base/health-report.md`

---

## Tech Stack

| Technology | Version | Purpose |
|---|---|---|
| PHP | 7.4 (EOL approaching) | Runtime — upgrade planned post-Foundation |
| Laravel | 8 | HTTP framework |
| MySQL | — | Primary shared database |
| Node.js / Laravel Echo Server | — | WebSocket server for real-time features |
| artisangang/jwt | — | JWT authentication |
| bavix/laravel-wallet | — | Wallet / balance management |
| grimzy/laravel-mysql-spatial | — | Geospatial queries |
| kreait/laravel-firebase | — | FCM push notifications |
| AWS S3 | — | File storage |
| Algolia | — | Search |
| Stripe, PayPal, Braintree | — | Payment gateways (13+ total) |

---

## Prerequisites

- PHP 7.4+
- Composer
- Node.js + npm
- MySQL 5.7+

---

## Getting Started

```bash
# Install dependencies
composer install
npm install

# Environment setup
cp .env.example .env
php artisan key:generate

# Run migrations (primary DB)
php artisan migrate

# Build frontend assets
npm run dev        # development
npm run watch      # watch mode
npm run prod       # production build

# Start servers
php artisan serve              # Laravel — http://localhost:8000
npx laravel-echo-server start  # WebSocket server
```

---

## Project Structure

```
app/
├── Http/Controllers/
│   ├── Api/v1/           Customer / Consultant mobile API v1 (legacy)
│   ├── Api/v2/           Customer / Consultant mobile API v2 (current)
│   ├── Client/           Vendor panel controllers
│   └── Godpanel/         Super Admin panel controllers (~53 routes)
├── Http/Middleware/
│   ├── ConnectDbFromDispatcher.php   Reverse DB connection to smrft_dispatch
│   ├── CheckManagerPermission.php    Vendor panel RBAC
│   ├── OnlySuperAdmin.php            Godpanel guard
│   └── CheckGodPanel.php             Godpanel auth
└── Models/               Eloquent models
routes/
├── v1/                   API v1 routes
├── v2/                   API v2 routes (auth.php, guest.php — primary)
├── godpanel.php          Super Admin — 53 route definitions
├── backend.php           Vendor panel routes
└── frontend.php          Customer web routes
database/
└── migrations/           984 migration files — no documented schema
```

---

## Available Scripts

| Command | Description |
|---|---|
| `php artisan serve` | Start Laravel development server |
| `npx laravel-echo-server start` | Start WebSocket server |
| `php artisan migrate` | Run database migrations |
| `php artisan test` | Run PHPUnit / Codeception test suite |
| `npm run dev` | Build frontend assets (development) |
| `npm run watch` | Watch and rebuild frontend assets |
| `npm run prod` | Build frontend assets (production) |

---

## Environment Variables

| Variable | Required | Description |
|---|---|---|
| `APP_KEY` | Yes | Laravel application key — generate with `php artisan key:generate` |
| `APP_ENV` | Yes | `local`, `staging`, or `production` |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Yes | Primary MySQL connection |
| `JWT_SECRET` | Yes | JWT signing key |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET` | Yes | S3 file storage |
| `ALGOLIA_APP_ID`, `ALGOLIA_SECRET` | Yes | Search |
| `FIREBASE_CREDENTIALS` | Yes | FCM push notifications (path to service account JSON) |
| `STRIPE_KEY`, `STRIPE_SECRET` | Yes | Stripe payments |

See `.env.example` for the full list. Never commit actual values.

---

## API Overview

| Route Group | Prefix | Auth | Description |
|---|---|---|---|
| Customer API v1 | `/api/v1/` | JWT Bearer | Legacy mobile API |
| Customer API v2 | `/api/v2/` | JWT Bearer | Current mobile API (preferred) |
| Consultant API | `/api/v2/` | JWT Bearer | Consultant-specific endpoints |
| Vendor Panel | `/client/` | Session | Vendor management panel |
| Super Admin | `/godpanel/` | Session | Super Admin God Panel (~53 routes) |

Full endpoint reference: `../smrft-knowledge-base/architecture/api-contracts.md`

---

## Testing

PHPUnit and Codeception are configured. Critical path feature tests are in place.

```bash
php artisan test
```

Tests cover: OTP auth, payment intent flows. Overall coverage ~1% — unit tests for core business logic still needed.

---

## Deployment

Not yet configured. Production infrastructure is AWS per contract §3.6.2. Contract requires daily DB backups and SSL/TLS — not yet verified.

**Before any deployment:**
1. Set up CI/CD pipeline (GitHub Actions — at minimum: `composer install`, PHP lint, PHPUnit)
2. Verify SSL/TLS configuration
3. Verify daily DB backup configuration (required by contract §3.6.2)

---

## Known Issues

| Issue | Severity | Status |
|---|---|---|
| No CI/CD pipeline — all deployments are manual | 🔴 F-trigger | Open |
| 984 migrations with no documented schema — DB structure unknown without running | 🟡 High | Open |
| Bidirectional DB coupling with `smrft_dispatch` — schema changes here can silently break dispatch | 🟡 High | Open |
| No FK constraints anywhere — all relationships are application-enforced | 🟡 High | Open |
| PHP 7.4 / Laravel 8 approaching EOL | 🟡 Medium | Scheduled post-Foundation |
| Test coverage ~1% — unit tests for core business logic needed | 🟡 High | Open |

---

## Contributing

- Branch naming: `feat/`, `fix/`, `chore/`, `refactor/` prefixes
- Commits: conventional commits (`feat:`, `fix:`, etc.)
- Always use Eloquent — no raw SQL
- New API endpoints go in `/api/v2/` routes
- Write a test for any new critical-path code
- Read `CLAUDE.md` before starting any significant work
- See `CONTRIBUTING.md` for full guidelines

---

## Knowledge Base

Full architecture docs, scope breakdown, health report, sprint plans, and decision log:

→ `../smrft-knowledge-base/`

---

## Contacts

| Role | Contact |
|---|---|
| Project owner | @pargat |
