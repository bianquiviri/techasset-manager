# Architecture — draft
PHP / Laravel, Livewire, Blade, Bootstrap 5; PostgreSQL, Redis and Docker Compose are proposed. Pin compatible versions after inspecting the authorized environment.

Modular monolith with Domain, Application, Infrastructure and Presentation boundaries where useful. Domain rules must not depend on Livewire. Application use cases own transaction boundaries; persistence adapters implement domain contracts. Avoid abstraction without a demonstrated need.

Modules: Organizations, Identity, Subscriptions, Assets, Inventory, Warranties, Repairs, WorkOrders, Development, Reporting. Module contracts and dependencies must be reviewed before implementation.

Tenant context is mandatory for organization-owned records and background jobs. Proposed shared database with organization_id, scoped queries and tenant-aware foreign keys/unique constraints. Confirm model through an ADR. Platform administration must have explicit policies.

No production services or credentials. Simulated billing adapter. Use deterministic factories and seeders. Redis is optional until needed; avoid assuming the desktop supports containers.
