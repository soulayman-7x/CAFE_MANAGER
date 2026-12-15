---
name: phase-4-kitchen-bar
description: "Run ONLY when the user invokes /phase-4-kitchen-bar. Phase 4 — preparation stations, kitchen/bar screens, ticket statuses, polling updates."
---

# /phase-4-kitchen-bar
Skills: `kitchen-bar-realtime`, `design-system-ui`.

1. Migrations: `kitchen_stations, kitchen_tickets, kitchen_ticket_items`; map categories/products to stations.
2. `KitchenService`: on order confirmation create one ticket per station; status Pending→Preparing→Ready→Served; cancel/reopen by permission.
3. Station screens (Coffee Bar, Cold Drinks, Kitchen, Desserts): FIFO order, waiting-time clock, sound, large touch buttons.
4. Polling endpoint with version cursor; waiter notification when Ready; optional ticket print.
5. Tests: items route to the right station; status transitions validated; unchanged polling returns empty.

**Acceptance:** an order placed on the cashier PC appears on the kitchen tablet within the polling interval; Ready notifies the waiter.
