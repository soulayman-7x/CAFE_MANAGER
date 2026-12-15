---
name: cash-management
description: Implement cash sessions per cashier/shift, opening balance, cash movements (sales, refunds, expenses, withdrawals, deposits), closing with expected vs actual difference, and cash reports. Use for cash_sessions and cash_movements.
---

# Cash Management

## Instructions
1. `cash_sessions(user_id, branch_id, opening_balance, expected_balance, closing_balance, difference, status open|closed, opened_at, closed_at)`; mode (per user vs per shift) from settings.
2. `cash_movements(session_id, type sale|refund|expense|withdrawal|deposit|correction, amount, reason, reference_type/id, user_id, created_at)` — append-only.
3. Opening requires permission and an opening balance; only one open session per cashier/register; selling cash without an open session is blocked (setting).
4. `PaymentService` writes the cash movement in the **same transaction** as the cash payment. Withdrawals/deposits need a reason; large ones need approval.
5. Closing: lock session → compute expected = opening + Σ(in) − Σ(out) → store actual and difference → status closed (idempotent: second close fails) → notification if difference ≠ 0 → printable shift report.
6. Corrections only via new `correction` movements with reason + approver.

## Tests
Cannot close twice; expected/actual math; refunds and expenses reduce expected; concurrent payments keep the session total correct.
