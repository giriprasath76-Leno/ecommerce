# Execute Phase 1: Requirement analysis and technical design
Act as lead software engineer coordinating specialist agents where available. Read AGENTS.md, both baseline Markdown documents, PLANS.md, relevant technical specs and current progress/decision register. Compare against original DOCX if extraction is ambiguous. This is the initial planning task; do not create application code.

Scope: All SR/FR/NFR/SEC/HOST.

Tasks: Review source requirements; reconcile discrepancies; validate every provisional spec; produce architecture decisions, complete ERD, OpenAPI contracts, threat model, full traceability and hosting preflight evidence. No application code.

Use the proposed stack and hosting constraints. Identify affected files, requirement IDs and test cases before changes. Keep changes limited to this phase. Document risks and dependency assumptions. Assign module ownership for any delegation. Execute applicable validation; distinguish actual results from plans. Update docs/11, docs/12 and docs/13, including test commands, exit codes, evidence paths, unresolved issues and approval status.

Exit gate: All requirements mapped; open decisions assigned; hosting capabilities evidenced or explicitly blocked; stakeholder approves design and phase plan.

Return changed file list, implemented requirements, actual verification, blockers, proposed next actions and a clear PASS/BLOCKED readiness status. Stop after this phase; request approval. Never silently advance or deploy.
