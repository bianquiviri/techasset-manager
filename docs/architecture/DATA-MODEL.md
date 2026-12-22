# Conceptual data model — draft

> **Scope note:** This conceptual model belongs to the superseded SaaS CRUD draft. The approved event-ledger scope defines append-only events and projections instead; do not treat these entities as approved requirements.

Organization has Memberships, Roles, Subscription and Assets. Membership links a User to an Organization; role assignments are tenant-scoped. Plan exposes Entitlements. Asset has technical attributes and history; Warranty and Repair reference Asset. StockItem and StockMovement represent parts and inventory; WorkOrder references an assigned worker and relevant asset/repair as applicable. DevelopmentTask references a project and assignee.

Before migrations: document identifiers, ownership, cardinalities, nullable fields, uniqueness, lifecycle transitions, historical retention and transaction boundaries. Validate whether stock items are serialized or quantity-based. Define deletion/retirement behavior and avoid accidental historical loss. No real personal data.
