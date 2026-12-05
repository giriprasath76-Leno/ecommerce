# Database design (proposed logical schema)
MySQL 8.x/InnoDB; FK and indexes; UTC timestamps; monetary values DECIMAL or integer minor units with explicit conversion, never float. Weight DECIMAL(12,4), rates DECIMAL(18,6), monetary totals DECIMAL(18,2) for INR subject to approved rounding. Preserve immutable financial snapshots. IDs bigint or UUID consistently; public identifiers opaque; enforce ownership regardless of identifier.

| Tables | Core fields / constraints |
|---|---|
| users, addresses, roles, permissions, role_user, permission_role | unique email as applicable; address owner FK; unique role assignments; MFA secrets encrypted |
| categories, collections, products, product_collection | unique slugs, status, SEO fields, publish timestamp |
| variants, product_media, certificates | unique SKU, product FK, purity, gross/net weight, size, pricing mode, stone/making fields; private certificate location if needed |
| metal_rates | metal, purity, unit, currency, rate, effective_at, source; unique effective version |
| inventory_pieces, inventory_balances, stock_movements | piece serial unique, variant FK, status, location; available/reserved/sold counts; immutable movement reason and actor |
| carts, cart_items, wishlists | owner or guest token hash; unique cart/variant and wishlist/variant |
| quotes, quote_lines | expiry, rate version, breakdown, discount, tax, shipping, currency, accepted version |
| reservations, reservation_lines | quote/order FK, expires_at, state, piece or quantity, unique allocation keys |
| orders, order_items | opaque order number unique, customer nullable, immutable price and address snapshots, separate state |
| payment_attempts, payment_events, refunds | unique provider IDs/event keys, amount, currency, verification and status, refund idempotency key |
| shipments, shipment_events, invoices, credit_notes | tracking, custody, approval, immutable invoice number and snapshot |
| return_requests, return_items, inspections | policy reason, photos, serial, inspection and restock decision |
| promotions, promotion_redemptions, cms_pages, cms_versions | eligibility, limits, versions, draft/published state |
| support_tickets, notifications, audit_logs, jobs, failed_jobs, settings | dedupe keys, retries, actor, masked metadata, typed settings |

Relationships: product 1:N variants; variant 1:N pieces; cart 1:N lines; quote 1:N quote lines; order 1:N items/payment attempts/shipments/returns; payment 1:N events/refunds; return 1:N items/inspections. Index catalogue publish/category/price search fields, reservation expiry/state, orders customer/date/status, provider event keys, jobs availability and audit actor/date. Use composite indexes based on EXPLAIN.

Concurrency: lock inventory rows in stable ID order within transaction; reject unavailable stock; unique piece allocation; commit once on verified capture; release once on expiry. Refund cap checked under payment lock. No hard deletion of paid orders, rates referenced by quotes or invoice records. Define anonymization/retention policy with owner. Phase 1 produces full ERD, field dictionary, migration order and constraints; Phase 2 validates migrations on actual MySQL, not SQLite alone.
