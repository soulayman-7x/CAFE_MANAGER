# API Documentation

## POS API

All POS endpoints are authenticated, return JSON as `{ "ok": bool, "data": ..., "error": ... }`, and are scoped to the logged-in user's permissions. Every mutating endpoint requires the CSRF header provided by the application shell. Requests that create an order or register a payment also accept `X-Idempotency-Key` (UUID) to make client retries safe.

| Method | Endpoint | Permission | Purpose |
|---|---|---|---|
| POST | `/api/pos/orders` | `orders.create` | Create dine-in, takeaway, or delivery order |
| GET | `/api/pos/orders/{id}` | `pos.access` | Read order detail, lines, history, payments, invoices |
| POST | `/api/pos/orders/{id}/items` | `orders.create` | Add a variant and validated add-ons |
| PUT | `/api/pos/orders/{id}/items/{itemId}` | `orders.edit` | Change quantity, note, or line discount |
| DELETE | `/api/pos/orders/{id}/items/{itemId}` | `orders.edit` | Remove an unconfirmed line |
| PUT | `/api/pos/orders/{id}/notes` | `orders.edit` | Set order notes |
| POST | `/api/pos/orders/{id}/discount` | `discounts.apply` | Apply order discount within the permission limit |
| POST | `/api/pos/orders/{id}/hold` | `orders.edit` | Hold an open order |
| POST | `/api/pos/orders/{id}/resume` | `orders.edit` | Resume a held order |
| POST | `/api/pos/orders/{id}/move-table` | `orders.move_table` | Move a dine-in order to another table |
| POST | `/api/pos/orders/{id}/merge` | `orders.merge` | Merge a source order into this order |
| POST | `/api/pos/orders/{id}/confirm` | `orders.create` | Confirm a non-empty order |
| POST | `/api/pos/orders/{id}/pay` | `payments.create` | Record cash, card, or other payment lines |
| POST | `/api/pos/orders/{id}/split` | `orders.split` | Split an unpaid order into equal invoices |
| POST | `/api/pos/orders/{id}/cancel` | `orders.cancel` | Cancel an order with a reason |

### Request examples

Create a dine-in order:

```json
{"order_type":"dine_in","table_id":12,"notes":"No sugar"}
```

Add an item:

```json
{"variant_id":42,"quantity":"2.000","addon_ids":[7,9],"notes":"Extra hot"}
```

Record a mixed payment:

```json
{"lines":[{"method":"cash","amount":"20.00","tendered_amount":"50.00"},{"method":"card","amount":"15.00","reference":"TPE-123"}]}
```

Order and receipt pages are available at `/orders`, `/orders/{id}`, and `/orders/{id}/receipt`. Reprinting a receipt is automatically logged and needs `invoices.reprint` after the first print.

## Kitchen & Bar API

Kitchen stations use an increasing branch version cursor. The tablet calls the poll endpoint with its most recently received `since` version every few seconds. When nothing changed, `changed` is `false` and `tickets` is empty.

| Method | Endpoint | Permission | Purpose |
|---|---|---|---|
| GET | `/api/kitchen/{station}?since={version}` | `kitchen.view` | Fetch active tickets only when the station version changed |
| POST | `/api/kitchen/items/{itemId}/transition` | `kitchen.update` | Advance `pending → preparing → ready → served` |
| POST | `/api/kitchen/items/{itemId}/cancel` | `kitchen.cancel` | Cancel an item with a required reason |
| POST | `/api/kitchen/items/{itemId}/reopen` | `kitchen.reopen` | Reopen a cancelled item as pending |

`{station}` is one of `bar`, `cold_drinks`, `kitchen`, or `desserts`. Direct-sale products do not create kitchen tickets.
