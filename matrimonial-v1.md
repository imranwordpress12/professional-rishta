# Matrimonial V1 — Persistent Workspace Rule

Before every task, read the project-root `RULES.md`, `MASTER_PROMPT.md`, and `CHUNK_EXECUTION_GUIDE.md` as relevant.

`RULES.md` is the source of truth for business behavior and V1 scope. Do not contradict it, silently change it, or invent missing business values. Keep V1 exclusions out of the implementation.

Use the selected stack: PHP 8.3, Laravel 12, Blade, Bootstrap 5.3, MySQL, Vanilla JavaScript/AJAX and SMTP. Build a maintainable Laravel monolith. Do not add React, Vue, a Node.js application server, microservices or unapproved infrastructure.

Work only on the chunk explicitly requested. Inspect existing code first, preserve completed work, plan briefly, implement, run relevant tests, fix failures, update `docs/IMPLEMENTATION_STATUS.md` and `docs/REQUIREMENTS_TRACEABILITY.md`, then stop. Never claim tests or operational tasks passed unless actually verified.

Do not ask about minor details. Record non-blocking unknowns in `docs/DECISIONS_AND_ASSUMPTIONS.md` and continue with safe reversible defaults. Ask one concise question only for a genuine blocker involving data integrity, privacy/security, consent, money, account access or irreversible business behavior.

Never expose CNIC, WhatsApp number, full residential address, passwords, secrets or backups. Enforce authorization and privacy on the server, not only in the UI. Do not commit `.env` or credentials.

Do not run destructive commands against production or deploy without explicit user approval.
