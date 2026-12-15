---
name: php-mvc-core
description: Build or modify the custom PHP 8.3 MVC core (Router, Request, Response, Session, Auth, Validator, Database/PDO, Controller/Model base, middleware pipeline, config loader). Use for any work under core/, routes/, app/Middleware or the layering of controllers, services and repositories.
---

# PHP MVC Core

## Goal
A small, dependency-light framework: Controllers → Services → Repositories → PDO, with middleware for auth, RBAC, CSRF.

## Instructions
1. `public/index.php` only boots `Core\Application` (autoload, env, config, session, error handler, router dispatch).
2. **Router**: methods GET/POST/PUT/DELETE, route params, groups with middleware, `->can('perm.key')`, named routes, 404/405 handling. Define routes in `routes/web.php` (HTML) and `routes/api.php` (JSON/polling).
3. **Request/Response**: typed accessors (`input()`, `json()`, `ip()`, `isAjax()`); Response helpers `view()`, `json()`, `redirect()`, security headers set centrally.
4. **Database**: singleton PDO with `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `utf8mb4`, `SET time_zone='+00:00'`; `transaction(callable)` with commit/rollback and deadlock retry (max 3).
5. **Validator**: rule strings/arrays (`required|min:3`, `decimal`, `in:`), localized messages from `lang/`.
6. **Error handling**: global handler logs to `storage/logs`, returns generic localized message + reference id; never leaks SQL/paths.
7. **Config**: `config/*.php` return arrays reading `getenv()`; nothing secret in the file itself.
8. Typed code: `declare(strict_types=1)`, return types, enums for statuses (`OrderStatus`, `PaymentStatus`…).
9. Controllers stay thin; one service call per action; services take repositories via constructor (simple container or manual wiring in `Application`).

## Constraints
- No SQL in controllers/views; no business rules in controllers; no framework imports (Laravel/Symfony).
- Do not add Composer packages beyond: `vlucas/phpdotenv` (optional), `phpunit/phpunit`, PDF/Excel libs in Phase 9.
- Add unit tests for Router, Validator, Database transaction helper.
