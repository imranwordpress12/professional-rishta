# Database Backup and Restore Procedure

## Backup Behavior

The scheduled command is `backup:database`. It runs daily at 02:30 Asia/Karachi and stores dumps outside the public web root.

Default location:

`storage/app/private/backups/latest.sql`

The directory can be changed with `BACKUP_DIRECTORY`. A MySQL or MariaDB dump is created with `mysqldump`; a local SQLite database is copied for development/testing.

The backup process:

1. Creates a timestamped temporary dump.
2. Checks that the process exits successfully and the dump is non-empty.
3. Performs a basic dump/header or SQLite integrity check.
4. Moves the existing latest backup aside as `previous.sql`.
5. Atomically promotes the verified temporary dump to `latest.sql`.
6. Deletes `previous.sql` only after promotion succeeds.
7. If promotion or verification fails, retains `latest.sql` and records the failure.

The scheduled command and manual command use the same implementation. Never place the backup directory under `public/`.

## Manual Run

```sh
php artisan backup:database
php artisan schedule:list
```

`BackupRun` records are available in the Admin dashboard summary.

## MySQL Restore Test

The restore test must use a disposable database, not production.

```sh
mysql -u <test-user> -p -e "CREATE DATABASE professional_rishta_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u <test-user> -p professional_rishta_restore_test < /secure/path/storage/app/private/backups/latest.sql
DB_CONNECTION=mysql DB_DATABASE=professional_rishta_restore_test php artisan migrate:status
```

For a production restore, stop application writes or enable maintenance mode, retain a copy of the current database, restore to the production database only with explicit authorization, run `php artisan migrate:status`, then verify login and critical records.

## Limitations

This retains only one latest successful database backup on the same server. Server/disk failure can destroy both database and backup. An encrypted off-server copy is strongly recommended.

This backup does not include uploaded profile photos or Success Story media. Media backup and restore must be implemented and tested separately before claiming complete data protection.
