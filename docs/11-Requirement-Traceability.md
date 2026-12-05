# Requirement traceability matrix

Phase 1 maps 57 baseline IDs to design and planned acceptance. Phase numbers refer to PLANS.md. T01–T14 and UAT-01–08 retain their source meanings. Suffixes on THOST, TPERF and TSEC identify individual checks. Application evidence is pending.

| ID | Delivery phase | Planned check | Design and planned verification | Status |
|---|---|---|---|---|
| FR-01 | 3 | T01 | docs/14–17 – Blade home, CMS and motion. Playwright 360/1440, CTA, static/no-JS, toggle and overflow. | Mapped |
| FR-02 | 4 | T02 | docs/14–17 – Catalogue routes and query service. Known SKU, combined facets, sort/page, URL back and draft exclusion. | Mapped |
| FR-03 | 3–4 | T03 | docs/14–17 – Product page, media and variant island. SKU/price/photos/availability sync, weight distinction, alt text, size guide and certificate access. | Mapped |
| FR-04 | 4 | T04 | docs/14–17 – Pricing, versioned rates and quotes. PHPUnit INR 46100 fixture, fixed/making modes, rate changes, explicit refresh and invoice snapshot. | Mapped |
| FR-05 | 2,5 | T05 | docs/14–17 – Identity, address, consent, wishlist and cart merge. Verify/reset/throttle, cross-owner denial, dedupe, merge and consent. | Mapped |
| FR-06 | 5 | T06 | docs/14–17 – Cart, checkout and reservations. Guest full review, invalid coupon/postcode, stock contention and interruption recovery. | Mapped |
| FR-07 | 5 | T07 | docs/14–17 – Payments and settlements. Sandbox signature/amount/currency, duplicate/late events, reconciliation and redirect pending. | Mapped |
| FR-08 | 4–6 | T08 | docs/14–17 – Inventory, allocation and fulfilment. Release once, no negative stock, serial/certificate, insured dispatch approval and custody. | Mapped |
| FR-09 | 5–6 | T09 | docs/14–17 – Orders and invoicing. Owner history, cancellation/tracking, one immutable invoice, credit/revision and invalid transitions. | Mapped |
| FR-10 | 6 | T10 | docs/14–17 – Returns and refunds. Photos, exclusion/escalation, inspection, capped concurrent refund, credit and quarantine. | Mapped |
| FR-11 | 3,6 | T11 | docs/14–17 – CMS and promotions. Device preview, draft/publish/rollback, static fallback, sanitization, stacking and limits. | Mapped |
| FR-12 | 2,6 | T12 | docs/14–17 – Admin and reports. MFA, permission matrix, denied rate/export, audited changes, CSV safety and finance totals. | Mapped |
| FR-13 | 6 | T13 | docs/14–17 – Support and notifications. Inquiry/callback/appointment, masked PII, separate opt-in and outage retry dedupe. | Mapped |
| FR-14 | Deferred | T14 | docs/14–17 – Deferred optional experiences. Camera refusal, static fallback and engraving approval if separately approved. | Deferred |
| HOST-001 | 1,8 | THOST-001 | docs/14 – Target modular monolith. Staging install and public/admin smoke. | Mapped |
| HOST-002 | 1,8 | THOST-002 | docs/14 – PHP 8.4 and Laravel 13. Web/CLI version, modules and Composer platform check. | Account evidence blocked |
| HOST-003 | 1,8 | THOST-003 | docs/14 – MySQL 8.x/InnoDB/utf8mb4. Account DB identity, migrations and concurrent reservation. | Account evidence blocked |
| HOST-004 | 1,8 | THOST-004 | docs/14 – Compiled assets and locks. Clean production build, manifest, cache bust and asset requests. | Mapped |
| HOST-005 | 1,8 | THOST-005 | docs/14 – No production Node process. Smoke compiled release with build tooling stopped. | Mapped |
| HOST-006 | 1,8 | THOST-006 | docs/14 – Docker only for development and testing. Deploy on target without containers or root. | Mapped |
| HOST-007 | 1,8 | THOST-007 | docs/14 – Bounded cron and DB queue. Measure cadence/locks, expiry, retry, reconciliation and missed run. | Account evidence blocked |
| HOST-008 | 1,8 | THOST-008 | docs/14 – Apache rewrite and HTTPS. Nested route refresh, redirects and webhook POST. | Mapped |
| HOST-009 | 1,8 | THOST-009 | docs/14 – Public-only Apache document root. Review root and verify private paths are denied. | Mapped |
| HOST-010 | 1,8 | THOST-010 | docs/14 – TLS, cookies, CSRF and authorization. HTTPS, session and cross-owner access. | Mapped |
| HOST-011 | 1,8 | THOST-011 | docs/14 – Backup, restore and rollback. Staging restore with paid-order and stock integrity. | Mapped |
| HOST-012 | 1,8 | THOST-012 | docs/14 – Core flows without auxiliary runtime. MySQL, local storage and cron smoke. | Mapped |
| HOST-013 | 1,8 | THOST-013 | docs/14 – Server-rendered SEO. Raw HTML, JS disabled, canonical, sitemap and Product data. | Mapped |
| HOST-014 | 1,8 | THOST-014 | docs/14 – GSAP with accessible fallbacks. Keyboard, desktop/mobile, reduced motion and no-JS. | Mapped |
| HOST-015 | 1,8 | THOST-015 | docs/14 – Account preflight. Plan, PHP modules, DB, cron, quotas and staging load. | Account evidence blocked |
| NFR-01 | 1,7 | TPERF-01 | docs/14 – Field Core Web Vitals. p75 by device, LCP 2.5 s, INP 200 ms, CLS 0.1, lab proxy separately. | Mapped |
| NFR-02 | 1,7 | TPERF-02 | docs/14 – WCAG 2.2 AA target. Keyboard, focus, screen reader, contrast, zoom, alt and motion. | Mapped |
| NFR-03 | 1,7 | TPERF-03 | docs/14 – Responsive and browser coverage. 320 px, current/previous Chrome/Safari/Firefox/Edge and mobile iOS/Android. | Mapped |
| NFR-04 | 1,7 | TPERF-04 | docs/14 – Transfer budget. Cold initial public route ≤1.5 MB excluding user-initiated media. | Mapped |
| NFR-05 | 1,7 | TPERF-05 | docs/14 – Load baseline. 200 sessions, p95 catalogue ≤500 ms and checkout ≤1 s excluding providers. | Mapped |
| NFR-06 | 1,7 | TPERF-06 | docs/14 – Availability. Monitor monthly 99.9% target with confirmed maintenance rules. | Mapped |
| NFR-07 | 1,7 | TPERF-07 | docs/14 – Recovery. Encrypted DB/media restore, RPO 1 h, RTO 4 h. | Mapped |
| NFR-08 | 1,7 | TPERF-08 | docs/14 – Observability. Structured errors/correlation IDs and redaction review. | Mapped |
| NFR-09 | 1,7 | TPERF-09 | docs/14 – SEO. Canonical, sitemap, robots, accurate structured data and admin exclusion. | Mapped |
| NFR-10 | 1,7 | TPERF-10 | docs/14 – Release quality. Locked/reproducible build, unit/integration/E2E, automated deployment and rollback. | Mapped |
| SEC-01 | 2,7 | TSEC-01 | docs/17 – Transport and input. TLS, cookies, CSRF, validation, safe queries/rendering/uploads and dependency scan. | Mapped |
| SEC-02 | 2,7 | TSEC-02 | docs/17 – Access control. Staff MFA, RBAC, object denial, session revocation, throttling and encrypted secrets. | Mapped |
| SEC-03 | 2,7 | TSEC-03 | docs/17 – Payment security. Hosted flow, signature, dedupe, reconciliation and provider PCI responsibilities. | Mapped |
| SEC-04 | 2,7 | TSEC-04 | docs/17 – Privacy. Purpose and consent, scoped access/deletion and retention sign-off. | Mapped |
| SR-01 | 3 | T01 | docs/14–17 – Blade home, CMS and motion. Playwright 360/1440, CTA, static/no-JS, toggle and overflow. | Mapped |
| SR-02 | 4 | T02 | docs/14–17 – Catalogue routes and query service. Known SKU, combined facets, sort/page, URL back and draft exclusion. | Mapped |
| SR-03 | 3–4 | T03 | docs/14–17 – Product page, media and variant island. SKU/price/photos/availability sync, weight distinction, alt text, size guide and certificate access. | Mapped |
| SR-04 | 4 | T04 | docs/14–17 – Pricing, versioned rates and quotes. PHPUnit INR 46100 fixture, fixed/making modes, rate changes, explicit refresh and invoice snapshot. | Mapped |
| SR-05 | 2,5 | T05 | docs/14–17 – Identity, address, consent, wishlist and cart merge. Verify/reset/throttle, cross-owner denial, dedupe, merge and consent. | Mapped |
| SR-06 | 5 | T06 | docs/14–17 – Cart, checkout and reservations. Guest full review, invalid coupon/postcode, stock contention and interruption recovery. | Mapped |
| SR-07 | 5 | T07 | docs/14–17 – Payments and settlements. Sandbox signature/amount/currency, duplicate/late events, reconciliation and redirect pending. | Mapped |
| SR-08 | 4–6 | T08 | docs/14–17 – Inventory, allocation and fulfilment. Release once, no negative stock, serial/certificate, insured dispatch approval and custody. | Mapped |
| SR-09 | 5–6 | T09 | docs/14–17 – Orders and invoicing. Owner history, cancellation/tracking, one immutable invoice, credit/revision and invalid transitions. | Mapped |
| SR-10 | 6 | T10 | docs/14–17 – Returns and refunds. Photos, exclusion/escalation, inspection, capped concurrent refund, credit and quarantine. | Mapped |
| SR-11 | 3,6 | T11 | docs/14–17 – CMS and promotions. Device preview, draft/publish/rollback, static fallback, sanitization, stacking and limits. | Mapped |
| SR-12 | 2,6 | T12 | docs/14–17 – Admin and reports. MFA, permission matrix, denied rate/export, audited changes, CSV safety and finance totals. | Mapped |
| SR-13 | 6 | T13 | docs/14–17 – Support and notifications. Inquiry/callback/appointment, masked PII, separate opt-in and outage retry dedupe. | Mapped |
| SR-14 | Deferred | T14 | docs/14–17 – Deferred optional experiences. Camera refusal, static fallback and engraving approval if separately approved. | Deferred |

## Cross-module acceptance

UAT-01 motion → T01. UAT-02 serialized purchase → T03/T04/T08/T09. UAT-03 rate change → T04/T06/T09. UAT-04 stock contention → T06/T08. UAT-05 duplicate/invalid callback → T07. UAT-06 return disposition/refund → T08/T10. UAT-07 unauthorized access → T05/T12/TSEC. UAT-08 interrupted mobile checkout → T06/T07. See docs/12 for executed design checks and skipped application tests.

## Phase 2 entry status

FR-05/12 foundation, SEC-01/02 and HOST-001–012/015 are planned for Phase 2. Implementation and acceptance remain pending on D01. No application code or Phase 2 runtime evidence exists.

## Phase 2 local verification

| Requirement | Foundation evidence and remaining acceptance |
|---|---|
| SR-05 / FR-05 | Customer identity, signed verification, reset and session handling locally verified by PHPUnit and Playwright. Address, consent, wishlist and cart merge remain in scope for later phases. |
| SR-12 / FR-12 | Admin permission, MFA, session revocation and base admin UI locally verified. Business roles, audit, reporting and operations remain in scope. |
| SEC-01 | Local CSRF, private-path denial and lockfile advisories verified. Production TLS, applicable upload controls and full security regression pending. |
| SEC-02 | Local staff MFA, role checks, encrypted TOTP, replay prevention and revocation verified. Final role matrix and security regression pending. |
| HOST-001, HOST-002 | Local single app and PHP 8.4/Laravel 13 verified. Target staging, CLI and web runtime pending. |
| HOST-003 | Local MySQL 8.4/InnoDB migrations and DB connectivity verified. Target engine and later stock concurrency acceptance pending. |
| HOST-004, HOST-005, HOST-006 | Local Compose and compiled manifest verified with no Node in Apache. Target artifact installation and non-Docker release pending. |
| HOST-007 | Bounded database queue schedule listed locally. Actual host cadence, limits and recovery checks pending. |
| HOST-008, HOST-009, HOST-010 | Local routes and Apache document-root protection verified. Production SSL, root, storage and session settings await staging. |
| HOST-011, HOST-012, HOST-015 | Database/local files/cron architecture and production template present. Host verification, restore and rollback drills pending. |

See docs/12 for commands, exit codes and observed outputs.

## Phase 3 local evidence

| Requirement | Local deliverable and remaining acceptance |
|---|---|
| SR-01 / FR-01 / HOST-014 | Public animated Blade homepage, verified static fallback and native scrolling. Business visual/content approval pending. |
| SR-02 / FR-02 | Public fixture collection cards, search, category and sort controls demonstrate the navigation. Live catalogue and complete facets remain Phase 4. |
| SR-03 / FR-03 | Image display, gallery, zoom, accessible labels and conditional detail components. Validated weights, purity, SKU, rates and certificates remain Phase 4. |
| SR-11 / FR-11 | Protected read-only preview shell introduced. Draft publishing, rollback and promotional workflows remain Phase 6. |
| HOST-013 / NFR-09 | Blade renders canonical, title and social metadata. Preview samples are excluded from sitemap and carry noindex. Accurate product structured data and staging checks await actual data. |
| NFR-01–04 | Local lab, automated accessibility, keyboard and responsive evidence recorded in docs/phase-03. Field p75, screen-reader coverage and staging checks pending. |

Phase 3 evidence is linked from docs/phase-03/Phase-03-Completion-Report.md.

### Phase 3 hero visual review update

SR-01, FR-01 and HOST-014: the Studio Edit hero uses original sample photos on an illustrated folio with staggered GSAP lift. Its catalogue and sample links are public, including with reduced motion. This changes the Phase 3 hero presentation only.

SR-01, FR-01 and HOST-014 individual-object refinement: the ring, earrings, chain and bangle lift independently, with explicit replay and a reduced-motion fallback. Cross-browser object-motion evidence is in artifacts/phase-03/test-reports/playwright-jewellery-motion.json.

FR-01 and HOST-014 rotation refinement: focused browser checks verified rotation after the lift, manual pause/resume, pause at the next section and reduced motion. See docs/12 and the jewellery rotation Playwright report.

FR-01 / HOST-014 compact folio update: verified layered paper presentation and reduced hero height with the existing rotation and reduced-motion tests. See docs/12 for measured heights.

FR-03 and HOST-014 presentation refinement: shared turntable-style hover previews verified on all four sample products in three browser engines. Real multi-angle assets remain pending.

SEC-02 local preview exception: the sponsor authorized one explicitly configured local administrator account to sign in with password alone. The exception is disabled outside the local application environment. The existing MFA regression passed.

## Phase 4 local evidence

| Requirement | Local deliverable and remaining acceptance |
|---|---|
| SR-02 / FR-02 | Database-backed `PublicCatalogue`, Blade storefront and `/api/v1/products` verified via `StorefrontCatalogueTest` and `phase04-storefront.spec.ts` (SKU/keyword search, combined facets, sorting, pagination, URL & browser back-navigation persistence, draft/inactive-parent exclusion). Authentic catalogue data awaits D02. |
| SR-03 / FR-03 | Product detail page and variant switching verified for SKU, price, gallery, specifications, estimated vs. actual weight basis, size guide disclosure, delivery estimate guidance, unavailable variant orderability notice, and private certificate metadata/downloads (`StorefrontCatalogueTest`, `CatalogueAdminTest`, `phase04-storefront.spec.ts`). Real media/certificates await D02. |
| SR-04 / FR-04 | `PricingService`, `RateVersionService`, `PriceRuleVersionService`, `PriceQuoteService`, and admin price preview verified via `PricingTest` (including FRS INR 46,100 fixture, direct & derived pure rates, making precedence, wastage modes, fixed inclusive tax, stale/missing/future rate rejection, quote expiry & immutable snapshots) and `CatalogueAdminTest`. Real tax, rate source and expiry policies await D03–D05; checkout quote reconfirmation and invoice snapshots remain Phase 5–6. |
| SR-08 / FR-08 | `InventoryService` stock balances, serialized pieces, idempotent adjustments/reservations, release/commit once, bounded `inventory:expire` cron, stock-mode lock, and live MySQL row-lock contention verified via `InventoryServiceTest`, `InventoryConcurrencyTest`, and `CatalogueAdminTest`. Checkout allocation, packing, insured dispatch approval and custody remain Phase 5–6. |
| SEC-01 / SEC-02 | Least-privilege catalogue/pricing/inventory/certificate/audit permissions, GD image decode/re-encode, private certificate PDF download protection, append-only rate history, and `catalogue_audit_events` verified via `CatalogueAdminTest`, `composer audit`, and `npm audit`. Full security regression and final role matrix (D09) remain later gates. |
| HOST-003 / HOST-007 / HOST-013 | Live MySQL 8.4 InnoDB concurrency test, scheduled `inventory:expire --limit=100` with overlap lock, and server-rendered no-JS catalogue verified locally. Actual GoDaddy account preflight (D01) and staging acceptance remain pending. |

Phase 4 evidence is linked from `docs/phase-04/Phase-04-Completion-Report.md` and `artifacts/phase-04/`.

## Phase 5 local evidence

| Requirement | Local deliverable and remaining acceptance |
|---|---|
| SR-05 / FR-05 | Customer saved addresses CRUD with cross-owner 403 denial, append-only consent events, deduplicated wishlist, and atomic guest-cart merge on customer login/registration verified via `CommerceAccountAndCartTest` and `FoundationAuthenticationTest`. |
| SR-06 / FR-06 | Guest and account bag/checkout, 6-digit postcode serviceability, shipping methods, coupon validation, immutable server checkout quotes, expiry and rate-change reconfirmation, idempotency replay/conflict, and live MySQL two-buyer race for the last serialized piece verified via `CheckoutAndPaymentsTest`, `CheckoutConcurrencyTest`, and `phase05-commerce.spec.ts`. Real carrier/shipping limits await D07. |
| SR-07 / FR-07 / SEC-03 | Hosted sandbox checkout (`razorpay_sandbox`, zero PAN/CVV storage), browser redirect pending-only semantics, HMAC-SHA256 signed webhook verification (`401` on invalid signature), amount/currency mismatch rejection (`422` + `payment_exceptions`), duplicate `provider_event_id` idempotency, non-regressing captured state, and late capture after reservation expiry routed to `payment_exceptions` without committing stock verified via `CheckoutAndPaymentsTest` and `phase05-commerce.spec.ts`. Production gateway contract and PCI responsibilities await D06; finance reconciliation UI/refunds belong to Phase 6. |
| SR-08 / FR-08 | Atomic checkout stock reservation, commit once on verified capture, unpaid cancellation release once, and synchronous expiry enforcement before payment attempt verified via `CheckoutConcurrencyTest` and `CheckoutAndPaymentsTest`. Fulfilment, packing, insured dispatch approval and custody belong to Phase 6. |
| SR-09 / FR-09 | Order foundation with frozen item/pricing snapshots, separate order/payment/shipment states, immutable `order_events`, owner/scoped guest token authorization (`403` cross-owner denial), and unpaid cancellation verified via `CheckoutAndPaymentsTest`. Immutable PDF invoices, credit notes and admin order workflows belong to Phase 6. |

Phase 5 evidence is linked from `docs/phase-05/Phase-05-Completion-Report.md` and `artifacts/phase-05/`.

## Phase 6 local evidence

| Requirement | Local deliverable and remaining acceptance |
|---|---|
| SR-08 / FR-08 | Fulfilment packing, serialized piece custody events, configurable high-value dispatch approval gate (`>= INR 50,000` blocking unapproved dispatch), tracking handover, and delivery confirmation verified via `OperationsAndAdminTest`. Production carrier integration and thresholds await D07. |
| SR-09 / FR-09 | Invalid order transition rejection, automatic one-time immutable PDF invoice generation on payment capture, private owner/finance download (`403` cross-owner denial), rate-update immutability, and immutable credit notes verified via `OperationsAndAdminTest`. Legal invoice series/tax wording awaits D03. |
| SR-10 / FR-10 | Return submission with photo validation, custom/engraved non-defective exclusion with defective escalation, quantity caps, physical receipt, one-time inspection holding damaged/quarantined items outside sellable stock, and row-locked capped idempotent refunds verified via `OperationsAndAdminTest`. Return legal terms await D08. |
| SR-11 / FR-11 | CMS DOM allowlist HTML sanitization, draft/published separation, role-gated publish & rollback (`cms.publish`), static fallback, and audited promotion management verified via `OperationsAndAdminTest`. |
| SR-12 / FR-12 | Least-privilege operational roles (`content_editor`, `pricing_finance`, `fulfilment_staff`, `support_agent`, `auditor`), denied rate/publish/export checks, immutable `operations_audit_logs`, exact decimal finance reconciliation summary, and CSV formula-injection neutralization verified via `OperationsAndAdminTest`. Final role sign-off awaits D09. |
| SR-13 / FR-13 / HOST-007 | Support inquiry/callback/appointment flow, PII masking, `event_key`-deduplicated transactional outbox, simulated outage leaving confirmed order valid, authorized staff retry, and bounded `notifications:dispatch --limit=25` cron recovery without duplicate sends verified via `OperationsAndAdminTest` and `phase06-operations.spec.ts`. Production SMTP/SMS templates await D11. |

Phase 6 evidence is linked from `docs/phase-06/Phase-06-Completion-Report.md` and `artifacts/phase-06/`.

## Phase 7 local QA and security evidence

| Requirement | Local QA / security verification and remaining staging/production gate |
|---|---|
| SEC-01 / SEC-02 / SEC-03 / SEC-04 | `SecurityHeaders` middleware, CSRF, SQLi parameterization, malicious PHP upload rejection, cross-owner IDOR denial, staff MFA/RBAC matrix, HMAC-SHA256 webhook & amount/currency validation, PII masking, zero secret leaks in logs, and zero Composer/npm advisories verified (`SecurityAndQARegressionTest`, `OperationsAndAdminTest`, `CheckoutAndPaymentsTest`, `CatalogueAdminTest`, `FoundationAuthenticationTest`). Production TLS/HSTS, PCI scope (`D06`), and privacy retention sign-off (`D03`, `D09`) remain staging/launch gates. |
| NFR-01 / NFR-04 / NFR-05 | Local throttled mobile lab verified LCP `748–2316 ms`, CLS `≤ 0.0029`, transfer `215–502 KB` (`≤ 1.5 MB`), and `/api/v1/products` p95 `302.45 ms` (`artifacts/phase-07/performance/lab-metrics.json`). Field p75 CWV and 200-session staging load remain post-staging gates. |
| NFR-02 / NFR-03 | Automated WCAG 2.2 AA axe-core passed with 0 violations across 8 public/commerce/auth/support routes; 320px–1920px responsive checks and Chromium/Firefox/WebKit cross-browser runs passed (`phase07-qa.spec.ts`, `phase03.spec.ts`). Physical iOS/Android & manual screen-reader review remain pre-launch UAT steps. |
| NFR-08 / NFR-09 / NFR-10 | Structured redacted logging, canonical/robots/sitemap metadata, pinned Composer/npm lockfiles, permissive production licenses, 52 PHPUnit tests (491 assertions), and 49 Playwright tests passed. |
| HOST-003 / HOST-007 / HOST-012 / HOST-013 / HOST-014 | Live MySQL 8.4 concurrency verified across stock, checkout, and refund-cap races; cron outage recovery verified; zero external runtime dependencies verified locally. Actual GoDaddy cPanel account preflight (`D01`), staging deployment, and backup/restore drill (`NFR-06`, `NFR-07`, `HOST-001`–`HOST-015`) belong to Phase 8. |

Phase 7 evidence is linked from `docs/phase-07/Phase-07-QA-and-Security-Report.md` and `artifacts/phase-07/`.
