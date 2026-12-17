# Decisions Log
| Date | Decision | Reason | Affects |
|---|---|---|---|
| 2026-12-17 | Block PO over-receipts by default (`quantity_received <= quantity_ordered`) and defer `cash_sessions` linkage for cash supplier payments until Phase 7 | Prevents accidental over-receiving against PO lines; `cash_sessions` table is introduced in Phase 7 | `purchasing`, `cash_sessions` |
| 2026-12-16 | Default stock deduction timing set to `on_confirm` (configurable in `settings`) | User confirmed recommended default for Phase 3/5 | `settings`, `orders`, `inventory` |
| 2026-12-16 | Default negative stock policy set to `block` (configurable in `settings`) | User confirmed recommended default for Phase 3/5 | `settings`, `inventory` |
| 2026-12-16 | Default tax mode set to `inclusive` TTC (configurable in `settings` and `tax_rates`) | User confirmed recommended default matching Moroccan café pricing | `settings`, `pricing`, `orders` |
| 2026-12-15 | Target PHP runtime set to `^8.2` (XAMPP PHP 8.2.12) instead of 8.3+ | User confirmed keeping the existing local XAMPP PHP 8.2.12 installation | `composer.json`, `README.md`, core/app code |
| 2026-12-15 | `users.employee_id` created as nullable indexed column; FK deferred to Phase 1 | `employees` table is created in Phase 1; avoids forward-dependency in Phase 0 migrations | `users`, Phase 1 migrations |
| 2026-12-15 | `settings` uses `scope_key` (`global` or `branch:<id>`) in `UNIQUE(scope_key, setting_key)` | SQL `UNIQUE(branch_id, setting_key)` allows duplicate NULL `branch_id` rows | `settings` |
| 2026-12-15 | `customers` table created in Phase 2 (`0009`) ahead of Phase 8 CRM screens | `reservations.customer_id` requires immediate `ON DELETE RESTRICT` FK integrity in Phase 2 | `customers`, `reservations` |
