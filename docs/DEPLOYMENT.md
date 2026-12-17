# Ubuntu VPS Deployment Notes

## Required Services

- Ubuntu 24.04 or supported LTS
- PHP 8.3 CLI/FPM with required Laravel extensions
- Nginx
- MySQL 8
- HTTPS with a valid certificate
- Composer
- Optional Node/Vite is not required to operate the checked-in static Bootstrap assets

## Production Environment

Copy `.env.example` to `.env` and set real values for:

- `APP_NAME`, `APP_ENV=production`, `APP_URL`, `APP_KEY`
- `APP_DEBUG=false`
- MySQL host, port, database, user and password
- `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`
- SMTP and `MAIL_FROM_*`
- `ADMIN_INITIAL_EMAIL`, `ADMIN_INITIAL_PASSWORD` and `CNIC_HASH_KEY`
- `ADMIN_WHATSAPP_NUMBER`, `ADMIN_CONTACT_EMAIL`
- `BACKUP_DIRECTORY` outside `public/`

Never commit `.env`, credentials or private backup files.

## Laravel 12/13 Lifecycle and Framework Note

The workspace currently resolves Laravel 13.46.0, while the project rules originally specified Laravel 12. Before production launch, either explicitly approve the installed Laravel 13 major version or pin/downgrade to Laravel 12. Laravel 12 lifecycle support details are documented in `RULES.md` and `MASTER_PROMPT (1).md`. Do not silently switch framework majors during deployment.

## Application Preparation

```sh
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan optimize
```

Run migrations only after a verified database backup and explicit deployment approval.

## Scheduler

Add one Cron entry for the application user:

```cron
* * * * * cd /var/www/professional-rishta && php artisan schedule:run >> /dev/null 2>&1
```

This runs the 00:01 PKT subscription expiry job and 02:30 PKT database backup.

## Queue

Database queue is configured. Run and supervise:

```sh
php artisan queue:work --tries=3 --timeout=120
```

Use Supervisor with restart and log settings appropriate for the VPS.

## HTTPS/Nginx

- Redirect port 80 to HTTPS.
- Use TLS 1.2+ and enable HSTS after HTTPS is verified.
- Serve `public/` as the web root.
- Deny access outside `public/`, including `storage/`, `.env`, migrations and backups.
- Use PHP-FPM with the application files owned by a deployment user and not writable by the web server where practical.

Example Certificate setup:

```sh
sudo certbot --nginx -d example.com -d www.example.com
```

Replace `example.com` only with the approved production domain.

## Permissions

```sh
sudo chown -R deploy:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 750 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 640 {} \;
```

Keep `BACKUP_DIRECTORY` protected and readable only by the application/deployment account.

## Rollback

1. Put the application into maintenance mode.
2. Switch Nginx or the release symlink to the previous known-good release.
3. Restore database only from the verified latest backup if schema/data changed and explicitly approved.
4. Run `php artisan optimize:clear`, then restore cached configuration for the old release.
5. Verify login, Admin access and package/profile workflows.

Do not run destructive database commands on production.
