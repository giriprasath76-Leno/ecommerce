# Pricing test dataset

SyntheticPricingSeeder creates local metal and purity examples, a synthetic INR policy and manual rate versions. SyntheticCatalogueSeeder attaches fixed and rate-based product variants and stock. Test fixtures are independent of local .env and use the isolated MySQL testing database. See PricingTest for independently calculated direct and derived values, fixed inclusive tax, expiry, manual rate activation, missing and stale policy paths, per-gram making and fixed or weight wastage.

No test input is a live market price. Production hides synthetic products and rejects synthetic pricing policies. Raw admin preview output, when captured, is in artifacts/phase-04/pricing-validation.
