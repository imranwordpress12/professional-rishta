# ARCHITECTURE.md
# Matrimonial Website V1 — Laravel Architecture & Implementation Plan

## 1. Current Workspace Inspection Summary

Inspected workspace root `c:\laragon\www\professional-rishta` prior to planning:
- **Existing Codebase:** Fresh Laravel application skeleton (`routes/web.php`, `app/Models/User.php`, default `users`/`cache`/`jobs` migrations, `welcome.blade.php`). No matrimonial domain code, controllers, policies, or views exist yet.
- **Installed Framework Version Discrepancy (Flagged):** `composer.json` requires `"laravel/framework": "^13.17"` and `php artisan --version` reports **Laravel Framework 13.46.0** on **PHP 8.3.33**. However, `RULES.md` and `MASTER_PROMPT (1).md` specify **Laravel 12**.
  - **Lifecycle Warning (`RULES.md` §2 & `MASTER_PROMPT (1).md` §3):** Laravel 12's official bug-fix support ended on **13 August 2026** and security fixes are scheduled through **24 February 2027** (`https://laravel.com/docs/12.x/releases`). PHP 8.3 is compatible with both Laravel 12 and Laravel 13.
  - **Architecture Decision Required Before Chunk 1:** Either keep the currently installed Laravel 13.46.0 (or Laravel 13.x, which uses identical monolith patterns) or explicitly downgrade `composer.json` to `laravel/framework:^12.0` if strict Laravel 12 pinning is required. The architecture below uses standard Laravel 12/13 monolith conventions without version-specific experimental APIs.
- **Frontend Template (`frontend template sample.html`):** Exists as a static single-file prototype using Tailwind CSS CDN + Lucide + Chart.js. Per `RULES.md`, `RULES.md` is the single source of truth; UI implementation will use **Laravel Blade + Bootstrap 5.3 + Vanilla JS + AJAX (`fetch`)** while preserving only compliant visual layout cues (such as the gender-differentiated dashboard accent palette) and discarding prototype items that violate V1 rules (see `docs/DECISIONS_AND_ASSUMPTIONS.md`).
- **Node/Vite:** `package.json` exists with Tailwind v4 / Vite from the default skeleton; V1 must **not** add a Node.js application runtime, React, Vue, Livewire, or Inertia. Bootstrap 5.3 assets will be integrated via pinned local static assets (`public/vendor/bootstrap/` or compiled static bundle) so production requires zero Node runtime.

---

## 2. Monolith Architecture Overview

The system is a **single Laravel monolith** organized cleanly into thin HTTP controllers, Form Requests, Policy classes, focused Domain Services, Eloquent Models/Scopes, Blade layouts/components, Mailables, and Artisan Scheduled Commands.

```text
app/
├── Console/Commands/
│   ├── ProcessPackageExpiriesCommand.php      # Daily 00:00 Asia/Karachi expiry + reminder emails
│   └── BackupDatabaseCommand.php              # Daily atomic mysqldump backup (retains latest 1)
├── Enums/
│   ├── AccountStatus.php                      # pending_approval, active, rejected, inactive, suspended, pending_deletion, deleted
│   ├── ConnectionStatus.php                   # pending, accepted, rejected, cancelled, admin_removed
│   ├── Gender.php                             # male, female
│   ├── MaritalStatus.php                      # first_marriage, second_marriage, divorced, widowed
│   ├── ReviewStatus.php                       # published, deleted_by_reviewer, removed_by_admin
│   └── SuccessStoryStatus.php                 # pending, published, rejected
├── Http/
│   ├── Controllers/
│   │   ├── Public/                            # HomeController, AboutController, ServiceController, PackageController, ContactController, SuccessStoryPublicController
│   │   ├── Auth/                              # RegisterController, LoginController, PasswordResetController, ChangePasswordController
│   │   ├── Member/                            # DashboardController, ProfileController, SearchController, WishlistController, ConnectionRequestController, NotificationController, ReviewController, SuccessStoryController, QueryController, AccountDeletionController
│   │   └── Admin/                             # AdminDashboardController, AdminUserController, AdminPackageController, AdminCityController, AdminCasteController, AdminServiceController, AdminQueryController, AdminReviewController, AdminSuccessStoryController, AdminNotificationController, AdminConnectionController, AdminSettingController
│   ├── Middleware/
│   │   ├── EnsureAdmin.php                    # Single Admin gate
│   │   ├── EnsureActiveMember.php             # Enforces status === active & unexpired package in Asia/Karachi
│   │   └── EnsureProfileComplete.php          # Blocks discovery/requests if mandatory profile fields incomplete
│   └── Requests/                              # Dedicated FormRequest classes per action
├── Mail/
│   ├── RegistrationSubmittedMail.php
│   ├── AccountApprovedMail.php
│   ├── AccountRejectedMail.php
│   ├── PasswordResetMail.php
│   ├── PackageExpiryReminderMail.php          # 3 days before expiry
│   ├── PackageExpiredNoticeMail.php           # On expiry date
│   └── PackageReactivatedMail.php             # On reactivation with new expiry date
├── Models/                                    # User, UserProfile, Package, PackageAssignment, City, Caste, DailyUsageCounter, ProfileView, Wishlist, ConnectionRequest, Notification, Review, SuccessStory, Service, QueryConversation, QueryMessage, SiteSetting, AuditLog, BackupRun, EmailLog
├── Policies/
│   ├── ProfilePolicy.php                      # Opposite-gender, active/eligible, photo access
│   ├── ConnectionRequestPolicy.php            # Accept/reject (recipient), cancel (sender), WhatsApp disclosure check
│   ├── ReviewPolicy.php                       # Accepted connection history, owner edit/delete, single-review rule
│   ├── SuccessStoryPolicy.php                 # Owner edit only while pending
│   ├── QueryConversationPolicy.php            # Owner or Admin only
│   └── NotificationPolicy.php                 # Owner read only; Admin delete
└── Services/
    ├── RegistrationNumberService.php          # Transactional row-locked PR1, PR2, PR3... allocator
    ├── CnicSecurityService.php                # Normalization, HMAC-SHA256 hash, encryption, masking
    ├── AccountLifecycleService.php            # Approve, reject, restore, suspend, reactivate, soft-delete, deletion requests
    ├── SubscriptionService.php                # Calendar-month PKT expiry math, package assignment/change/renewal, email triggers
    ├── QuotaService.php                       # PKT midnight boundaries, row-locked unique daily views & daily requests
    ├── ProfileSearchService.php               # Opposite-gender, completed, active, AND filters, salary bands, newest-completed sort, 10/page
    ├── ConnectionService.php                  # Request send/accept/reject/cancel, permanent block, Admin removal, WhatsApp policy
    ├── MediaStorageService.php                # Safe validation (MIME/ext/size <= 2MB), non-executable private/controlled storage, cleanup
    ├── NotificationService.php                # Dashboard notifications creation & read tracking
    ├── EmailDispatchService.php               # Observable & retryable SMTP sending via EmailLog
    └── DatabaseBackupService.php              # Temp dump -> verify -> atomic promote -> delete old -> log
```

---

## 3. Core Architectural Invariants & Safeguards

### 3.1 Timezone & Calendar-Month Expiry (`Asia/Karachi`)
- Business timezone is **`Asia/Karachi` (PKT, UTC+5)**. All date boundaries (`pkt_date`, `subscription_starts_at`, `subscription_expires_on`, daily resets, expiry checks) are computed explicitly via `Carbon::now('Asia/Karachi')`, never relying on host/OS timezone.
- **Calendar-Month Validity (`RULES.md` §8.3):**
  - Example: activation on `2026-11-15` sets `subscription_expires_on = 2026-12-15`.
  - Month-end edge cases (e.g., `2026-01-31` + 1 month) use Carbon's `addMonthNoOverflow()` (landing on `2026-02-28`, or `2028-02-29` in a leap year) and are unit-tested explicitly.
  - **Access End Semantics:** Access ends at **12:00 AM PKT (00:00:00) on `subscription_expires_on`**. Thus a user is valid only while `Carbon::now('Asia/Karachi')->toDateString() < $user->subscription_expires_on->toDateString()`.
  - Daily cron + real-time middleware check (`EnsureActiveMember`) both enforce this boundary so a user cannot slip through between midnight and cron execution.

### 3.2 Concurrency-Safe Registration Numbering (`PR1`, `PR2`, `PR3`...)
- Table `registration_sequences` stores row `('member_registration', last_number = 0)`.
- `RegistrationNumberService::allocate()` executes inside `DB::transaction`:
  1. `SELECT last_number FROM registration_sequences WHERE name = 'member_registration' FOR UPDATE`
  2. Increments `last_number` by 1 and updates the row.
  3. Returns `'PR' . $nextNumber`.
- Because `users.registration_number` is `UNIQUE` and rejected users retain their `users` row (`status = 'rejected'`), rejected or deleted numbers are **never reused**.

### 3.3 CNIC Protection & Uniqueness
- Input CNIC is normalized to 13 digits (stripping hyphens) and validated against Pakistan's 13-digit format (`^\d{13}$` or `^\d{5}-\d{7}-\d{1}$`).
- Stored as:
  - `cnic_hash`: `CHAR(64)` `UNIQUE` index using `hash_hmac('sha256', $normalizedCnic, config('app.key'))` (or dedicated `CNIC_HASH_KEY` fallback to `APP_KEY`) so database uniqueness blocks duplicates across **all** statuses (including `rejected`, `inactive`, `pending_deletion`, `deleted`) without storing plaintext CNIC.
  - `cnic_encrypted`: Laravel `Crypt::encryptString($formattedCnic)` for authorized Admin verification/audit only.
  - `cnic_last4`: last digit(s) or masked display `XXXXX-*******-X` when needed by Admin.
- Never returned in public pages, search results, profile views, or AJAX responses.

### 3.4 Privacy & Server-Side Access Enforcement
- **Centralized Eligibility Check (`User::isEligibleForDirectory()`):** `role === 'user'`, `status === 'active'`, `subscription_expires_on > today(PKT)`, and `profile_completed_at !== null`.
- **Same-Gender Isolation:** Enforced in `ProfileSearchService` query (`gender = opposite`) AND `ProfilePolicy::view()` (returns `403` / `404` for same-gender or ineligible targets).
- **WhatsApp Disclosure Policy (`ConnectionService::canViewWhatsApp($viewer, $target)`):** Returns `true` **only** if:
  1. A `connection_requests` row exists between `$viewer` and `$target` with `status === 'accepted'`.
  2. Both `$viewer` and `$target` have `status === 'active'` and unexpired subscriptions (i.e., neither is `suspended`, `inactive`, `pending_deletion`, `deleted`, or expired).
  3. The connection has not been `admin_removed`.
- **Residential Address (`residential_address`):** Excluded from all public, search, and member-to-member profile views, resources, and JSON payloads—even after connection acceptance.
- **Date of Birth (`date_of_birth`):** Never exposed publicly or to other members; only calculated integer age (in `Asia/Karachi`) is rendered.
- **Profile Photos:** Stored on Laravel's `local` (non-public) disk under `storage/app/private/profile-photos/`. Served via an authenticated, policy-checked route (`GET /member/profiles/{user}/photo`) that verifies the viewer is eligible to view that profile (or is the owner / Admin), preventing unauthenticated or same-gender direct URL access.

### 3.5 Quota & Race-Condition Protection
- `QuotaService` wraps profile view recording and connection request sending in `DB::transaction`:
  - Locks the user's `daily_usage_counters` row for `(user_id, pkt_date, quota_cycle)` with `lockForUpdate()`.
  - **Profile Views:** First checks `profile_views` for `(viewer_id, viewed_user_id, pkt_date, quota_cycle)`. If already present, returns without incrementing `profile_views_used`. Otherwise verifies `profile_views_used < package.daily_profile_view_limit`, inserts into `profile_views`, and increments `profile_views_used`.
  - **Requests:** Verifies `requests_sent_used < package.daily_request_limit`, creates `connection_requests` row, increments `requests_sent_used`. Cancellation never decrements `requests_sent_used`.
  - **Immediate Reset on Renewal/Package Change:** Increments `users.quota_cycle` and initializes a fresh `daily_usage_counters` row for today at `0`, immediately resetting both view and request usage.

### 3.6 Frontend & AJAX Architecture
- **Blade + Bootstrap 5.3** layouts:
  - `layouts/public.blade.php` (Home, About Us, Services, Packages, Contact Us, Login, Register)
  - `layouts/auth.blade.php` (Login, Register, Forgot/Reset Password)
  - `layouts/member.blade.php` (Gender-themed accents via CSS variables: Blue `#2563EB`/`#EFF6FF` for Male, Pink `#DB2777`/`#FDF2F8` for Female)
  - `layouts/admin.blade.php` (Single Admin Panel)
- **Vanilla JS + `fetch`:** Progressive enhancement for Wishlist toggle, Notification mark-as-read, Search/filter interactions, and toast notifications (auto-dismissing corner alerts, plus limit-reached / threshold warnings). All AJAX endpoints validate CSRF tokens and return structured JSON (`{ status, message, data, errors }`).

---

## 4. Chunked Implementation Plan

| Chunk | Focus | Primary Deliverables |
|---|---|---|
| **Bootstrap (Current)** | Inspection & Planning | Complete `docs/*` architecture, ERD, traceability, decisions, test plan, status. Stop for review. |
| **Chunk 1** | Foundation, Auth, Admin, Registration & Profiles | Laravel configuration (`Asia/Karachi`, MySQL), Bootstrap 5.3 layouts, single Admin auth, user registration (`PR1..N` sequence, CNIC/email uniqueness, mandatory fields), password reset/change, Admin user lifecycle (`approve` with mandatory package scaffold, `reject`, `restore`, `suspend`, `reactivate`, `soft-delete`, email update), SMTP emails (registration, approval, rejection, reset), City & Caste CRUD, user profile/family/partner editing, DOB->age, photo upload/remove/Admin removal, Policies & Feature/Unit tests. |
| **Chunk 2** | Packages, Lifecycle, Search, Wishlist & Connections | 4 fixed packages (`Basic`, `Royal`, `Premium`, `Personalized`), public Packages page + WhatsApp prefilled CTA, Admin package editor, calendar-month subscription lifecycle + 3-day/expiry-day/reactivation emails, midnight PKT daily view & request quotas, opposite-gender search (city/age/salary band/caste, AND, 10/page, newest-completed sort), private Wishlist, Connection requests (send/accept/reject/cancel, no-repeat, permanent connection, Admin removal, conditional WhatsApp), Dashboard notifications, comprehensive tests. |
| **Chunk 3** | Content, Public Pages, Queries, Reviews & Stories | Fixed Home/About/UGC pages, Admin Services CRUD (name, short/detailed desc, 1 image, display order), authenticated Contact Us / Query thread (no status labels), Profile Reviews (accepted-connection gated, 1..5 stars, edit/delete with tombstone preventing resubmission, Admin remove + retain after connection removal), Success Stories (Pending, consent confirmation modal, edit while pending, permanent reject/delete with media cleanup), Dashboard notifications & Admin summary. |
| **Chunk 4** | Security Audit, Regression, Backup & Deployment | Full security review (IDOR, XSS, CSRF, SQLi, upload, rate limiting, data leaks), DB index audit, SMTP failure/retry verification, Laravel Scheduler setup, atomic daily MySQL backup command + non-prod restore test, Ubuntu/Nginx/PHP-FPM/HTTPS deployment guide, `.env.example`, Admin & User manuals, full regression suite run. |
