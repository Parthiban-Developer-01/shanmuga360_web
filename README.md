# SMRFT Order — Backend

> Healthcare & delivery order management platform — Customer API, Vendor Panel, Super Admin, and Consultant API.

> **Health**: 5/10 (D) | **Foundation**: 🟠 Scope Validated | **Sprint**: sprint-001 — Foundation Phase | **Stack**: Laravel 8 / PHP 7.4 / MySQL / Node.js

---

## Quick Start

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
npm run watch      # watch mode (auto-recompile on save)
npm run prod       # production

# Run tests
php artisan test

# Start servers
php artisan serve              # Laravel — http://localhost:8000
npx laravel-echo-server start  # WebSocket server
```

---

## Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 8, PHP 7.4+ |
| Frontend | Blade + Bootstrap (admin and vendor panels) |
| Database | MySQL — primary shared DB (also accessed by smrft_dispatch via ConnectDbFromOrder) |
| Auth | JWT (artisangang/jwt) + OTP |
| Real-time | Laravel Echo Server (Node.js) |
| Storage | AWS S3 |
| Search | Algolia |
| Payments | Stripe, PayPal, Braintree + others |
| Notifications | Firebase FCM |
| Wallet | bavix/laravel-wallet |
| Geospatial | grimzy/laravel-mysql-spatial |

> PHP 7.4 and Laravel 8 are approaching EOL. Upgrade planned after Foundation Phase.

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
| Project Structure & Conventions | 5/10 | C |
| Database Conventions | 5/10 | C |
| API Conventions | 4/10 | D |
| **Overall** | **5/10** | **D** |

**Critical issues:**
- No CI/CD pipeline — all deployments are manual 🔴
- Test coverage still low — critical paths covered but overall ratio remains ~1% 🟡
- 984 migrations with no documented schema — database structure unknown without running migrations 🟡
- Bidirectional DB coupling with `smrft_dispatch` — schema changes here can silently break the dispatch repo 🟡
- ~~No `.env.example`~~ ✅ Fixed
- ~~Stray files at repo root (`tatus`, `migration guide.md`, `composer_backup.json`, `composer1.lock`)~~ ✅ Fixed

> Full health report: `../smrft-knowledge-base/health-report.md`

---

## Project Structure

```
app/
├── Http/Controllers/
│   ├── Api/v1/           Customer/Consultant mobile API v1 (legacy)
│   ├── Api/v2/           Customer/Consultant mobile API v2 (current)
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

database/migrations/      984 migration files
```

---

## API

- Base path: `/api/v1/` and `/api/v2/`
- Auth: JWT Bearer token (`artisangang/jwt`)
- ~1,574 total routes across all route files
- Full endpoint reference: `../smrft-knowledge-base/architecture/api-contracts.md` (Sprint 001 Task 4 — not yet generated)

---

## Development Workflow

1. Read `../smrft-knowledge-base/CLAUDE.md` before starting any work
2. Check the active sprint: `../smrft-knowledge-base/sprints/sprint-001.md`
3. Create a session plan in `../smrft-knowledge-base/sessions/` before coding
4. Log decisions in `../smrft-knowledge-base/architecture/decision-log.md`
5. Update sprint task status when starting and completing work

Session plan filename format: `YYYY-MM-DD-[yourname]-[topic].md`

---

## Testing

PHPUnit and Codeception are configured. Critical path feature tests added.

```bash
php artisan test
```

Tests cover: OTP auth, payment intent flows. Overall coverage remains ~1% — unit tests for core business logic still needed.

---

## Deployment

Not yet configured. Production infrastructure is AWS per contract §3.6.2. Contract also requires daily DB backups and SSL/TLS — not yet verified configured.

**Before any deployment:**
1. Create `.env.example` for all environment variables
2. Set up CI/CD pipeline (GitHub Actions — at minimum: composer install, php lint, phpunit)
3. Verify SSL/TLS configuration
4. Verify daily DB backup configuration (required by contract §3.6.2)

---

## Known Issues

- `ConnectDbFromDispatcher` and `ConnectDbFromOrder` create bidirectional DB coupling — schema changes can silently break the dispatch repo
- ~~`tatus`, `composer_backup.json`, `composer1.lock` — stray files at repo root~~ ✅ Removed
- No FK constraints anywhere — all relationships are application-enforced
- Laravel 8 + PHP 7.4 nearing EOL

---

## Documentation

| Document | Location |
|---|---|
| Claude context (start here) | `CLAUDE.md` |
| Knowledge base | `../smrft-knowledge-base/` |
| Health report | `../smrft-knowledge-base/health-report.md` |
| Scope breakdown | `../smrft-knowledge-base/proposals/scope-breakdown.md` |
| Active sprint | `../smrft-knowledge-base/sprints/sprint-001.md` |
| Decision log | `../smrft-knowledge-base/architecture/decision-log.md` |

## Contributing

- Branch naming: `feat/`, `fix/`, `chore/`, `refactor/` prefixes
- Commits: conventional commits (`feat:`, `fix:`, etc.)
- Always use Eloquent — no raw SQL
- New API endpoints go in `/api/v2/` routes
- Write a test for any new critical-path code
- Read `CLAUDE.md` before starting any significant work
