# SEKOLAH — Deployment & Operational Runbook

## 1. Environment & Dependency Requirements
- PHP `>= 8.3` with extensions: `pdo`, `mbstring`, `openssl`, `xml`, `gd`/`zip` (for DomPDF & PhpSpreadsheet).
- Composer 2.x, Node.js 18+ & npm.
- `.env` production checklist:
  - `APP_ENV=production`, `APP_DEBUG=false`
  - `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`
  - `QUEUE_CONNECTION=database` (or `redis`) with supervisor worker running `php artisan queue:work --tries=3`
  - `FILESYSTEM_DISK=local` for private documents (library PDFs, registration docs, assignment attachments)

## 2. Deployment & Migration Plan
1. Put app in maintenance mode: `php artisan down`
2. Backup database & `storage/app` before running migrations.
3. Pull release & install dependencies: `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
4. Run migrations: `php artisan migrate --force`
5. Cache config/routes/views: `php artisan optimize`
6. Verify `/health` returns HTTP `200` with `{"status":"ok"}`.
7. Bring app online: `php artisan up`

## 3. Rollback Plan
1. `php artisan down`
2. Restore previous release directory and database backup if schema changed.
3. Run `php artisan optimize:clear` and `php artisan up`.

## 4. Backup & Restore Drill
- **Database**: Daily automated dump stored off-site with encryption; verify restore monthly to an isolated staging database and run `php artisan migrate:status`.
- **Private Storage**: Incremental sync of `storage/app/` (registration documents, library books, submissions).
- **Queue & Logs**: Monitor `failed_jobs` and `notification_delivery_logs`; redact PII from application logs.
