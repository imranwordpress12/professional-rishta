# V1 Handover and Known Limitations

## Admin Guide

- Approve/reject/restores/suspend/reactivate/soft-delete users.
- Assign mandatory packages during approval.
- Change or reactivate subscriptions from member detail pages.
- Manage fixed-order packages, cities, castes, services and contact settings.
- Remove accepted connections and inappropriate reviews.
- Publish Success Stories only after confirming both members consented.
- Permanent Success Story deletion removes the public record and uploaded media.
- Monitor failed emails and latest database backup status from the Admin dashboard.

## User Guide

- Login uses registration number plus password.
- Pending, rejected, inactive, suspended and deleted accounts cannot use dashboard features.
- Search only shows eligible opposite-gender profiles.
- Wishlist is private and does not consume quotas.
- A sent request consumes daily request usage even if later rejected or cancelled.
- Accepted connections show WhatsApp only while both accounts remain eligible.
- Reviews require accepted connection history and cannot be resubmitted after delete/removal.
- Success Stories remain Pending until Admin approves them.

## Known Limitations

- Exact production package prices and limits are not supplied.
- Approved production city/caste lists are not supplied.
- Brand assets, UGC video URLs, contact credentials and SMTP credentials are unresolved.
- Daily quota warning threshold is not configured.
- Database backup does not include uploaded media.
- No encrypted off-server backup was added.
- A single local backup is not disaster recovery.
- The workspace currently uses Laravel 13.46.0 rather than the originally specified Laravel 12 major.
