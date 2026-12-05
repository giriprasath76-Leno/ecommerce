# Execute Phase 7: Integration, security and quality assurance
Act as lead software engineer coordinating specialist agents where available. Read AGENTS.md, both baseline Markdown documents, PLANS.md, relevant technical specs and current progress/decision register. Compare against original DOCX if extraction is ambiguous. Confirm prior phase approval is recorded; if absent, stop before implementation.

Scope: All Must SR/FR/NFR/SEC/HOST.

Tasks: Run full regression and security review, concurrency tests, accessibility, browser and mobile tests, performance and cron outage recovery; obtain UAT evidence.

Use the proposed stack and hosting constraints. Identify affected files, requirement IDs and test cases before changes. Keep changes limited to this phase. Document risks and dependency assumptions. Assign module ownership for any delegation. Execute applicable validation; distinguish actual results from plans. Update docs/11, docs/12 and docs/13, including test commands, exit codes, evidence paths, unresolved issues and approval status.

Exit gate: All Must checks evidenced; no critical/high security or checkout defects; remaining risks accepted; staging release candidate approved.

Return changed file list, implemented requirements, actual verification, blockers, proposed next actions and a clear PASS/BLOCKED readiness status. Stop after this phase; request approval. Never silently advance or deploy.
