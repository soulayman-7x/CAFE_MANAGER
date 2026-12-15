---
name: kitchen-bar-realtime
description: Implement kitchen and bar stations, ticket routing, preparation statuses, station screens, waiting-time display, notifications and AJAX polling updates. Use for kitchen_stations, kitchen_tickets, kitchen_ticket_items and the kitchen/bar UI.
---

# Kitchen & Bar

## Instructions
1. Stations: Coffee Bar, Cold Drinks, Kitchen, Desserts (configurable); each product/category maps to a station.
2. On order confirmation, `KitchenService::createTickets()` groups items by station → one `kitchen_ticket` per station with items (`pending`). Later additions create new tickets/items, never mutate served ones.
3. Item status machine: `pending → preparing → ready → served`; `cancelled`/`reopened` only with permission and audit; ticket status derived from its items.
4. Screens `/kitchen/{station}`: oldest first, elapsed-time clock with color thresholds (from settings), big Start/Ready buttons, filter by station, sound on new ticket.
5. Polling: `GET /api/kitchen/{station}?since=<version>` returns changes only; global `kitchen_version` counter bumped in the same transaction as any ticket change; client polls every 3–5 s, pauses when hidden, backs off on error.
6. Waiter notification when an item becomes `ready`; served marks the item and may auto-complete the order when paid.
7. Optional ticket print (kitchen printer template).

## Tests
Routing to correct stations; invalid transitions rejected; polling returns empty when unchanged; cancel after `preparing` requires permission and logs a waste candidate.
