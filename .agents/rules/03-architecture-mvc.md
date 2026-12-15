---
trigger: always_on
---

# Architecture Rules (Custom MVC + Service Layer + Repository Pattern)

## Layering (dependencies point downward only)
`Views ← Controllers → Services → Repositories → Database (PDO)`; `Middleware` wraps routes; `Core` provides Router/Request/Response/Session/Auth/Validator/Database.
- **Controllers**: parse + validate input (via `Validators`), call ONE service method, return a Response/View. No business rules, no SQL.
- **Services**: all business logic. They own **transactions** (`$db->transaction(fn() => …)`) when several writes must succeed together (e.g. sell → order + items + kitchen tickets + stock movements + payment + cash movement).
- **Repositories**: the only place with SQL. PDO **prepared statements only**, named params, no string-concatenated SQL, no `SELECT *` in hot paths.
- **Models**: thin data objects/entities. **Views**: output only, always escaped (`e()` helper), no queries, no business decisions.
- A service never calls a controller; a repository never calls a service.

## Project layout (fixed — see spec §34)
`app/{Controllers,Models,Repositories,Services,Middleware,Validators,Helpers,Views}`, `config/`, `core/`, `database/{migrations,seeders,factories}`, `lang/{ar,fr}`, `public/` (only `index.php`, `assets/`, `uploads/` are web-reachable), `routes/{web,api}.php`, `storage/`, `tests/{Unit,Integration,Feature}`.
Apache document root must point to `public/`; `app/`, `config/`, `storage/`, `.env` must never be web-accessible (include `.htaccess` deny rules as defense in depth).

## Conventions
- PSR-4 autoload (`App\`, `Core\`). Files `PascalCase.php`; methods `camelCase`; constants `UPPER_SNAKE_CASE`; DB tables/columns `snake_case`, PK `id`, FK `entity_id`.
- Money via a `Money` helper using integer minor units or `bcmath` strings — **never PHP floats** for currency or stock quantities.
- Routes declare permission: `$router->post('/pos/orders', [POSController::class,'store'])->can('orders.create')`.
- JSON API responses: `{ "ok": bool, "data": …, "error": {"code","message"} }`. Never leak SQL, stack traces or paths; log details to `storage/logs` and show a generic localized message.
- State-changing routes are POST/PUT/DELETE with CSRF token + permission check + idempotency key where duplicates are harmful (orders, payments, receipts).
- Cross-module calls go through the other module's **Service**, never its tables directly (e.g. OrderService → InventoryService).
- Keep files small and cohesive; no god classes. Add a docblock only where intent is non-obvious.

## Concurrency & integrity
- Use InnoDB row locks (`SELECT … FOR UPDATE`) on stock balances, cash sessions and order totals when mutating.
- Sequential numbers (order/invoice/PO) come from a locked counter table per branch/day/year, never `MAX(id)+1`.
- Double-click/retry safety: unique `client_request_uuid`; a repeated request returns the original result.
