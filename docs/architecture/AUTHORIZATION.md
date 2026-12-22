# Authorization — draft

> **Scope note:** Draft SaaS authorization material retained for provenance. The approved event-ledger scope does not include these roles, subscription entitlements or Livewire actions; do not implement from this draft during foundation cleanup.

## Policy model
Require authenticated membership, active organization context, applicable subscription entitlement, operation permission and resource-level scope. Deny by default. Never trust a tenant identifier supplied by the browser. Explicitly authorize every Livewire mutation, controller and export; hidden buttons are not a security boundary.

## Proposed roles
Platform administrator; organization administrator; IT manager; inventory manager; technical supervisor; technician; developer; customer; auditor. Owner must validate role defaults and resource scope. Custom organization roles cannot grant privileges beyond the organization or subscription.

## Permission catalog convention
`assets.view`, `assets.create`, `assets.update`, `assets.retire`; use equivalent explicit actions for inventory, repairs, warranties, work orders, development, reports, roles and subscriptions. Avoid checking hard-coded role names in views.

## View rules
Sidebar, dashboard widgets, routes, table actions, forms, fields and exports must use the same policy decisions as the backend. Use Laravel policies/Gates and Blade authorization directives, plus server-side checks for every Livewire action. Define field-level restrictions when required.

## Acceptance checks
Allowed user succeeds; denied user sees no action and direct request fails; cross-organization resource access fails; unavailable module fails; changed permissions are honored on subsequent requests. Tests include queued work and export scopes where applicable.
