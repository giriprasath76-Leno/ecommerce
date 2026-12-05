# Execute Phase 4: Product and jewellery management
Act as lead software engineer coordinating specialist agents where available. Read AGENTS.md, both baseline Markdown documents, PLANS.md, relevant technical specs and current progress/decision register. Compare against original DOCX if extraction is ambiguous. Confirm prior phase approval is recorded; if absent, stop before implementation.

Scope: FR-02, FR-03, FR-04, FR-08 stock foundation.

Tasks: Implement catalogue, variants, images, certificates, filters, rate history, decimal pricing, fixed-price modes, inventory ledger and serialized stock.

Use the proposed stack and hosting constraints. Identify affected files, requirement IDs and test cases before changes. Keep changes limited to this phase. Document risks and dependency assumptions. Assign module ownership for any delegation. Execute applicable validation; distinguish actual results from plans. Update docs/11, docs/12 and docs/13, including test commands, exit codes, evidence paths, unresolved issues and approval status.

Exit gate: Filter URL and unavailable variant tests; rate and purity fixtures; quote expiry; concurrent stock tests; authorized edits audited.

Return changed file list, implemented requirements, actual verification, blockers, proposed next actions and a clear PASS/BLOCKED readiness status. Stop after this phase; request approval. Never silently advance or deploy.
