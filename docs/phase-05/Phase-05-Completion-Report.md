# Phase 5 completion report

**Date:** 4 December 2026  
**Scope:** FR-05 (Accounts, addresses, consent, wishlist, guest cart merge), FR-06 (Cart, guest/account checkout, quote snapshots, postcode/shipping, coupons), FR-07 (Hosted gateway sandbox, signed idempotent webhooks, exception queue), FR-08 (Atomic checkout stock reservation), FR-09 (Order foundation)  
**Readiness status:** **LOCAL PASS** — ready for sponsor review and Phase 6 authorization. No real payment gateway or live charges are enabled (`D06`, `D07`, `D15` remain open for production confirmation).

## Implemented deliverables

1. **Additive commerce schema & models** (`database/migrations/2026_12_04_120000_create_commerce_operations_tables.php`, `app/Models/*`): `customer_addresses`, immutable `consent_events`, unique `wishlist_items`, `carts`, `cart_items`, `serviceable_postcodes`, `coupons`, `checkout_quotes`, `orders`, `order_items`, immutable `order_events`, `guest_order_access`, `payment_attempts`, `payment_events`, unique `order_captures`, and `payment_exceptions`.
2. **Domain services** (`app/Services/Commerce/*`):
   - `CartService` — authenticated and SHA-256-hashed guest carts, stock/publication validation, cart version bumping, and atomic guest-to-customer cart merge on login/registration (`SessionController`, `AccountController`).
   - `WishlistService` — authenticated wishlist with automatic deduplication on `(user_id, variant_id)`.
   - `ShippingService` — 6-digit Indian postcode serviceability, insured value cap check, and standard/insured shipping options.
   - `CheckoutQuoteService` — server-side `Brick\Math\BigDecimal` totals, coupon eligibility & discount caps, proportional exclusive-tax adjustment, UTC expiry, and strict price-drift/expiry revalidation demanding explicit customer reconfirmation.
   - `OrderCheckoutService` — single-transaction idempotent checkout with request-digest conflict detection, coupon counter lock, deterministic `InventoryService::reserve()` row locks, immutable order/item snapshots, scoped guest order tokens, strict object authorization (`TM-01`), and unpaid cancellation releasing stock once.
   - `PaymentSandboxService` & `PaymentWebhookService` — sandbox-only hosted checkout session (`razorpay_sandbox`, zero card PAN/CVV storage), synchronous reservation expiry check before payment attempt, HMAC-SHA256 raw-body signature verification on dedicated stateless `POST /api/v1/webhooks/payments`, duplicate `provider_event_id` idempotency, amount/currency mismatch rejection, guarded non-regressing transitions, atomic `OrderCapture` + `InventoryService::commit()`, and late-capture-after-expiry routing to `payment_exceptions` without committing stock.
3. **Storefront UI & versioned APIs** (`routes/commerce.php`, `routes/api.php`, `app/Http/Controllers/Commerce/*`, `resources/views/commerce/*`, `resources/views/account/index.blade.php`, `resources/views/catalogue/piece.blade.php`): mobile-first static-friendly bag, guest/account checkout, hosted sandbox simulator, order detail & return-pending flow, and expanded account portal (addresses, consent, wishlist, order history).
4. **Synthetic commerce seeders** (`database/seeders/SyntheticCommerceSeeder.php`): 6 Indian serviceable postcodes (`400001`, `110001`, `560001`, `600001`, `500001`, `302001`) and synthetic test coupons (`WELCOME5`, `FLAT500`).

## Defects found and corrected during Phase 5 verification

- Fixed checkout idempotency replay ordering so `OrderCheckoutService::placeOrder()` checks the scoped `idempotency_key_hash` before requiring an active cart (handling post-conversion retries after mobile network interruptions).
- Restricted session-stored guest order tokens in `CheckoutController::authorizeOrder()` to unauthenticated sessions only so an authenticated user cannot inherit another session's guest order access (`TM-01`).
- Refined `CheckoutConcurrencyTest` assertion to accept both `stock_unavailable` and `insufficient_stock` 409 conflict codes depending on MySQL lock release timing between quote revalidation and reservation.
- Disambiguated `getByLabel('Delivery postcode', { exact: true })` in `tests/e2e/phase05-commerce.spec.ts` and cleaned 2 unused test imports via Pint.

## Verification evidence

| Check | Exit | Observed result |
|---|---:|---|
| `docker compose exec -T app php artisan migrate --force` & `db:seed --class=SyntheticCommerceSeeder` | 0 | Migration `2026_12_04_120000_create_commerce_operations_tables` and synthetic commerce fixtures applied cleanly on MySQL 8.4. |
| `docker compose exec -T app vendor/bin/pint --test --no-ansi` | 0 | 123 PHP files passed. |
| `docker compose exec -T app php artisan test --no-ansi` | 0 | **45 passed (375 assertions)**, including `CheckoutConcurrencyTest` (live MySQL race for last serialized piece), `CheckoutAndPaymentsTest`, `CommerceAccountAndCartTest`, and all Phase 2–4 suites. |
| `docker compose --profile tools run --rm --no-deps assets npm run build` | 0 | `tsc --noEmit && vite build` passed in 7.26s. |
| `docker compose --profile test run --rm -e PLAYWRIGHT_JSON_OUTPUT_NAME=artifacts/phase-05/test-reports/playwright.json browser-tests npx playwright test --reporter=list,json` | 0 | **46 passed, 6 skipped** (on-request Phase 3 captures), **0 failed** across Chromium, Firefox, and WebKit. |
| `composer audit --locked --no-ansi` & `npm audit --audit-level=low` | 0 | 0 Composer advisories; 0 npm vulnerabilities. |
| Loopback HTTP smoke check (`/cart`, `/checkout`, `/api/v1/cart`) | 0 | All returned HTTP 200. |

## Artifacts

- Playwright JSON report: `artifacts/phase-05/test-reports/playwright.json`
- Screenshots:
  - `artifacts/phase-05/screenshots/desktop-checkout-quote.png`
  - `artifacts/phase-05/screenshots/desktop-sandbox-gateway.png`
  - `artifacts/phase-05/screenshots/desktop-order-confirmed.png`
