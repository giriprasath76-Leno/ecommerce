REQUIREMENTS BASELINE  •  03 DECEMBER 2026

# Software Requirements Specification

System scope, quality attributes, interfaces and release gates

Premium scroll-animated storefront + jewellery commerce operations

Version 1.1 | Proposed for stakeholder review | Brand: to be confirmed

### Document control

Owner: Jewellery retailer / project sponsor
Approval: Business owner, technical lead, QA lead and finance/compliance representative
Status: Draft, not signed off. All “shall” statements are proposed baseline requirements.

### Planning assumptions

India-first, INR, single retailer with online sales and optional physical store; responsive web application; English initially. Gold, silver, diamond and other jewellery are supported through configurable product types. Actual brand, jurisdiction, rates, tax rules, payment provider, shipment limits and policies require approval.

### Contents

2 Scope and actors • 3–5 System requirements • 6 Architecture and data • 7 Quality • 8 Security and interfaces • 9 Release and validation • 10 Decisions and references • 11–14 Technology and hosting requirements

## 2. Scope and actors

Business goal  Create a premium online jewellery shop that turns visual discovery into trustworthy, low-friction purchases while supporting daily retail operations.

In scope  Responsive storefront, product catalogue, metal-rate pricing, cart, guest/account checkout, hosted payments, inventory, order fulfilment, returns, CMS, reports and staff access.

Deferred  Native mobile apps, marketplace sellers, ERP/POS integration, AR try-on, loyalty, international currencies and custom manufacturing workflows unless separately approved.

| Actor | Responsibilities |

| --- | --- |

| Guest / customer | Discover, compare, buy, track and request support |

| Owner / administrator | Configuration, staff and oversight |

| Catalogue / content manager | Products, collections and published content |

| Pricing / finance manager | Rates, invoices, reconciliation, refunds |

| Inventory / fulfilment staff | Stock, packing, dispatch, returns inspection |

| Support / auditor | Scoped tickets / read-only audit access |

Success measures  Track product discovery-to-cart, checkout completion, payment success and return rate; establish baseline in first month rather than inventing conversion guarantees.

## 3. System functional requirements

### SR-01 | Storefront and scroll storytelling

The system shall support the following: Open homepage; render hero and navigation immediately; reveal collections and craft narrative as user scrolls; follow a collection or product CTA.

Constraint  Native scroll remains usable; no forced scroll or mandatory animation. Reduced-motion and unsupported-browser paths show all content statically.

Priority / verification  Must / FR-01 acceptance test.

### SR-02 | Catalogue and discovery

The system shall support the following: Browse collections; search by keyword/SKU; filter by metal, purity, price, occasion, size and availability; sort; paginate; open item.

Constraint  Combine filters consistently; empty results offer reset; hide unpublished items; preserve filters in URL and back navigation.

Priority / verification  Must / FR-02 acceptance test.

### SR-03 | Product detail and media

The system shall support the following: Show image gallery, zoom, optional video, specifications, size guide, gross/net weight, stones, purity, price breakdown, delivery estimate and applicable certificate information; select variant.

Constraint  Unavailable variants cannot be ordered; image alt text required; no invented certification; distinguish estimated from actual weight.

Priority / verification  Must / FR-03 acceptance test.

### SR-04 | Metal rates and quotation

The system shall support the following: Maintain rate by metal/purity/unit; compute server-side quote from net weight, stone value, making and other configured charges; apply eligible discounts and tax; display expiry.

Constraint  Use decimal arithmetic; do not double-adjust purity; expired quotes require explicit reconfirmation; rate changes never alter paid orders.

Priority / verification  Must / FR-04 acceptance test.

### SR-05 | Identity and wishlist

The system shall support the following: Register/login, verify contact, reset password, manage address and consent; save wishlist; merge guest cart on login.

Constraint  Rate-limit verification; generic auth failures; customer may access only own data; duplicate wishlist items merge.

Priority / verification  Must / FR-05 acceptance test.

## 4. System functional requirements

### SR-06 | Cart and checkout

The system shall support the following: Add/update/remove items; check serviceable postcode; select address, shipping, coupon and payment; review full total; place order.

Constraint  Revalidate stock, coupon, rate, address and tax server-side; reserve stock atomically; show changes before payment; guest checkout supported.

Priority / verification  Must / FR-06 acceptance test.

### SR-07 | Payments and reconciliation

The system shall support the following: Create hosted gateway session; accept configured payment methods; verify signed webhook; match amount/currency/order; confirm payment; reconcile settlements and refunds.

Constraint  Never store card PAN/CVV; idempotent events; browser redirect is not proof; late payment after reservation expiry enters manual exception queue.

Priority / verification  Must / FR-07 acceptance test.

### SR-08 | Inventory and fulfilment

The system shall support the following: Receive and adjust stock with reason; link piece identifier and applicable hallmark/certificate; allocate order; pack; dispatch insured shipment; track delivery.

Constraint  No negative available stock; distinguish reserved, sold, damaged and returned; high-value dispatch requires configured approval and custody record.

Priority / verification  Must / FR-08 acceptance test.

### SR-09 | Orders and invoicing

The system shall support the following: View history and status; generate invoice after applicable business trigger; send confirmations; track shipment; record cancellation.

Constraint  Order, payment and shipment states separate; invoice immutable except approved credit/revision workflow; expose only authorized orders.

Priority / verification  Must / FR-09 acceptance test.

### SR-10 | Returns and refunds

The system shall support the following: Submit reason and photos; evaluate policy; approve/reject; arrange collection; inspect item and identifier; initiate refund; issue credit record where needed.

Constraint  Customized or engraved exclusions configurable subject to applicable law; defective goods escalation; refund cannot exceed captured amount; restock only after inspection.

Priority / verification  Must / FR-10 acceptance test.

## 5. System functional requirements

### SR-11 | CMS and promotions

The system shall support the following: Manage banners, collection sections, stories, media, policies, SEO and promo codes; preview desktop/mobile; publish or roll back.

Constraint  Draft/published separation; sanitized content; role-gated publication; promo eligibility and stacking rules enforced server-side.

Priority / verification  Must / FR-11 acceptance test.

### SR-12 | Administration and reporting

The system shall support the following: Manage roles, products, rates, orders, customers and configuration; view sales, stock, refunds and payment reconciliation; export authorized CSV.

Constraint  Least privilege; MFA for privileged roles; record actor, time and before/after for sensitive changes; neutralize CSV formula injection.

Priority / verification  Must / FR-12 acceptance test.

### SR-13 | Support and notifications

The system shall support the following: Submit inquiry; request callback or appointment; route ticket; send transactional email/SMS as configured; track delivery attempts.

Constraint  Mask personal data; marketing opt-in separate; retries deduplicated; notification failure does not reverse order.

Priority / verification  Must / FR-13 acceptance test.

### SR-14 | Personalisation and advanced experiences

The system shall support the following: Offer engraving or custom enquiry, 360-degree viewer, optional virtual try-on and curated recommendations.

Constraint  Post-launch only; customer confirms personalization; camera access opt-in; do not retain camera images by default; static media fallback.

Priority / verification  Deferred / FR-14 acceptance test.

## 6. Architecture and data

Selected architecture  Laravel modular monolith on GoDaddy Linux cPanel: Blade server-rendered storefront with React islands; React admin SPA; REST API and MySQL transactions; local media storage and database-backed scheduled jobs. CDN is optional. See sections 11–14.

Data ownership  Retailer controls customer, order, product, rate and audit data. Payment provider controls sensitive card entry. Separate test and production environments.

| Entity | Key fields / relationships |

| --- | --- |

| Product / SKU | Category, metal, purity, size, gross/net weight, price mode, media |

| Piece / stock | SKU, serial, location, hallmark reference, status |

| Rate / quote | Metal, purity, unit, effective time, rule version, expiry |

| Cart / order / line | Customer/session, SKU, quantity, immutable quote snapshot, tax |

| Payment / refund | Order, provider event ID, amount, currency, status |

| Shipment / return | Order line, tracking, inspection, disposition |

| User / role / audit | Identity, permissions, actor, event, timestamp |

| CMS / promotion | Revision, schedule, eligibility, publish state |

Integrity  Unique identifiers and event IDs, foreign keys, decimal money and weight, transactional stock reservations, UTC timestamps displayed in local time. No destructive deletion of financial history.

## 7. Non-functional requirements

| ID | Proposed measurable requirement |

| --- | --- |

| NFR-01 | Core Web Vitals at p75 by device: LCP ≤2.5 s, INP ≤200 ms, CLS ≤0.1; field targets after launch. |

| NFR-02 | WCAG 2.2 AA target; keyboard operation, focus visibility, contrast, alt text and reduced-motion fallback. |

| NFR-03 | Responsive from 320 px; current and previous major Chrome, Safari, Firefox and Edge; iOS/Android browser testing. |

| NFR-04 | Initial public route transfer budget ≤1.5 MB excluding user-initiated media; defer offscreen assets. |

| NFR-05 | Proposed load baseline: 200 concurrent sessions, p95 catalogue API ≤500 ms and checkout API ≤1 s excluding providers; confirm traffic profile. |

| NFR-06 | 99.9% monthly service availability target; monitoring and alerting; defined maintenance exclusions. |

| NFR-07 | Encrypted backups; proposed RPO 1 hour and RTO 4 hours; demonstrate restore before launch. |

| NFR-08 | Structured logs, correlation IDs and error monitoring; no secrets or payment data in logs. |

| NFR-09 | SEO metadata, canonical URLs, sitemap, robots rules and accurate Product structured data; admin excluded. |

| NFR-10 | Automated deployment with rollback; documented configuration; unit, integration and end-to-end tests. |

Measurement  Use lab tests before release and real-user measurement after launch; validate on representative mid-range mobile hardware and constrained network.

## 8. Security and external interfaces

SEC-01  TLS, secure cookies, CSRF protection where applicable, input validation, parameterized queries, output escaping, restricted uploads and dependency scanning.

SEC-02  Server-enforced RBAC, staff MFA, session revocation, rate limits and encrypted secrets; test object-level authorization.

SEC-03  Hosted gateway, signed webhooks, idempotency, reconciliation; verify applicable PCI responsibilities with provider.

SEC-04  Privacy notice, purpose-limited data, consent controls, access/deletion workflow subject to retention obligations; business/legal review before launch.

| Interface | Expected contract |

| --- | --- |

| Payment gateway | Create session, signed event, status lookup, refund; retry and reconcile |

| Carrier | Serviceability, shipment creation, tracking; manual fallback |

| Rate feed (optional) | Metal, purity, currency, unit, timestamp; stale-rate alarm and manual approval |

| Email/SMS | Template, recipient, event key; retry and delivery status |

| Media storage | Authorized uploads, type/size validation, CDN renditions |

| Internal API | Versioned JSON, schema validation, pagination, error codes and authorization |

Failure handling  Do not accept unverified payment or stale quotes. Queue provider outages and display actionable customer messages; never silently lose orders.

## 9. Release and validation

| Phase | Scope and exit gate |

| --- | --- |

| 1 Foundation | Architecture, identity, data, admin permissions; security tests pass |

| 2 Storefront | Catalogue, homepage motion, product details, CMS; accessibility and performance lab checks |

| 3 Commerce | Pricing, stock reservation, checkout and payments; concurrency and webhook tests |

| 4 Operations | Invoices, shipments, returns, reports, notifications; end-to-end reconciliation |

| 5 Launch | UAT, load/security tests, backup restore, legal/policy review and signed approval |

| Later | Optional virtual try-on, 3D, loyalty, ERP/POS and multi-store expansion |

Release gate  All Must requirements tested; no unresolved critical/high security or checkout defects; agreed performance targets demonstrated in staging; operational training and rollback tested.

Traceability  SR-01 through SR-14 map one-to-one to FR-01 through FR-14. NFR and SEC IDs are verified by quality and security tests. QA maintains evidence per ID, build, environment, result and defect. HOST-001 through HOST-015 map to matching FRS hosting acceptance checks.

Acceptance ownership  Business owner approves functional scope; QA confirms evidence; finance validates pricing and payment reconciliation; technical lead approves deployment readiness.

## 10. Open decisions and references

| Decision needed | Proposed default / owner |

| --- | --- |

| Brand and visual direction | Ivory, charcoal, muted gold; owner approves |

| Product and stock model | Serialized high-value items plus quantity SKUs; inventory lead |

| Rate and price lock | Manual approved rates; 10-minute quote proposal; finance |

| Tax, hallmark, policies | Configurable and reviewed for actual jurisdiction; compliance |

| Gateway and delivery | Hosted payment, insured carrier; business owner |

| Scale and budget | 200 sessions baseline; technical lead / owner |

| Assets and integrations | Retailer supplies licensed imagery and product data; owner |

### Reference guidance

Scroll-driven animation timelines, MDN
https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Scroll-driven_animations/Timelines

Motion accessibility, W3C
https://www.w3.org/WAI/WCAG22/Techniques/css/C39

Core Web Vitals, Google
https://web.dev/articles/vitals

BIS hallmarking FAQ
https://www.bis.gov.in/hallmarking-overview/hallmarking-faqs/hallmarking-faq/?lang=en

BIS jeweller guidance
https://www.bis.gov.in/hallmarking-jewellers/?lang=en

## 11. Technology baseline and revision history

Revision 1.0: initial functional baseline. Revision 1.1 (03 December 2026): selects GoDaddy Linux cPanel as the production environment, specifies the implementation stack and adds hosting verification. Existing SR/FR identifiers and scope remain unchanged. Hosting capability and third-party provider choices remain subject to verification and stakeholder sign-off.

| Layer | Selected implementation |

| --- | --- |

| Public storefront | Laravel Blade; React 19 + TypeScript interactive islands; Tailwind CSS 4; Vite build |

| Motion and media | GSAP + ScrollTrigger; CSS transitions; Swiper; Lucide React; Motion/Lenis optional only |

| Admin portal | React 19 SPA, TypeScript, PrimeReact, React Hook Form, Zod, TanStack Query, Recharts |

| Backend | PHP 8.4 preferred (8.3 minimum), Laravel 13, REST JSON API, Eloquent, policies |

| Identity | Laravel session authentication / Sanctum first-party SPA cookies; CSRF; staff MFA |

| Data and search | MySQL 8.x, InnoDB, decimal values, indexed search; full-text where supported |

| Jobs and files | Database queue/cache; bounded cron; local public media and private authorized files; SMTP |

| Integrations | Razorpay hosted checkout proposed; signed webhooks; insured shipping; optional rate API |

| Supporting packages | Dompdf for invoices; Intervention Image with GD; verify compatible package versions |

| Development / QA | Docker Desktop, Composer, Node.js/npm locally, GitHub, PHPUnit, Playwright TypeScript, Postman |

| Production | GoDaddy Linux cPanel, Apache, HTTPS; no mandatory Node runtime, Redis or Docker |

## 12. Hosting requirements

| ID | Mandatory requirement |

| --- | --- |

| HOST-001 | Deploy as one Laravel modular monolith on GoDaddy Linux cPanel. |

| HOST-002 | Use Laravel 13 and PHP 8.4 preferred; PHP 8.3 minimum. |

| HOST-003 | Use MySQL 8.x with InnoDB transactions and utf8mb4. |

| HOST-004 | Build React, TypeScript and CSS assets before upload; ship locked dependencies. |

| HOST-005 | No continuously running Node.js process in production. |

| HOST-006 | Docker Desktop is for development and testing only. |

| HOST-007 | Use cPanel cron and bounded database queue jobs with overlap protection. |

| HOST-008 | Use Apache rewrite rules for clean routes and HTTPS. |

| HOST-009 | Keep source, .env, logs, backups and private uploads outside public root. |

| HOST-010 | Require HTTPS, secure cookies, CSRF and authorized access. |

| HOST-011 | Support backup, restore and rollback with migration safety. |

| HOST-012 | No mandatory Redis, external search, object storage or persistent worker. |

| HOST-013 | Render indexable product/category metadata and content on server. |

| HOST-014 | Use GSAP/ScrollTrigger with static and reduced-motion fallbacks. |

| HOST-015 | Verify actual hosting limits, extensions and cron interval before build. |

## 13. Production architecture and deployment

Architecture: Browser → Apache/HTTPS → Laravel Blade and compiled React assets → Laravel services and REST API → MySQL. External calls use HTTPS to payment, rate, shipping and SMTP services.

Document root: point the domain to Laravel public/ where permitted. Otherwise place only public assets and a correctly configured entry point in public_html; keep the application, vendor, .env, logs and private files in a sibling directory. Never expose the project root.

Build: lock Composer and npm dependencies; run tests; compile assets with npm ci and npm run build; package production PHP dependencies with composer install --no-dev --optimize-autoloader on a compatible build environment.

Deploy: create database and least-privilege user; configure .env and APP_KEY securely; set APP_DEBUG=false; enable TLS; back up before migrations; run php artisan migrate --force with approved credentials, cache configuration and routes where compatible, then smoke test.

Scheduler: verify permitted cron interval and CLI PHP path. Run schedule:run and bounded queue processing (e.g. queue:work --stop-when-empty --max-time with a suitable timeout). Use locks, retries and failed-job alerts. Check reservation expiry synchronously in checkout, regardless of cron delay.

Storage: restrict writes to required directories; use authorized downloads for private certificates and returns media; verify symlink support or implement controlled alternatives. Rotate logs and monitor disk/inode quotas.

Rollback: preserve previous release, compatible schema and backups; use forward fixes for irreversible migrations. Do not overwrite live payment records during restoration without reconciliation.

## 14. Preflight and release checklist

The technical lead shall capture actual account settings and obtain approval before development is committed to the hosting plan. Proposed resource targets are planning estimates, not confirmed GoDaddy entitlements.

| Check | Evidence / release condition |

| --- | --- |

| Runtime | PHP web and CLI >= 8.3; prefer 8.4. Verify ctype, curl, DOM, fileinfo, filter, hash, mbstring, openssl, PCRE, PDO, session, tokenizer, XML, pdo_mysql and GD; other package extensions as needed. |

| Hosting resources | Record CPU, RAM, entry processes, I/O, disk/inodes, database connections, PHP memory and execution limits. Proposed 2 vCPU/2 GB minimum planning target; 4 vCPU/4–8 GB preferred; validate using load tests. |

| Access and automation | Verify SSH or supported deployment alternative, document-root configuration, rewrite rules, outbound HTTPS/SMTP, cron frequency and PHP CLI path. |

| Release evidence | Pass HOST-001–015; confirm original functional, security and performance gates; test backup restore, signed payment webhooks, failed jobs and customer checkout on actual staging. |

| Unresolved decisions | Exact GoDaddy plan, supported MySQL version, gateway approval, rate provider, tax rules, shipping, brand assets and traffic assumptions. Upgrade hosting if limits fail; do not silently weaken requirements. |

### Implementation references

Laravel 13 deployment: https://laravel.com/docs/13.x/deployment

GoDaddy supported components: https://www.godaddy.com/help/which-components-does-my-hosting-support-5614

GoDaddy PHP selection: https://www.godaddy.com/help/view-or-change-the-php-version-for-my-web-hosting-cpanel-16090

GoDaddy cron: https://www.godaddy.com/help/create-cron-jobs-16086

GSAP ScrollTrigger: https://gsap.com/docs/v3/Plugins/ScrollTrigger/
