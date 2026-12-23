# TechAsset Manager

[![License: BSD-2-Clause](https://img.shields.io/badge/License-BSD--2--Clause-blue.svg)](LICENSE)
![Status: Foundation prepared](https://img.shields.io/badge/status-foundation%20prepared-blue)
![Scope: Event ledger](https://img.shields.io/badge/scope-event%20ledger-informational)
![Product specs: Draft](https://img.shields.io/badge/product%20specs-draft-orange)

> **Project status:** The approved project is an immutable custody and traceability event ledger. Engine implementation is deferred to the authorized Alignerr work session. This repository currently provides the Laravel project foundation and draft planning documents only. No ledger engine, business migrations or simulator are implemented.

## Approved scope (Meridian)

The approved project is an immutable custody and traceability event ledger with:

- Append-only event storage.
- Event stream versions and idempotency keys.
- Invariants: stock cannot become negative and each equipment item has at most one holder.
- Rebuildable projections and historical as-of state.
- Retroactive corrections with revalidation of subsequent events.
- An independent reference model and a fictional-data simulator.

Laravel is allowed for project structure, migrations and console commands. The engine is plain PHP using DDD and Hexagonal Architecture. Persistence adapters use PDO, not Eloquent. PostgreSQL is preferred where supported; SQLite WAL is the fallback where necessary.

This approved scope supersedes the earlier SaaS CRUD planning in the repository. Existing product, architecture, authorization and module documents are drafts retained for provenance; they are not approved requirements and must not be implemented as-is.

## Current foundation

| Layer | Current state |
| --- | --- |
| Language | PHP 8.3+ constraint (`^8.3` in `composer.json`); locally verified with PHP 8.5 |
| Application | Laravel 13 |
| Templating | Blade, with no UI framework installed |
| Frontend build | Vite with `laravel-vite-plugin` and minimal CSS/JS entry points |
| Development database | PostgreSQL 18 preferred where supported; SQLite in memory is used exclusively for automated tests, while SQLite WAL is the approved persistence fallback for the event-ledger engine when PostgreSQL is unavailable or unsupported. |
| Automated tests | Pest 5 and PHPUnit 13; Mockery is available |
| Code style | Laravel Pint |

Locally verified versions at the time of writing: Laravel 13.48.0, Vite 8.4.5, Pest 5.4.0, PHPUnit 13.4.7 and Laravel Pint 1.33.0. Exact resolved versions are recorded in `composer.lock` and `package-lock.json`.

Implemented:

- The Laravel application scaffold and default Laravel migrations only.
- A minimal, framework-neutral Blade welcome page.
- Vite entry points at `resources/css/app.css` and `resources/js/app.js`, with no CSS framework or global JavaScript object.
- Smoke tests for the main route and for Vite-referenced assets in the rendered page.

Not implemented: the event store, stream versions, idempotency keys, invariants, projections, as-of state, retroactive corrections, reference model, simulator, business entities or business migrations. No Eloquent business models, tenancy, subscription or CRUD modules exist.

## Getting started

Requirements: PHP 8.3 or newer with Composer, Node.js with npm, and PostgreSQL 18 if you intend to use the preferred development database.

```bash
git clone https://github.com/bianquiviri/techasset-manager.git
cd techasset-manager
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

Dependency installation follows the checked-in Composer and npm manifests. The application build and test commands have been verified locally. The checked-in `.env.example` defaults to SQLite. To target PostgreSQL, set the `DB_*` values in your own untracked `.env` before running migrations:

```bash
php artisan migrate
php artisan serve
```

Only the default Laravel migrations exist; there are no business migrations. Never commit `.env`, credentials or personal data. Read-only inspection commands such as `php artisan db:show` and `php artisan migrate:status` are available.

## Frontend assets

```bash
npm run dev     # Vite development server
npm run build   # Production build into public/build/ with manifest.json
```

Vite is retained as the build tool. Its entry points are intentionally minimal and framework-neutral; no Bootstrap, Popper, Tailwind or Livewire packages are installed. The production build output is generated locally and is not source code.

## Application entry and local authentication (TA-002.3)

The root URL serves a public landing page. Operational routes are protected by Laravel session authentication.

### Routes

| Route | Access | Purpose |
| --- | --- | --- |
| `GET /` | Public | Landing page |
| `GET /login` | Guest only | Sign-in form |
| `POST /login` | Guest only | Authenticate session |
| `POST /logout` | Authenticated | End session |
| `GET /forgot-password` | Guest only | Password reset request form |
| `POST /forgot-password` | Guest only | Send reset link |
| `GET /reset-password/{token}` | Guest only | Password reset form |
| `POST /reset-password` | Guest only | Update password |
| `GET /dashboard` | Authenticated | Protected application shell / dashboard placeholder |

Public self-registration is intentionally unavailable.

### Initialize the first administrator

No default credentials are shipped. Create the first local administrator after migrations:

```bash
php artisan app:create-admin
```

The command prompts for name, email, and a hidden password with confirmation. You may optionally supply `--name` and `--email` as command-line arguments; the password is always entered interactively through the hidden prompt and confirmation and must never be passed as a command-line argument.

```bash
php artisan app:create-admin --name="<administrator-name>" --email="<administrator-email>"
```

Use a fictional/local-only email address and a strong password. Do not use real personal data and do not commit credentials or `.env` values.

### Password recovery

Password recovery uses Laravel's native password reset broker and the existing `password_reset_tokens` table. The default local mailer is `MAIL_MAILER=log` (`.env.example`), so reset links are written to the local application log (`storage/logs/laravel.log`) instead of being sent by an external mail service. If you need real email delivery, configure a local mail transport in your untracked `.env`; no external mail service is required by the code.

### Offline runtime requirements

After dependencies are installed and frontend assets are built, the landing/authentication flow runs locally with no Internet access:

- No CDN or remotely hosted fonts, icons, images, CSS, or JavaScript.
- No external API or third-party identity provider.
- UI uses system fonts and local Vite-built assets (`resources/css/app.css`, `resources/js/app.js`).
- Session, cache, queue, and mail defaults in `.env.example` are local (`database`/`log`).

One-time network access may be required only to install Composer/npm dependencies. Runtime operation does not require network access.

## Tests and code style

```bash
php artisan test
./vendor/bin/pint --test
```

The feature tests cover the landing page, authentication flow, protected dashboard, database configuration, and the presence of Vite-built CSS and JavaScript assets in the rendered page. The Vite asset assertions require `npm run build` to have been run first.

Application/feature tests use an isolated in-memory SQLite database: `phpunit.xml` forces `DB_CONNECTION=sqlite`, `DB_SQLITE_DATABASE=:memory:`, and `DB_SQLITE_URL=` (empty). `config/database.php` reads `DB_SQLITE_*` for SQLite and `DB_PGSQL_*` (falling back to the shared `DB_*` variables) for PostgreSQL, so test settings never rewrite the `pgsql` connection to `:memory:`; runtime `.env` values are unchanged. The PostgreSQL-specific event store migration keeps `protected $connection = 'pgsql'` and uses `shouldRun()` to run only when the default connection is PostgreSQL, so SQLite test runs do not touch PostgreSQL tables.

The Event Store integration and concurrency tests (`tests/Feature/Engine/EventStore/PostgresEventStoreTest.php` and `PostgresConcurrencyTest.php`) are the exception: they build a dedicated PDO connection from your untracked `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) and therefore require the local PostgreSQL service to be running. To run just the SQLite-backed tests without PostgreSQL, use a filter such as `php artisan test --filter=AuthenticationTest`. Do not run destructive database commands against development data.

## Optional infrastructure

Redis and Docker are optional and are not required by the current foundation. Redis-related keys exist in `.env.example`, but no Redis service is needed to run the application or tests. The existing PostgreSQL Docker setup on the Omen is intentionally used as the local PostgreSQL server; it is not an Alignerr desktop dependency and was not changed by this cleanup. No Docker Compose or Nginx foundation is implemented.

## Documentation

The product, architecture, authorization, data-model, module, backlog and quality documents were written for the earlier SaaS CRUD draft. They remain drafts retained for provenance and are superseded where they conflict with the approved event-ledger scope above.

- [Product requirements](docs/product/PRD.md)
- [Architecture](docs/architecture/ARCHITECTURE.md)
- [Authorization and view permissions](docs/architecture/AUTHORIZATION.md)
- [Conceptual data model](docs/architecture/DATA-MODEL.md)
- [Functional module specifications](docs/modules/)
- [Development backlog](docs/development/BACKLOG.md)
- [Quality and testing strategy](docs/development/QUALITY.md)
- [Coding assistant guidance](AGENTS.md)
- [Structured backlog](backlog.json)

## Roadmap and project management

The original 13-work-package roadmap reflects the superseded SaaS CRUD plan. Re-baselining it to the approved event-ledger scope is pending the authorized engine work session.

- [GitHub Issues](https://github.com/bianquiviri/techasset-manager/issues)
- [Milestones](https://github.com/bianquiviri/techasset-manager/milestones)
- [Project board](https://github.com/users/bianquiviri/projects/10)

Each implementation task should define its scope, dependencies, business rules, acceptance criteria and required tests. Work is only complete after functional validation, code review and documentation updates.

## Development constraints

Use fictional data exclusively. Do not connect real payment accounts, credentials or production systems. No AI/ML functionality is in scope. For any Alignerr work, obtain project approval before opening a workspace or beginning coding sessions, complete the Meridian questionnaire personally, and confirm the applicable rules for external repositories and preparatory documentation. Do not export session-produced work without authorization.

## License

The repository is licensed under the [BSD 2-Clause License](LICENSE).
