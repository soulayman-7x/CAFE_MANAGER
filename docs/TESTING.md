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
