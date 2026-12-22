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

## Tests and code style

```bash
php artisan test
./vendor/bin/pint --test
```

The feature tests cover the main route and the presence of Vite-built CSS and JavaScript assets in the rendered page. The Vite asset assertions require `npm run build` to have been run first.

The fast automated test configuration uses SQLite in memory: `phpunit.xml` sets `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`. Tests therefore need no external service. PostgreSQL 18 is the preferred development database; the existing local Docker-hosted PostgreSQL setup is environment infrastructure and is not required to run the test suite. PostgreSQL-specific integration testing requires a separate, isolated strategy and is not part of the current foundation. Do not run destructive database commands against development data.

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
