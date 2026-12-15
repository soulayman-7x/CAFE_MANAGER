---
name: security-audit
description: "Run ONLY when the user invokes /security-audit. Read-only security audit of the repository and code (secrets, RBAC, CSRF, XSS, SQLi, uploads, config)."
---

# /security-audit
Do NOT open any protected file (`.env`, backups, logs, uploads). Report findings; do not auto-fix control files.

1. Secrets: `git ls-files | grep -E '(^|/)\.env($|\.)|\.pem$|\.key$|\.sql\.gz$|storage/(backups|logs)/'` must only show `.env.example` and `.gitkeep`. Run `bash scripts/git/secret-scan.sh --range "$(git hash-object -t tree /dev/null)..HEAD"` to scan the full history snapshot.
2. `.gitignore` covers every protected path; hooks installed (`git config core.hooksPath` = `.githooks`).
3. SQL: grep for string-concatenated queries (`->query(` / `exec(` with `$`); all SQL only in repositories.
4. Output escaping: grep views for unescaped `<?=`/`echo $`; JS for `innerHTML`.
5. Routes: every route has `->can()` or is explicitly public; state-changing routes have CSRF.
6. Sessions/cookies, password hashing, login throttling, error display off, upload validation, Apache denies for `app/ config/ storage/ .env`.
7. Money/stock: grep for `float`/`(float)`/`round(` on money; grep for direct writes to `stock_balances` outside `InventoryService`.
8. Dependencies: `composer audit` if available.
9. Output a table: finding → severity → file → fix. Then propose fixes as separate small commits.
