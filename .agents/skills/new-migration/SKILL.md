---
name: new-migration
description: "Run ONLY when the user invokes /new-migration. Add a database migration the safe way (ordered file, FK/indexes, ERD docs, test, push)."
---

# /new-migration
1. Read `.agents/skills/database-migrations/SKILL.md` and rule `04-database-rules`.
2. Create `database/migrations/NNNN_description.*` (next number; never edit pushed migrations). Include PK, FKs (RESTRICT), indexes, DECIMAL types, utf8mb4, `up` and `down`.
3. Run against the **test** DB; run the migration twice to confirm idempotency/status.
4. Update `docs/DATABASE_ERD.md` and `DATABASE_SCHEMA.sql` (schema only, no data).
5. Add/adjust repository + test. Update `docs/PROGRESS.md`.
6. `bash scripts/git/safe-push.sh "db(scope): …" <paths>`.
