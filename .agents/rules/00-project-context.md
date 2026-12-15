---
trigger: always_on
---

# 7X Café Manager — Project Context (always read first)

**What:** Web ERP + POS for small/medium cafés & restaurants in Morocco. Runs on a local Apache/PHP/MySQL server inside the café; every device (cashier, manager, kitchen tablet, waiter tablet) uses a browser over the LAN (e.g. `http://192.168.10.10/cafe`).

**Source of truth:** `docs/PROJECT_SPECIFICATION.md` (Arabic spec v1.0). If it is missing, STOP and ask the user to add it. Spec wins over your assumptions; these rules win over convenience.

## Locked technical decisions (do not change without asking the user)
| Area | Decision |
|---|---|
| Backend | PHP 8.3+, `declare(strict_types=1)`, custom MVC (no Laravel/Symfony). Composer allowed ONLY for small libraries (PDF, Excel, PHPUnit, dotenv). |
| Layers | Controllers → Services → Repositories → PDO. Middleware for auth/RBAC/CSRF. |
| DB | MySQL/MariaDB, InnoDB, `utf8mb4_unicode_ci`, migrations only. |
| Frontend | HTML + Tailwind CSS (compiled locally) + Vanilla JS, `fetch` API. Real-time = AJAX polling first, WebSocket later only if needed. |
| i18n | Arabic (RTL) and French (LTR). Currency MAD (DH). Timezone `Africa/Casablanca`. |
| Design | "Light Professional": bg `#F7F8FA`, cards `#FFFFFF`, primary `#2563EB`, text `#172033`, muted `#64748B`, border `#E5E7EB`, success `#16A34A`, warning `#D97706`, danger `#DC2626`. |
| Deploy | Local Apache + LAN, fixed server IP, scheduled backups. No cloud sync, no customer app in v1. |

## Operating assumptions
- The LAN may have **no internet**. Never rely on CDNs at runtime: self-host Tailwind build, fonts (Arabic-capable, e.g. Cairo/Tajawal), icons and JS libs inside `public/assets/`.
- Multi-branch ready: operational tables carry `branch_id`.
- No mock/demo data inside final features. Seeders are only for roles, permissions, units, settings, and a clearly-marked dev-only demo set.

## Spec reconciliation (the spec's sample SQL is intentionally incomplete)
Where the table dictionary (§26), business rules (§27) and the sample SQL (§31) disagree, follow dictionary + business rules, and log each decision in `docs/DECISIONS.md` (date, decision, reason). Known gaps to resolve early:
1. `users`: both `branch_id` and nullable `employee_id` FK.
2. `product_variants.cost_price` exists in dictionary but not in sample SQL → add (cached last-known cost; recipe cost is the source).
3. `expenses.category_id`, `status`, `voided_*` missing → add.
4. `order_item_addons`, `tax_rates`, `order_status_history`, `order_cancellations`, `invoice_prints` (reprint log), `permission` overrides/limits, and idempotency keys (`client_request_uuid` UNIQUE on orders/payments) are required by the spec's rules but absent from its SQL → add.
5. Timestamps: store **UTC** (`DATETIME`, connection `SET time_zone='+00:00'`), convert in PHP to `Africa/Casablanca` (handles Ramadan offset changes via tzdata). Never store local times.
6. Spec §1 says plain CSS, §41 says Tailwind → Tailwind is final.

## Language
All code, comments, commit messages, docs and agent communication in **English**. UI strings live in `lang/ar` and `lang/fr` (never hard-coded in views). Reply to the user in the language they use (they write Arabic).
