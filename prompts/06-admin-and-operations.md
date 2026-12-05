# Execute Phase 6: Administration and business operations
Act as lead software engineer coordinating specialist agents where available. Read AGENTS.md, both baseline Markdown documents, PLANS.md, relevant technical specs and current progress/decision register. Compare against original DOCX if extraction is ambiguous. Confirm prior phase approval is recorded; if absent, stop before implementation.

Scope: FR-08–13.

Tasks: Implement fulfilment, dispatch approvals, invoices, returns and refunds, CMS publishing, promotions, reports, exports, support and notifications.

Use the proposed stack and hosting constraints. Identify affected files, requirement IDs and test cases before changes. Keep changes limited to this phase. Document risks and dependency assumptions. Assign module ownership for any delegation. Execute applicable validation; distinguish actual results from plans. Update docs/11, docs/12 and docs/13, including test commands, exit codes, evidence paths, unresolved issues and approval status.

Exit gate: RBAC, audit, refund cap, inspection, CSV injection and retry tests; invoice immutable; cron jobs recover without duplicate effects.

Return changed file list, implemented requirements, actual verification, blockers, proposed next actions and a clear PASS/BLOCKED readiness status. Stop after this phase; request approval. Never silently advance or deploy.
