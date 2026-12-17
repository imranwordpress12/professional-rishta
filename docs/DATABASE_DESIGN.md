# DATABASE_DESIGN.md
# MySQL Database Design & ERD — Matrimonial Website V1

- **Database Engine:** MySQL 8.x (InnoDB, `utf8mb4_unicode_ci`)
- **Application Business Timezone:** `Asia/Karachi` (PKT, UTC+5)
- **Money Type:** `DECIMAL(10, 2)` (PKR, never float)
- **Sensitive Strings:** CNIC and WhatsApp numbers stored as strings (never integer types)

---

## 1. Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    registration_sequences {
        string name PK
        bigint last_number
    }

    packages {
        bigint id PK
        string slug UK
        string name
        text description
        json features
        string image_path
        decimal price_pkr
        int daily_profile_view_limit
        int daily_request_limit
        tinyint display_order UK
    }

    cities {
        bigint id PK
        string name UK
        boolean is_active
        int sort_order
    }

    castes {
        bigint id PK
        string name UK
        boolean is_active
        int sort_order
    }

    users {
        bigint id PK
        enum role
        string registration_number UK
        string name
        string email UK
        string password
        text cnic_encrypted
        char cnic_hash UK
        char cnic_last4
        string whatsapp_number
        enum gender
        string status
        string inactive_reason
        bigint current_package_id FK
        date subscription_starts_on
        date subscription_expires_on
        int quota_cycle
        timestamp profile_completed_at
        timestamp deleted_at
    }

    user_profiles {
        bigint id PK
        bigint user_id FK
        string father_name
        string mother_name
        date date_of_birth
        enum marital_status
        string sect
        bigint caste_id FK
        string education
        string job_business
        int monthly_income_pkr
        string height
        string complexion
        bigint city_id FK
        text residential_address
        string photo_path
        string father_profession
        string mother_profession
        tinyint total_siblings
        tinyint brothers_count
        tinyint sisters_count
        tinyint sibling_position
        text family_details
        string partner_preferred_age
        string partner_preferred_education
        string partner_preferred_location
        string partner_caste_preference
        string partner_sect_preference
        string partner_preferred_height
        string partner_marital_status
        string partner_job_preference
        text partner_family_preference
        text partner_other_preferences
    }

    package_assignments {
        bigint id PK
        bigint user_id FK
        bigint package_id FK
        bigint assigned_by_admin_id FK
        enum action_type
        decimal price_pkr_snapshot
        date starts_on
        date expires_on
    }

    daily_usage_counters {
        bigint id PK
        bigint user_id FK
        date pkt_date
        int quota_cycle
        int profile_views_used
        int requests_sent_used
    }

    profile_views {
        bigint id PK
        bigint viewer_id FK
        bigint viewed_user_id FK
        date pkt_date
        int quota_cycle
        timestamp created_at
    }

    wishlists {
        bigint id PK
        bigint user_id FK
        bigint target_user_id FK
        timestamp created_at
    }

    connection_requests {
        bigint id PK
        bigint sender_id FK
        bigint recipient_id FK
        enum status
        timestamp responded_at
        timestamp cancelled_at
        timestamp admin_removed_at
        bigint admin_removed_by FK
    }

    notifications {
        bigint id PK
        bigint user_id FK
        string type
        string title
        text body
        string related_type
        bigint related_id
        timestamp read_at
    }

    reviews {
        bigint id PK
        bigint reviewer_id FK
        bigint reviewed_user_id FK
        bigint connection_request_id FK
        tinyint rating
        text comment
        enum status
        bigint removed_by_admin_id FK
        timestamp removed_at
        timestamp deleted_by_reviewer_at
    }

    success_stories {
        bigint id PK
        bigint user_id FK
        string title
        text description
        string couple_names
        string photo_path
        enum status
        boolean consent_confirmed_by_admin
        timestamp consent_confirmed_at
        bigint moderated_by_admin_id FK
        timestamp published_at
        timestamp rejected_at
    }

    services {
        bigint id PK
        string name
        string short_description
        text detailed_description
        string image_path
        int display_order
    }

    query_conversations {
        bigint id PK
        bigint user_id FK
        timestamp last_message_at
    }

    query_messages {
        bigint id PK
        bigint conversation_id FK
        bigint sender_id FK
        text body
        timestamp created_at
    }

    site_settings {
        bigint id PK
        string key UK
        text value
    }

    audit_logs {
        bigint id PK
        bigint actor_id FK
        string action
        string subject_type
        bigint subject_id
        text summary
        timestamp created_at
    }

    email_logs {
        bigint id PK
        bigint user_id FK
        string mailable_class
        string recipient_email
        string status
        int attempts
        text last_error
        timestamp sent_at
    }

    backup_runs {
        bigint id PK
        string connection
        string backup_path
        string status
        bigint size_bytes
        text message
        timestamp started_at
        timestamp completed_at
    }

    packages ||--o{ users : "current_package"
    packages ||--o{ package_assignments : "assigned_in"
    users ||--o| user_profiles : "has_profile"
    cities ||--o{ user_profiles : "city"
    castes ||--o{ user_profiles : "caste"
    users ||--o{ package_assignments : "receives"
    users ||--o{ daily_usage_counters : "tracks_daily"
    users ||--o{ profile_views : "viewer"
    users ||--o{ profile_views : "viewed"
    users ||--o{ wishlists : "owns"
    users ||--o{ wishlists : "saved_as"
    users ||--o{ connection_requests : "sends"
    users ||--o{ connection_requests : "receives"
    users ||--o{ notifications : "receives"
    users ||--o{ reviews : "writes"
    users ||--o{ reviews : "receives"
    connection_requests ||--o{ reviews : "enables"
    users ||--o{ success_stories : "submits"
    users ||--o| query_conversations : "has_thread"
    query_conversations ||--o{ query_messages : "contains"
    users ||--o{ query_messages : "sends"
    users ||--o{ audit_logs : "actor"
    users ||--o{ email_logs : "recipient"
```

---

## 2. Migration Order & Table Specifications

Migrations are ordered strictly to satisfy foreign-key dependencies and support clean `migrate:fresh` execution across all chunks.

| Order | Migration | Key Columns, Indexes & Constraints | Chunk |
|---|---|---|---|
| 1 | `create_registration_sequences_table` | `name` (PK), `last_number` (`BIGINT UNSIGNED`). Seeded with `('member_registration', 0)`. | Chunk 1 |
| 2 | `create_packages_table` | `id`, `slug` (`UNIQUE`), `name`, `description`, `features` (`JSON`), `image_path`, `price_pkr` (`DECIMAL(10,2)`), `daily_profile_view_limit`, `daily_request_limit`, `display_order` (`TINYINT UNSIGNED UNIQUE`). Seeded with fixed 4 packages (`basic`, `royal`, `premium`, `personalized`) in order `1..4`. | Chunk 1 (scaffold) / Chunk 2 (full UI) |
| 3 | `create_cities_table` | `id`, `name` (`VARCHAR(100) UNIQUE`), `is_active` (`BOOLEAN DEFAULT true`), `sort_order`. | Chunk 1 |
| 4 | `create_castes_table` | `id`, `name` (`VARCHAR(100) UNIQUE`), `is_active` (`BOOLEAN DEFAULT true`), `sort_order`. | Chunk 1 |
| 5 | `create_users_table` (extend Laravel default) | `role` (`admin`/`user`), `registration_number` (`VARCHAR(20) NULL UNIQUE`), `name`, `email` (`UNIQUE`), `password`, `cnic_encrypted` (`TEXT NULL`), `cnic_hash` (`CHAR(64) NULL UNIQUE`), `cnic_last4` (`CHAR(4) NULL`), `whatsapp_number` (`VARCHAR(20) NULL`), `gender` (`male`/`female` nullable for Admin), `status` (`VARCHAR(30)` indexed), `inactive_reason`, `rejection_reason`, `suspension_reason`, `deletion_requested_at`, `current_package_id` (FK -> `packages.id`), `subscription_starts_on` (`DATE NULL`), `subscription_expires_on` (`DATE NULL` indexed), `expiry_reminder_3d_sent_for` (`DATE NULL`), `expiry_notice_sent_for` (`DATE NULL`), `quota_cycle` (`INT UNSIGNED DEFAULT 1`), `profile_completed_at` (`TIMESTAMP NULL` indexed), `deleted_at` (`softDeletes`). Also `password_reset_tokens` & `sessions`. | Chunk 1 |
| 6 | `create_user_profiles_table` | `user_id` (`UNIQUE` FK -> `users.id`), all 32 client-provided fields (`father_name`, `mother_name`, `date_of_birth`, `marital_status`, `sect`, `caste_id` FK, `education`, `job_business`, `monthly_income_pkr` `INT UNSIGNED`, `height`, `complexion`, `city_id` FK, `residential_address` `TEXT NULL`, `photo_path`, family fields, partner preference fields). Indexes on `(city_id)`, `(caste_id)`, `(date_of_birth)`, `(monthly_income_pkr)`. | Chunk 1 |
| 7 | `create_cache_and_jobs_tables` | Existing Laravel `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` migrations. | Chunk 1 |
| 8 | `create_site_settings_table` | `id`, `key` (`VARCHAR(100) UNIQUE`), `value` (`TEXT NULL`). | Chunk 1 |
| 9 | `create_email_logs_table` | `id`, `user_id` (nullable FK -> `users.id`), `mailable_class`, `recipient_email`, `status` (`queued`/`sent`/`failed`), `attempts`, `last_error`, `sent_at`. Index on `(status, created_at)`. | Chunk 1 |
| 10 | `create_audit_logs_table` | `id`, `actor_id` (nullable FK -> `users.id`), `action`, `subject_type`, `subject_id`, `summary` (no secrets/CNIC/passwords), `created_at`. Index on `(subject_type, subject_id)`. | Chunk 1 |
| 11 | `create_package_assignments_table` | `id`, `user_id` (FK), `package_id` (FK), `assigned_by_admin_id` (FK -> `users.id`), `action_type` (`approval_assignment`/`renewal`/`package_change`), `price_pkr_snapshot` (`DECIMAL(10,2)`), `starts_on` (`DATE`), `expires_on` (`DATE`), `notes`. Index on `(user_id, created_at)`. | Chunk 2 |
| 12 | `create_daily_usage_counters_table` | `id`, `user_id` (FK), `pkt_date` (`DATE`), `quota_cycle` (`INT UNSIGNED`), `profile_views_used` (`INT UNSIGNED`), `requests_sent_used` (`INT UNSIGNED`). `UNIQUE(user_id, pkt_date, quota_cycle)`. | Chunk 2 |
| 13 | `create_profile_views_table` | `id`, `viewer_id` (FK -> `users.id`), `viewed_user_id` (FK -> `users.id`), `pkt_date` (`DATE`), `quota_cycle` (`INT UNSIGNED`), `created_at`. `UNIQUE(viewer_id, viewed_user_id, pkt_date, quota_cycle)`. | Chunk 2 |
| 14 | `create_wishlists_table` | `id`, `user_id` (FK -> `users.id`), `target_user_id` (FK -> `users.id`), `created_at`. `UNIQUE(user_id, target_user_id)`. | Chunk 2 |
| 15 | `create_connection_requests_table` | `id`, `sender_id` (FK -> `users.id`), `recipient_id` (FK -> `users.id`), `status` (`pending`/`accepted`/`rejected`/`cancelled`/`admin_removed`), `responded_at`, `cancelled_at`, `admin_removed_at`, `admin_removed_by` (nullable FK -> `users.id`), `admin_removal_reason`. `UNIQUE(sender_id, recipient_id)`. Indexes on `(recipient_id, status)`, `(sender_id, status)`. | Chunk 2 |
| 16 | `create_notifications_table` | `id`, `user_id` (FK -> `users.id`), `type`, `title`, `body`, `related_type`, `related_id`, `read_at`. Index on `(user_id, read_at, created_at)`. No cascade delete to source entities. | Chunk 2 |
| 17 | `create_services_table` | `id`, `name`, `short_description`, `detailed_description`, `image_path`, `display_order` (`INT UNSIGNED`). Index on `(display_order)`. | Chunk 3 |
| 18 | `create_query_conversations_and_messages_tables` | `query_conversations`: `id`, `user_id` (`UNIQUE` FK -> `users.id`), `last_message_at`. `query_messages`: `id`, `conversation_id` (FK -> `query_conversations.id`), `sender_id` (FK -> `users.id`), `body` (`TEXT`), `created_at`. Index on `(conversation_id, created_at)`. | Chunk 3 |
| 19 | `create_reviews_table` | `id`, `reviewer_id` (FK -> `users.id`), `reviewed_user_id` (FK -> `users.id`), `connection_request_id` (FK -> `connection_requests.id`), `rating` (`TINYINT UNSIGNED`), `comment` (`TEXT NULL`), `status` (`published`/`deleted_by_reviewer`/`removed_by_admin`), `removed_by_admin_id` (nullable FK -> `users.id`), `admin_removal_reason`, `removed_at`, `deleted_by_reviewer_at`. `UNIQUE(reviewer_id, reviewed_user_id)`. Index on `(reviewed_user_id, status)`. | Chunk 3 |
| 20 | `create_success_stories_table` | `id`, `user_id` (FK -> `users.id`), `title`, `description`, `couple_names`, `photo_path`, `status` (`pending`/`published`/`rejected`), `consent_confirmed_by_admin` (`BOOLEAN`), `consent_confirmed_at`, `moderated_by_admin_id` (nullable FK -> `users.id`), `rejection_reason`, `published_at`, `rejected_at`. Index on `(status, published_at)`. | Chunk 3 |
| 21 | `create_backup_runs_table` | `id`, `status` (`running`/`success`/`failed`), `connection`, `backup_path`, `size_bytes`, `message`, `started_at`, `completed_at`. Index on `(status, created_at)`. | Chunk 4 |

---

## 3. Key Integrity & Privacy Invariants at DB Level

1. **No Duplicate CNIC / Email / Registration Number:** Enforced by `UNIQUE` indexes on `users.cnic_hash`, `users.email`, and `users.registration_number`. Rejected and soft-deleted rows remain in `users` so CNIC and `PR*` registration numbers remain permanently reserved.
2. **Unique Daily Views per PKT Day & Cycle:** `UNIQUE(viewer_id, viewed_user_id, pkt_date, quota_cycle)` guarantees repeated views of the same profile on the same PKT day do not double-count, while `quota_cycle` increment on package change/reactivation resets usage immediately.
3. **Permanent One-Review-Per-Pair Invariant:** `UNIQUE(reviewer_id, reviewed_user_id)` plus `status` (`published`, `deleted_by_reviewer`, `removed_by_admin`) acts as a durable tombstone—deleting or Admin-removing a review hides it publicly while permanently blocking resubmission.
4. **Notification Decoupling:** `notifications` references `related_type` + `related_id` without foreign-key `ON DELETE CASCADE` on `connection_requests`, ensuring Admin notification management never removes connection or request records.
5. **Success Story Hard Deletion:** When Admin confirms permanent deletion of a published story, the `success_stories` row and its uploaded photo file are permanently deleted; only a minimal `audit_logs` entry (without story text/photo) is kept for accountability.
