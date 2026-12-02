# Subscriptions — draft
## Scope
Plans, feature entitlements and simulated subscription lifecycle.
## Requirements to validate
Owner confirms actors, lifecycle states, allowed transitions, exceptions, fields and dependencies before implementation. Define explicit permissions, resource scope and subscription entitlements.
## Views
Document list/detail/form screens as applicable, actions, empty/error states and visibility per permission.
## Acceptance baseline
Plan changes affect enabled operations according to owner-approved rules.
Add happy-path, validation, denied-access and cross-tenant tests; add concurrency tests where shared state changes.
## Open decisions
Record domain rules and measurable acceptance criteria in the issue before moving it to Ready.
