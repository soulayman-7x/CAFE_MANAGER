---
name: expenses-finance-reports
description: Implement expense categories and expenses, and management financial reports: sales, purchases, expenses, gross profit, operating profit, margins, cash flow and outstanding debts. Use for expenses and any profit calculation.
---

# Expenses & Financial Reports

## Instructions
1. Categories (rent, electricity, water, internet, wages, maintenance, purchases, transport, other) bilingual; flag `is_cogs` to prevent double counting with consumed ingredients.
2. Expenses: amount DECIMAL(12,2), category, payment method, date, description, optional attachment, user; cash expenses link to the open cash session; void by reversing entry with reason.
3. Report engine (`FinanceReportService`) with date range + branch filters:
   - Net Sales = gross sales − discounts − refunds (tax shown separately).
   - COGS = Σ consumption cost snapshots.
   - Gross Profit = Net Sales − COGS. Operating Profit = Gross Profit − operating expenses (non-COGS).
   - Cash flow = cash in/out by method; supplier debts; customer credit if any.
4. Label outputs "estimated operating profit (management report)"; do not present as statutory accounting.
5. Permissions: profit/cost visible only with `reports.profit.view`.

## Tests
Reference dataset with known results (sales, COGS, expenses → expected profit); purchases not double-counted; refunds reduce net sales.
