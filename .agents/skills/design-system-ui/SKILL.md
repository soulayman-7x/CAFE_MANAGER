---
name: design-system-ui
description: Build the Light Professional bilingual (Arabic RTL / French LTR) UI: Tailwind setup, layout, components, tables, modals, forms, responsive POS/kitchen screens, JS modules, polling client and print styles. Use for any view, CSS or JavaScript work.
---

# Design System & UI

## Instructions
1. Follow rule `07-frontend-i18n-ui`. Tokens from the palette in `00-project-context` go into `tailwind.config.js`; compiled CSS is committed.
2. Layout: `layouts/app.php` (sidebar fixed, topbar, content), `layouts/auth.php`, `layouts/print.php`. `dir`/`lang` from locale.
3. Components in `app/Views/components/`: stat card, data table (search/sort/pagination, empty & loading states), modal, confirm dialog (custom, no `alert/confirm`), form fields with errors, badge for statuses, toast, locale switcher, permission-aware menu.
4. JS helpers: `api.js` (fetch + CSRF + idempotency key + error toast), `poll.js` (interval, visibility pause, backoff, version cursor), `money.js` (format DH), `i18n.js` (strings injected via data attributes).
5. POS layout: category tabs, product grid, variant/add-on modal, cart with qty stepper, table selector, order type switch, totals, pay button; tablet-first touch targets.
6. Print templates: 80 mm receipt and kitchen ticket, RTL-correct.
7. Verify each screen in AR and FR, desktop and tablet widths.

## Constraints
No CDN at runtime, no inline secrets, no `ml/mr/left/right` layout classes, no hard-coded strings, no placeholder data in finished screens.
