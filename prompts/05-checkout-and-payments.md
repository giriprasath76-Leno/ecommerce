# Execute Phase 5: Customer and e-commerce operations
Act as lead software engineer coordinating specialist agents where available. Read AGENTS.md, both baseline Markdown documents, PLANS.md, relevant technical specs and current progress/decision register. Compare against original DOCX if extraction is ambiguous. Confirm prior phase approval is recorded; if absent, stop before implementation.

Scope: FR-05, FR-06, FR-07, FR-08 reservation, FR-09 order foundation.

Tasks: Implement accounts, guest checkout, cart merge, wishlist, quote snapshots, postcode/shipping, atomic reservations, hosted gateway sandbox and signed idempotent webhooks.

Use the proposed stack and hosting constraints. Identify affected files, requirement IDs and test cases before changes. Keep changes limited to this phase. Document risks and dependency assumptions. Assign module ownership for any delegation. Execute applicable validation; distinguish actual results from plans. Update docs/11, docs/12 and docs/13, including test commands, exit codes, evidence paths, unresolved issues and approval status.

Exit gate: Race for last piece; expired quote reconfirmation; wrong amount/currency and invalid signature rejection; duplicate and late events; no real payment.

Return changed file list, implemented requirements, actual verification, blockers, proposed next actions and a clear PASS/BLOCKED readiness status. Stop after this phase; request approval. Never silently advance or deploy.
