# Inventory reservation design

The Phase 4 service reserves quantity or specific physical pieces under transaction locks in deterministic variant order, records expiry, and releases or commits exactly once by opaque reservation reference. Missing stock or an incompatible state aborts the transaction. Identical idempotency-key requests return the previous reservation, and conflicting payloads fail.

Laravel schedules bounded `inventory:expire --limit=100` invocations with overlap protection. Phase 5 attaches server-approved cart/price snapshots and guest/customer ownership, then links commit to verified payment. Real timeout values and cron capabilities require approval.
