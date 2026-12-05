# Decision and risk register
All entries are pending confirmation; no stakeholder approval is implied. Phase 1 owns resolution.

| ID | Decision / risk | Proposed default | Owner |
|---|---|---|---|
| D01 | Actual cPanel plan and capabilities | Verify PHP, DB, cron, SSH, root and resources | Technical lead |
| D02 | Brand/assets/fonts/content | Ivory/gold concept; supplied authentic assets | Owner |
| D03 | Tax, invoicing, rounding, hallmark, privacy | Configurable; finance/legal sign-off | Finance/compliance |
| D04 | Rate provider, purity, update interval | Manual fallback; per-purity rates | Owner |
| D05 | Quote expiry and reservation | 10 min proposed; explicit reconfirm | Owner/tech |
| D06 | Payment provider/modes/refunds | Razorpay proposed, sandbox first | Finance |
| D07 | Shipping/insurance/high-value approval | Configurable postcode/approval | Operations |
| D08 | Returns/custom exclusions | Approved policy and legal review | Owner |
| D09 | Roles/MFA/access/retention | Least privilege, staff MFA | Owner/security |
| D10 | Traffic, capacity, backup RPO/RTO | Verify baseline and account; load test | Tech/owner |
| D11 | SMS/SMTP and marketing consent | SMTP first, optional SMS | Owner |
| D12 | FR-14 enhancement scope | Deferred | Owner |
| D13 | Dependency versions/licensing | Pin compatible versions after preflight | Tech |

Record decision, evidence, date, approver and affected IDs. Do not treat unresolved business rules as production defaults. Mark dependent gates blocked. Risks: shared-host throttling/cron delays, payment ambiguity, overselling, image-heavy performance, scope creep, unapproved statutory claims. Mitigate with preflight, idempotency, locking, performance budget and change control.

## Phase 1 review, 3 December 2026

The sponsor identified the requirements baseline as approved. The design and Phase 2 authorization remain pending. The defaults above are proposals for each accountable owner. Deliverables and verification gates are mapped in docs/11.

| ID | Evidence, owner action and dependent acceptance |
|---|---|
| D01 | Technical lead and hosting account owner to supply account plan, web/CLI PHP 8.4, actual MySQL 8.x, Apache root, cron, quotas and access evidence in docs/14. Shared cPanel documentation lists MariaDB 10.6. Blocks HOST-002/003/007/015 preflight and Phase 2. |
| D02 | Business owner to supply brand, approved imagery, content, sizes, catalogue and claims. Blocks content acceptance FR-01–03/11. |
| D03 | Finance/compliance to approve jurisdiction, tax order, rounding, invoice trigger/numbering, hallmark disclosures and retention. Blocks FR-03/04/06/09/10 and SEC-04. |
| D04 | Owner and finance to approve the rate source, freshness/fallback, purity, units, making charge and pricing modes. Blocks FR-04 and its checkout cases. |
| D05 | Business owner and technical lead to approve expiry, reconfirmation and reservation windows. Blocks policy acceptance FR-04/06–08. |
| D06 | Finance to select gateway, sandbox contract, methods, refund/reconciliation and PCI responsibilities. Blocks FR-07/10 and SEC-03. |
| D07 | Operations to supply shipping zones, carrier, insurance and approval thresholds. Blocks FR-06/08–10. |
| D08 | Owner and legal to approve eligibility, cancellation, collection and defect escalation. Blocks FR-09/10. |
| D09 | Owner/security to sign role matrix, MFA/recovery, revocation, privacy and export controls. Blocks FR-05/12 and SEC-02/04 acceptance. |
| D10 | Technical lead/owner to agree production profile and confirm availability, backup and monitoring capability. Blocks NFR-05–07 and HOST-011/015 acceptance. |
| D11 | Owner to approve contact flows, templates, channels and consent. Blocks FR-13 acceptance. |
| D12 | FR-14 remains deferred until separate authorization. |
| D13 | Technical lead to confirm compatible image/package versions, licenses and advisories after hosting evidence. Blocks dependency freeze. |
| D14 | Repository owner to identify the intended GitHub repository and authorize or supply the checkout. Git is installed and the current directory is outside a Git worktree. Blocks commit and GitHub workflow evidence. |

Design approval requested for A01–A06 and the phase plan. Implementation authorization requires separate confirmation after host preflight.

## Sponsor approval, 3 December 2026

Phase 1 design approved and Phase 2 start authorized in the project chat. D01 remains open. The account owner must provide account capability evidence or a target and authorized read-only access. No deployment authorization was granted.

## Local Phase 2 authorization

Sponsor authorized local Phase 2 work while D01 hosting verification is deferred. This records a local implementation exception only. D01 still gates GoDaddy compatibility and deployment. Adopt PHP 8.4.28, Laravel 13.45.0 and MySQL 8.4.13 in the locally tested configuration. The role model exposes admin.access with operator provisioning and session revocation. The business role matrix remains D09. D14 remains pending for the intended GitHub repository and remote workflow evidence.

## Phase 3 decisions

- The sponsor directed Phase 3 to start. Local Phase 2 acceptance is the entry basis. D01 remains pending before production compatibility approval.
- D02 remains open for customer-approved brand assets, actual product photography, editorial content, verified claims, real social profiles and policies. The displayed designs are generated preview assets.
- D15 is open for checkout account policy. Product browsing is public. Confirm explicitly before changing the approved guest-checkout requirement in SR-06 / FR-06. Phase 3 does not enter the checkout flow.
- D14 remains open for the intended Git worktree and GitHub remote. Source changes were made under disjoint file ownership in this workspace.

## Phase 4 authorization

The sponsor explicitly approved the Phase 3 storefront and authorized Phase 4. D03–D05 remain open for actual pricing and reservation policy. Local calculation scenarios use conspicuously synthetic fixtures. No production catalogue, rate or certification claims are authorized.

## Phase 4 local completion, 4 December 2026

Phase 4 local verification passed across PHPUnit (36 tests / 275 assertions including live MySQL stock contention), Pint (88 files), Vite/TypeScript production build, Composer/npm security audits, and Playwright cross-browser suites (44 passed, 0 failed). Open stakeholder gates before production remain unchanged: D01 (GoDaddy cPanel preflight), D02 (authentic brand/imagery/catalogue content), D03–D05 (finance tax/rounding, rate source, and quote expiry policy), D09 (final production role matrix), D14 (Git repository/remote), and D15 (checkout account policy for Phase 5). Phase 5 requires explicit sponsor authorization.

## Phase 5 local completion, 4 December 2026

The sponsor authorized continuing from Phase 4. Phase 5 implemented guest and registered checkout (preserving the baseline SR-06/FR-06 guest-checkout requirement pending any explicit change under D15), cart merge, wishlist, addresses, consent events, postcode shipping, immutable checkout quotes, atomic MySQL reservations, order foundation, hosted sandbox payment (`razorpay_sandbox`), and HMAC-SHA256 signed idempotent webhooks. Local verification passed (45 PHPUnit tests / 375 assertions, 123 Pint files, Vite build, 46 Playwright tests, 0 security advisories). D06 (actual gateway credentials/PCI), D07 (actual shipping carrier/insurance policy), D01–D05, D09, and D14 remain open production gates. Phase 6 requires explicit sponsor approval.

## Phase 6 local completion, 4 December 2026

The sponsor approved Phase 5 and authorized Phase 6. Implemented fulfilment, high-value dispatch approvals, custody events, immutable PDF invoices & credit notes, returns/inspection/quarantine, capped idempotent refunds, CMS sanitization/publish/rollback, promotions, reporting & formula-safe CSV exports, support tickets, and deduplicated transactional notifications with bounded cron dispatch. Local verification passed (49 PHPUnit tests / 454 assertions, 152 Pint files, Vite build, 47 Playwright tests, 0 security advisories). Open production decisions D01–D11, D14 and D15 remain tracked for stakeholder sign-off. Phase 7 requires explicit sponsor approval.

## Phase 7 local QA and security completion, 4 December 2026

The sponsor approved Phase 6 and authorized Phase 7. Local QA and security regression passed with zero critical or high defects (52 PHPUnit tests / 491 assertions including 3 live MySQL concurrency races and cron-outage recovery, 49 Playwright tests with 0 WCAG 2.2 AA violations across 8 routes, 154 Pint files, all local mobile lab performance & API latency budgets met, 0 Composer/npm advisories, permissive production licenses verified). Production/staging launch remains explicitly blocked on D01 (GoDaddy cPanel capability preflight and credentials), D02–D11 (authentic assets, finance/tax/rate/gateway/carrier/return/role/notification approvals), D14 (Git remote), and stakeholder UAT sign-off. Phase 8 requires separate explicit authorization.
