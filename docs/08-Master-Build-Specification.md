# Master build specification
Use AGENTS.md and PLANS.md as execution authority, SRS/FRS as scope. Suggested repo: app/Domain modules, app/Http, resources/views/storefront, resources/js/storefront and admin, database/migrations, routes, tests/Unit, tests/Feature, tests/e2e, docs, docker and .github/workflows. Phase 2 creates actual scaffolding, Docker Compose, env example, build scripts and CI after approval.

## Critical flows
Pricing: select variant → server reads approved rate and price mode → computes breakdown → applies approved discount/tax/shipping → immutable quote with expiry → customer accepts. Fixed-price bypasses rate formula. Reprice expired quotes only with explicit consent.
Checkout: validate quote, owner, postcode, stock → atomic reservation and pending order → create gateway intent outside lock → browser hosted checkout → verified webhook/capture reconciliation → commit once or late-payment exception → invoice and notification jobs. Browser redirect never proves payment.
Fulfilment: paid order → allocation → approval where high value → insured dispatch with tracking/custody → delivered. Return: eligibility → inspection/serial match → approved refund within captured balance → restock only if sellable. Separate order/payment/shipment states; prohibit invalid transitions.
CMS: draft → authorized preview → publish → rollback to prior version; sanitize HTML and media. Reporting: enforce permissions, date bounds, safe exports and audit.

## Agent roles
Lead owns requirement decisions and integration. Architect owns design/ADR; frontend owns Blade/React components; motion specialist owns GSAP scenes; backend owns services/API; data specialist owns schema/migrations; QA owns independent tests; DevOps owns local build/cPanel. Parallelize only independent work; lead reviews every merge. Role labels are not a guarantee of available subagents.

## Release gate
Use phase prompts sequentially. Trace all Must requirements to code/tests; defer FR-14. Validate actual host and stakeholder policies. No production deployment until separate human authorization. See docs/09 and docs/10.
