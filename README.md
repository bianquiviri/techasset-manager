# TechAsset Manager SaaS

[![License: BSD-2-Clause](https://img.shields.io/badge/License-BSD--2--Clause-blue.svg)](LICENSE)
![Status: Planning](https://img.shields.io/badge/status-planning-orange)
![Architecture: Modular monolith](https://img.shields.io/badge/architecture-modular%20monolith-informational)

A planned multi-tenant platform for IT asset inventory, technical equipment records, warranties, repairs, maintenance, and the work performed by technicians and software developers. Organizations will manage their own assets and operations through subscription-based access.

> **Project status:** Planning and requirements validation. No runnable application or production deployment exists yet. The specifications are drafts pending owner validation.

## Product scope

| Module | Intended capability |
| --- | --- |
| Organizations | Independent organization workspaces and memberships |
| Identity and authorization | Configurable roles, granular permissions and resource-level access |
| Subscriptions | Plans, feature entitlements, usage limits and simulated billing |
| Assets | Equipment register, technical specifications, assignments and lifecycle history |
| Inventory | Stock, spare parts and inventory movements |
| Warranties | Coverage, expiration and warranty claims |
| Repairs and maintenance | Diagnostics, repair orders, maintenance records and component replacement |
| Technical work | Technician assignments and work tracking |
| Software development | Projects, developer tasks and work history |
| Reporting | Operational dashboards and reports |

## Proposed technology stack

| Layer | Technology |
| --- | --- |
| Application | PHP, Laravel |
| User interface | Livewire, Blade, Bootstrap 5 |
| Persistence | PostgreSQL |
| Cache and queues | Redis, Laravel Queues |
| Local infrastructure | Docker Compose, Nginx |
| Automated testing | Pest, Playwright |
| Code quality | Laravel Pint, Larastan |
| Continuous integration | GitHub Actions |

Dependency versions and infrastructure requirements will be validated before implementation.

## Architecture

The proposed architecture is a modular monolith using domain-driven design and hexagonal boundaries where justified. Business rules should be independent of the UI and persistence implementation. Modules communicate through explicit application contracts.

Authorization combines organization membership, subscription entitlements, operation permissions and resource-level scope. Menus, buttons, forms, dashboard widgets and Livewire components must reflect the same authorization decisions enforced by the server. Hiding an action is not a substitute for authorization.

## Documentation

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

Development is organized into 13 initial work packages, from requirements validation and foundation through multi-tenancy, subscriptions, assets, inventory, warranties, repairs, work management, reporting and integrated validation.

- [GitHub Issues](https://github.com/bianquiviri/techasset-manager/issues)
- [Milestones](https://github.com/bianquiviri/techasset-manager/milestones)
- [Project board](https://github.com/users/bianquiviri/projects/10)

Each implementation task should define its scope, dependencies, business rules, acceptance criteria and required tests. Work is only complete after functional validation, code review and documentation updates.

## Getting started

This repository currently contains planning documentation only.

```bash
git clone https://github.com/bianquiviri/techasset-manager.git
cd techasset-manager
```

Installation and execution instructions will be added when the application foundation exists. Do not expect Composer, npm or Docker configuration to be present yet.

## Development constraints

Use fictional data exclusively. Billing is simulated; do not connect real payment accounts, credentials or production systems. No AI/ML functionality is in scope. For any Alignerr work, obtain project approval before opening a workspace or beginning coding sessions, complete the Meridian questionnaire personally, and confirm the applicable rules for external repositories and preparatory documentation. Do not export session-produced work without authorization.

## License

The repository is licensed under the [BSD 2-Clause License](LICENSE).
