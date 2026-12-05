# Phase 4 completion report

**Date:** 4 December 2026  
**Scope:** FR-02 (Catalogue & discovery), FR-03 (Product detail & media), FR-04 (Metal rates & quotation), FR-08 (Inventory & serialized stock foundation)  
**Readiness status:** **LOCAL PASS** — ready for sponsor review and Phase 5 authorization. Production compatibility (`D01`), real business content/imagery (`D02`), and finance/rate/quote policies (`D03–D05`) remain open gates.

## Implemented deliverables

1. **Additive schema & Eloquent models** (`database/migrations/2026_12_04_000001`–`090000`, `app/Models/*`): categories (cycle-protected hierarchy), collections, products, variants, metals, purities, versioned metal rates, immutable pricing policies, variant price rules, making-charge defaults, immutable price quotes, gemstones, product media, certificates, inventory balances, serialized pieces, stock movements, reservations, and catalogue audit events.
2. **Database-backed storefront & public API** (`app/Services/PublicCatalogue.php`, `app/Http/Controllers/StorefrontController.php`, `app/Http/Controllers/PublicCatalogueController.php`, `resources/views/catalogue/*.blade.php`): published-only browsing, SKU/keyword search, combined facets (category, collection, metal, purity, size, occasion, availability, price range), sorting, pagination, URL and back-navigation persistence, server-side variant switching, estimated vs. actual weight basis, out-of-stock orderability notice, delivery estimate guidance, size guide disclosure, price breakdown with UTC quote expiry, and hidden drafts/inactive ancestors.
3. **Decimal-safe pricing & quote engine** (`app/Services/Pricing/*`): `Brick\Math\BigDecimal` server-side calculations, fixed-price and rate-based modes, direct purity rates and single-application pure-rate fallback, making charge precedence (variant → product → category) in fixed/per-gram/percent modes, wastage modes, inclusive/exclusive tax, missing/stale/future rate rejection, immutable UUID quote snapshots, expiry enforcement, and explicit refresh.
4. **Transactional inventory & serialized stock foundation** (`app/Services/InventoryService.php`, `app/Console/Commands/ExpireStockReservations.php`): InnoDB row-locked quantity balances and serialized pieces, negative stock prevention, idempotent adjustments/reservations with payload conflict detection, release/commit once, bounded `inventory:expire --limit=100` cron with overlap control, and stock-mode lock once movements exist.
5. **Staff catalogue workspace & secure files** (`app/Http/Controllers/CatalogueAdminController.php`, `app/Http/Controllers/CatalogueFilesController.php`, `resources/js/catalogue-workspace.tsx`): session + CSRF + staff MFA + module RBAC permissions, GD image decode/re-encode to private storage served only while published, private PDF certificate upload and permission-gated downloads, append-only rate/policy history, server-side price preview, and `catalogue_audit_events` logging.
6. **Synthetic local dataset** (`database/seeders/SyntheticPricingSeeder.php`, `database/seeders/SyntheticCatalogueSeeder.php`): 12 categories (10 active), 8 collections, 50 products (44 published, 6 draft/inactive/archived), 100 variants, 4 synthetic metal rates, 76 inventory balances, and 8 serialized pieces.

## Defects found and corrected during Phase 4 completion

- Fixed `'name'` → `'label'` column mismatch in `tests/Feature/InventoryServiceTest.php` and `tests/Feature/InventoryConcurrencyTest.php` (resolving 5 SQL `Field 'label' doesn't have a default value` failures).
- Replaced wrapped `<label><select>` controls in `resources/views/catalogue/index.blade.php` and `resources/js/catalogue-workspace.tsx` with explicit `for`/`id` associations so accessible names match cleanly (resolving the `phase04-storefront.spec.ts` Category selector failure).
- Fixed `dataKey` in `resources/js/catalogue-workspace.tsx` to use `variant_id` for the `inventory` module (`inventory_balances` has no `id` column).
- Updated `tests/e2e/phase03.spec.ts` image visibility loop to scroll images into view via `scrollIntoView` instead of Playwright's stability-waiting `scrollIntoViewIfNeeded`, which timed out on the continuously rotating Phase 3 hero cutouts in Chromium and WebKit.
- Formatted 7 PHP files with Laravel Pint (`vendor/bin/pint`).
- Added PDP size guide, estimated vs. actual weight basis, out-of-stock orderability notice, delivery estimate guidance, FRS baseline INR 46,100 pricing fixture test, RBAC denial tests, private certificate download tests, combined facet/inactive-parent tests, and filter back-navigation E2E coverage.

## Verification evidence

| Check | Exit | Observed result |
|---|---:|---|
| `docker compose exec -T app php artisan migrate:status --no-ansi` | 0 | All 10 migrations applied (`[1]`–`[3]`). |
| `docker compose exec -T app vendor/bin/pint --test --no-ansi` | 0 | 88 PHP files passed. |
| `docker compose exec -T app php artisan test --no-ansi` | 0 | 36 passed (275 assertions), including live MySQL `InventoryConcurrencyTest` and FRS INR 46,100 fixture. |
| `docker compose --profile tools run --rm --no-deps assets npm run build` | 0 | `tsc --noEmit` and Vite 7.3.8 production build succeeded in 4.28s. |
| `docker compose exec -T app php artisan schedule:list --no-ansi` | 0 | `inventory:expire --limit=100` and bounded `queue:work database` scheduled every minute with overlap protection. |
| `docker compose exec -T app composer audit --locked --no-ansi` | 0 | No security vulnerability advisories found. |
| `docker compose --profile tools run --rm --no-deps assets npm audit --audit-level=low` | 0 | 0 vulnerabilities. |
| `docker compose exec -T app composer validate --no-check-publish --no-ansi` & `composer check-platform-reqs --no-dev --no-ansi` | 0 | Manifest valid (optional license notice); PHP 8.4.28 and required extensions satisfied locally. |
| `docker compose --profile test run --rm -e PLAYWRIGHT_JSON_OUTPUT_NAME=artifacts/phase-04/test-reports/playwright.json browser-tests npx playwright test --reporter=list,json` | 0 | 44 passed, 6 skipped (on-request Phase 3 media capture jobs), 0 failed across Chromium, Firefox, and WebKit. |
| Loopback HTTP smoke check (`http://127.0.0.1:8088`) | 0 | `/`, `/collections`, `/collections/rings`, `/pieces/contour-ring`, `/api/v1/products`, `/api/v1/products/contour-ring`, `/api/v1/categories`, `/api/v1/collections`, `/api/v1/health` all returned HTTP 200 with Vite dev server stopped. |

## Artifacts

- Playwright JSON report: `artifacts/phase-04/test-reports/playwright.json`
- Seeded counts & pricing validation output: `artifacts/phase-04/pricing-validation/sample-pricing-output.json`
- Screenshots:
  - `artifacts/phase-04/screenshots/desktop-filtered-catalogue.png`
  - `artifacts/phase-04/screenshots/desktop-product-detail-breakdown.png`
  - `artifacts/phase-04/screenshots/mobile-unavailable-variant.png`
