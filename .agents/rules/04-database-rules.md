---
trigger: model_decision
description: Apply when designing or changing database tables, migrations, indexes, queries, money/quantity columns, or the stock/payment ledgers.
---

# Database Rules (MySQL/MariaDB, InnoDB, utf8mb4)

1. Every table: `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `created_at`, `updated_at`; add `deleted_at` only for master data (products, customers…), never for financial records.
2. Foreign keys everywhere; choose `ON DELETE RESTRICT` by default. Index every FK and every column used in frequent filters (`created_at`, `status`, `branch_id`, `table_id`, `order_id`).
3. Money `DECIMAL(12,2)`. Stock/recipe quantities `DECIMAL(14,3)`. Unit cost `DECIMAL(14,4)`. Tax rates `DECIMAL(5,2)`. **No FLOAT/DOUBLE.**
4. Status columns are `VARCHAR` backed by PHP enums + `CHECK`-style validation in code; never delete historical rows — change status instead.
5. Approved invoices, payments, cash movements and stock movements are **append-only**. Corrections = new reversing/adjusting rows referencing the original (`reverses_id`), never UPDATE/DELETE.
6. Snapshot at sale time: product name, variant name, unit price, tax rate & mode, unit cost (COGS), addon names/prices. Old invoices never change when the catalog changes.
7. Every financial or stock row stores `user_id` (who) and a `reference_type/reference_id` (why).
8. Inventory is a **ledger**: `stock_movements` is the truth; `stock_balances` is a derived cache updated in the same transaction (with row lock). Provide a `rebuild_balances` check that proves `SUM(movements) = balance`.
9. Uniqueness for safety: `orders.order_number`, `orders.client_request_uuid`, `payments.client_request_uuid`, `(area_id, table_number)`, `product_variants.sku`.
10. Dates: UTC in DB, `Africa/Casablanca` in PHP presentation. Connection charset `utf8mb4`, collation `utf8mb4_unicode_ci`.

## Migrations
- One migration per concern in `database/migrations/NNNN_description.php|sql`, ordered, idempotent via a `migrations` table, with an `up` and a `down` (down never used on production).
- Never edit a migration that has been pushed; add a new one.
- Seeders: roles, permissions (from `config/permissions.php`), units + conversions, default settings, expense categories, kitchen stations. No real people, no passwords.
- Every migration commit includes: the migration, updated `docs/DATABASE_ERD.md`/`DATABASE_SCHEMA.sql`, and a repository/test if behavior is added.

## Query rules
- Prepared statements only; whitelist dynamic `ORDER BY`/column names.
- Paginate all list queries (`LIMIT/OFFSET` or keyset); reports use date-range + indexes; avoid N+1 (join or batch).
- Transactions: `READ COMMITTED` or default `REPEATABLE READ` is fine, but lock rows you will modify; keep transactions short; retry on deadlock (max 3).
