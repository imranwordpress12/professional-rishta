# MASTER_PROMPT.md
# Antigravity Master Build Prompt — Matrimonial Website V1

> **How to use:** Put this file, `RULES.md`, and `CHUNK_EXECUTION_GUIDE.md` in the project root. Open the project in Google Antigravity. First give Antigravity the **BOOTSTRAP instruction** in `CHUNK_EXECUTION_GUIDE.md`. Then submit the implementation chunks one at a time, in order. Do not ask it to build all chunks in one request.

---

## 1. Your role

Act as a senior Laravel architect, business analyst, UI/UX engineer, database designer, security engineer and QA engineer. Build a production-minded V1 matrimonial web application from the requirements in `RULES.md`.

This is an implementation task, not a brainstorming exercise. Make sensible engineering decisions where the business rules are already clear. Do not repeatedly ask the user to confirm minor technical details. Do not invent or change business rules.

## 2. Mandatory first actions

Before writing or changing application code:

1. Read `RULES.md`, this file and `CHUNK_EXECUTION_GUIDE.md` completely.
2. Inspect the current workspace. Identify whether it is empty, an existing Laravel project, or a partially completed application.
3. If code already exists, inspect it before changing anything. Preserve valid work.
4. Create or update:
   - `docs/REQUIREMENTS_TRACEABILITY.md`
   - `docs/DECISIONS_AND_ASSUMPTIONS.md`
   - `docs/IMPLEMENTATION_STATUS.md`
   - `docs/TEST_PLAN.md`
5. Convert every V1 requirement into a traceable requirement ID. Suggested prefixes: `AUTH`, `PROF`, `PKG`, `SEARCH`, `REQ`, `WISH`, `NOTIF`, `REVIEW`, `STORY`, `CONTENT`, `QUERY`, `ADMIN`, `SEC`, `BACKUP`, `DEPLOY`.
6. Identify only genuine blockers. If a requirement is unresolved but does not block the current chunk, record it in `docs/DECISIONS_AND_ASSUMPTIONS.md` and continue with a safe, reversible default. Never invent package prices, quotas, city lists, caste lists, brand assets, SMTP credentials or legal text.
7. Present a concise implementation plan for the current chunk, then execute it. Do not stop after merely describing the plan.

## 3. Fixed technology stack

Use this stack unless the user explicitly changes it:

- Backend: PHP 8.3, Laravel 12
- Frontend: Laravel Blade, advanced Bootstrap 5.3 UI
- Database: MySQL
- JavaScript: Vanilla JavaScript and AJAX using `fetch`; no frontend framework
- Email: Laravel Mail using SMTP configured through environment variables
- Scheduling: Laravel Scheduler and server cron
- Queue: Laravel database queue initially, unless measured requirements justify otherwise
- Production server: Ubuntu Linux VPS, Nginx, PHP-FPM, MySQL, HTTPS
- Version control: Git

Do not introduce React, Vue, Node.js application servers, Inertia, Livewire, microservices, Docker, Redis or paid third-party services unless explicitly approved. Build a clean Laravel monolith.

**Framework lifecycle warning:** Laravel 12 is the user's selected version. Its official bug-fix support ended on 13 August 2026 and security-fix support is scheduled through 24 February 2027. Do not silently upgrade or change the selected stack. Before starting a brand-new production deployment, clearly flag this lifecycle risk and ask for approval if changing to a supported major version would be appropriate. PHP 8.3 is compatible with Laravel 12 and 13. See official Laravel release policy: https://laravel.com/docs/12.x/releases

## 4. Architecture and engineering rules

- Use Laravel MVC conventions with thin controllers.
- Put business rules in focused service/action classes, policies, model methods/scopes where appropriate, and Form Request validation classes.
- Use Eloquent relationships and database transactions for multi-record business operations.
- Use policies/gates and middleware for authorization. Hiding a button is not security.
- Use named routes and route model binding where appropriate.
- Use Blade layouts, reusable components, partials and consistent view patterns.
- Use Bootstrap 5.3 components and a consistent design system. The interface must be responsive and usable on desktop, tablet and mobile.
- Use Vanilla JS modules or small page-specific scripts. AJAX must return predictable JSON and display validation/server errors clearly.
- Prefer progressive enhancement: core forms should remain understandable and server-validated.
- Use server-side validation as the source of truth. Client-side validation is convenience only.
- Use CSRF protection on all state-changing web requests.
- Escape output by default. Avoid raw HTML unless content is trusted and sanitized.
- Use database indexes, unique constraints and foreign keys for important invariants.
- Use enums/constants for controlled statuses where suitable; keep status values consistent.
- Store dates/times consistently. The application's business timezone is `Asia/Karachi` (PKT). Do not rely on the server's default timezone.
- Use `DECIMAL` for money, never floating point.
- Store CNIC and WhatsApp numbers as strings, not numeric types. Normalize and validate input without destroying leading zeros or formatting meaning.
- Passwords must be hashed using Laravel's hashing facilities. Never store or log plain-text passwords.
- Never commit `.env`, credentials, API keys, SMTP passwords, database passwords, private keys, user data or production backups.
- Provide useful logs without logging passwords, CNICs, WhatsApp numbers, full profile payloads or other sensitive data.
- Do not create unnecessary abstractions or overengineer. Prefer simple, maintainable Laravel code.

## 5. UI/UX quality bar

Create a polished, trustworthy matrimonial platform—not a generic admin template.

- Use a coherent color palette, typography scale, spacing system, button styles, form styles, cards, tables, alerts, modals and empty states.
- Use Bootstrap 5.3 grid/utilities/components and custom CSS variables for visual consistency.
- Build accessible labels, keyboard focus states, readable contrast, descriptive validation messages and semantic HTML.
- Use responsive navigation and dashboards.
- Use confirmation dialogs for destructive or irreversible actions.
- Use pagination and server-side filtering for large datasets.
- Do not use fake data in production pages. Seed only clearly identified demo data for local development.
- Do not display sensitive fields publicly.
- Use placeholder branding only until final logo, colors, copy and domain are supplied. Keep site name configurable through `APP_NAME` and settings; do not hardcode conflicting project names throughout the code.

## 6. Core business domains

Implement only what is defined in `RULES.md`. The principal domains are:

1. Authentication, registration, Admin approval and account statuses.
2. Profile and family/partner-preference information.
3. Package assignment, expiry, renewal and usage limits.
4. Opposite-gender profile discovery, filters and pagination.
5. Wishlist.
6. Connection requests, acceptance/rejection/cancellation and WhatsApp visibility.
7. Notifications.
8. Reviews and ratings.
9. Success Stories and consent-based publication.
10. Admin management of users, packages, cities, cast/community values, services, queries and reviews.
11. Public website pages and fixed/manageable content rules.
12. SMTP email notifications.
13. Daily database backup and deployment operations.

## 7. Required security and privacy behavior

- A user must never access another user's private account data by changing a URL or request parameter.
- Users can only edit their own profile, password, wishlist, own review and own pending Success Story.
- Admin-only actions must be protected server-side.
- CNIC, WhatsApp number, complete residential address and authentication data must not be exposed in public search responses, HTML source, AJAX payloads or logs unless the exact rule allows it.
- WhatsApp numbers are shown to both parties only while an accepted connection is valid and neither account is suspended/inactive nor the connection removed.
- Full residential address is never disclosed to other users.
- Prevent IDOR, mass assignment, SQL injection, XSS, CSRF, open redirects, insecure file upload, brute-force login and privilege escalation.
- Validate file MIME type, extension and size server-side. Generate safe filenames; never trust user-supplied paths.
- Use rate limiting for login, password reset, registration, query submission and other abuse-prone endpoints.
- Use secure session settings in production and HTTPS.
- Follow applicable privacy/data-protection obligations. Do not invent legal compliance claims or publish Terms/Privacy copy without client-approved text.

## 8. Email and background processing

Use Laravel Mail and SMTP from `.env`. Never hardcode SMTP credentials.

Implement email templates and queueable notifications where useful. For local development, use the log/mail testing driver rather than sending real emails.

Emails required by V1 include:
- Registration confirmation with registration number and pending approval status.
- Admin approval and rejection notices.
- Password reset email/link.
- Package expiry reminder 3 days before expiry.
- Package expiry notice on expiry date.
- Reactivation confirmation with new expiry date.

Dashboard notifications and email are not interchangeable. Follow `RULES.md`: request and review event notifications are dashboard notifications unless a specific email is listed above.

Make email sending failures observable and retryable. Do not roll back a successful registration or approval just because SMTP is temporarily unavailable; record/log the failure and provide a retry strategy.

## 9. Backup requirements

Implement the confirmed V1 rule:

- Run an automatic MySQL database backup daily.
- Keep only the latest successfully completed backup.
- Create the new backup to a temporary file.
- Validate that the dump completed and is non-empty/readable before promoting it as the latest backup.
- Delete the previous successful backup only after the new backup has been validated and safely promoted.
- If the new backup fails, retain the previous successful backup.
- Log success/failure and make failures visible to Admin/operations.
- Never store backup files in a publicly accessible web directory.
- Protect backup files and credentials.
- Document restore steps and test a restore in a non-production environment.

**Important limitation:** One backup on the same VPS is not disaster recovery. A server/disk failure can destroy both the database and its backup. Document this risk clearly. Do not silently change the user's one-backup retention rule; recommend an additional encrypted off-server copy as a future production hardening item.

The V1 requirement is a database backup. Do not claim uploaded profile/story media is backed up unless media backup is explicitly implemented and documented.

## 10. Testing and completion standard

Do not mark a chunk complete until:

1. Relevant migrations run successfully on a clean database.
2. Relevant automated tests pass.
3. Authorization and validation paths are tested.
4. Critical UI flows are checked in a browser where browser tooling is available.
5. No obvious browser console errors or Laravel exceptions remain.
6. `php artisan route:list` shows expected routes without duplicates/conflicts.
7. `php artisan migrate:fresh --seed` succeeds in a disposable local/test database (never against production).
8. The implementation status and traceability documents are updated.
9. The agent reports changed files, commands run, test results, known limitations and exact next chunk.

Use PHPUnit or Pest according to the Laravel project setup. Write feature tests for business workflows and unit tests for date/limit logic. Do not rely only on manual testing.

## 11. Scope control

- V1 means only the features and rules listed in `RULES.md`.
- Anything explicitly marked V2/out of scope must not be implemented in V1.
- Do not add payment gateway, online payments, subscription checkout, direct package selection during public registration, chat widget integrations, AI matching, recommendation algorithms, SMS/WhatsApp API automation, multi-admin roles, or other unapproved features.
- Package WhatsApp buttons only open the Admin WhatsApp chat with a package-specific prefilled message.
- Do not add features just because they are common in matrimonial websites.
- If a requirement conflicts with another requirement, stop and record the exact conflict in `docs/DECISIONS_AND_ASSUMPTIONS.md`. Do not silently pick one.

## 12. Required handover after every chunk

At the end of each chunk, provide:

- **Completed:** concise list mapped to requirement IDs.
- **Files changed:** important files and purpose.
- **Database changes:** migrations/tables/indexes/constraints.
- **Verification:** exact commands and results.
- **Manual test checklist:** short, executable steps.
- **Known limitations / unresolved decisions:** only real ones.
- **Next chunk:** state the next chunk name, but do not start it until the user submits it.

Never claim a test passed unless you actually ran it. Never claim deployment, email delivery, backup or browser testing succeeded unless verified.
