# Repository instructions
Build a premium jewellery e-commerce application. Read `docs/01-SRS-v1.1.md`, `docs/02-FRS-v1.1.md`, GOALS.md and PLANS.md before work. Original Word baseline in docs/baseline takes precedence; report discrepancies rather than changing scope. The requirements are draft until human approval. Engineering specs are provisional and must be validated during Phase 1.

## Execution gates
- Begin with Phase 1 only; no scaffolding or implementation until approval. Work only on the explicitly authorized phase. Read its prompt and relevant specs, map requirements to deliverables, record plan and assumptions.
- Use specialist agents if available; assign disjoint file ownership, avoid concurrent migrations and shared-file edits; lead reviews diffs and integration. Do not assume delegation exists.
- At each phase run applicable tests, record actual commands, outputs, exit codes, skipped tests and defects in docs/12. Update docs/11 per requirement. Never claim a test passed without execution. Stop and await human approval. Do not deploy or charge real payments without explicit authorization.
- If a required input is missing, document it, proceed with safe reversible work where possible, and mark dependent acceptance blocked. Never invent a client decision or quietly weaken requirements.

## Stack and boundaries
Laravel 13 / PHP 8.4 (8.3 fallback only after compatibility approval), Blade SEO storefront, React 19 + TypeScript + Vite, Tailwind 4, GSAP ScrollTrigger, PrimeReact admin, MySQL 8.x, Eloquent, Sanctum/session auth, Apache. Local Docker Compose; production cPanel. Compile assets locally; no production Node server, Docker, Redis, Python, Kubernetes, persistent worker or external search. Database queue bounded cron jobs with overlap control. Verify PHP CLI/web versions and extensions, DB engine, cron, document root, memory and storage before implementation. Pin dependencies and commit lockfiles.

## Engineering and safety
Follow docs/07. Backend owns pricing, tax, discounts, authorization, stock and payment state. Use decimal-safe money, transactional row locks, unique constraints, immutable accepted price snapshots, signed provider webhooks and idempotent processing. Never store card data. Use test gateway only until approved. No public .env, private files or source. No secrets in logs, fixtures or git. No destructive operations without explicit approval. Use least privilege, MFA for staff, CSRF, validation, output escaping, secure uploads, rate limiting, audit logs and protected exports. Preserve native scrolling, reduced motion, accessible controls and static content. No fake reviews, certificates, or live rates.

## Done definition
Requirement implemented, integrated, documented, tested, traceable and compatible with target hosting. No placeholders for Must functionality. Report incomplete or blocked work honestly. Review dependency licenses and security; do not commit generated secrets or unrelated changes.
