# Quality and delivery
Every issue needs scope, dependency IDs, business rules, acceptance criteria and tests before Ready. Use small vertical slices, not a bulk generation of all modules.

The approved scope is an immutable custody and traceability event ledger; the earlier SaaS CRUD quality assumptions are superseded where they conflict. Proposed engine checks: Laravel Pint, Larastan and Pest unit/integration tests for append-only storage, stream versions, idempotency keys, the stock and single-holder invariants, projection rebuilds, as-of state, correction revalidation, comparison with the independent reference model, and simulated fictional-data runs. Persistence adapter tests should use PostgreSQL where supported and SQLite WAL as the fallback. No Livewire component tests or UI-framework assumptions are part of the approved foundation. Playwright browser tests remain a proposal where supported.

Use fictional data. A change is Done only after tests pass, actual functional behavior is exercised, review is complete and documentation reflects changes. Record evidence and unresolved defects. No claims of passing tests without execution.

Git: small feature branches, conventional commits and reviewed pull requests where the authorized environment permits. Kanban: Backlog, Ready, In Progress, Testing, Review, Done. Limit work in progress to one issue unless independent tasks are explicitly justified.
