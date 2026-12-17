# REQUIREMENTS_TRACEABILITY.md
# V1 Requirements Traceability Matrix

Every V1 requirement from `RULES.md` is mapped below to its target Chunk, Laravel Module, Database Table(s), Planned Test(s), and Status.

---

## 1. Authentication, Registration & Account Lifecycle (`AUTH`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `AUTH-01` | Single Admin account only; no additional staff/admin accounts or role/permission UI (§3) | 1 | `EnsureAdmin`, `AdminAuthController`, `AdminSeeder` | `users` (`role`) | `AdminAccessTest` | Done (Chunk 1) |
| `AUTH-02` | User registration submits mandatory profile fields; missing mandatory fields blocked (§4.1) | 1 | `RegisterController`, `RegisterRequest` | `users`, `user_profiles` | `RegistrationTest` | Done (Chunk 1) |
| `AUTH-03` | Sequential, concurrency-safe, never-reused registration numbers `PR1`, `PR2`, `PR3`... (§4.1) | 1 | `RegistrationNumberService` | `registration_sequences`, `users` | `RegistrationNumberServiceTest`, `RegistrationTest` | Done (Chunk 1) |
| `AUTH-04` | Login via `registration_number` + separately created hashed password; CNIC never used as password; Admin cannot view/set plain-text passwords (§4.1, §4.2) | 1 | `LoginController`, `User` | `users` | `AuthenticationAndAccessTest` | Done (Chunk 1) |
| `AUTH-05` | Unique CNIC enforced; duplicate blocked with exact message `An account with this CNIC already exists. Please contact Admin.`; rejected CNIC remains blocked (§4.1) | 1 | `CnicSecurityService`, `RegisterRequest` | `users` (`cnic_hash` UK) | `CnicSecurityServiceTest`, `RegistrationTest` | Done (Chunk 1) |
| `AUTH-06` | Mandatory, unique, format-validated email; Admin-only email updates blocking duplicates with `This email address is already registered with another account.` leaving old email intact (§4.1, §4.2) | 1 | `RegisterRequest`, `AdminUserController`, `AccountLifecycleService` | `users` (`email` UK) | `RegistrationTest`, `AdminUserLifecycleTest` | Done (Chunk 1) |
| `AUTH-07` | Mandatory & validated WhatsApp number; no separate mobile number field (§4.1) | 1 | `RegisterRequest`, `UpdateProfileRequest` | `users` (`whatsapp_number`) | `RegistrationTest` | Done (Chunk 1) |
| `AUTH-08` | Registration flow: Pending Approval -> Admin review -> approval (with mandatory package assignment) -> Active; no dashboard access before approval (§4.1, §5) | 1 | `EnsureActiveMember`, `AccountLifecycleService`, `AdminUserController` | `users`, `package_assignments` | `AuthenticationAndAccessTest`, `AdminUserLifecycleTest` | Done (Chunk 1) |
| `AUTH-09` | Registration confirmation email (with `PR*` number & pending status); Admin approval & rejection emails via SMTP; observable/retryable failures (§4.1, `MASTER_PROMPT` §8) | 1 | `EmailDispatchService`, Mailables | `email_logs` | `RegistrationTest`, `AdminUserLifecycleTest` | Done (Chunk 1) |
| `AUTH-10` | Admin may restore/review a rejected registration and approve later preserving original `PR*` number (§4.1, §5) | 1 | `AccountLifecycleService` | `users` | `AdminUserLifecycleTest` | Done (Chunk 1) |
| `AUTH-11` | Self-service forgot/reset password via unique email with expiring single-use token; logged-in user can change own password (§4.2) | 1 | `PasswordResetController`, `ProfileController` | `password_reset_tokens`, `users` | `PasswordManagementTest` | Done (Chunk 1) |
| `AUTH-12` | Centralized account statuses (`pending_approval`, `active`, `rejected`, `inactive`, `suspended`, `pending_deletion`, `deleted`) and access gates (§5) | 1 | `AccountStatus`, `EnsureActiveMember`, `User::isEligibleForDirectory()` | `users` | `AuthenticationAndAccessTest` | Done (Chunk 1) |
| `AUTH-13` | Account deletion request -> `pending_deletion` (hidden, no login, no new requests, connections kept); Admin approve -> `inactive` (closure, records kept); Admin reject/retain -> `active` if eligible (§5) | 1 | `ProfileController`, `AdminUserController`, `AccountLifecycleService` | `users` | `AdminUserLifecycleTest` | Done (Chunk 1) |
| `AUTH-14` | Admin soft-delete -> `deleted` (no login, hidden, records retained); no hard deletion of users (§5) | 1 | `AccountLifecycleService`, `User` (`SoftDeletes`) | `users` | `AdminUserLifecycleTest` | Done (Chunk 1) |

---

## 2. Profile Data, Media & Reference Lists (`PROF`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `PROF-01` | Exact 32 client-provided Personal (15), Family (7), Partner Preference (10) fields; no unapproved fields (§6.1) | 1 | `ProfileController`, `UserProfile`, `RegisterRequest`, `UpdateProfileRequest` | `users`, `user_profiles` | `ProfileAndPhotoTest` | Done (Chunk 1) |
| `PROF-02` | DOB stored privately; calculated age (PKT) displayed publicly and updates over time; DOB never exposed (§6.2) | 1 | `UserProfile::getAgeAttribute()` | `user_profiles` | `ProfileAgeCalculationTest` | Done (Chunk 1) |
| `PROF-03` | Optional 1 profile photo (JPG/JPEG/PNG, max 2 MB, direct upload, no crop); immediate visibility; user replace/remove; default placeholder (§6.2) | 1 | `MediaStorageService`, `ProfileController` | `user_profiles` (`photo_path`) | `ProfileAndPhotoTest` | Done (Chunk 1) |
| `PROF-04` | Admin may remove inappropriate profile photo -> placeholder shown + dashboard notification to owner; user own removal gives no notification (§6.2, §12) | 1 | `AdminUserController`, `NotificationService` | `user_profiles`, `notifications` | `ProfileAndPhotoTest` | Done (Chunk 1) |
| `PROF-05` | Opposite-gender visibility only; basic card shows Name, Age, City, Education, Caste/Community; full profile excludes WhatsApp & residential address (§6.2) | 1/2 | `ProfilePolicy`, `ProfileController` (search/card in Chunk 2) | `users`, `user_profiles` | `ProfileAndPhotoTest` | Partial (Photo policy Done; Search/Card Chunk 2) |
| `PROF-06` | Complete residential address is private and never disclosed even after connection acceptance (§6.2, §11) | 1/2 | `ProfilePolicy`, `UserProfile::$hidden` | `user_profiles` (`residential_address`) | `ProfileAgeCalculationTest` | Done (Chunk 1; verified again in Chunk 2) |
| `PROF-07` | Approved user may update profile anytime; saves immediately without Admin approval; no notification to Wishlist owners (§6.2) | 1 | `ProfileController`, `UpdateProfileRequest` | `user_profiles` | `ProfileAndPhotoTest` | Done (Chunk 1) |
| `PROF-08` | Admin-managed predefined City & Caste/Community lists; no free-text values; search filters use same lists (§7) | 1 | `AdminCityController`, `AdminCasteController` | `cities`, `castes` | `CityAndCasteCrudTest` | Done (Chunk 1) |

---

## 3. Packages & Subscription Lifecycle (`PKG`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `PKG-01` | Exactly 4 fixed packages (`Basic`, `Royal`, `Premium`, `Personalized`), always active, fixed order; Admin cannot reorder or deactivate (§8.1, §15) | 2 | `Package`, `PackageSeeder`, `AdminPackageController` | `packages` | `ChunkTwoWorkflowTest` | Done |
| `PKG-02` | Public Packages page displays all 4 packages in fixed order with features, PKR price, daily view & request limits, image, and package-specific prefilled WhatsApp CTA; no direct purchase/checkout (§8.1, §8.2) | 2 | `PackageController` (Public) | `packages`, `site_settings` | `ChunkTwoWorkflowTest` | Done |
| `PKG-03` | Admin can edit package name, description, displayed features, image (1 replaceable), PKR price, daily view limit, daily request limit (§8.1, §16) | 2 | `AdminPackageController`, `MediaStorageService` | `packages` | `ChunkTwoWorkflowTest`, existing lifecycle tests | Done |
| `PKG-04` | Price changes apply to future assignments/renewals; limit updates apply immediately to active users on that package keeping consumed usage (§8.1) | 2 | `AdminPackageController`, `SubscriptionService` | `packages`, `package_assignments`, `daily_usage_counters` | `AdminPackageEditTest` | Implemented; focused test pending |
| `PKG-05` | Calendar-month expiry cycle (`15 Nov -> 15 Dec`); expires at 12:00 AM PKT on expiry date -> `inactive`; UI states access end clearly (§8.3) | 2 | `SubscriptionService`, `ProcessPackageExpiriesCommand`, `EnsureActiveMember` | `users`, `package_assignments` | `SubscriptionLifecycleTest`, `AuthenticationAndAccessTest` | Done |
| `PKG-06` | Reactivation after expiry (without reselecting package) and package change while active both start new calendar-month cycle and immediately reset daily views & requests to 0 (§8.3, §8.4) | 2 | `SubscriptionService`, `AdminUserController` | `users`, `package_assignments`, `daily_usage_counters` | `ChunkTwoWorkflowTest`, `SubscriptionLifecycleTest` | Done |
| `PKG-07` | Expiry reminder emails 3 days before expiry & on expiry date; reactivation confirmation email with new expiry date (§8.3) | 2 | `ProcessPackageExpiriesCommand`, `EmailDispatchService`, Mailables | `users`, `email_logs` | `SubscriptionEmailsTest` | Implemented; dedicated test pending |
| `PKG-08` | Dashboard shows package name, expiry date, remaining days, daily profile views used/limit/remaining, and daily requests sent/limit/remaining (§8.3) | 2 | `DashboardController`, `QuotaService` | `users`, `packages`, `daily_usage_counters` | `ChunkTwoWorkflowTest`, dashboard view | Done |
| `PKG-09` | Daily quotas reset at 12:00 AM `Asia/Karachi`; unique profile views per viewer/profile/PKT day (revisits free same day, count next day); requests count on send regardless of later outcome/cancellation (§8.4) | 2 | `QuotaService` | `daily_usage_counters`, `profile_views` | `ChunkTwoWorkflowTest` | Done |
| `PKG-10` | Limit-reached UX (cards browsable at view limit, previously viewed accessible; Send Request disabled at request limit) + Admin WhatsApp/phone contact; warning toast only if threshold configured (§8.4) | 2 | `QuotaService`, `ProfileController`, `ConnectionRequestController` | `daily_usage_counters`, `site_settings` | `ChunkTwoWorkflowTest`, existing views | Done |

---

## 4. Search & Discovery (`SEARCH`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `SEARCH-01` | Opposite-gender, active, eligible, complete profiles only; same-gender never returned or accessible (§6.2, §9) | 2 | `ProfileSearchService`, `SearchController`, `ProfilePolicy` | `users`, `user_profiles` | `ChunkTwoWorkflowTest` | Done |
| `SEARCH-02` | Optional AND filters: City (Admin list), Age (inclusive min/max from DOB), Monthly Income (min/max salary bands where max > min, equal/reversed blocked), Caste/Community (Admin list) (§9) | 2 | `ProfileSearchService`, `SearchRequest` | `user_profiles`, `cities`, `castes` | `ChunkTwoWorkflowTest` | Implemented; salary unit test pending |
| `SEARCH-03` | Sorted by `profile_completed_at DESC` (newest completed first, not edit date or package); 10/page numbered pagination + Next/Prev; retain filters; filter change resets to page 1; empty state + Clear Filters, never relax filters (§6.2, §9) | 2 | `ProfileSearchService`, `SearchController` | `users`, `user_profiles` | `ChunkTwoWorkflowTest` | Implemented |

---

## 5. Wishlist (`WISH`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `WISH-01` | Private add/remove of visible opposite-gender profiles; owner-only view; no notifications; consumes zero view/request quota; displayed first on User Dashboard (§10) | 2 | `WishlistController`, `DashboardController` | `wishlists` | `WishlistTest` | Implemented; dedicated test pending |

---

## 6. Connection Requests & WhatsApp Access (`REQ`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `REQ-01` | Send request from eligible full profile (consumes 1 daily request); no repeated request to same recipient ever (including after rejection/cancellation); pending does not auto-expire (§11) | 2 | `ConnectionService`, `ConnectionRequestController` | `connection_requests`, `daily_usage_counters` | `ChunkTwoWorkflowTest` | Done |
| `REQ-02` | Recipient accept/reject pending request; sender cancel only while pending (no quota refund, notifies recipient, blocks subsequent accept/reject) (§11) | 2 | `ConnectionService`, `ConnectionRequestPolicy` | `connection_requests`, `notifications` | `ChunkTwoWorkflowTest`, existing services | Done |
| `REQ-03` | Conditional WhatsApp visibility: shown to both parties only when accepted AND both accounts active/unexpired AND not Admin Removed; multiple accepted connections allowed; permanent for users (§11) | 2 | `ConnectionService::canViewWhatsApp()`, `ConnectionRequestPolicy` | `connection_requests`, `users` | `ChunkTwoWorkflowTest` | Done |
| `REQ-04` | Suspension keeps accepted connection record intact but temporarily hides WhatsApp for both parties; restoration restores visibility (§5, §11) | 2 | `AccountLifecycleService`, `ConnectionService` | `users`, `connection_requests` | `ChunkTwoWorkflowTest` | Done |
| `REQ-05` | Admin removal sets status `admin_removed`, revokes WhatsApp immediately, notifies both parties, blocks future requests between them, retains record & keeps existing reviews visible (§11, §13) | 2 | `AdminConnectionController`, `ConnectionService` | `connection_requests`, `notifications`, `reviews` | `ChunkTwoWorkflowTest` | Done |

---

## 7. Dashboard Notifications (`NOTIF`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `NOTIF-01` | Dashboard notifications for: received request, accept/reject result, sender cancellation, Admin connection removal, Admin photo removal, Admin review removal, Admin story rejection (§12) | 1/2/3 | `NotificationService`, `NotificationController` | `notifications` | `NotificationsLifecycleTest` | Pending |
| `NOTIF-02` | Start Unread; opening marks Read; remain viewable; users cannot delete; Admin can manage/delete notifications without deleting source records; zero quota consumption (§12) | 2/3 | `NotificationPolicy`, `AdminNotificationController` | `notifications` | `NotificationAdminDeleteDecouplingTest` | Pending |

---

## 8. Profile Reviews (`REVIEW`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `REVIEW-01` | Eligible only with accepted connection history (persists even after Admin connection removal); permanently 1 review per reviewer per profile; 1–5 mandatory rating, optional comment; immediate publish (§13) | 3 | `ReviewController`, `ReviewPolicy` | `reviews`, `connection_requests` | `ChunkThreeWorkflowTest` | Done |
| `REVIEW-02` | Reviewer edits own review (immediate publish) or deletes own review (hidden, excluded from average rating, permanent tombstone blocks resubmission); no public replies (§13) | 3 | `ReviewController`, `ReviewPolicy` | `reviews` | `ChunkThreeWorkflowTest` | Done |
| `REVIEW-03` | Admin views/searches reviews by reviewer or owner; Admin removes inappropriate review (cannot edit content), notifies reviewer, retains removed record, prevents resubmission (§13) | 3 | `AdminReviewController`, `NotificationService` | `reviews`, `notifications` | `ChunkThreeWorkflowTest` | Done |

---

## 9. Success Stories (`STORY`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `STORY-01` | User submits Title (req), Description (req), Couple's Names (req), Photo (opt); starts Pending (non-public); editable by owner only while Pending (§14) | 3 | `SuccessStoryController`, `SuccessStoryPolicy`, `MediaStorageService` | `success_stories` | `ChunkThreeWorkflowTest` | Done |
| `STORY-02` | Admin approval requires exact consent confirmation (`Are you sure both members of the couple have given consent...` -> Confirm & Publish / Cancel); published story uneditable by user (§14) | 3 | `AdminSuccessStoryController` | `success_stories` | `ChunkThreeWorkflowTest` | Done |
| `STORY-03` | Admin permanent rejection notifies submitter, retains record, blocks edit/resubmission; Admin permanent deletion requires exact confirmation, deletes story + media cleanly (§14) | 3 | `AdminSuccessStoryController`, `MediaStorageService`, `NotificationService` | `success_stories`, `notifications`, `audit_logs` | `ChunkThreeWorkflowTest` | Done |

---

## 10. Public Website Content, Services & Queries (`CONTENT`, `QUERY`, `ADMIN`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `CONTENT-01` | Public pages: Home, About Us, Services, Packages, Contact Us, Login (plus public Success Stories display); Home, About Us & fixed UGC videos are static/non-Admin-editable (§15) | 1/2/3 | `Public\*Controller`, Blade views | `packages`, `services`, `success_stories` | `ChunkThreeWorkflowTest` | Done |
| `CONTENT-02` | Admin Services CRUD: Name, Short Description, Detailed Description, 1 replaceable image, Admin display order; no unapproved benefits/WhatsApp CTAs (§15, §16) | 3 | `AdminServiceController`, `ServiceController` | `services` | `ChunkThreeWorkflowTest` | Done |
| `QUERY-01` | Contact Us publicly viewable; login required to submit query; single thread history per user between User & Admin; replies stay in the same conversation; NO Open/Replied/Closed statuses (§15, §18) | 3 | `ContactController`, `QueryController`, `AdminQueryController`, `QueryConversationPolicy` | `query_conversations`, `query_messages` | `ChunkThreeWorkflowTest` | Done |
| `ADMIN-01` | Admin dashboard summary/stats, single Admin account settings, and configurable V1 site settings (`APP_NAME`, Admin WhatsApp, contact email, etc.) (§16) | 1/3 | `AdminDashboardController`, `AdminSettingController` | `site_settings`, `users`, etc. | `ChunkThreeWorkflowTest` | Done |

---

## 11. Security, Backup & Deployment (`SEC`, `BACKUP`, `DEPLOY`)

| ID | Rule Summary (`RULES.md`) | Chunk | Module / Class | Table(s) | Planned Test(s) | Status |
|---|---|---|---|---|---|---|
| `SEC-01` | Server-side authorization/policies (no IDOR), CSRF, XSS escaping, SQLi protection, mass-assignment guards, upload validation outside web root, rate limiting, PII-safe logging (§2, `MASTER_PROMPT` §7) | 1–4 | Policies, Middleware, FormRequests, `MediaStorageService` | All | `SecurityRegressionTest` | Implemented; full audit pending final review |
| `BACKUP-01` | Daily automated MySQL backup retaining 1 latest verified dump: temp dump -> verify exit/non-empty/readable -> atomic promote -> delete old; retain old on failure; outside public root; logged (§17) | 4 | `BackupDatabase`, `DatabaseBackupService` | `backup_runs` | `DatabaseBackupTest` | Implemented; MySQL restore test pending |
| `DEPLOY-01` | Ubuntu VPS + Nginx + PHP-FPM + MySQL + HTTPS + Scheduler cron + `.env.example` + restore guide + Admin/User docs (§2, §17, `CHUNK_EXECUTION_GUIDE` Chunk 4) | 4 | `docs/DEPLOYMENT.md`, `docs/BACKUP_RESTORE.md`, `docs/HANDOVER.md`, `.env.example` | N/A | Route list, config check, disposable restore test | Implemented; production environment not deployed |
