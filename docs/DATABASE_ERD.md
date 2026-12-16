# Database Entity Relationship Diagram (ERD)

> Maintained after every migration. Current scope: **Phase 4 — Core, Restaurant, Menu, POS, Kitchen/Bar, System**.

```mermaid
erDiagram
    branches ||--o{ users : "has"
    branches ||--o{ employees : "employs"
    branches ||--o{ settings : "scoped_to"
    branches ||--o{ audit_logs : "records"
    branches ||--o{ notifications : "targets"
    branches ||--o{ dining_areas : "contains"
    branches ||--o{ customers : "registers"
    branches ||--o{ reservations : "hosts"
    branches ||--o{ sequences : "numbers"
    branches ||--o{ orders : "processes"

    employees |o--o| users : "linked_account"

    categories ||--o{ categories : "parent_of"
    categories ||--o{ products : "groups"
    tax_rates ||--o{ products : "default_tax"
    tax_rates ||--o{ product_variants : "variant_tax"
    products ||--o{ product_variants : "has_sizes"
    products ||--o{ product_addon_groups : "allows"
    addon_groups ||--o{ product_addon_groups : "attached_to"
    addon_groups ||--o{ product_addon_items : "contains"
    addons ||--o{ product_addon_items : "grouped_in"

    dining_areas ||--o{ dining_tables : "contains"
    dining_tables ||--o{ reservations : "booked_for"
    dining_tables ||--o{ orders : "serves"
    customers ||--o{ reservations : "makes"
    customers ||--o{ orders : "places"
    users ||--o{ reservations : "creates"
    users ||--o{ orders : "operates"

    orders ||--o{ order_items : "contains"
    orders ||--o{ order_status_history : "tracks"
    orders ||--o| order_cancellations : "voided_by"
    orders ||--o{ invoices : "billed_as"
    orders ||--o{ payments : "settled_by"
    orders ||--o{ kitchen_tickets : "routes_to"
    order_items ||--o{ order_item_addons : "includes"
    order_items ||--o| kitchen_ticket_items : "prepared_as"
    kitchen_stations ||--o{ kitchen_tickets : "receives"
    kitchen_tickets ||--o{ kitchen_ticket_items : "contains"
    invoices ||--o{ payments : "receives"
    invoices ||--o{ invoice_prints : "logged_prints"

    users ||--o{ user_roles : "assigned"
    roles ||--o{ user_roles : "granted_to"
    roles ||--o{ role_permissions : "includes"
    permissions ||--o{ role_permissions : "mapped_in"
    roles ||--o{ role_permission_limits : "constrains"
    permissions ||--o{ role_permission_limits : "limited_by"

    users ||--o{ user_permissions : "overrides"
    permissions ||--o{ user_permissions : "overridden_for"
    users ||--o{ user_permission_limits : "custom_limits"
    permissions ||--o{ user_permission_limits : "user_limited"

    users ||--o{ audit_logs : "performs"
    users ||--o{ notifications : "receives"
```

## Notes
- All timestamps are stored as UTC `DATETIME` (`SET time_zone = '+00:00'`) and formatted in PHP for `Africa/Casablanca`.
- `users.employee_id` references `employees(id)` (`ON DELETE RESTRICT`).
- `users.permissions_version` increments whenever a user's roles, overrides, or limits change so active sessions regenerate their session ID cleanly.
- `settings` uses `scope_key` (`'global'` or `'branch:<id>'`) + `setting_key` to enforce uniqueness even when `branch_id` is `NULL`.
- `audit_logs` is append-only; the application DB account should have `INSERT`/`SELECT` only on it.
- `kitchen_versions` is a branch-scoped, transaction-locked cursor. A client polls a station with its last version and receives no ticket data when no new version exists.
