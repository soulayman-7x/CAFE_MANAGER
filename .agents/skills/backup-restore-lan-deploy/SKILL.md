---
name: backup-restore-lan-deploy
description: Implement automatic and manual database backups with retention, integrity checks and restore, plus the local LAN deployment (Apache vhost, fixed IP, firewall, HTTPS, MySQL hardening) and handover documentation. Use for Phase 10, backup features and deployment docs.
---

# Backup, Restore & LAN Deployment

## Backups
1. `BackupService` + CLI `bin/backup run|list|verify|restore`; `backup_logs(filename, type daily|weekly|manual, status, size, checksum, created_at)`.
2. Dump with `mysqldump --single-transaction --routines --triggers` using credentials from a protected option file or env (never on the command line). Compress, name `cafe_YYYYmmdd_HHMM.sql.gz`, store in `storage/backups/` (git-ignored, not web-served).
3. Schedule: daily + weekly via Windows Task Scheduler / cron (document both). Retention (e.g. 14 daily + 8 weekly). Verify: gzip test + checksum + optional restore into a scratch DB.
4. **Restore** only by Owner with confirmation; always take a pre-restore backup; restore rehearsed on a test DB and logged.
5. Warn clearly in UI/docs: copies on the same disk do not protect against disk loss → also copy to an external drive/other machine.

## LAN deployment (document in `INSTALLATION.md`)
- Static IP for the server (e.g. 192.168.10.10), Apache vhost with `DocumentRoot …/public`, `AllowOverride`, deny rules for non-public folders.
- Firewall: allow 80/443 from the café subnet only; MySQL bound to 127.0.0.1; no remote root.
- Optional HTTPS with an internal CA/self-signed cert installed on devices.
- PHP production ini (`display_errors=0`, `expose_php=Off`, timezone `Africa/Casablanca`, upload limits, opcache).
- Test from each device (cashier PC, manager PC, kitchen tablet, waiter tablet); note that if the server is down all devices stop → backup/restore plan and optional standby server.

## Constraints
Never commit backups, dumps or real server credentials; the docs use placeholders only.
