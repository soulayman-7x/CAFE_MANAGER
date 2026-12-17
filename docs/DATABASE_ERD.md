# Database Entity Relationship Diagram (ERD)

> Maintained after every migration. Current scope: **Phase 6 — Core, Restaurant, Menu, POS, Kitchen/Bar, Inventory/Recipes, Purchasing/Suppliers, System**.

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

    units ||--o{ unit_conversions : "from_unit"
    units ||--o{ unit_conversions : "to_unit"
    units ||--o{ inventory_items : "base_unit"
    units ||--o{ recipes : "yield_unit"
    units ||--o{ recipe_items : "measured_in"

    branches ||--o{ inventory_items : "catalogs"
    branches ||--o{ stock_locations : "stores_in"
    branches ||--o{ stock_movements : "logs"
    branches ||--o{ stocktakes : "counts"

    inventory_items ||--o{ stock_balances : "cached_at"
    stock_locations ||--o{ stock_balances : "holds"
    inventory_items ||--o{ inventory_batches : "tracked_in"
    stock_locations ||--o{ inventory_batches : "stored_in"
    inventory_items ||--o{ stock_movements : "ledger"
    stock_locations ||--o{ stock_movements : "at"
    inventory_batches ||--o{ stock_movements : "lot"
    stock_movements ||--o{ stock_movements : "reverses"

    stocktakes ||--o{ stocktake_items : "contains"
    inventory_items ||--o{ stocktake_items : "counted_as"

    products ||--o{ recipes : "prepared_by"
    product_variants ||--o| recipes : "variant_recipe"
    addons ||--o| recipes : "addon_recipe"
    recipes ||--o{ recipe_items : "composed_of"
    inventory_items ||--o{ recipe_items : "consumes"
    recipes ||--o{ recipe_items : "sub_recipe"

    branches ||--o{ suppliers : "sources_from"
    branches ||--o{ purchase_orders : "orders"
    branches ||--o{ goods_receipts : "receives"
    branches ||--o{ supplier_invoices : "owes"
    branches ||--o{ supplier_payments : "pays"
    branches ||--o{ purchase_returns : "returns"
    suppliers ||--o{ purchase_orders : "fulfills"
    suppliers ||--o{ goods_receipts : "delivers"
    suppliers ||--o{ supplier_invoices : "bills"
    suppliers ||--o{ supplier_payments : "paid_by"
    suppliers ||--o{ purchase_returns : "credited_for"
    purchase_orders ||--o{ purchase_order_items : "lines"
    purchase_orders ||--o{ goods_receipts : "received_via"
    goods_receipts ||--o{ goods_receipt_items : "received_lines"
    goods_receipt_items }o--o| stock_movements : "posts_ledger"
    supplier_invoices ||--o{ supplier_payments : "settled_by"
    purchase_returns ||--o{ purchase_return_items : "returned_lines"
    purchase_return_items }o--o| stock_movements : "reverses_ledger"
```

## Notes
- All timestamps are stored as UTC `DATETIME` (`SET time_zone = '+00:00'`) and formatted in PHP for `Africa/Casablanca`.
- `users.employee_id` references `employees(id)` (`ON DELETE RESTRICT`).
- `users.permissions_version` increments whenever a user's roles, overrides, or limits change so active sessions regenerate their session ID cleanly.
- `settings` uses `scope_key` (`'global'` or `'branch:<id>'`) + `setting_key` to enforce uniqueness even when `branch_id` is `NULL`.
- `audit_logs` is append-only; the application DB account should have `INSERT`/`SELECT` only on it.
- `kitchen_versions` is a branch-scoped, transaction-locked cursor. A client polls a station with its last version and receives no ticket data when no new version exists.
