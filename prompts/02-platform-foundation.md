# Execute Phase 2: Platform foundation
Act as lead software engineer coordinating specialist agents where available. Read AGENTS.md, both baseline Markdown documents, PLANS.md, relevant technical specs and current progress/decision register. Compare against original DOCX if extraction is ambiguous. Confirm prior phase approval is recorded; if absent, stop before implementation.

Scope: SEC-01, SEC-02, HOST-001–012, HOST-015; foundation for FR-05/12.

Tasks: Scaffold Laravel and Docker Compose, MySQL, Vite React TypeScript Tailwind and admin shell; migrations, auth, staff MFA, RBAC, CI and local test fixtures.

Use the proposed stack and hosting constraints. Identify affected files, requirement IDs and test cases before changes. Keep changes limited to this phase. Document risks and dependency assumptions. Assign module ownership for any delegation. Execute applicable validation; distinguish actual results from plans. Update docs/11, docs/12 and docs/13, including test commands, exit codes, evidence paths, unresolved issues and approval status.

Exit gate: Clean install and migration; login/logout, CSRF, authorization and MFA tests; production build without Node runtime; no secrets exposed.

Return changed file list, implemented requirements, actual verification, blockers, proposed next actions and a clear PASS/BLOCKED readiness status. Stop after this phase; request approval. Never silently advance or deploy.
