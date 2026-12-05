# Test plan and acceptance criteria
Proposed test IDs map to baseline requirements; expand in Phase 1. Use synthetic rates, stock and sandbox payments. Never use real card or customer data. Test actual MySQL transactions with independent connections. Record build SHA, environment, command, fixture, expected/actual, evidence and defect.

| Test | Coverage | Expected |
|---|---|---|
| T01 | FR-01 | hero/CTA available, reduced motion and no-JS static content, native scroll |
| T02 | FR-02 | combined filters, URL restore, unpublished hidden, empty state |
| T03 | FR-03 | variant selection, unavailable blocked, accurate weight/certificates |
| T04 | FR-04 | 5g × 8000 + 4000 + 2000 + 100 = 46100 pre-tax; fixed mode; expiry/reconfirm; no double purity |
| T05 | FR-05 | contact verify/reset, cart merge, ownership, duplicate wishlist |
| T06 | FR-06 | last piece race one winner; invalid coupon/postcode; guest checkout |
| T07 | FR-07 | invalid signature, wrong amount/currency, duplicate/out-of-order webhook, late capture exception |
| T08 | FR-08 | stock release once, no negative stock, custody and dispatch approval |
| T09 | FR-09 | invoice once, immutable after rate change, invalid state blocked |
| T10 | FR-10 | duplicate refund blocked, capped amount, damaged return not restocked |
| T11 | FR-11 | draft not public, publish/rollback, sanitize XSS, promo limits |
| T12 | FR-12 | MFA, least privilege, audit, CSV formula injection prevention |
| T13 | FR-13 | SMTP outage keeps order valid, retry visible and deduped |
| T14 | FR-14 | deferred; if approved test consent, static fallback |
| TSEC | SEC-01–04 | CSRF, XSS, SQLi, IDOR, upload, session, privacy, signature, rate limit |
| TPERF | NFR | baseline targets, mobile lab tests; field p75 when available |
| THOST | HOST-001–015 | actual preflight, no persistent runtime, HTTPS, private files, cron recovery, rollback, SEO and motion |

Run `php artisan test`, frontend lint/typecheck scripts and `npm run build`, `npx playwright test` once configured; actual names and commands recorded by agent. CI should run unit/feature, MySQL integration, build, Playwright and dependency scans. Test Chromium/Firefox/WebKit plus representative physical mobile where available. Perform authorized security tests only against local/staging. UAT by business owner, finance and staff. Release requires all Must cases passed and no unresolved critical/high security or checkout defects; blocked tests are not passed.

## Phase 3 verification matrix

| Check | Evidence |
|---|---|
| T01 and HOST-014 | Compiled homepage, native scroll and sticky header, desktop/mobile menus, keyboard dismissal, OS and site reduced-motion preference, static no-JS browsing. |
| T03 media | Guest sample detail, gallery image links and zoom, keyboard and focus return. Production product data and truthfulness verified in later phases. |
| FR-11 preview | Scoped staff route, no publication state or public draft exposure. |
| HOST-013 and NFR-09 | Raw Blade metadata, canonical links, local robots and sample products excluded from indexing. |
| NFR-01–04 | Three browser engines, responsive widths, targeted axe, manual keyboard inspection and a local throttled Chromium lab. |

See docs/phase-03/Test-Execution-Report.md and Performance-Report.md for commands and observed results.
