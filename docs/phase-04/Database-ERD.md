# Phase 4 ERD

```mermaid
erDiagram
    PRODUCT_CATEGORIES ||--o{ PRODUCT_CATEGORIES : parent
    PRODUCT_CATEGORIES ||--o{ PRODUCTS : category
    PRODUCTS ||--o{ PRODUCT_COLLECTION : membership
    PRODUCT_COLLECTIONS ||--o{ PRODUCT_COLLECTION : membership
    PRODUCTS ||--o{ PRODUCT_VARIANTS : variants
    PRODUCTS ||--o{ PRODUCT_MEDIA : images
    PRODUCTS ||--o{ PRODUCT_CERTIFICATES : metadata
    PRODUCTS ||--o{ PRODUCT_GEMSTONES : stones
    GEMSTONES ||--o{ PRODUCT_GEMSTONES : associated
    METALS ||--o{ METAL_GRADES : purity
    METAL_GRADES ||--o{ METAL_RATES : versions
    METAL_GRADES ||--o{ PRODUCT_VARIANTS : configured
    PRODUCT_VARIANTS ||--o{ VARIANT_PRICE_RULES : versions
    PRICING_POLICIES ||--o{ VARIANT_PRICE_RULES : referenced
    PRODUCT_VARIANTS ||--o{ PRICE_QUOTES : snapshots
    PRODUCT_VARIANTS ||--|| INVENTORY_BALANCES : balance
    PRODUCT_VARIANTS ||--o{ INVENTORY_PIECES : serials
    PRODUCT_VARIANTS ||--o{ STOCK_MOVEMENTS : history
    STOCK_RESERVATIONS ||--o{ STOCK_RESERVATION_LINES : allocates
    PRODUCT_VARIANTS ||--o{ STOCK_RESERVATION_LINES : reserves
    USERS ||--o{ CATALOGUE_AUDIT_EVENTS : actor
```

Category and product making defaults are effective dated. Optional media, certificate and gemstone links can attach at variant scope. Inventory pieces may refer to product certificates. Foreign keys and actual field lengths are authoritative in the additive migrations. No existing identity or session tables are dropped.
