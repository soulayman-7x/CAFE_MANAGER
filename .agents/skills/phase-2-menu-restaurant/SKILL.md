---
name: phase-2-menu-restaurant
description: "Run ONLY when the user invokes /phase-2-menu-restaurant. Phase 2 — categories, products, variants/sizes, add-ons, dining areas/tables, reservations."
---

# /phase-2-menu-restaurant
Skills: `menu-tables-reservations`, `database-migrations`, `design-system-ui`.

1. Migrations: `categories, products, product_variants, addon_groups, addons, product_addon_groups, product_addon_items, tax_rates`.
2. Menu CRUD with bilingual names, images (safe upload), availability toggle, per-variant price and tax.
3. Migrations + CRUD: `dining_areas, dining_tables` (status Available→Occupied→Reserved→Cleaning), visual floor view.
4. Reservations: create/confirm/cancel/check-in, overlap prevention per table, link to customer.
5. Tests: price snapshot readiness, overlapping reservations rejected, state machine of tables.

**Acceptance:** the Cappuccino S/M/L example (15/20/25 DH) is configurable end-to-end; table statuses change only through valid transitions.
