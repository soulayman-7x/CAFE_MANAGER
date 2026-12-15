# Decisions Log
| Date | Decision | Reason | Affects |
|---|---|---|---|
| — | Stock deduction timing (at confirm vs at payment): TBD in Phase 3/5 | needs user input | orders, inventory |
| — | Negative stock policy (block / warn / allow): TBD | needs user input | inventory |
| — | Tax rates and inclusive/exclusive mode: configured in settings, not in code | spec §27 | pricing |
| 2026-12-15 | Target PHP runtime set to `^8.2` (XAMPP PHP 8.2.12) instead of 8.3+ | User confirmed keeping the existing local XAMPP PHP 8.2.12 installation | `composer.json`, `README.md`, core/app code |
| 2026-12-15 | `users.employee_id` created as nullable indexed column; FK deferred to Phase 1 | `employees` table is created in Phase 1; avoids forward-dependency in Phase 0 migrations | `users`, Phase 1 migrations |
| 2026-12-15 | `settings` uses `scope_key` (`global` or `branch:<id>`) in `UNIQUE(scope_key, setting_key)` | SQL `UNIQUE(branch_id, setting_key)` allows duplicate NULL `branch_id` rows | `settings` |
| 2026-12-15 | `customers` table created in Phase 2 (`0009`) ahead of Phase 8 CRM screens | `reservations.customer_id` requires immediate `ON DELETE RESTRICT` FK integrity in Phase 2 | `customers`, `reservations` |
