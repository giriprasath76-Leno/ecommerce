REQUIREMENTS BASELINE  •  03 DECEMBER 2026

# Functional Requirements Specification

Screen behaviour, business rules, workflows and acceptance scenarios

Premium scroll-animated storefront + jewellery commerce operations

Version 1.1 | Proposed for stakeholder review | Brand: to be confirmed

### Document control

Owner: Jewellery retailer / project sponsor
Approval: Business owner, technical lead, QA lead and finance/compliance representative
Status: Draft, not signed off. All “shall” statements are proposed baseline requirements.

### Planning assumptions

India-first, INR, single retailer with online sales and optional physical store; responsive web application; English initially. Gold, silver, diamond and other jewellery are supported through configurable product types. Actual brand, jurisdiction, rates, tax rules, payment provider, shipment limits and policies require approval.

### Contents

2 Storefront motion storyboard • 3–9 Functional modules (FR-01 to FR-14) • 10 Pricing and states • 11 Screen inventory and UAT • 12 Decisions and references • 13–16 Implementation and hosting acceptance

## 2. Scroll-animated storefront storyboard

Design intent  Luxury editorial storefront with restrained motion, rich product photography, generous spacing and visible shopping actions. Proposed palette: ivory #FAF7F0, charcoal #202523 and muted gold #A88751.

| Scene | Scroll interaction and customer action |

| --- | --- |

| 01 Hero | Full-width product image; subtle scale/reveal; headline and Shop Collection visible immediately. |

| 02 Categories | Staggered cards for rings, necklaces, earrings and bangles; tap opens category. |

| 03 Signature collection | Desktop sticky image with text chapters; mobile stacked panels; each chapter links to collection. |

| 04 Featured pieces | Editorial grid or desktop bento layout; hover/tap secondary image; accessible product links. |

| 05 Craft story | Layered image/parallax on desktop; static fallback; link to craftsmanship page. |

| 06 Bridal / occasion | Optional short muted video with poster and playback control; shop by occasion. |

| 07 Trust and service | Hallmark information where applicable, shipping/returns links and appointment CTA. |

| 08 Footer | Contact, policies, account, newsletter opt-in and social links. |

Motion contract  GSAP and ScrollTrigger are the primary animation engine; CSS transitions and static fallbacks preserve content. No scroll hijacking, required loaders, inaccessible pinned text or essential hover-only actions.

Mobile contract  Disable expensive parallax and extended pinning on small or low-capability devices. Respect OS reduced-motion and offer site motion toggle. Checkout remains largely static.

## 3. Functional module specifications

### FR-01 | Storefront and scroll storytelling

Trace / priority  SR-01 / Must

Actors  Visitor; content editor

Preconditions  Published homepage and approved media

Normal flow  Open homepage; render hero and navigation immediately; reveal collections and craft narrative as user scrolls; follow a collection or product CTA.

Rules and exceptions  Native scroll remains usable; no forced scroll or mandatory animation. Reduced-motion and unsupported-browser paths show all content statically.

Acceptance  At 360px and 1440px widths, all links work, content is readable without motion, and no horizontal overflow occurs.

### FR-02 | Catalogue and discovery

Trace / priority  SR-02 / Must

Actors  Visitor; catalogue manager

Preconditions  Published products, categories and variants

Normal flow  Browse collections; search by keyword/SKU; filter by metal, purity, price, occasion, size and availability; sort; paginate; open item.

Rules and exceptions  Combine filters consistently; empty results offer reset; hide unpublished items; preserve filters in URL and back navigation.

Acceptance  Search for a known SKU; combine filters; verify results and back navigation against seeded catalogue.

## 4. Functional module specifications

### FR-03 | Product detail and media

Trace / priority  SR-03 / Must

Actors  Visitor; customer

Preconditions  Active SKU and media

Normal flow  Show image gallery, zoom, optional video, specifications, size guide, gross/net weight, stones, purity, price breakdown, delivery estimate and applicable certificate information; select variant.

Rules and exceptions  Unavailable variants cannot be ordered; image alt text required; no invented certification; distinguish estimated from actual weight.

Acceptance  Switch ring size and verify SKU, price, availability and photos update together; test out-of-stock and missing media.

### FR-04 | Metal rates and quotation

Trace / priority  SR-04 / Must

Actors  Pricing manager; customer

Preconditions  Approved effective rate and pricing rules

Normal flow  Maintain rate by metal/purity/unit; compute server-side quote from net weight, stone value, making and other configured charges; apply eligible discounts and tax; display expiry.

Rules and exceptions  Use decimal arithmetic; do not double-adjust purity; expired quotes require explicit reconfirmation; rate changes never alter paid orders.

Acceptance  Change rate during checkout; expired quote is blocked; approved refreshed quote matches invoice and audit history.

## 5. Functional module specifications

### FR-05 | Identity and wishlist

Trace / priority  SR-05 / Must

Actors  Visitor; customer

Preconditions  Valid contact or guest session

Normal flow  Register/login, verify contact, reset password, manage address and consent; save wishlist; merge guest cart on login.

Rules and exceptions  Rate-limit verification; generic auth failures; customer may access only own data; duplicate wishlist items merge.

Acceptance  Try accessing another customer order; expect denial; login merges cart without losing valid items.

### FR-06 | Cart and checkout

Trace / priority  SR-06 / Must

Actors  Customer; guest

Preconditions  Available SKU and valid price quote

Normal flow  Add/update/remove items; check serviceable postcode; select address, shipping, coupon and payment; review full total; place order.

Rules and exceptions  Revalidate stock, coupon, rate, address and tax server-side; reserve stock atomically; show changes before payment; guest checkout supported.

Acceptance  Two customers attempt last unit; only one reservation succeeds; invalid coupon and unserviceable postcode block relevant step.

## 6. Functional module specifications

### FR-07 | Payments and reconciliation

Trace / priority  SR-07 / Must

Actors  Customer; finance staff

Preconditions  Order and unexpired reservation

Normal flow  Create hosted gateway session; accept configured payment methods; verify signed webhook; match amount/currency/order; confirm payment; reconcile settlements and refunds.

Rules and exceptions  Never store card PAN/CVV; idempotent events; browser redirect is not proof; late payment after reservation expiry enters manual exception queue.

Acceptance  Replay payment webhook twice; one payment and one stock commitment only; tampered event rejected; late payment flagged.

### FR-08 | Inventory and fulfilment

Trace / priority  SR-08 / Must

Actors  Inventory staff; fulfilment staff

Preconditions  Stock item or serialized piece

Normal flow  Receive and adjust stock with reason; link piece identifier and applicable hallmark/certificate; allocate order; pack; dispatch insured shipment; track delivery.

Rules and exceptions  No negative available stock; distinguish reserved, sold, damaged and returned; high-value dispatch requires configured approval and custody record.

Acceptance  Reserve last piece; cancel before payment and verify release; dispatch records carrier, tracking and allocated piece.

## 7. Functional module specifications

### FR-09 | Orders and invoicing

Trace / priority  SR-09 / Must

Actors  Customer; order staff; finance staff

Preconditions  Order with price snapshot

Normal flow  View history and status; generate invoice after applicable business trigger; send confirmations; track shipment; record cancellation.

Rules and exceptions  Order, payment and shipment states separate; invoice immutable except approved credit/revision workflow; expose only authorized orders.

Acceptance  Paid order produces one correct invoice; rate update does not change it; invalid state transition rejected.

### FR-10 | Returns and refunds

Trace / priority  SR-10 / Must

Actors  Customer; support; finance

Preconditions  Eligible delivered order or approved exception

Normal flow  Submit reason and photos; evaluate policy; approve/reject; arrange collection; inspect item and identifier; initiate refund; issue credit record where needed.

Rules and exceptions  Customized or engraved exclusions configurable subject to applicable law; defective goods escalation; refund cannot exceed captured amount; restock only after inspection.

Acceptance  Submit duplicate refund request; no duplicate payout; damaged return held outside sellable stock.

## 8. Functional module specifications

### FR-11 | CMS and promotions

Trace / priority  SR-11 / Must

Actors  Content editor; marketing manager

Preconditions  Authorized staff session

Normal flow  Manage banners, collection sections, stories, media, policies, SEO and promo codes; preview desktop/mobile; publish or roll back.

Rules and exceptions  Draft/published separation; sanitized content; role-gated publication; promo eligibility and stacking rules enforced server-side.

Acceptance  Publish a draft hero with static fallback; restore prior version; invalid discount cannot be applied.

### FR-12 | Administration and reporting

Trace / priority  SR-12 / Must

Actors  Owner; managers; auditor

Preconditions  Staff account with permissions

Normal flow  Manage roles, products, rates, orders, customers and configuration; view sales, stock, refunds and payment reconciliation; export authorized CSV.

Rules and exceptions  Least privilege; MFA for privileged roles; record actor, time and before/after for sensitive changes; neutralize CSV formula injection.

Acceptance  Content editor cannot change rates or export customer data; audit log identifies approving actor.

## 9. Functional module specifications

### FR-13 | Support and notifications

Trace / priority  SR-13 / Must

Actors  Customer; support staff

Preconditions  Order/contact data and templates

Normal flow  Submit inquiry; request callback or appointment; route ticket; send transactional email/SMS as configured; track delivery attempts.

Rules and exceptions  Mask personal data; marketing opt-in separate; retries deduplicated; notification failure does not reverse order.

Acceptance  Simulate notification outage; order remains valid and retry is visible to staff.

### FR-14 | Personalisation and advanced experiences

Trace / priority  SR-14 / Post-launch optional

Actors  Customer; marketing manager

Preconditions  Approved optional feature and assets

Normal flow  Offer engraving or custom enquiry, 360-degree viewer, optional virtual try-on and curated recommendations.

Rules and exceptions  Post-launch only; customer confirms personalization; camera access opt-in; do not retain camera images by default; static media fallback.

Acceptance  Deny camera access and continue shopping; validate engraving preview and explicit approval before custom order.

## 10. Pricing and transaction state rules

Price formula  For fixed-price SKUs use the approved variant price instead of rate-based calculation. Metal value = net metal weight × approved rate per gram for selected purity. Subtotal = metal value + stone value + making charges + approved other charges. Apply eligible discount, shipping and applicable tax according to configured tax treatment. Final payable is calculated server-side.

Example (illustrative only)  5 g × INR 8,000/g = INR 40,000; making charge 10% = INR 4,000; stones INR 2,000; other charges INR 100; subtotal INR 46,100. Tax and delivery are additional or included according to approved rules. No actual market rate or statutory tax is implied.

Quote lifecycle  Draft → valid → accepted or expired. Proposed 10-minute expiry; payment creation requires valid quote and reservation. After expiry, reprice with explicit customer consent. Do not automatically capture a higher amount.

| State domain | Allowed progression |

| --- | --- |

| Order | Pending payment → confirmed → processing → shipped → delivered; eligible cancellation or return branch |

| Payment | Initiated → pending → captured or failed; captured → partial/full refund; exception for mismatch |

| Stock | Available → reserved → sold; reserved → available on expiry/cancellation; return → inspection → available or quarantine |

| Return | Requested → reviewed → approved/rejected → received → inspected → refund approved → closed |

Concurrency  Reserve stock before payment, commit once on verified capture, release on expiry; late capture requires reconciliation/refund or controlled reallocation. Duplicate callbacks must be harmless.

## 11. Screen inventory and UAT

| Area | Required screens |

| --- | --- |

| Public | Home, collections, search/results, product detail, size guide, craft/about, policies, contact |

| Customer | Login/register/reset, wishlist, cart, checkout, payment result, order history/detail, tracking, return request, profile/addresses |

| Admin | Dashboard, product/variant/media editor, category manager, rate history, stock ledger, orders, shipments, returns, refund queue, payments, CMS preview, promotions, roles, audit and reports |

### Cross-module acceptance scenarios

| Test | Expected outcome |

| --- | --- |

| UAT-01 | Reduced motion: homepage still exposes every category and CTA. |

| UAT-02 | Buy serialized gold item: correct piece, net weight, purity and applicable invoice fields. |

| UAT-03 | Rate changes before payment: user confirms new quote; old order snapshot preserved. |

| UAT-04 | Two buyers, last SKU: only one successful reservation. |

| UAT-05 | Duplicate or invalid webhook: no double order or stock mutation. |

| UAT-06 | Return inspection and refund: correct stock disposition and reconciliation. |

| UAT-07 | Unauthorized staff/customer access: denied and auditable. |

| UAT-08 | Mobile checkout on slow network: recover from interruption without duplicate payment. |

Evidence  Record build, test data, device/browser, steps, expected/actual result, screenshots or logs and defect ID. Business owner signs off each Must module.

## 12. Decisions and references

Approval needed  Confirm brand and assets, actual catalogue categories, size/weight rules, price modes, making charge and discount policies, quote expiry, tax and invoice rules, hallmark disclosure, shipping insurance, payment modes, return eligibility and staff roles.

Content delivery  Retailer must provide approved product images, certificate data where applicable, descriptions, policies and contact details. No invented reviews, ratings or authenticity claims.

Scope boundary  360-degree assets, AR, recommendations and engraving automation are optional enhancements. Initial release focuses on a reliable buying journey and premium motion without unnecessary complexity.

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

## 13. Technology baseline and revision history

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

## 14. Hosting acceptance scenarios

| ID | Acceptance check |

| --- | --- |

| HOST-001 | Install release on target staging account; smoke test public and admin routes. |

| HOST-002 | Verify web and CLI PHP versions and composer check-platform-reqs. |

| HOST-003 | Run migrations and concurrent last-item reservation test. |

| HOST-004 | Deploy built assets and verify manifest, cache busting and no missing files. |

| HOST-005 | Stop local build tooling; verify all deployed features still operate. |

| HOST-006 | Deploy without containers or root access. |

| HOST-007 | Verify scheduled expiry, notification retry and reconciliation; simulate missed run. |

| HOST-008 | Refresh nested routes; verify redirects and webhook POST routing. |

| HOST-009 | Attempt direct HTTP access; expect denial or not found. |

| HOST-010 | Verify TLS and session controls; test access to another customer order. |

| HOST-011 | Restore a staging backup; verify paid orders and inventory integrity. |

| HOST-012 | Run core flows with MySQL, local storage and cron alone. |

| HOST-013 | Inspect raw HTML with JavaScript disabled; check canonical and structured data. |

| HOST-014 | Test desktop, mobile, keyboard, reduced motion and JS-disabled core content. |

| HOST-015 | Record plan, PHP modules, database version, quotas and staging load test. |

## 15. Functional implementation rules

FR-01–03 / HOST-013–014: Blade renders catalogue and product content; GSAP enhances scrolling; React handles galleries and interactive filters. Keep links, text, prices and shopping actions accessible without animation.

FR-04–06 / HOST-003,007: Laravel calculates quotes, tax and discounts using decimal values. MySQL locks inventory during reservation; expiry is checked on every checkout request, not just cron. Return a clear refresh message on expired quotes.

FR-07–10 / HOST-003,007,010: Razorpay is the proposed provider. Verify signatures and captured amount on the server; process duplicate webhooks idempotently. Database jobs handle reconciliation, invoice generation, retries and stock release. Late payments enter a manual exception flow.

FR-11–12 / HOST-004,009: React admin SPA uses authenticated same-origin requests; Laravel enforces permissions and sanitizes CMS content. Private uploads and exports require authorization. Admin charts use Recharts; CSV export is server-generated.

FR-13 / HOST-007: SMTP notification jobs use retry limits, unique event keys and failure logs. Admin can view failures and retry authorized operations; order status remains independent of email delivery.

FR-14 / HOST-005,012,014: 360-degree, AR and personalization remain deferred; any future enhancement must retain static media and shared-host compatibility or undergo scope review.

Operational acceptance: test payment callbacks during a cron outage; confirm expiry enforcement, safe retry and recovery without duplicate charges or negative stock. Confirm administrator sees job failures and audit entries.

## 16. Preflight and release checklist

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
