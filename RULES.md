# RULES.md
# Permanent Project Rules — Matrimonial Website V1

This file is the single source of truth for product behavior. Read it before every implementation chunk. If code conflicts with this file, follow this file unless the user explicitly approves a change.

## 1. Project identity and scope

- Project: Matrimonial Website V1.
- Public brand name is not to be hardcoded until final branding is supplied. Use configurable `APP_NAME` and reusable settings.
- Build V1 only. Keep additional ideas in V2 backlog.
- No coding before understanding these rules. The implementation agent must not ask about minor details already decided here.
- No online payments or payment gateway in V1. Admin receives payment manually outside the website and manually activates/renews accounts.

## 2. Technology

- PHP 8.3 + Laravel 12.
- Blade + Bootstrap 5.3.
- MySQL.
- Vanilla JavaScript + AJAX.
- SMTP email.
- Laravel Scheduler + server cron.
- Daily automated MySQL database backup.
- Linux Ubuntu VPS + Nginx + PHP-FPM + HTTPS for production.
- Single Laravel monolith. No React, Vue, Node.js app server, microservices or unnecessary services.

**Lifecycle warning:** On 30 November 2026, Laravel 12's bug-fix support has ended (13 August 2026) and security fixes are scheduled through 24 February 2027. Do not change the chosen version silently, but flag this risk before production launch and seek approval if a supported newer major version is preferred. Official policy: https://laravel.com/docs/12.x/releases

## 3. Roles

- Exactly one Admin account in V1.
- No additional staff/admin accounts.
- No role/permission management UI.
- Registered matrimonial users have their own accounts.
- Admin can manage all V1 admin functions.

## 4. Registration and authentication

### 4.1 Registration
- User submits registration with all mandatory profile fields.
- Registration number is generated automatically and sequentially: `PR1`, `PR2`, `PR3`, etc.
- Registration numbers are never reused, including rejected registrations.
- User logs in with registration number + separately created password.
- CNIC is identity information, never a password.
- Passwords are securely hashed; Admin cannot view passwords.
- CNIC must be unique. Duplicate CNIC is blocked with: `An account with this CNIC already exists. Please contact Admin.`
- Email is mandatory, unique and format-validated.
- WhatsApp number is mandatory and validated.
- No separate mobile number field is required.
- User cannot submit registration with missing mandatory fields.
- Account flow: Registration → Admin review → Admin approval → Active account.
- Admin must assign a package when approving. Package assignment is mandatory for activation.
- Before approval, user cannot access the dashboard. If corrections are needed, user contacts Admin.
- Registration email confirms the registration number and pending approval.
- Admin approval and rejection each trigger an email.
- Rejected CNIC remains blocked from new registration. User must contact Admin.
- Admin may restore/review a rejected registration and approve it later; original registration number remains unchanged.
- Admin can create/manage users through the Admin Panel.
- Do not assume email ownership verification before registration; it was not confirmed as a separate V1 requirement. Password reset uses the unique email.

### 4.2 Password and email changes
- Forgot password is self-service by email reset link or OTP.
- Reset link/OTP must expire and be single-use.
- User can change their own password while logged in.
- Admin cannot view or set a user's plain-text password.
- User cannot directly change email in V1; user contacts Admin.
- Admin verifies identity and updates email.
- Duplicate email update is blocked with: `This email address is already registered with another account.`
- On duplicate update, old email remains unchanged.

## 5. Account statuses and access

Use consistent statuses and centralize access checks. Expected business states include:
- Pending Approval
- Active
- Rejected
- Inactive (expired or approved account closure)
- Suspended
- Pending Deletion
- Deleted (soft-deleted by Admin)

Rules:
- Pending Approval: no dashboard access; profile not searchable.
- Rejected: no login; CNIC remains reserved; Admin can later restore/review.
- Active: normal access subject to package limits.
- Inactive due to expiry: no login; profile hidden; full profile inaccessible; accepted connections and reviews remain stored.
- Suspended: profile immediately hidden; no full profile access; no new requests; accepted connection remains recorded; WhatsApp access temporarily hidden for both parties. If restored, WhatsApp visibility returns.
- Pending Deletion: after user submits account deletion request, profile disappears from search, user cannot receive new requests, existing accepted connections remain recorded, user cannot log in; Admin decides.
- Admin approves deletion request: status becomes Inactive; all records retained. This is account closure, not hard deletion.
- Admin rejects/retains deletion request: account restored to Active if otherwise eligible; profile visible again if mandatory fields are complete; existing connections/reviews remain unchanged.
- Admin may soft-delete a user: status Deleted, no login, hidden profile, records retained for Admin history.
- No hard deletion of user records in ordinary Admin/user flows.

## 6. Profile data and privacy

### 6.1 Client-provided profile fields
Do not add fields without approval.

**Personal Information**
1. Full Name
2. Father's Name
3. Mother's Name
4. Date of Birth
5. Gender
6. Marital Status: First Marriage / Second Marriage / Divorced / Widowed
7. Sect
8. Caste / Community
9. Education / Qualification
10. Job / Business
11. Monthly Income
12. Height
13. Complexion
14. Current City / Residence
15. WhatsApp Number

**Family Information**
1. Father's Profession
2. Mother's Profession
3. Total Number of Siblings
4. Number of Brothers
5. Number of Sisters
6. Your Number Among Siblings
7. Any Important Family Details

**Required Partner Information**
1. Preferred Age
2. Preferred Education
3. Preferred City / Country
4. Any Caste / Community Preference
5. Any Sect Preference
6. Preferred Height
7. Marital Status: First Marriage / Second Marriage / Divorced / Widowed
8. Job / Business Preference
9. Any Family Preference
10. Any Other Important Requirements or Preferences

### 6.2 Profile rules
- User enters DOB; system calculates current age.
- DOB is not shown publicly. Calculated age is shown and updates over time.
- All mandatory fields must be complete before registration submission.
- Exact optional/required status for every individual field was not fully enumerated. Do not arbitrarily mark extra fields mandatory. Implement the fields and use the client's registration form/proposal if available; record any remaining field-level uncertainty in `docs/DECISIONS_AND_ASSUMPTIONS.md`.
- Profile picture is optional.
- User can upload/change/remove one picture.
- Accepted formats: JPG/JPEG and PNG.
- Maximum size: 2 MB.
- Direct upload only; no crop tool. System fits image into display area.
- Image becomes visible immediately; no Admin approval.
- Admin may remove an inappropriate image. Default placeholder appears and user receives dashboard notification.
- If user removes own image, it disappears immediately and placeholder appears; no notification.
- Profile information is visible to opposite-gender users, except private fields below.
- Search only shows opposite-gender profiles. Same-gender profiles must not appear in search or be accessible through search.
- Basic profile card fields: Name, Age, City, Education, Caste/Community.
- Clicking a card opens the full profile.
- Full profile excludes WhatsApp number and complete residential address.
- City name is public and searchable.
- Complete residential address is private and is never disclosed, even after connection acceptance.
- WhatsApp number is hidden until a request is accepted and the connection remains valid.
- User may update profile after approval; changes save immediately and need no Admin approval.
- Profile updates do not notify Wishlist owners.
- Search results order is by profile completion date, newest first—not latest edit date and not package level.

## 7. Admin-managed reference lists

- City options are predefined and Admin-managed.
- Caste/Community options are predefined and Admin-managed.
- Users select from available options; arbitrary free-text values are not allowed for these fields.
- Search filters use the same lists.
- Do not invent the final city or caste/community list. Provide Admin CRUD and seed only a small, clearly labeled sample if needed for local demo. Do not make sample values look like approved production data.

## 8. Packages and subscription lifecycle

### 8.1 Packages
Exactly four packages, always available:
1. Basic
2. Royal
3. Premium
4. Personalized

- Public Packages page displays all four packages in this fixed order.
- Admin cannot change package display order or deactivate packages.
- Public package page shows all features, price, daily profile-view limit and daily request limit.
- All prices are PKR, e.g. `Rs. 5,000 / month`.
- Admin can edit package name, description, displayed features, image, price, daily profile-view limit and daily request limit.
- Admin uploads one image per package and can replace it.
- Package edits to displayed descriptions/features/prices affect public display.
- Price updates apply to future assignments and renewals; existing active users retain their current expiry date.
- Limit updates apply immediately to all users assigned to that package; usage already consumed remains consumed and remaining quota adjusts.
- Exact prices and numeric daily limits are not yet supplied. Create editable package records/configuration; do not invent production prices/quotas.

### 8.2 Public package enquiry
- Visitors can view package details and all features without login.
- Visitors cannot select or purchase a package directly on the website.
- Each package has a WhatsApp button opening Admin's WhatsApp chat with a package-specific prefilled message, e.g. `I am interested in the Royal Package. Please share the registration details.`
- Admin handles registration and package assignment.
- No online payment, checkout, direct package selection during public registration or package upgrade request workflow.

### 8.3 Assignment, expiry and renewal
- Admin assigns a package during approval.
- Package assignment is mandatory for activation.
- Package validity is based on a calendar-month cycle, not a rolling 30 days.
- Example: activation on 15 November → expiry date 15 December.
- At 12:00 AM PKT on the expiry date, account becomes Inactive. This means access ends at the start of the displayed expiry date; preserve this explicitly in implementation and explain it in UI to avoid ambiguity.
- On expiry: user cannot log in; profile hidden; full profile inaccessible; existing accepted connections and reviews remain stored.
- Admin receives manual payment outside the website and manually reactivates.
- On reactivation after expiry: new calendar-month cycle begins on reactivation date; expiry recalculated; daily views and request usage reset to zero immediately.
- Admin does not need to reselect the same package during renewal.
- Package change while active applies immediately, starts a new calendar-month cycle from change date, recalculates expiry and resets daily views/request usage to zero.
- This new-cycle rule supersedes any earlier usage-preservation rule.
- Package change/upgrade is performed only by Admin from Admin Panel.
- User may contact Admin by WhatsApp/phone for renewal or upgrade.
- Expiry reminder emails: 3 days before expiry and on expiry date.
- Reactivation confirmation email includes new expiry date.
- Dashboard shows package name, expiry date and remaining days.
- Dashboard shows daily profile views used/limit, requests sent/limit, and remaining counts.

### 8.4 Daily limits and reset
- Each package has daily profile-view and daily request limits.
- Both limits reset at 12:00 AM Pakistan Time (Asia/Karachi), not on a rolling 24-hour basis.
- Package change or reactivation resets both usages immediately.
- Profile views count unique profiles per user per PKT calendar day. Opening a new profile consumes one view. Revisiting the same profile that day does not consume another. On the next day, viewing it counts again.
- Request usage is consumed only when a request is successfully sent.
- Pending, accepted, rejected and ignored requests all count toward the daily request limit.
- A cancelled pending request does not refund usage.
- Warning threshold is configurable/derived from package settings only if already provided; no exact threshold was confirmed. If no threshold is specified, do not invent one; use a clear limit-reached message.
- Warnings are temporary corner toast messages, auto-disappear after a few seconds, and reappear on page refresh/open while usage remains at/above configured warning threshold. They disappear after midnight reset.
- At profile-view limit: user may continue browsing cards but cannot open additional full profiles. Previously viewed profiles remain accessible under the same-day unique-view rule. Show: `Your daily profile view limit has been reached. Your limit will reset at 12:00 AM PKT.` Provide Admin WhatsApp/phone upgrade contact.
- At request limit: user may browse full profiles subject to view limit but cannot send more requests. Disable/unavailable Send Request. Show: `Your daily request limit has been reached. Your limit will reset at 12:00 AM PKT.` Existing pending requests are unaffected. Provide Admin WhatsApp/phone upgrade contact.

## 9. Search and discovery

- Filters: City, Age, Salary/Monthly Income, Caste/Community.
- All filters are optional. No filters means all eligible opposite-gender profiles.
- Filter combination uses AND across selected categories.
- Age: inclusive minimum and maximum age; based on calculated age from DOB.
- Salary: candidate Monthly Income field. User selects a minimum salary band and maximum salary band from predefined bands. Maximum band must be greater than minimum band; equal/reversed selection is invalid and blocked.
- Example bands include Rs. 30,000–40,000; Rs. 40,000–50,000; Rs. 50,000–60,000; continuing in Rs. 10,000 increments up to Rs. 190,000–200,000.
- City and caste/community choices come from Admin-managed predefined lists.
- Search only includes active, eligible, opposite-gender profiles with complete mandatory fields.
- Sort by profile completion date, newest first. Do not rank by package.
- Numbered pagination: 10 profiles per page, page numbers plus Next/Previous.
- Keep filters while moving between pages.
- Any filter change resets pagination to page 1.
- If no matches: show `No matching profiles found.` and a Clear Filters action.
- Never automatically relax filters.

## 10. Wishlist

- Users can add/remove any visible profile at any time.
- Wishlist is private; only its owner can view it.
- Other users cannot see who added them.
- Adding/removing does not notify profile owner.
- Wishlist does not consume profile-view or request limits.
- Adding to Wishlist does not send a connection request.
- User Dashboard displays Wishlist first.

## 11. Connection requests and WhatsApp access

- A user can send a request from an eligible full profile, subject to daily request limit.
- No repeated request to the same recipient ever, including after rejection or sender cancellation.
- Pending requests do not expire automatically.
- Recipient can accept or reject a pending request.
- Sender can cancel/withdraw only a pending request.
- Cancellation does not refund daily request usage.
- After sender cancellation, recipient receives dashboard notification; status is Cancelled and recipient cannot accept/reject.
- Accepted and rejected requests cannot be cancelled by sender.
- Accepted requests permit both users to see each other's WhatsApp numbers and start direct WhatsApp chat.
- WhatsApp visibility is conditional: both accounts must be eligible/active, neither is suspended/inactive, and connection has not been Admin Removed.
- Full residential address remains hidden even after acceptance.
- Multiple accepted connections are allowed; no maximum was defined.
- Accepted connection is permanent for users; neither can disconnect it.
- Only Admin can remove an accepted connection.
- Admin removal changes connection status to `Admin Removed`; both users immediately lose WhatsApp visibility; both receive dashboard notifications; neither can send a new request to the same person. Keep record for Admin tracking.
- Reviews remain visible even if the accepted connection is later Admin Removed.
- During account suspension, accepted connection record/status remains unchanged, but WhatsApp visibility is temporarily hidden. If restored, visibility returns.

## 12. Notifications

- Notifications are dashboard notifications unless an email is explicitly specified.
- New received request: recipient receives dashboard notification and can open request to accept/reject.
- Request accept/reject result: sender receives dashboard notification with Accepted or Rejected status.
- New notifications start Unread. Opening marks Read. Read notifications remain available.
- Users cannot manually delete notifications.
- Admin can manage notifications. Deleting a notification must not delete its related request/connection record.
- Sender cancellation of pending request notifies recipient.
- Admin removal of accepted connection notifies both parties.
- Admin removal of profile picture notifies owner.
- Admin removal of review notifies reviewer.
- Admin rejection of Success Story notifies submitter.
- No email/SMS for ordinary request accept/reject events unless specifically listed in another rule.
- Notification count/alerts do not consume package limits.

## 13. Profile reviews

- Only users with an Accepted Request can review each other.
- One review per reviewer per profile, permanently.
- Rating 1–5 stars is mandatory; written comment is optional.
- Review publishes immediately; no Admin approval.
- Reviewer can edit own review; changes publish immediately.
- Reviewer can delete own review anytime; it disappears and no longer contributes to average rating.
- If reviewer deletes their review, they cannot submit another review for that same profile.
- Users cannot edit/delete other users' reviews.
- No public replies.
- Reviews appear on the reviewed user's public profile and in their dashboard.
- Admin can view all reviews and search by reviewer or profile owner.
- Admin can remove inappropriate reviews but cannot edit their content.
- Admin removal makes review non-public, notifies reviewer, and prevents restoration/resubmission. Retain a removed record for Admin tracking.
- Reviews remain visible after Admin removes the accepted connection.

## 14. Success Stories

- Users can submit their own Success Stories.
- Fields: Story Title (required), Story Description (required), Couple's Names (required), Photo (optional).
- New submission status is Pending and is not public.
- Admin must approve before publication.
- Before publishing, show this confirmation:
  `Are you sure both members of the couple have given consent to publish their names, story and photo (if provided)?`
- Actions: Confirm & Publish / Cancel.
- Users can edit only while Pending.
- After publication, user cannot edit directly; changes must be requested from Admin.
- Admin may permanently reject a story. Submitter receives dashboard notification. Rejected story cannot be edited or resubmitted; retain rejection record.
- Admin may permanently delete a published story.
- Permanent deletion requires confirmation:
  `Permanently Delete Success Story? Are you sure you want to permanently delete this Success Story? This action will also delete its uploaded media and cannot be undone.`
- Actions: Yes, Delete Permanently / Cancel.
- Cancel leaves story unchanged.
- On confirmed permanent deletion, remove story and its media files; no public record remains.

## 15. Public website pages and content management

### Public pages
- Home
- About Us
- Services
- Packages
- Contact Us
- Login

### Home
- Home page content is fixed in V1.
- Admin cannot edit headings, text, images or banners.
- Changes require developer support.
- UGC videos shown on Home are fixed; Admin cannot manage them in V1.

### About Us
- About Us content and images are fixed in V1.
- Admin cannot edit them.
- UGC videos shown on About Us are fixed.
- Changes require developer support.

### Services
- Admin can add, edit and remove services.
- Each service contains: Service Name, Short Description, Detailed Description, one image.
- Admin can upload/replace one image per service.
- Admin controls display order from Admin Panel.
- Changes appear on public Services page.
- Do not add benefits/features lists or service-specific WhatsApp buttons; not selected.

### Packages
- Admin can edit package name, description, displayed features, image, price and daily limits.
- One image per package, replaceable.
- Public fixed order: Basic → Royal → Premium → Personalized.
- Admin cannot change order or deactivate packages.
- All features visible publicly.
- PKR prices.
- Package-specific WhatsApp prefilled message button.

### Contact Us and Chat queries
- Public visitors can view Contact Us page.
- Login is required before submitting a Contact Us/Chat query.
- Admin receives query in Admin Panel and can reply through website.
- User sees reply in dashboard.
- User and Admin can see full conversation history in same conversation.
- Replies do not create separate queries.
- Query status management (Open/Replied/Closed) was explicitly skipped; do not build it in V1.
- Contact page exact public contact details were not finalized. Use configurable Admin WhatsApp/contact email settings where available; do not invent contact details.

## 16. Admin Panel modules

Implement the Admin functions supported by the rules above:
- Dashboard summary/stats.
- User management: view, create, approve, reject, restore, suspend, reactivate, update status, soft-delete; assign/change package; manage registration records.
- Package management: edit names, descriptions, features, image, price and limits; fixed four packages.
- City management.
- Caste/Community management.
- Services management including image and ordering.
- Query/conversation management and replies.
- Review management/search/removal.
- Success Story moderation and publication/deletion.
- Website settings only where explicitly included in V1 proposal, such as Admin WhatsApp number, logo and public bank account details if still required by the signed scope. Do not implement online payment processing.
- Single Admin account settings.

## 17. Backup and operational rules

- Automatic daily MySQL database backup.
- Keep one latest successful backup.
- Write new backup to temporary location, validate success, then atomically promote it and delete previous backup.
- If new backup fails, retain previous successful backup.
- Backup files must not be publicly accessible.
- Log backup status/failure.
- Document how to restore and test restoration in a safe non-production environment.
- One local VPS backup is not protection against VPS/disk loss. Recommend an off-server encrypted copy separately; do not silently add it to V1.
- Database backup does not automatically include uploaded media files.

## 18. V1 exclusions / V2 backlog

Do not implement unless user later approves:
- Online payments/payment gateway/checkout.
- Direct package selection during registration or package purchase on Packages page.
- Package upgrade request workflow/button in user dashboard.
- Multiple Admin/staff accounts or granular roles.
- Admin-managed Home page content.
- Admin-managed About Us page content.
- Admin-managed UGC videos.
- Query status labels Open/Replied/Closed.
- Public unauthenticated enquiry submission.
- Service benefits/features list or per-service WhatsApp CTA.
- Automatic WhatsApp/SMS sending or WhatsApp API integration.
- AI matchmaking/recommendations.
- User-to-user live chat beyond the defined query conversation with Admin.
- Hard deletion of user records.
- Unapproved fields, filters or matching algorithms.
- Any feature not stated in V1.

## 19. Unresolved details — do not fabricate

Record and surface only when implementation truly requires them:
1. Exact package prices and daily limits for Basic, Royal, Premium and Personalized.
2. Approved production City and Caste/Community option lists.
3. Exact mandatory-vs-optional flag for each profile form field if the signed form/proposal does not specify it.
4. Final public brand name, logo, colors, approved text, images and fixed UGC video URLs.
5. Admin WhatsApp number, contact email, SMTP credentials, domain and production server credentials.
6. Whether any website settings from the original proposal (logo, bank details, WhatsApp channel number) remain in final V1 scope.
7. Exact daily warning threshold for quota toast, if desired.
8. Expiry-date display wording: the agreed rule deactivates at 12:00 AM on the expiry date; UI should state the access end clearly.
9. Final database backup location and whether client approves an off-server backup in addition to the one retained local backup.

Never invent these values. Use environment variables, Admin settings, seed placeholders clearly marked as demo, or a documented blocker.
