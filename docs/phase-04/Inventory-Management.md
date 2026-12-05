# Inventory management

InventoryService owns quantity balances, serialized item states and auditable stock movement. Staff can receive, adjust and quarantine stock through authorised requests and must give a reason. Locks cover the variant stock mutation and ledger append together. One operation key and payload digest detect replays. An operation replay with different data conflicts.

Serialized pieces have unique serials and may carry location and certificate associations. Quantity-based stock aggregates per variant. Transfers between locations, fulfilment and operational return workflows remain outside this release. Staff can inspect balances, serialized stock and movements through the workspace.
