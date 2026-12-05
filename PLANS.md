# Eight-phase plan

Each phase requires explicit human approval before moving forward. FR-14 is outside the initial release. Phase assignments refine the baseline release plan without changing scope.

## Phase 1: Requirement analysis and technical design
Requirements: All SR/FR/NFR/SEC/HOST

Work: Review source requirements; reconcile discrepancies; validate every provisional spec; produce architecture decisions, complete ERD, OpenAPI contracts, threat model, full traceability and hosting preflight evidence. No application code.

Exit gate: All requirements mapped; open decisions assigned; hosting capabilities evidenced or explicitly blocked; stakeholder approves design and phase plan.

## Phase 2: Platform foundation
Requirements: SEC-01, SEC-02, HOST-001–012, HOST-015; foundation for FR-05/12

Work: Scaffold Laravel and Docker Compose, MySQL, Vite React TypeScript Tailwind and admin shell; migrations, auth, staff MFA, RBAC, CI and local test fixtures.

Exit gate: Clean install and migration; login/logout, CSRF, authorization and MFA tests; production build without Node runtime; no secrets exposed.

## Phase 3: UI/UX and animated storefront
Requirements: FR-01, FR-03 media, FR-11 CMS shell, HOST-013–014

Work: Implement design tokens, Blade pages, React islands, GSAP scenes, mobile nav, static fallback, accessible controls, media pipeline, SEO and CMS preview shell.

Exit gate: Native scroll, reduced motion, keyboard, mobile and no-JS content checks; SEO HTML and lab performance evidence; no fake brand claims.

## Phase 4: Product and jewellery management
Requirements: FR-02, FR-03, FR-04, FR-08 stock foundation

Work: Implement catalogue, variants, images, certificates, filters, rate history, decimal pricing, fixed-price modes, inventory ledger and serialized stock.

Exit gate: Filter URL and unavailable variant tests; rate and purity fixtures; quote expiry; concurrent stock tests; authorized edits audited.

## Phase 5: Customer and e-commerce operations
Requirements: FR-05, FR-06, FR-07, FR-08 reservation, FR-09 order foundation

Work: Implement accounts, guest checkout, cart merge, wishlist, quote snapshots, postcode/shipping, atomic reservations, hosted gateway sandbox and signed idempotent webhooks.

Exit gate: Race for last piece; expired quote reconfirmation; wrong amount/currency and invalid signature rejection; duplicate and late events; no real payment.

## Phase 6: Administration and business operations
Requirements: FR-08–13

Work: Implement fulfilment, dispatch approvals, invoices, returns and refunds, CMS publishing, promotions, reports, exports, support and notifications.

Exit gate: RBAC, audit, refund cap, inspection, CSV injection and retry tests; invoice immutable; cron jobs recover without duplicate effects.

## Phase 7: Integration, security and quality assurance
Requirements: All Must SR/FR/NFR/SEC/HOST

Work: Run full regression and security review, concurrency tests, accessibility, browser and mobile tests, performance and cron outage recovery; obtain UAT evidence.

Exit gate: All Must checks evidenced; no critical/high security or checkout defects; remaining risks accepted; staging release candidate approved.

## Phase 8: GoDaddy production deployment
Requirements: HOST-001–015 and release gate

Work: Verify account preflight; prepare artifacts and backup; stage and smoke-test; document rollback, restore and operational handover. Production only with separate explicit authorization.

Exit gate: Verified staging and restore drill; all hosting tests passed; approved production deployment window, business configuration and credentials; post-release checks recorded.
