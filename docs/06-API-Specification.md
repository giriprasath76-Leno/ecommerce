# REST API contract outline (proposed)
Same-origin `/api/v1`; JSON; session/Sanctum and CSRF for browser mutations; signed webhook route separately exempted only as required. Use 401 unauthenticated, 403 forbidden, 404 inaccessible/not found as appropriate, 409 state/stock/quote conflict, 422 validation, 429 throttled. Standard error `{code,message,fields,request_id}`; avoid internal details. Pagination with bounded limits; currency and decimal strings; UTC ISO timestamps. Guest cart via secure opaque token/session.

| Method / path | Actor | Contract |
|---|---|---|
| GET /products, /products/{slug}, /collections | public | filters, paging, published content; no private data |
| POST /quotes | guest/customer | variant, quantity, postcode, coupon; returns quote ID, breakdown, expiry |
| GET /cart; POST /cart/items; PATCH/DELETE /cart/items/{id} | owner | validate variant/quantity; recompute server totals |
| POST /checkout | guest/customer | quote ID, address, shipping; atomically reserve, return order reference; idempotency key |
| POST /orders/{id}/payment-attempts | owner | valid quote/reservation; hosted gateway intent; idempotency key |
| POST /webhooks/payments | provider | verify raw body signature, dedupe event, validate capture; durable receipt |
| GET /orders/{id}, /orders/{id}/tracking | owner/authorized guest | masked snapshot/status; guest secure token |
| POST /orders/{id}/returns | owner | item/reason/evidence; validate policy |
| GET/POST/DELETE /wishlist | customer | owner scope; dedupe |
| GET/POST/PATCH /admin/products, /admin/rates | authorized staff | validated changes, audit, publication/rate permission |
| POST /admin/inventory/adjustments | inventory | reason, quantity/piece, idempotency |
| POST /admin/orders/{id}/dispatch | fulfilment | state/custody/approval checks |
| POST /admin/returns/{id}/inspect; POST /admin/payments/{id}/refunds | authorized roles | inspection and capped refund, unique request |
| POST /admin/cms/{id}/publish | publisher | version check, audit, sanitized content |
| GET /admin/reports/{type} | authorized staff | bounded filters, safe CSV export |
| POST /support/tickets | public/customer | rate limit and validated fields |

Use Laravel auth routes for register/login/verify/reset/logout/MFA with generic error messages. Define OpenAPI 3.1 schemas, examples, auth/permission matrix, state transitions, idempotency and webhook retry behavior in Phase 1. No API accepts trusted payable amount from browser. Test negative authorization, stale quote, concurrent checkout, duplicate events and refund caps.
