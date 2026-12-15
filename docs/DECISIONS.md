# Decisions Log
| Date | Decision | Reason | Affects |
|---|---|---|---|
| — | Stock deduction timing (at confirm vs at payment): TBD in Phase 3/5 | needs user input | orders, inventory |
| — | Negative stock policy (block / warn / allow): TBD | needs user input | inventory |
| — | Tax rates and inclusive/exclusive mode: configured in settings, not in code | spec §27 | pricing |
| 2026-12-15 | Target PHP runtime set to `^8.2` (XAMPP PHP 8.2.12) instead of 8.3+ | User confirmed keeping the existing local XAMPP PHP 8.2.12 installation | `composer.json`, `README.md`, core/app code |
