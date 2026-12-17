# CHUNK_EXECUTION_GUIDE.md
# Antigravity Execution Order

Use the chunks below in order. These are deliberately grouped to minimize back-and-forth while keeping each implementation pass reviewable.

## Before starting

1. Create/open the project workspace.
2. Place `MASTER_PROMPT.md`, `RULES.md`, and this file in the root.
3. Start Antigravity in the project workspace.
4. Submit the **BOOTSTRAP PROMPT** below.
5. Review the resulting plan and documentation.
6. Submit Chunk 1, then Chunk 2, etc. Do not paste all chunks at once.

---

## BOOTSTRAP PROMPT — Project inspection and implementation plan

Read `MASTER_PROMPT.md`, `RULES.md`, and `CHUNK_EXECUTION_GUIDE.md` completely. Inspect the entire current workspace before changing anything.

Do not implement application features yet.

Create/update:
- `docs/REQUIREMENTS_TRACEABILITY.md`
- `docs/DECISIONS_AND_ASSUMPTIONS.md`
- `docs/IMPLEMENTATION_STATUS.md`
- `docs/TEST_PLAN.md`
- `docs/ARCHITECTURE.md`
- `docs/DATABASE_DESIGN.md`

Map every V1 rule to a requirement ID and proposed module/table/test. Identify genuine conflicts and blockers only. Do not ask about details already settled in RULES.md. Do not invent missing prices, quotas, option lists, branding, contact details or credentials.

Propose the smallest maintainable Laravel 12 monolith architecture. Include a proposed database ERD in Mermaid and a migration order. Identify the Laravel 12 lifecycle warning from MASTER_PROMPT.md. Then stop and report the plan for review. Do not start Chunk 1 until the user submits it.

---

## CHUNK 1 — Foundation, authentication, Admin, registration and profiles

Read all project rules and current implementation status again. Implement the application foundation and the complete identity/profile foundation.

### Scope
- Laravel 12 project configuration and clean project structure.
- MySQL connection via environment variables.
- Bootstrap 5.3 asset integration using a reliable pinned/local or documented CDN approach; do not add a Node application runtime.
- Shared public, authentication, user-dashboard and Admin layouts.
- Responsive navigation, footer, alerts, validation components and reusable UI patterns.
- Single Admin authentication and protected Admin area.
- User registration with all supplied profile fields.
- Sequential, never-reused registration numbers `PR1`, `PR2`, etc.
- Unique CNIC and email constraints and server-side validation.
- Separate password, secure hashing, login by registration number + password.
- Forgot/reset password by email with expiry and single-use token.
- Registration pending approval; no dashboard access before approval.
- Admin user management for view/create/approve/reject/restore/suspend/reactivate/status update/soft-delete.
- Mandatory package assignment as part of approval (package model may be scaffolded in this chunk; full package management is Chunk 2 or 3).
- Admin approval/rejection emails through SMTP configuration.
- User profile, family details, partner preferences and profile editing.
- DOB-based age calculation; never publicly expose DOB.
- Optional one-image profile photo upload, JPG/JPEG/PNG, maximum 2 MB, replace/remove, default placeholder.
- City and caste/community reference tables and Admin CRUD; do not invent production values.
- Privacy rules for CNIC, WhatsApp and complete address.
- Authorization policies and feature tests.

### Required technical safeguards
- Registration number allocation must be concurrency-safe and never reuse a number. Do not calculate `MAX(id)+1` without locking/transaction protection. Use a dedicated sequence/counter table or another robust transactional strategy.
- Database unique indexes must enforce CNIC/email/registration number uniqueness.
- Validate uploads by MIME, extension and size; store outside public executable paths; use Laravel storage.
- Never trust a user ID from a form for profile updates; derive owner from authenticated user.
- Enforce all privacy rules on server responses, not only in Blade.
- Add factories/seeders for local demo only. Clearly label sample Admin credentials and force secure setup; never seed a production default password.

### Completion checks
- Fresh migrations succeed.
- Registration, duplicate CNIC/email, login, pending access denial, approval, rejection, restoration, password reset, profile update and photo upload/remove tests pass.
- Confirm registration number sequence does not reuse a number after rejection.
- Confirm sensitive fields are absent from public profile/search payloads.
- Update traceability, status and test documents.
- Stop after reporting completion. Do not begin Chunk 2.

---

## CHUNK 2 — Packages, subscription lifecycle, search, Wishlist, requests and connections

Read the rules and inspect existing code. Implement the complete user discovery and relationship workflow.

### Scope
- Four package records: Basic, Royal, Premium, Personalized.
- Public package page with fixed order, all features, PKR price, image, profile-view limit and request limit.
- Admin package editor for name, description, displayed features, image, price and daily limits.
- No package deactivation or reordering.
- Public package-specific WhatsApp contact link with prefilled package name message.
- Admin assignment/change/renewal of package.
- Calendar-month expiry cycle, expiry at 12:00 AM PKT on expiry date, reactivation and package-change behavior.
- Expiry reminders at 3 days before and on expiry date; reactivation email.
- Dashboard package details and usage counters.
- Daily unique profile view tracking and daily request usage tracking.
- Reset daily quotas at midnight PKT; immediate reset on package change/reactivation.
- Quota warning toast only if threshold is defined; otherwise show limit-reached message.
- Search filters: city, age, salary band min/max, caste/community; AND combination; optional filters; 10 per page; retain filters; reset to page 1 after filter changes; newest completed profiles first.
- Opposite-gender-only search.
- Wishlist private, no limit consumption, no notification.
- Connection request send, recipient accept/reject, sender pending cancellation, no repeat request, no auto-expiry.
- Accepted connection permanent for users; Admin removal only.
- WhatsApp visibility only while valid accepted connection and both accounts eligible; never reveal full address.
- Suspension temporarily hides WhatsApp; restoration restores visibility.
- Admin removal permanently revokes WhatsApp, notifies both users, blocks future requests to same person.
- Dashboard notifications for request lifecycle and connection removal.

### Critical implementation rules
- Use database transactions for request creation, quota consumption and state changes.
- Prevent duplicate requests with database constraints plus application checks.
- Prevent race conditions when quota is nearly exhausted: lock relevant usage row/transaction.
- Track unique profile views by viewer + viewed profile + PKT date with a unique constraint.
- Store subscription start/expiry timestamps/dates with explicit timezone semantics. Test month-end dates and leap years.
- Do not let expired/suspended/inactive users bypass restrictions by direct URL.
- Apply opposite-gender restriction on server-side queries and full-profile access.
- Never return WhatsApp number in any response unless the connection visibility policy passes.
- Salary band comparisons must be consistent; document the inclusive/exclusive boundary convention in code and tests without changing the user's selected min/max band workflow.

### Completion checks
- Tests for each package lifecycle, date boundary, midnight reset, quota consumption, repeated view, quota exhaustion, search filters, pagination, wishlist, request send/accept/reject/cancel, repeat prevention, connection removal and suspension/restore.
- Test PKT midnight boundaries independent of server timezone.
- Verify package change/reactivation resets usage immediately.
- Verify rejected/cancelled requests still prevent another request to same person.
- Update docs and stop. Do not begin Chunk 3.

---

## CHUNK 3 — Admin content, public pages, queries, reviews and Success Stories

Read the rules and inspect current code. Implement the remaining V1 public/admin content and user communication features.

### Scope
- Public Home, About Us, Services, Packages and Contact Us pages, plus Login.
- Home page content fixed in code/config; no Admin editor.
- About Us text/images fixed; no Admin editor.
- UGC videos on Home/About fixed; no Admin video management.
- Services CRUD for Admin: name, short description, detailed description, one image; replace image; Admin-controlled display order; public display.
- Contact Us page publicly viewable.
- Login required to submit Contact Us/Chat query.
- Same conversation thread between user and Admin; full history visible to both; Admin replies in Admin Panel; user sees replies in dashboard.
- No Open/Replied/Closed query status management.
- Reviews: accepted connection required; one review per user/profile permanently; 1–5 mandatory stars, optional comment; publish immediately; edit own; delete own but cannot resubmit; Admin search/view/remove; removal notification; retain removed audit record; reviews remain after connection removal.
- Success Stories: submit title, description, couple names, optional photo; Pending until Admin approves; consent confirmation popup; user edits only while pending; Admin permanently rejects with notification; published story edits require Admin; Admin can permanently delete story and media with confirmation.
- Dashboard notifications for relevant events.
- Admin dashboard summary for relevant modules.

### Critical implementation rules
- Use authorization policies for query thread access, review ownership, story ownership and Admin moderation.
- Prevent review resubmission after deletion using a durable record/tombstone or equivalent unique invariant; do not simply hard-delete the row and permit resubmission.
- Review eligibility requires accepted request history; later Admin connection removal does not invalidate an existing review.
- Success Story publication requires explicit Admin confirmation that both members consented.
- Permanent story deletion must remove associated media safely and transactionally as far as practical; record a minimal audit event if required for Admin accountability, but do not leave a public story record.
- Uploaded images must be validated and stored safely.
- Query replies must append to the same conversation, not create a new conversation.
- Do not add query status controls.
- Do not add public unauthenticated enquiry submission.

### Completion checks
- Tests for service CRUD/order/image, public fixed-content behavior, query login requirement/thread access/replies, review eligibility/one-review/edit/delete/no-resubmit/Admin removal, Success Story pending/edit/publish/reject/delete/consent confirmation.
- Verify public pages expose no private profile fields.
- Update docs and stop. Do not begin Chunk 4.

---

## CHUNK 4 — Security audit, complete regression, backup, deployment and handover

Read all rules and inspect all modules. Do not add new product features. Harden, test and prepare the V1 application for deployment.

### Scope
- Full regression test suite across all V1 modules.
- Security review: authentication, authorization, IDOR, CSRF, XSS, SQL injection, mass assignment, file upload, rate limiting, session handling, sensitive data exposure and brute-force protection.
- Database indexes, foreign keys, unique constraints and query performance review.
- SMTP configuration validation and email failure handling.
- Laravel Scheduler setup for expiry reminders, expiry processing, midnight quota reset (if persisted counters require explicit reset), and daily backup.
- Automated daily MySQL database backup retaining one latest successful backup:
  1. Create a timestamped temporary dump outside public web root.
  2. Check process exit status and non-empty output.
  3. Validate dump integrity/readability as far as practical.
  4. Atomically promote new dump to latest backup.
  5. Only then delete previous successful backup.
  6. If any step fails, retain previous successful backup and log the failure.
- Document restore procedure and test restore against a disposable database.
- Ubuntu VPS/Nginx/PHP-FPM deployment documentation.
- HTTPS/Let's Encrypt setup notes.
- Correct file permissions for `storage` and `bootstrap/cache`.
- Production `.env.example` without secrets.
- Deployment checklist, scheduler cron entry, queue worker instructions if queue enabled, log rotation and monitoring.
- Production optimization commands and rollback notes.
- Final admin/user manual and known limitations.

### Critical implementation rules
- Never run destructive database commands on production.
- Never expose backup files through Nginx/public storage.
- Never delete the previous backup before the new one is verified.
- Do not claim backups work until a restore test succeeds.
- One same-server backup is not protection against server/disk loss. Clearly document recommendation for encrypted off-server backup.
- Do not claim uploaded media is backed up unless it is included in a separate tested backup process.
- Do not place production credentials in source control or documentation.
- Do not silently upgrade Laravel or add unapproved infrastructure.

### Completion checks
- Run full test suite and report exact pass/fail totals.
- Run static checks available in the project.
- Check route list and production configuration.
- Test scheduled commands in safe local/test mode.
- Perform a database backup and restore test in a disposable environment.
- Provide final V1 completion report, deployment checklist, Admin guide, User guide and list of unresolved business inputs.
- Stop. Do not deploy to production or run destructive production commands without explicit user authorization.

---

## If Antigravity gets stuck

Use this recovery instruction:

`Re-read MASTER_PROMPT.md and RULES.md. Inspect the current workspace and the latest docs/IMPLEMENTATION_STATUS.md. Do not overwrite completed work. Identify the exact failing requirement/test, reproduce it, fix the smallest root cause, run the relevant tests and then the full affected test group. Update the status and report exact evidence. Do not move to the next chunk until the current chunk passes its completion checks.`

## If Antigravity starts asking too many questions

Use this instruction:

`Do not ask about minor details. Follow RULES.md. Record non-blocking unknowns in docs/DECISIONS_AND_ASSUMPTIONS.md and continue using a safe, reversible, clearly documented default. Ask me only when a missing decision changes data integrity, privacy/security, legal consent, money, account access or an irreversible business workflow. Ask one concise question at a time.`
