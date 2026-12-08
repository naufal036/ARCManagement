# ARCManagement Production Deployment

This application runs on Laravel 13.40, PHP 8.5, MySQL 8.4, and compiled Vite assets.

## 1. Prepare the host

Install PHP 8.5 with the extensions required by `composer check-platform-reqs`, Composer 2, MySQL 8.4, Node.js/npm for builds, and a web server configured to serve the `public` directory. Enable HTTPS before accepting user traffic.

Create a database and a least-privilege application user. Confirm that the database user can create and alter tables before applying migrations.

## 2. Deploy the source

```bash
git fetch origin
git checkout main
git pull --ff-only origin main
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
```

Do not run `migrate:fresh`, `db:wipe`, or a mass rollback on a production database.

## 3. Configure `.env`

Copy `.env.example` to `.env` and set production values:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-production-domain.example
APP_KEY=               # generate once with: php artisan key:generate --show

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=arcmanagement
DB_USERNAME=arcmanagement_app
DB_PASSWORD=replace-with-a-secret

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
LOG_LEVEL=warning
```

Set mail, Redis, object storage, and queue values to the services actually provisioned by the host. Never commit `.env`, credentials, or private storage files.

## 4. Backup and migrate

Take a verified database backup before changing schema. Review the pending migration list, then apply migrations normally:

```bash
php artisan migrate:status
php artisan migrate --force
```

The project-assignment identity-document migration is nullable and preserves existing assignment rows. Verify `project_assignments` contains `npwp_path`, `npwp_file_name`, `skk_path`, and `skk_file_name` after migration.

## 5. Storage and caches

```bash
php artisan storage:link
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

The `local` and `private` disks must remain outside the public web root. Only the intended `public` disk should be exposed through `public/storage`.

## 6. Runtime services

Run the queue worker under the host process manager when queued work is enabled:

```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

Schedule Laravel's scheduler every minute if scheduled commands are enabled:

```cron
* * * * * cd /var/www/arcmanagement && php artisan schedule:run >> /dev/null 2>&1
```

Restart workers after every release so they load the new code.

## 7. Smoke test after deployment

Check the health route `/up`, then verify login, role navigation, client search, project assignment, private document download, Kurva S week input, report numbering, Excel/PDF exports, and language switching for both Indonesian and English.

Run the non-destructive verification commands:

```bash
php artisan about
php artisan route:list --except-vendor
php artisan test --compact
```

## 8. Rollback

If a release fails, stop new traffic, preserve logs and the database backup, restore the previous application artifact, and restart workers. Do not run a destructive database rollback automatically; reverse a migration only after reviewing its data-safety impact and obtaining an explicit approval.
