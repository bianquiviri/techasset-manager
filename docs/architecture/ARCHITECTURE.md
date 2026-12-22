# Architecture — draft (superseded where conflicting by the approved scope)

The approved project is an immutable custody and traceability event ledger. Laravel is allowed for project structure, migrations and console commands. The engine is plain PHP using DDD and Hexagonal Architecture; persistence adapters use PDO, not Eloquent. PostgreSQL is preferred where supported; SQLite WAL is the fallback where necessary.

The engine design covers append-only event storage, event stream versions and idempotency keys, the invariants that stock cannot become negative and that each equipment item has at most one holder, rebuildable projections and historical as-of state, and retroactive corrections with revalidation of subsequent events. An independent reference model and a fictional-data simulator are part of the approved scope but are not implemented.

Domain rules must not depend on Laravel, Eloquent or any UI framework. Application use cases own transaction boundaries; persistence adapters implement domain contracts. Avoid abstraction without a demonstrated need.

The former modular-monolith module list, tenant scoping and subscription model below were draft SaaS assumptions retained for provenance. They are not approved requirements and must not be implemented as-is. Re-baseline the architecture during the authorized engine work session.

No production services or credentials. Use fictional data. Redis is optional until needed; avoid assuming the desktop supports containers. The existing local PostgreSQL Docker setup is environment infrastructure, not an Alignerr desktop dependency.
