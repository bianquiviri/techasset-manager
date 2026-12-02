# Quality and delivery
Every issue needs scope, dependency IDs, business rules, acceptance criteria and tests before Ready. Use small vertical slices, not a bulk generation of all modules.

Proposed checks: Laravel Pint, Larastan, Pest unit and integration tests, Livewire component tests, Playwright browser tests where supported. Test with PostgreSQL for database-specific behavior. Use fictional data. A change is Done only after tests pass, actual functional behavior is exercised, authorization is checked, review is complete and documentation reflects changes. Record evidence and unresolved defects. No claims of passing tests without execution.

Git: small feature branches, conventional commits and reviewed pull requests where the authorized environment permits. Kanban: Backlog, Ready, In Progress, Testing, Review, Done. Limit work in progress to one issue unless independent tasks are explicitly justified.
