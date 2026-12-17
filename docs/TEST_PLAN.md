# TEST_PLAN.md
# Test Plan — Matrimonial Website V1

All tests use PHPUnit (`tests/Unit` and `tests/Feature`) with isolated database state (`RefreshDatabase`), explicit `Carbon::setTestNow(...)` in `Asia/Karachi`, and server-side HTTP/Policy assertions (never relying solely on Blade UI).

---

## 1. Chunk 1 Test Suite (Identity, Auth, Admin & Profiles)

### Unit Tests
- `RegistrationNumberServiceTest`: sequential `PR1`, `PR2`, `PR3`; uniqueness under simulated concurrent/sequential calls; never reuses numbers after rejection or soft-delete.
- `CnicSecurityServiceTest`: normalization (with/without dashes), invalid format rejection, deterministic HMAC hash matching, encrypted round-trip, masked formatting.
- `ProfileAgeCalculationTest`: DOB to PKT age calculation across birthdays, leap-year birthdays (Feb 29), and confirmation that `date_of_birth` is hidden in public/member DTOs.

### Feature Tests
- `RegistrationTest`: all mandatory fields required; valid registration creates `PR*` user with `pending_approval` status, queues/logs registration confirmation email, blocks duplicate CNIC with exact message, blocks duplicate email, blocks age < 18.
- `AuthenticationAndAccessTest`: login works with `registration_number` + password (CNIC rejected as password); `pending_approval`, `rejected`, `inactive`, `suspended`, `pending_deletion`, and `deleted` users are denied dashboard access.
- `PasswordManagementTest`: forgot/reset email link expires and is single-use; logged-in active user can change own password; Admin cannot view/set plain-text password.
- `AdminUserLifecycleTest`: single Admin gate blocks normal users; Admin approves pending user (requires package assignment, activates account, sends approval email); Admin rejects user (sends rejection email, CNIC stays blocked); Admin restores rejected user keeping original `PR*`; Admin updates email (blocks duplicate email preserving old email); Admin suspends/reactivates/soft-deletes user; Admin approves/rejects account deletion request.
- `ProfileAndPhotoTest`: owner edits profile immediately without Admin approval; Wishlist owners not notified; photo upload accepts JPG/PNG <= 2 MB, rejects PHP/SVG/PDF/>2 MB; owner photo removal clears path silently; Admin photo removal clears path and sends dashboard notification; unauthorized user cannot view private photo URL; `residential_address` never appears in responses.
- `CityAndCasteCrudTest`: Admin CRUD for cities and castes; user profile rejects arbitrary non-table city/caste IDs.

---

## 2. Chunk 2 Test Suite (Packages, Lifecycle, Search, Wishlist & Connections)

### Unit Tests
- `SubscriptionCalendarMathTest`: calendar-month expiry (`Nov 15 -> Dec 15`), month-end (`Jan 31 -> Feb 28`, leap year `Jan 31 -> Feb 29`), PKT midnight boundary (`23:59:59 PKT` on day before expiry = valid; `00:00:00 PKT` on expiry date = expired, tested independent of UTC server timezone).
- `SalaryBandValidationTest`: validates predefined bands; rejects `max_band <= min_band` (equal and reversed).

### Feature Tests
- `PackagesPublicAndAdminTest`: 4 fixed packages in order `Basic -> Royal -> Premium -> Personalized`; Admin cannot reorder or deactivate; Admin updates name/description/features/image/price/limits; price change preserves existing active users' expiry and affects future assignments; limit change affects active users immediately while preserving today's consumed count; public WhatsApp link contains prefilled package message; no checkout/purchase route exists.
- `SubscriptionLifecycleCommandTest`: 3-day reminder email sent once; expiry-day notice sent once and account transitions to `inactive` at 12:00 AM PKT; reactivation starts new calendar-month cycle without reselecting package, sends reactivation email with new expiry, and resets daily view/request counters to `0`; active package change starts new cycle and resets counters to `0`.
- `DailyQuotaAndRaceConditionTest`: unique profile view consumes 1 quota; revisiting same profile same PKT day consumes 0; viewing same profile next PKT day consumes 1; exhaustion blocks new full profiles while allowing previously viewed profiles and card browsing; request quota consumed on send regardless of later rejection/cancellation; exhaustion disables/blocks request creation; midnight PKT resets both quotas.
- `ProfileSearchTest`: opposite-gender isolation (query + direct full-profile URL return 403/404 for same gender); excludes pending/rejected/inactive/suspended/pending_deletion/deleted/expired/incomplete profiles; AND filter combinations (city, age, salary band, caste); sorted by `profile_completed_at DESC` (editing profile or upgrading package does NOT alter rank); 10/page pagination preserves filters and resets to page 1 on filter change; empty state shows `No matching profiles found.` without relaxing filters.
- `WishlistTest`: add/remove opposite-gender visible profile; private to owner; zero quota consumed; zero notifications triggered.
- `ConnectionRequestAndWhatsAppTest`: send request; no repeat request ever after pending, accepted, rejected, or cancelled; recipient accept/reject; sender cancel only while pending (blocks subsequent accept/reject, notifies recipient, does not refund quota); WhatsApp number hidden before accept, visible to both after accept, hidden during suspension and restored on unsuspension, permanently revoked on Admin removal (notifies both, blocks future requests, retains record).
- `NotificationLifecycleTest`: notifications start Unread, mark Read on open, user cannot delete, Admin delete does not delete connection request.
- `ChunkThreeWorkflowTest`: public pages/Services CRUD, authenticated one-thread query history, review eligibility/edit/delete/tombstone/Admin removal, and Success Story pending/consent publish/Admin edit/reject/permanent deletion.
- `ChunkTwoWorkflowTest`: package fixed order, opposite-gender filtered search/privacy, unique profile views, request send lifecycle, Admin removal, suspension WhatsApp masking, and package-change quota reset.
- `SubscriptionLifecycleTest`: month-end and leap-year calendar-month expiry calculations.

---

## 3. Chunk 3 Test Suite (Content, Queries, Reviews & Success Stories)

### Feature Tests
- `PublicContentAndServicesTest`: Home, About Us, fixed UGC videos have no Admin edit endpoints; Admin Services CRUD (name, short/detailed desc, 1 replaceable image, display order) reflects on public Services page; no service WhatsApp CTA or benefits list.
- `ContactAndQueryThreadTest`: Contact Us viewable publicly; query submission requires login; replies append to single conversation thread visible to both user & Admin; no Open/Replied/Closed status fields or endpoints; IDOR blocked (user cannot read/reply to another user's thread).
- `ProfileReviewTest`: requires accepted connection history (still allowed/visible after Admin connection removal); 1–5 star required, comment optional; immediate publish; owner edit/delete; deleted review leaves tombstone blocking resubmission; Admin search by reviewer/owner; Admin remove hides review, notifies reviewer, blocks resubmission, cannot edit review text.
- `SuccessStoryTest`: user submits Pending story (title, desc, couple names, optional photo); editable only while Pending; Admin publish requires explicit consent confirmation parameter; published story uneditable by user; Admin permanent rejection notifies user and blocks resubmission; Admin permanent deletion requires confirmation, removes DB row and uploaded media file.

---

## 4. Chunk 4 Test Suite (Security, Regression, Backup & Deployment)

- **Full Regression Run:** Execute complete PHPUnit `Unit` + `Feature` suite (`php artisan test`) with 100% pass target.
- **Security Audit Checks:** IDOR sweeps across every member/admin route, CSRF verification, mass-assignment checks, file-upload bypass attempts (polyglot/disallowed MIME), rate-limit enforcement on login/reset/register/query, payload inspection confirming CNIC/WhatsApp/DOB/address never leak.
- **Scheduled Tasks Dry-Run:** Test `php artisan schedule:list` and run expiry/backup commands in local/testing mode.
- **Backup & Disposable Restore Test:** Execute `backup:database`, confirm atomic promotion & retention of single latest dump, simulate a failed dump confirming previous valid backup is preserved, and restore latest dump into a disposable test MySQL database to verify integrity.
- **Route & Config Verification:** Run `php artisan route:list` and check production `.env.example` / Nginx / permission checklist.
- `DatabaseBackupTest`: successful verified SQLite promotion, `BackupRun` audit record, and failed-run previous-backup retention.
- Disposable MySQL restore: latest 42,570-byte dump restored into `professional_rishta_restore_test`; 29 tables verified; disposable database removed.
