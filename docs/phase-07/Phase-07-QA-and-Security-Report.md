# Phase 7 integration, security and QA report

**Date:** 4 December 2026  
**Scope:** Full regression, security review (`SEC-01`–`SEC-04`, `TM-01`–`TM-12`), live MySQL concurrency, cross-browser & WCAG 2.2 AA accessibility (`NFR-02`, `NFR-03`), throttled mobile lab performance & API latency (`NFR-01`, `NFR-04`, `NFR-05`), cron outage recovery (`HOST-007`), dependency/license audit (`NFR-10`), and UAT scenario matrix (`UAT-01`–`UAT-08`).  
**Readiness status:** **LOCAL QA PASS (Release Candidate Ready for Local Review; Staging/Production Blocked on `D01` Hosting Preflight & Stakeholder Sign-Off)**

## Security & Threat Model Verification (`TM-01`–`TM-12`)

| Threat / Control | Verification & Observed Outcome |
|---|---|
| `TM-01` Object-level authorization (IDOR) | Verified `403 Forbidden` across orders, PDF invoices, saved addresses, guest tokens (unauthenticated-only session scope), and admin endpoints (`CommerceAccountAndCartTest`, `CheckoutAndPaymentsTest`, `OperationsAndAdminTest`). |
| `TM-02` Staff MFA & RBAC | Verified staff TOTP MFA, replay rejection, role revocation invalidating active sessions, and least-privilege role denials across `content_editor`, `pricing_finance`, `fulfilment_staff`, `support_agent`, `auditor` (`FoundationAuthenticationTest`, `CatalogueAdminTest`, `OperationsAndAdminTest`). |
| `TM-03` Headers, CSRF, XSS, SQLi | Added `SecurityHeaders` middleware (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`). Verified CSRF enforcement, CMS DOM allowlist HTML sanitization, and parameterized SQLi search (`SecurityAndQARegressionTest`, `OperationsAndAdminTest`, `foundation.spec.ts`). |
| `TM-04` Pricing, quotes & stock locks | Verified server-side `BigDecimal` pricing (including FRS INR 46,100 fixture), expired quote & metal-rate drift reconfirmation, and live MySQL 2-process last-piece races (`PricingTest`, `InventoryConcurrencyTest`, `CheckoutConcurrencyTest`). |
| `TM-05` Hosted sandbox & webhooks | Verified zero PAN/CVV storage, browser redirect pending-only semantics, HMAC-SHA256 invalid signature `401`, wrong amount/currency `422` + `payment_exceptions`, duplicate event idempotency, non-regressing captured state, and late capture routed to manual exception queue (`CheckoutAndPaymentsTest`). |
| `TM-06` Approvals, refund cap & immutability | Verified high-value dispatch approval gate (`>= INR 50,000`), immutable `Invoice` / `CreditNote` / `OperationsAuditLog`, damaged return quarantine outside sellable stock, and live MySQL 2-process concurrent refund cap enforcement (`OperationsAndAdminTest`, `SecurityAndQARegressionTest`). |
| `TM-07` Safe uploads, drafts & CSV | Verified GD image decode/re-encode, disguised PHP upload rejection (`422`), private PDF download auth, draft CMS isolation, and CSV formula injection neutralization (`CatalogueAdminTest`, `OperationsAndAdminTest`, `SecurityAndQARegressionTest`). |
| `TM-08` Cron outage & retry recovery | Verified reservation expiry enforced synchronously during missed cron runs, late capture exception routing, idempotent `inventory:expire`, and SMTP outage leaving confirmed orders intact with deduplicated `notifications:dispatch` retry (`SecurityAndQARegressionTest`, `OperationsAndAdminTest`). |
| `TM-09`–`TM-12` Private paths, PII, deps | Verified `/.env`, `/composer.json`, `/storage/logs/laravel.log` denied (`403`/`404`), 0 secret matches in `laravel.log`, masked PII in notification outbox, 0 Composer advisories, 0 npm vulnerabilities, and permissive production Composer licenses (`MIT`, `Apache-2.0`, `BSD-3-Clause`; `nette/schema` and `nette/utils` are triple-licensed including `BSD-3-Clause`). |

## End-to-End Acceptance & UAT Matrix (`T01`–`T14`, `UAT-01`–`UAT-08`)

| ID | Local Automated Evidence | Remaining Human / Staging Gate |
|---|---|---|
| `T01` / `UAT-01` | `phase03.spec.ts` (Chromium/Firefox/WebKit): hero, reduced motion, no-JS, native scroll, mobile nav. | Business visual/content approval (`D02`). |
| `T02` | `StorefrontCatalogueTest`, `phase04-storefront.spec.ts`: SKU search, combined facets, sort, pagination, URL & back-nav, draft/inactive exclusion. | Authentic catalogue import (`D02`). |
| `T03` | `StorefrontCatalogueTest`, `CatalogueAdminTest`, `phase04-storefront.spec.ts`: variant switching, estimated weight basis, size guide, unavailable notice, gallery zoom, certificates. | Authentic imagery & certificate records (`D02`). |
| `T04` / `UAT-03` | `PricingTest`, `CheckoutAndPaymentsTest`: INR 46,100 fixture, fixed/rate modes, expiry & rate-change reconfirmation, immutable snapshots. | Finance tax/rate policy sign-off (`D03–D05`). |
| `T05` | `FoundationAuthenticationTest`, `CommerceAccountAndCartTest`: verification, reset, throttling, cross-owner 403, wishlist dedupe, guest cart merge, immutable consent. | Privacy/retention legal sign-off (`D03`, `D09`). |
| `T06` / `UAT-02` / `UAT-04` / `UAT-08` | `CheckoutAndPaymentsTest`, `CheckoutConcurrencyTest`, `phase05-commerce.spec.ts`: guest checkout, postcode/coupon validation, idempotent retry, live MySQL last-piece race. | Real shipping/carrier integration (`D07`, `D15`). |
| `T07` / `UAT-05` | `CheckoutAndPaymentsTest`, `SecurityAndQARegressionTest`: HMAC signature, amount/currency match, duplicate/late/out-of-order webhooks, redirect pending. | Production gateway onboarding & PCI (`D06`). |
| `T08` | `InventoryServiceTest`, `InventoryConcurrencyTest`, `OperationsAndAdminTest`: stock release once, no negative stock, custody events, high-value dispatch approval. | Operations threshold & carrier sign-off (`D07`). |
| `T09` | `CheckoutAndPaymentsTest`, `OperationsAndAdminTest`: owner history, unpaid cancel, immutable PDF invoice & credit note, invalid transitions blocked. | Legal invoice numbering/series (`D03`). |
| `T10` / `UAT-06` | `OperationsAndAdminTest`, `SecurityAndQARegressionTest`: photo return, custom exclusion/defective escalation, inspection quarantine, concurrent refund cap. | Return policy legal sign-off (`D08`). |
| `T11` | `OperationsAndAdminTest`: CMS XSS sanitization, draft isolation, publish/rollback, static fallback, audited promotions. | Approved editorial pages (`D02`). |
| `T12` / `UAT-07` | `FoundationAuthenticationTest`, `CatalogueAdminTest`, `OperationsAndAdminTest`: MFA, least-privilege roles, audit logs, CSV neutralization, finance totals. | Final role matrix approval (`D09`). |
| `T13` | `OperationsAndAdminTest`, `phase06-operations.spec.ts`: support forms, PII masking, outage order independence, deduplicated cron retry. | Production SMTP/SMS templates (`D11`). |
| `T14` | Deferred (`FR-14` out of v1 release scope; `Permissions-Policy: camera=()` active). | Separate post-launch approval (`D12`). |

## Local Performance & Accessibility Measurements (`NFR-01`–`NFR-05`)

Recorded in `artifacts/phase-07/performance/lab-metrics.json` (throttled 390×844 / DPR 2 / 4× CPU / 1.6 Mbps cold load in Chromium 149):
- **`/`**: LCP `748–896 ms` (≤ 2500 ms), CLS `0.0016` (≤ 0.1), Transfer `501.8 KB` (≤ 1536 KB).
- **`/collections`**: LCP `2280–2316 ms` (≤ 2500 ms), CLS `0.0022` (≤ 0.1), Transfer `424.8 KB` (≤ 1536 KB).
- **`/pieces/contour-ring`**: LCP `948–968 ms` (≤ 2500 ms), CLS `0.0029` (≤ 0.1), Transfer `215.1 KB` (≤ 1536 KB).
- **Local API p95 latency (20 requests)**: `/api/v1/products` = `302.45 ms` (≤ 500 ms); `/api/v1/health` = `73.7 ms`.
- **WCAG 2.2 AA (`phase07-qa.spec.ts` + `phase03.spec.ts`)**: 0 axe-core violations across `/`, `/collections`, `/pieces/contour-ring`, `/cart`, `/checkout`, `/support`, `/login`, `/register`; 0 horizontal overflow at 320px.

> **Important distinction**: Lab metrics above are local Docker proxies. Field p75 Core Web Vitals (`NFR-01`), 200-session staging load (`NFR-05`), physical iOS/Android manual testing (`NFR-03`), screen-reader walkthrough (`NFR-02`), and GoDaddy staging restore drills (`HOST-001`–`HOST-015`, `NFR-07`) cannot be simulated locally and remain explicit pre-production gates.

## Executed Verification Commands

| Command | Exit | Observed Result |
|---|---:|---|
| `docker compose exec -T app vendor/bin/pint --test --no-ansi` | 0 | **154 PHP files passed**. |
| `docker compose exec -T app php artisan test --no-ansi` | 0 | **52 passed (491 assertions)** — all unit, feature, security, cron-outage, and 3 live MySQL concurrency races passed. |
| `docker compose --profile test run --rm -e PLAYWRIGHT_JSON_OUTPUT_NAME=artifacts/phase-07/test-reports/playwright.json browser-tests npx playwright test --reporter=list,json` | 0 | **49 passed, 6 skipped** (on-request Phase 3 captures), **0 failed** across Chromium, Firefox, and WebKit. |
| `docker compose --profile test run --rm browser-tests node scripts/phase07-lab.mjs` | 0 | All lab LCP, CLS, transfer, and API p95 latency budgets met (`artifacts/phase-07/performance/lab-metrics.json`). |
| `composer audit --locked`, `npm audit --audit-level=low`, `composer licenses --no-dev --format=json` | 0 | 0 PHP advisories; 0 npm vulnerabilities; permissive production licenses verified (`artifacts/phase-07/security/composer-licenses.json`). |
| `Get-FileHash docs/baseline/*.docx` & `laravel.log` secret scan | 0 | Baseline DOCX SHA-256 hashes unchanged since Phase 1; 0 secret leaks in logs. |
