---
name: testing-concurrency
description: Write and run unit, integration, security, concurrency, database, UI-language and LAN tests with PHPUnit and scripts. Use whenever adding logic that touches money, stock, sessions or permissions, and before closing any phase.
---

# Testing & Concurrency

## Instructions
1. PHPUnit config with a dedicated `cafe_manager_test` DB created by the migration runner; each test class wraps work in a transaction or reseeds; never point tests at the live DB.
2. **Unit**: PricingService (tax inclusive/exclusive, rounding, discounts), UnitConverter, cost calculation, loyalty math.
3. **Integration**: sale → order + kitchen tickets + stock movements + payment + cash movement + audit in one transaction; failure injection proves rollback.
4. **Security**: each protected route denies without permission; CSRF missing → 419; SQLi/XSS payloads neutralized; session regeneration; login throttle.
5. **Concurrency**: use parallel processes (`proc_open`/`xargs -P`) hitting the service/API simultaneously: last-unit sale, same table opened twice, same `client_request_uuid` twice, two cash closes, parallel receipts. Assert invariants (no double deduction, one order, one close).
6. **Database**: FK/unique/check violations behave; `bin/stock-reconcile` passes.
7. **UI**: translation key parity AR/FR test; RTL screenshot check for POS, kitchen, tables.
8. **LAN**: checklist run from each device (documented in `TESTING.md`).
9. Record results in `docs/TESTING.md`; a failing test blocks the commit.
