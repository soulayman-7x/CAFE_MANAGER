---
trigger: model_decision
description: Apply when creating or editing views, CSS/Tailwind, JavaScript, layouts, components, translations, RTL/LTR behavior, print layouts, or the POS/kitchen screens.
---

# Frontend, i18n & UI Rules

- Stack: server-rendered PHP views + Tailwind CSS (built locally with the Tailwind CLI, compiled CSS committed to `public/assets/css/`, source in `resources/css`) + Vanilla JS modules (`public/assets/js/`). No jQuery, no React, no runtime CDN.
- **Bilingual**: `<html lang dir>` set from the user's locale (`ar` → `rtl`, `fr` → `ltr`). Use Tailwind logical utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `text-start`, `border-s`) — never `ml/mr/left/right` for layout. Mirror icons that imply direction. Test every screen in both languages.
- All strings via `__('module.key')` from `lang/ar/*.php` & `lang/fr/*.php`; keys must exist in both files (a test checks parity). Numbers/dates formatted per locale; currency displayed as `25.00 DH`; use Western digits consistently unless the user asks otherwise.
- Fonts: self-hosted Arabic-capable font (Cairo or Tajawal) + a Latin fallback.
- Design tokens in `tailwind.config.js` using the palette from `00-project-context.md`. Layout: fixed sidebar, simple topbar, stat cards, professional tables (sort/search/pagination), custom modals, clear buttons, generous whitespace.
- **Responsive**: desktop (cashier/manager), tablet (waiter/kitchen), mobile. POS and kitchen screens: large touch targets (≥44px), no hover-only actions, readable at arm's length.
- JS: one module per screen, `fetch` wrapper that adds CSRF header and handles JSON errors, disables the submit button + sends an idempotency key to prevent double-clicks, never builds HTML from untrusted strings.
- Polling: kitchen/bar/tables refresh every 3–5 s using a `since`/version cursor (return `304`/empty when unchanged); pause when tab hidden; back off on errors. Play a short sound on new tickets. (WebSocket only by explicit decision.)
- Printing: dedicated print stylesheet/templates for receipts (80 mm thermal) and kitchen tickets; RTL-correct.
- Accessibility basics: labels, focus states, contrast ≥ AA, keyboard-operable forms.
- Never embed secrets, absolute server IPs, or debug output in views/JS. Never ship placeholder/lorem data in finished screens.
