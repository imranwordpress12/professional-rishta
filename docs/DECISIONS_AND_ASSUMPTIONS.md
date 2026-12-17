# DECISIONS_AND_ASSUMPTIONS.md
# Engineering Decisions, Conflicts & Unresolved Business Inputs

This document tracks:
1. Genuine conflicts found during workspace inspection (`RULES.md` vs. installed skeleton / `frontend template sample.html`).
2. Unresolved business details from `RULES.md` §19 (never fabricated).
3. Safe, reversible engineering defaults adopted so implementation can proceed without unnecessary questions.

---

## 1. Genuine Conflicts & Blockers Identified During Inspection

### Conflict 1 (Requires Confirmation Before Chunk 1): Installed Laravel 13.46.0 vs. `RULES.md` Laravel 12
- **Observed:** `composer.json` specifies `"laravel/framework": "^13.17"`, and `php artisan --version` outputs `Laravel Framework 13.46.0` on PHP 8.3.33.
- **Rules (`RULES.md` §2 & `MASTER_PROMPT (1).md` §3):** Explicitly specify **Laravel 12** and warn that Laravel 12's bug-fix support ended 13 August 2026 (security fixes through 24 February 2027), instructing not to silently change the version.
- **Resolution Needed:** Confirm whether to proceed on the installed **Laravel 13.46.0** (recommended since it is already installed, actively supported, and compatible with PHP 8.3 and identical monolith architecture) or downgrade `composer.json` to `laravel/framework:^12.0` before Chunk 1.

### Conflict 2 (`RULES.md` Supersedes `frontend template sample.html`): Prototype Mismatches
The supplied `frontend template sample.html` is a static showcase prototype containing multiple items that directly contradict `RULES.md` (which is designated the single source of truth):
1. **CSS Framework:** Prototype uses Tailwind CSS CDN + Lucide; `RULES.md` §2 requires **Blade + Bootstrap 5.3 + Vanilla JS + AJAX**. -> *Follow `RULES.md` (Bootstrap 5.3); retain only compatible visual cues (e.g., Male `#2563EB`/`#EFF6FF` and Female `#DB2777`/`#FDF2F8` dashboard accents).*
2. **Registration Number Format:** Prototype displays `RIA-000212`; `RULES.md` §4.1 mandates **`PR1`, `PR2`, `PR3`...** -> *Follow `RULES.md` (`PR1`, `PR2`...).*
3. **Public Search Directory:** Prototype shows unauthenticated "Search Profiles" for `All Genders`; `RULES.md` §6.2 & §9 restrict search to eligible authenticated users and strictly opposite-gender profiles. -> *Follow `RULES.md` (no unauthenticated profile directory).*
4. **Packages & Payment Proof Upload:** Prototype has 3 packages (`Silver/Gold/Platinum`), checkout selection, and a member "Manual Bank Transfer Proof" upload form; `RULES.md` §8 & §18 mandate **4 fixed packages (`Basic`, `Royal`, `Premium`, `Personalized`)**, no website package selection/checkout/receipt upload, and package-specific WhatsApp enquiries only. -> *Follow `RULES.md`.*
5. **Public Unauthenticated Contact Form:** Prototype submits inquiries without login; `RULES.md` §15 & §18 mandate **login required** before submitting Contact Us/Chat queries. -> *Follow `RULES.md`.*
6. **Admin UGC Video Manager:** Prototype includes an Admin form to publish UGC videos; `RULES.md` §15 & §18 forbid Admin-managed UGC videos (Home/About UGC videos are fixed in V1). -> *Follow `RULES.md`.*

---

## 2. Unresolved Business Inputs (`RULES.md` §19 — Do Not Fabricate)

| # | Item | Current Handling in V1 Architecture |
|---|---|---|
| 1 | Exact PKR prices, daily profile-view limits, and daily request limits for `Basic`, `Royal`, `Premium`, `Personalized` | Seeded with clearly labeled editable placeholder values (`0` / demo values only in local demo seeder); Admin Package Editor updates them in DB. |
| 2 | Approved production City and Caste/Community option lists | Full Admin CRUD (`cities`, `castes`). Local demo seeder provides small clearly marked sample values only. |
| 3 | Exact mandatory-vs-optional flag for each of the 32 profile fields (`RULES.md` §6.1) | See §3 below for safe reversible default mapping until client signs off the exact field matrix. |
| 4 | Final public brand name, logo, colors, approved copy, images, and fixed UGC video URLs | Configurable via `APP_NAME` and `site_settings`; fixed Home/About/UGC Blade partials use clearly marked placeholder assets/copy. |
| 5 | Production Admin WhatsApp number, contact email, SMTP credentials, domain, VPS credentials | Loaded exclusively via `.env` and Admin `site_settings`; never hardcoded. |
| 6 | Whether optional proposal settings (logo upload, public bank account details, WhatsApp channel link) remain in final V1 scope | Kept minimal in `site_settings` (Admin WhatsApp number, contact email, brand name/logo); public bank details/WhatsApp channel disabled or toggleable only if explicitly confirmed. |
| 7 | Exact daily quota warning threshold (e.g., 80% or remaining <= 1) for corner warning toast | `RULES.md` §8.4: Do not invent a threshold. Leave threshold `null` in config by default; show explicit limit-reached messages when quota hits limit. |
| 8 | Final wording for expiry notice ("access ends at 12:00 AM PKT on displayed expiry date") | Clear explicit wording in Member Dashboard & emails: e.g., `"Access ends at 12:00 AM PKT on <Expiry Date>"`. |
| 9 | Final backup path & whether off-server encrypted copy is approved | Default local non-public path `storage/app/private/backups/` (or configurable `BACKUP_PATH` outside web root); document off-server encrypted copy as an operational recommendation, not silently added. |

---

## 3. Safe Reversible Engineering Defaults

1. **Profile Field Mandatory vs. Optional Default (`RULES.md` §6.1 & §6.2):**
   - `RULES.md` §4.1 states "User submits registration with all mandatory profile fields." To avoid blocking users with unapproved mandatory rules while still enforcing complete profiles for discovery (`profile_completed_at`):
   - **Personal Information:** `Full Name`, `Father's Name`, `Mother's Name`, `Date of Birth`, `Gender`, `Marital Status`, `Sect`, `Caste / Community`, `Education / Qualification`, `Job / Business`, `Monthly Income`, `Height`, `Complexion`, `Current City`, `WhatsApp Number` -> treated as required for registration/completion; `Complete Residential Address` -> private optional/required configurable via FormRequest rules (kept private in all cases). Profile Photo -> explicitly optional (`RULES.md` §6.2).
   - **Family & Partner Preferences:** Captured on registration/profile forms; non-numeric descriptive fields (`Any Important Family Details`, `Any Other Important Requirements or Preferences`) are optional by default; core family counts/professions and partner preference fields can be toggled via a centralized config/FormRequest array once client finalizes the form sheet.
   - **Minimum Age (18+):** `frontend template sample.html` enforces `18+` for registration. We will document and enforce `>= 18` years old (calculated in `Asia/Karachi`) on DOB validation unless client specifies a different legal/gender-specific age rule.
2. **Monthly Income Representation & Salary Bands (`RULES.md` §6.1 & §9):**
   - Candidate enters/selects `monthly_income_pkr` (integer PKR, or maps cleanly to predefined Rs. 10,000 bands such as `30000-40000` ... `190000-200000` plus boundary handling for `<30k` / `>200k` if needed).
   - Search filter uses predefined salary band dropdowns (`min_salary_band`, `max_salary_band`) with server validation requiring `max_band_min > min_band_min` (equal or reversed blocked). Boundary convention (`min_band.lower <= monthly_income_pkr <= max_band.upper`) will be documented in `ProfileSearchService` and tested explicitly.
3. **Password Reset Mechanism (`RULES.md` §4.2):**
   - Standard Laravel expiring single-use signed/hashed reset link via email (`password_reset_tokens`, 60-minute expiry), satisfying "email reset link or OTP; must expire and be single-use".
4. **Connection Request Reverse-Direction After Rejection (`RULES.md` §11):**
   - `RULES.md` §11 states: *"No repeated request to the same recipient ever, including after rejection or sender cancellation."* And for Admin removal: *"neither can send a new request to the same person."*
   - Using `UNIQUE(sender_id, recipient_id)` blocks A -> B forever after any request (pending/accepted/rejected/cancelled/admin_removed). Additionally, `ConnectionService` blocks B -> A whenever an `accepted`, `pending`, or `admin_removed` request exists between A and B. (If B rejected A, whether B could later initiate to A is left permissible only if no `admin_removed`/`accepted`/`pending` exists, unless client prefers strict bidirectional lock on rejection too—easy 1-line policy switch.)
5. **Query Thread Scoping (`RULES.md` §15):**
   - One continuous `query_conversations` thread per logged-in user (`user_id UNIQUE`) with chronological `query_messages` ensures *"User and Admin can see full conversation history in same conversation. Replies do not create separate queries"* and enforces zero Open/Replied/Closed status labels.
6. **Public Success Stories Route (`RULES.md` §14 & §15):**
   - Published Success Stories (approved with Admin consent confirmation) are rendered publicly (e.g., `/success-stories` and/or Home showcase) while strictly obeying §14 moderation/consent/deletion rules.
7. **Laravel Boost Setup (`AGENTS.md`):**
   - `AGENTS.md` instructs running `composer require laravel/boost --dev` and `php artisan boost:install` before application code changes. Deferred until after this planning checkpoint and framework-version confirmation (`Laravel 12` vs `13.46.0`) so `composer.json` is not modified prematurely.
