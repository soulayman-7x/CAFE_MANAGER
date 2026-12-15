---
name: phase-gate-review
description: "Run ONLY when the user invokes /phase-gate-review. Verify the current phase's acceptance checklist before moving to the next phase."
---

# /phase-gate-review
1. Open `docs/PROGRESS.md`; list the unchecked items for the current phase.
2. Run the whole test suite and `/security-audit` (quick version).
3. Manually walk the phase acceptance scenario in the relevant `/phase-*` workflow; capture a short walkthrough.
4. Check the Definition of Done in rule `08-testing-and-done` item by item.
5. If everything passes: tick the phase in `docs/PROGRESS.md`, push, and tell the user which phase is next. If not: list gaps and fix them first.
