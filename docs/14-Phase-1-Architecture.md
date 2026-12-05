# Phase 1 architecture and hosting plan

3 December 2026 · Design ready for review · Implementation gate blocked

## Baseline and discrepancies

The sponsor's instruction establishes v1.1 as approved requirements for this work. The preserved DOCX originals still label themselves draft, and README and AGENTS carry the older approval language. This records the sponsor's direction without editing the source documents or inferring finance, compliance, QA or release sign-off. The Word originals take precedence. A paragraph/table-cell comparison found six formatting-only splits in each copy involving document control and five reference labels/URLs. No substantive Word-to-Markdown difference was found by that comparison. The baseline five release stages describe delivery outcomes. PLANS.md subdivides that work into eight gated execution phases, with baseline Foundation implementation beginning in execution Phase 2.

PHP 8.4 is mandatory under the current instruction. The baseline and provisional deployment guide allow a conditional 8.3 fallback, which is outside this plan. The FRS requires an on-site motion toggle in addition to OS preference. Add both to docs/03 implementation acceptance. SRS section 11 calls for database-backed jobs while the outline leaves job/outbox choice open. Use the transactional outbox design below with a database queue.

## Proposed architecture decisions

| Decision | Design and verification |
|---|---|
| A01 Application and identity | One Laravel 13 modular monolith on Apache. Blade owns indexable content, canonical URLs and server-rendered shopping links/forms. Vite builds Tailwind 4 and React 19/TypeScript islands, plus a separately loaded PrimeReact admin SPA. Use same-origin session/Sanctum cookies and CSRF. Apply staff MFA, server policies and object scoping, including private files and guest order access. Verify T05, T12 and TSEC. |
| A02 Pricing and stock | Price server-side using decimal strings at API boundaries, decimal arithmetic and versioned rule/rate snapshots. Fixed price bypasses rate math. Finance approves rounding and tax order. Quote the active cart version and shipping selection. Require explicit acceptance of changed totals. Lock inventory in deterministic order and reserve before gateway intent. Enforce expiry in request and capture paths. Verify T04/T06/T08 and isolated MySQL races. |
| A03 Provider and financial state | Separate orders, payments, shipments and returns. Durable provider intent and signed event receipt with unique identities, amount/currency/reference checks and guarded state transitions. Keep provider calls outside locks. Reconcile unknown outcomes before retry and route late capture to finance. Serialize refund caps including pending intents. Invoices and accepted snapshots remain immutable. Verify T07/T09/T10 and sandbox UAT. |
| A04 Async operations | Write unique outbox events in the business transaction. Drain and process them via bounded database-backed jobs, with retries, leases, overlap protection, dead-job visibility and reconciliation. Measure the approved cron cadence and missed-run recovery. |
| A05 Release and files | Build Linux artifacts locally or in GitHub CI. Expose only the Laravel public tree or a public-only bridge. Keep private content and configuration outside Apache's document root. Verify manifests, routes, protected media, restore and rollback on staging. |
| A06 UX and discovery | Use indexed MySQL search and combined filters. GSAP/ScrollTrigger progressively enhance native scroll and preserve static content. Include a site motion toggle, OS reduced-motion support, mobile light mode and explicit video controls. Treat brand, imagery and factual commerce labels as owner-provided inputs. |

## Local Docker development design

| Compose service | Runtime and storage | Host exposure |
|---|---|---|
| app | Pinned PHP 8.4 Apache Linux image, Composer tooling, Laravel CLI, document root /workspace/public. Source bind mount. Separate Linux named volumes for vendor and generated writable runtime directories. | 127.0.0.1:8088 → 80 |
| db | MySQL 8.x InnoDB, utf8mb4, health check, named data volume, distinct app/test databases and credentials. Confirm supported patch after host evidence. | Internal 3306 |
| assets | Pinned Node LTS compatible with Vite, npm ci, shared source and manifest output, Linux node_modules volume. Optional HMR profile. | Optional 127.0.0.1:5178 → 5173 |
| browser-tests | One-shot Playwright Linux image pinned to the project package version. Connect to app on the Compose network and write artifacts to a test output mount. | Internal only |
| scheduler | Optional test profile using the app image to simulate the bounded production cadence. Exercise interruption and replay. | Internal only |

Use a dedicated Compose project name and its own network and volumes. Composer, npm, PHP, PHPUnit and browser tests run in containers. Wait for DB health before initialization. Run integration tests against MySQL with independent connections and isolate per-run fixture state. Browser tests use compiled assets with HMR off. For interactive HMR, preserve the application origin for requests, explicitly configure the dev-server origin/WebSocket and clear stale hot-file state before testing the compiled build. Commit lockfiles and pin image versions/digests after validating the matrix. Keep local .env and production .env separate. Use local synthetic fixtures and sandbox services. The project lives under OneDrive. Start with a source bind mount and container-native dependencies, confirm file sharing, case sensitivity and watcher behavior, and use scoped polling if needed. Any move to a different workspace requires coordination.

Docker and Windows evidence is in docs/12. Ports 8088 and 5178 are design choices with no observed listener or IPv4 exclusion at inspection. Recheck before starting services. Avoid 9080, which is occupied. An empty active Docker context gives no evidence about other engines or apps that may start later.

## Production preflight and compatibility

GoDaddy's published shared Web Hosting (cPanel) stack lists MariaDB 10.6. The account's engine is unknown and MySQL 8.x is mandatory. Obtain actual target evidence first. If the account reports MariaDB, select a GoDaddy Linux cPanel offering that verifies the required engine and stack, or obtain a separately approved requirement change. SQL compatibility alone cannot satisfy HOST-003. [GoDaddy software versions](https://www.godaddy.com/en-ph/help/software-versions-installed-on-web-hosting-cpanel-windows-hosting-plesk-and-managed-hosting-for-wordpress-accounts-897?commerce_reseller_content=true)

| Gate | Account evidence required |
|---|---|
| PHP and dependencies | Account tier and active web SAPI version, cron/CLI binary path and PHP 8.4 patch. Capture CLI version/modules and equivalent authenticated web runtime evidence. Verify Laravel extensions plus pdo_mysql, GD for selected media, any chosen decimal/PDF libraries, OPcache and applicable queue timeout capabilities. Check Composer platform requirements against the release artifact. |
| Database and concurrency | Record SELECT VERSION(), version comment, InnoDB support, utf8mb4 collation, connection limits and privileges. Confirm MySQL 8.x, then run migrations and last-stock concurrency on the later staging release. |
| Scheduler and recovery | Verify cron minimum interval, CLI availability, allowed process runtime and lock capabilities. Use the absolute PHP and Artisan paths at the account-supported cadence. Acquire a DB-backed bounded lease, use finite job/batch counts and external call deadlines, and keep retry-after above maximum job execution. Validate hard runtime enforcement even where PHP CLI signals are unavailable. Schedule due work by persisted timestamps so a missed run can catch up. Monitor heartbeat, backlog and failures. |
| Apache and isolation | Confirm TLS, rewrite and supported root changes, root paths, PHP handlers, permissions and symlink policy. Prefer app/public. If public_html is fixed, publish entry point and public assets only, bootstrap the private sibling app, configure the actual public path and verify route, media and Vite URLs. Use an approved publish/copy mechanism for public derivatives if symlinks are unavailable. |
| Capacity and providers | Obtain CPU/RAM/IO/process/connections/inodes/disk/upload limits and SSH/terminal availability, outbound HTTPS/SMTP and inbound gateway reachability. Compare production-tier staging measurements to the baseline budgets, 200 sessions, p95 latency and backup objectives. Shared-plan marketing limits cannot establish acceptance. |
| Backup and release | Evidence backup frequency, encrypted off-root storage, DB/media consistency and restore method. Drill restoration against RPO 1 h and RTO 4 h. Stage isolated credentials/database. Verify HTTPS, SEO, auth, signed callbacks, expiry, reconciliation and denied private paths. |

Public GoDaddy documentation describes available controls and published plan limits. Account-specific evidence remains pending. Laravel 13 supports PHP 8.4. Its scheduler documentation assumes a minute-based invocation, so adapt the application only after confirming the real cadence. [GoDaddy PHP controls](https://www.godaddy.com/help/view-or-change-the-php-version-for-my-web-hosting-cpanel-16090) · [GoDaddy plan limits](https://www.godaddy.com/en-in/help/resource-limits-12001) · [Laravel compatibility](https://laravel.com/php/docs/13.x/releases) · [Laravel scheduling](https://laravel.com/php/docs/13.x/scheduling)

Package vendor from Composer lock with production flags and npm-built assets/manifest in a clean Linux build. Record build ID and artifact digest. Production runs Apache, PHP, MySQL and bounded cPanel cron. Install private configuration and a least-privilege DB principal. Preserve APP_KEY across releases. Before an authorized release, back up data and assets, use backward-compatible migrations, verify compatible prior assets and smoke-test staging. Restore code first when schema-compatible, preserve post-backup paid orders, and coordinate any controlled data recovery with finance. Deployment requires a separate approval.

## Review of provisional specifications

| Spec | Review outcome |
|---|---|
| docs/03 UI/UX | Architecture A01/A06 carries Blade, components, accessible motion and explicit site toggle. Brand, licensed content and accepted assets remain open. |
| docs/04 Architecture | A01–A05 specify authority, transactions, retries, deployment root and bounded work. Validate with actual account and Docker builds. |
| docs/05 Database | docs/15 supplies relational model, constraints, migration order and concurrency. Validate physical schema and query plans against MySQL. |
| docs/06 API | docs/16 supplies first-party contracts; docs/17 covers authorization and trust boundaries. Provider details depend on D06. |
| docs/07 Rules | Adopt engineering rules. Enforce reviews, lockfiles, dependency license/advisory checks, negative authorization and synthetic fixtures in later phases. |
| docs/08 Build | Keep its module boundaries and sequential gates. Use docs/11 for requirement ownership and verification. |
| docs/09 Tests | Expand individual acceptance cases in docs/11, including accessibility, browser matrix and recovery. Evidence and skips in docs/12. |
| docs/10 Deployment | Replace sample runtime and cadence assumptions with measured account values. No PHP fallback in the current scope. |

Phase 2 implementation paths are prospective. Start in docker/, compose.yaml, app/Domain/Identity, database/migrations, tests/Feature, tests/e2e and .github/workflows only after written gate approval and account preflight. Keep a single migration owner. Baseline hosts all mandatory requirements, and FR-14 remains deferred.
