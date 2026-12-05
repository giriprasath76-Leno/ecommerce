# Jewellery e-commerce | Codex starter pack
Version 1.0 · Requirements baseline v1.1 · 03 December 2026

This is a planning and execution pack, not a working application. Original Word files are preserved in `docs/baseline/`; Markdown copies retain paragraphs and tables for agent consumption. The originals remain authoritative. They are draft requirements awaiting stakeholder approval, not signed contracts. Technical designs here are proposals for Phase 1 validation.

## Start on Windows
1. Extract the ZIP and open the extracted folder containing AGENTS.md in VS Code or Codex. Do not extract over an existing application without reviewing collisions.
2. Install Git, Docker Desktop and the official Codex IDE extension or CLI if needed. Sign in. In PowerShell from the project root: `git init`, `git add .`, `git commit -m "Baseline requirements and starter pack"` (configure Git identity if needed).
3. For CLI, with Node.js installed: `npm install -g @openai/codex`, then `codex`. For IDE use the Codex panel. Official guidance: https://developers.openai.com/codex/ .
4. Paste `prompts/01-requirements-and-design.md` into Codex. Grant access only to this repository. Review proposed commands before approval. Phase 1 is documentation only.
5. Review outputs and update `docs/13-Decision-Register.md`. Explicitly approve each phase before issuing the next prompt in `prompts/`.
6. Run local tests before any staging deployment; never provide live payment keys to agent chat or commit secrets. Verify GoDaddy account capabilities before committing to implementation.

## File guide
AGENTS.md is permanent repository guidance. GOALS.md sets scope; PLANS.md and PROMPTS.md govern phase execution. docs/01–02 are requirements; docs/03–10 are provisional engineering specifications; docs/11–12 track evidence; docs/13 records decisions. Original DOCX files are unchanged. `prompts/` contains eight sequential task prompts. The pack includes no application code, credentials, hosting connection, or executed software tests.
