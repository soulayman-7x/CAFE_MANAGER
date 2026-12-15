---
name: menu-tables-reservations
description: Implement menu management (categories, products, variants/sizes, add-ons, tax config, images), dining areas and tables with status workflow, and reservations. Use for Phase 2 and any menu/table/reservation change.
---

# Menu, Tables & Reservations

## Instructions
1. **Menu**: categories (tree, bilingual, sort order); products (type: drink/food/direct-sale/packaged, bilingual name+description, image, active); **variants** (size name AR/FR, SKU unique, price DECIMAL(12,2), tax rate ref, cost cache) — a product always has ≥1 variant (use "Standard" if no sizes); add-on groups (min/max select, required) and add-ons with price + optional recipe consumption; product↔station mapping.
2. Price changes are audited and never alter existing orders (snapshots).
3. **Tables**: areas (Indoor/Outdoor/Terrace), tables (number unique per area, capacity). Status machine `available → occupied → reserved → cleaning → available` enforced in `TableService`; occupation duration from first open order; merge/move tables.
4. **Reservations**: customer, table, datetime, duration, guests, status `pending|confirmed|checked_in|cancelled|no_show|completed`; prevent overlaps per table with a transactional check; link check-in to an order; notification before start time.
5. Image upload: content-type check, allowlist, random name, resize optional, no PHP execution in uploads.

## Tests
Cappuccino S/M/L 15/20/25 DH; overlapping reservation rejected; invalid table transition rejected; product with add-ons validates min/max.
