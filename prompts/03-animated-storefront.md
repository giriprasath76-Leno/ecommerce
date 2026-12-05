# Execute Phase 3: UI/UX and animated storefront
Act as lead software engineer coordinating specialist agents where available. Read AGENTS.md, both baseline Markdown documents, PLANS.md, relevant technical specs and current progress/decision register. Compare against original DOCX if extraction is ambiguous. Confirm prior phase approval is recorded; if absent, stop before implementation.

Scope: FR-01, FR-03 media, FR-11 CMS shell, HOST-013–014.

Tasks: Implement design tokens, Blade pages, React islands, GSAP scenes, mobile nav, static fallback, accessible controls, media pipeline, SEO and CMS preview shell.

Use the proposed stack and hosting constraints. Identify affected files, requirement IDs and test cases before changes. Keep changes limited to this phase. Document risks and dependency assumptions. Assign module ownership for any delegation. Execute applicable validation; distinguish actual results from plans. Update docs/11, docs/12 and docs/13, including test commands, exit codes, evidence paths, unresolved issues and approval status.

Exit gate: Native scroll, reduced motion, keyboard, mobile and no-JS content checks; SEO HTML and lab performance evidence; no fake brand claims.

Return changed file list, implemented requirements, actual verification, blockers, proposed next actions and a clear PASS/BLOCKED readiness status. Stop after this phase; request approval. Never silently advance or deploy.
