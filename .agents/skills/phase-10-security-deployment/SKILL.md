---
name: phase-10-security-deployment
description: "Run ONLY when the user invokes /phase-10-security-deployment. Phase 10 — security review, concurrency/load tests, backup & restore, LAN deployment, documentation, handover."
---

# /phase-10-security-deployment
Skills: `backup-restore-lan-deploy`, `testing-concurrency`, `secrets-guard`.

1. Run `/security-audit`; fix all findings.
2. Concurrency & stress tests (two devices, double-click, rapid payments); permission matrix tests.
3. Backup module: daily + weekly dump (credentials from `.env`, never on the command line), retention, integrity check, manual backup, restore procedure rehearsed on a test DB; remind the user to keep an off-device copy.
4. LAN deployment guide: fixed IP, Apache vhost → `public/`, firewall, optional HTTPS, MySQL local only, test from every device.
5. Docs: `INSTALLATION.md`, `USER_MANUAL.md` (AR/FR), `API_DOCUMENTATION.md`, `TESTING.md`, `CHANGELOG.md`.
6. Run the full §37 acceptance scenario and record results.

**Acceptance:** all tests green, restore verified, no secrets in repo history (`/security-audit`), docs complete.
