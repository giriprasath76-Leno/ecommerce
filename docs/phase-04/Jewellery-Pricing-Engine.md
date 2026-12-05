# Jewellery pricing engine

PricingService is shared by product listings, details and staff calculation preview. It reads the latest eligible effective-dated variant rule and its immutable policy, resolves the versioned metal rate and optional making fallback, and returns decimal strings and provenance. Fixed pricing bypasses metal valuation. Missing and stale rates return unavailable. The current read strategy calculates prices on demand. Price filters and sort calculate over eligible candidate products and need indexed precomputed projections before larger deployment loads.

PriceQuoteService persists immutable UUID quote snapshots and checks expiry. An explicit refresh makes a new snapshot. Phase 5 must bind checkout quotes to customer or guest ownership, cart version, shipping, applicable promotion rules and stock. Staff price preview doesn't commit a quote or change a rate.
