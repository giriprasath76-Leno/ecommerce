# Phase 4 implementation checklist

Phase 3 storefront approval and Phase 4 start were confirmed by the sponsor. GoDaddy preflight remains pending for production.

| Order | Deliverable | Requirement and acceptance |
|---|---|---|
| 1 | Verify the Phase 2 and 3 foundation. Record Docker health, existing tests and design sign-off. | Preserve public browsing, authentication, mobile navigation and reduced motion. |
| 2 | Add additive migrations and Eloquent relationships for categories, collections, products, variants, metals, rates, gemstones, media, certificates and inventory. Assign one migration owner. | FR-02–04 and FR-08. Verify constraints and query indexes on local MySQL. |
| 3 | Implement validated catalogue and media management, role-protected writes and audit events. Seed 10 categories, 8 collections, 50 products and 100 variants as synthetic local data. | FR-02/03. Verify publication filtering, variant uniqueness, secure uploads and certificate visibility. |
| 4 | Implement effective-dated rates and a shared decimal-safe pricing service. Verify fixed, direct and derived prices, charge precedence, historical snapshots and missing-rate behavior with independent expected values. | FR-04. Use synthetic policy fixtures. Actual finance rules depend on D03–D05. |
| 5 | Implement stock balances, serialized items, movements and reservation services. | FR-08 foundation. Verify negative stock prevention, idempotent release, expiry and concurrency with independent connections. |
| 6 | Connect the staff UI and versioned APIs, then switch public listing and detail views to database data. Retain the Phase 3 motion and gallery. | FR-02–04 and FR-08. Verify filters, search, sorting, pagination, price consistency and authorization. |
| 7 | Run Docker build, PHPUnit and browser suites. Record screenshots, database and pricing evidence, API and schema changes, and closure status. | Keep production and Phase 5 integration behind their own gates. |

CSV import and export scope will be checked against the approved baseline before implementation. The approved guest-checkout rule and pending account-policy decision belong to Phase 5. GoDaddy account preflight remains pending.
