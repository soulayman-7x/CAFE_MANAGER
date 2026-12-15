---
name: database-migrations
description: Create and evolve the MySQL/MariaDB schema with ordered migrations, seeders, indexes, constraints and ERD docs. Use for any new table, column, index, seeder or schema change, including the reconciliation of gaps in the spec's sample SQL.
---

# Database Migrations

## Instructions
1. Read rule `04-database-rules` and the spec's §23–27 and §31–32 before touching schema.
2. Migration runner: `bin/migrate up|status|fresh --env=test`; table `migrations(id, name, batch, ran_at)`. `fresh` is allowed only on the test DB.
3. File naming `NNNN_verb_object.php` (or `.sql`); each has `up()` and `down()`.
4. Planned order (split, don't create one giant file): core/security → hr/crm → restaurant → menu → sales → kitchen → inventory/recipes → purchasing → finance/cash → system (audit, notifications, backups, translations).
5. Mandatory add-ons beyond the spec's sample SQL: `tax_rates`, `order_item_addons`, `order_status_history`, `order_cancellations`, `invoice_prints`, `sequences`, `client_request_uuid` unique keys, `permissions` overrides/limits, `unit_conversions`, `inventory_batches`, `stocktakes`, `reverses_id` on ledger tables.
6. Seeders (idempotent): roles, permissions, units/conversions, settings defaults, kitchen stations, expense categories. No passwords, no real data.
7. After each migration: update `docs/DATABASE_ERD.md` + `DATABASE_SCHEMA.sql` (schema only).

## Constraints
- Never edit a pushed migration. Never drop columns/tables with data in a migration without user approval.
- Money `DECIMAL(12,2)`, stock `DECIMAL(14,3)`, cost `DECIMAL(14,4)`; FK `RESTRICT`; index all FKs.
- App DB user must not have DDL rights; document the separate migration user (credentials supplied by the user at runtime).
