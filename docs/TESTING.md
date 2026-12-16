# Testing Report

## Phase 0 — Foundation (2026-12-15)

- **Environment**: PHP 8.2.12 (CLI), MariaDB 10.4.32, PHPUnit 11.5.58, Tailwind CSS v3.4.19.
- **Test Database**: `cafe_manager_test` (migrated cleanly via `php bin/migrate fresh --env=test`, seeded via `CoreSeeder`).
- **Suites Executed**:
  - `Unit`: `RouterTest`, `ValidatorTest`, `DatabaseTransactionTest`, `MigratorTest`, `TranslationParityTest`, `FrontendConventionsTest`
  - `Integration`: `BaseSchemaTest`, `AuthFlowTest`
  - `Feature`: `LocaleSwitchTest`
- **Verification**: All PHP files linted with `php -l`, AR/FR key parity verified, physical directional Tailwind classes and external CDN URLs blocked by automated test.
- **PHPUnit Result**: `23 tests, 346 assertions` — PASS.

## Phase 1 — Core Management (2026-12-15)

- **Suites Added**: `BranchAndSettingsTest`, `RbacManagementTest`, `EmployeeAndAuditTest`.
- **PHPUnit Result**: `28 tests, 638 assertions` — PASS.
- **Verified**:
  - Branches CRUD & toggle, global settings updates with audit diffs.
  - Default role denial matrices (`cashier`, `waiter`, `barista`, `chef`, `accountant`) + per-user `allow`/`deny` overrides + discount `%` limits + `permissions_version` session regeneration.
  - Employees CRUD, linked user FK (`users.employee_id`), `employees.sensitive.view` salary masking, and paginated/filtered `audit_logs` viewer.

## Phase 2 — Menu & Restaurant (2026-12-16)

- **Suites Added**: `MenuCatalogTest`, `TableStateMachineTest`, `ReservationFlowTest`.
- **PHPUnit Result**: `35 tests, 943 assertions` — PASS.
- **Verified**:
  - Categories, bilingual products, variants/sizes (Cappuccino S/M/L 15/20/25 DH), tax rate lookup, add-on group min/max enforcement, safe image MIME upload validation, and price audit logging.
  - Dining areas and table state machine (`available -> occupied -> cleaning -> available`, rejecting invalid jumps) with `occupied_since` tracking.
  - Reservations overlap rejection, capacity guard, customer phone normalization, confirmation, check-in (marking table occupied), and cancellation.

## Phase 3 — POS & Orders (2026-12-16)

- **Suites Added/Extended**: `PricingServiceTest`, `OrderLifecycleTest`, `PaymentAndInvoiceTest`.
- **PHPUnit Result**: `48 tests, 1324 assertions` — PASS.
- **Verified**:
  - POS product catalog, variant/add-on selection, cart quantity controls, orders list/detail views, bilingual labels, and responsive/touch-oriented controls render through permission-protected routes.
  - Order creation is idempotent; a second cashier cannot create a second active order for a dining table already locked by the first order.
  - Inclusive/exclusive tax calculation, discounts, hold/resume, table moves, merge, cancellation controls, partial/mixed payments, refunds, split invoices, and payment idempotency remain covered.
  - Receipts use the dedicated 80 mm print layout; original prints and permission-checked reprints are recorded. Both receipt and order-detail pages render from the persisted price/name snapshots.

## Phase 4 — Kitchen & Bar (2026-12-16)

- **Suite Added**: `KitchenFlowTest`.
- **PHPUnit Result**: `51 tests, 1421 assertions` — PASS.
- **Verified**:
  - Confirmation atomically creates one ticket per applicable station; Coffee Bar and Kitchen items route independently while direct-sale items bypass preparation and are marked served.
  - The state machine rejects invalid jumps and permits only `pending → preparing → ready → served`; it creates an order-ready notification and audit entries when applicable.
  - Cancelling a preparing item requires the dedicated permission and a reason; reopening requires its own permission and both actions are audited.
  - A station poll with the current version returns no tickets. The protected kitchen screen and JSON polling endpoint render correctly.
