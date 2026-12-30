# Production Deployment & 5-Minute Rollback Runbook

**Application:** Manmohan Memorial Polytechnic (MMP) — CTEVT 6-Semester Diploma Portal & ERP  
**Stack (Locked):** PHP `8.2+` / `8.4`, Laravel `8.40`, MySQL `8.0` / MariaDB `10.4+`, Redis (`predis`), Node `14` (Laravel Mix 2 / Webpack 3 / Vue 2 / Bootstrap 4 / jQuery), PHPUnit `9`.

---

## 1. Pre-Deploy Safety Checklist
1. Confirm GitHub Actions CI (`php-tests`, `frontend-build`, `composer-audit`, `npm-audit`, `integration-gate`) is green on `main`.
2. Tag the release commit before deploying:
   ```bash
   git tag -a vYYYY.MM.DD-1 -m "Production release YYYY-MM-DD"
   git push origin vYYYY.MM.DD-1
   ```
3. Take an immediate pre-deploy backup (DB + uploaded files):
   ```bash
   /opt/cpanel/ea-php84/root/usr/bin/php artisan db:backup --compress --include-files --retention-days=30
   ```
4. Verify production `.env` contains safe non-dev values:
   - `APP_ENV=production`, `APP_DEBUG=false`, fresh `APP_KEY`, exact `APP_URL=https://mmp.edu.np`
   - `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `FORCE_HTTPS=true`
   - `HASH_DRIVER=argon2id` (verify runtime `PASSWORD_ARGON2ID` is enabled)
   - `REDIS_CLIENT=predis`, `CACHE_DRIVER=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`
   - `LOG_CHANNEL=json`, `TRUSTED_PROXIES`, `HASHIDS_SALT`, `HEALTH_CHECK_SECRET`
   - `MAIL_*` (SMTP), `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`
   - Override `DEFAULT_STUDENT_PASSWORD` and `DEFAULT_PARENT_PASSWORD`

---

## 2. Deployment Commands (On Server)
Use the PHP 8.4 binary on cPanel (`/opt/cpanel/ea-php84/root/usr/bin/php`).

```bash
cd /path/to/mmp_sms
git fetch origin --tags
git checkout vYYYY.MM.DD-1

composer install --no-dev --prefer-dist --optimize-autoloader

# Build assets on Node 14 (skip if deploying prebuilt CI release archive)
# npm ci && npm run prod

# Never run migrate:fresh or db:wipe on production!
/opt/cpanel/ea-php84/root/usr/bin/php artisan migrate --force
/opt/cpanel/ea-php84/root/usr/bin/php artisan optimize:clear
/opt/cpanel/ea-php84/root/usr/bin/php artisan config:cache
/opt/cpanel/ea-php84/root/usr/bin/php artisan route:cache
/opt/cpanel/ea-php84/root/usr/bin/php artisan view:cache
/opt/cpanel/ea-php84/root/usr/bin/php artisan queue:restart
```

Sync updated static assets (`public/manifest.json`, `public/.htaccess`, `public/assets/`, `public/landing_assets/`) if your hosting splits `public_html/` from the Laravel root, and verify `storage/fonts` and `storage/logs` are writable.

---

## 3. Queue Worker & Scheduler Setup

**Cron (required for automated daily `02:00` backups and scheduled tasks):**
```cron
* * * * * cd /path/to/mmp_sms && /opt/cpanel/ea-php84/root/usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

**Supervisor (`/etc/supervisor/conf.d/mmp-worker.conf`):**
```ini
[program:mmp-worker]
process_name=%(program_name)s_%(process_num)02d
command=/opt/cpanel/ea-php84/root/usr/bin/php /path/to/mmp_sms/artisan queue:work redis --sleep=3 --tries=3 --backoff=10 --max-time=3600
autostart=true
autorestart=true
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/mmp_sms/storage/logs/worker.log
```

---

## 4. 5-Minute Human Smoke Test (Post-Deploy)
1. **Health & Headers:** Visit `/health/liveness` (`200 alive`), `/ready` (`200 ready`), `/health/metrics` (must return `403` without `X-Health-Key`). Confirm HTTPS redirect, Brotli/Gzip, and `no-cache` on `/sw.js` & `/manifest.json`.
2. **Public Portal:** Check `/`, `/about`, `/campus-events`, `/contact`, `/offline` at desktop & 375px mobile width (zero console errors, zero 404 assets).
3. **RBAC / IDOR (Incognito):** Confirm unauthenticated access to `/dashboard`, `/payments/manage`, `/super_admin/settings` redirects/returns `403`; malformed Hashid URL returns `404` (not `500`).
4. **Core User Journey (Slow 3G):** Sign in (verify Argon2id rehash succeeds), double-click a form submit (no duplicate rows), generate one PDF/receipt, change password test on staging account, and verify logout + browser Back button cannot view private cached HTML.
5. **Backup & Alert Check:** Confirm today's backup archive exists and is non-empty; confirm `storage/logs/laravel.log` emits structured JSON without passwords/tokens.

---

## 5. 5-Minute Rollback Procedure
If any P0 check fails:

```bash
cd /path/to/mmp_sms
git checkout <PREVIOUS_RELEASE_TAG>

composer install --no-dev --prefer-dist --optimize-autoloader
/opt/cpanel/ea-php84/root/usr/bin/php artisan optimize:clear
/opt/cpanel/ea-php84/root/usr/bin/php artisan config:cache
/opt/cpanel/ea-php84/root/usr/bin/php artisan route:cache
/opt/cpanel/ea-php84/root/usr/bin/php artisan view:cache
/opt/cpanel/ea-php84/root/usr/bin/php artisan queue:restart
```

Only if a destructive database change occurred, restore from the pre-deploy snapshot (verify on a staging DB first):
```bash
/opt/cpanel/ea-php84/root/usr/bin/php artisan db:restore <backup-file.sql.gz>
```

---

## 6. Restore Verification & Manual External Checks
- **Monthly backup drill:** Restore the latest off-server backup into a disposable DB and verify row counts on `users`, `student_records`, `marks`, and `payment_records`.
- **Email DNS:** Ensure SPF, DKIM, and DMARC TXT records are configured for `mmp.edu.np`.
- **Live Push & SMTP:** Send a test password-reset email and a Web Push alert to a real mobile device.
- **Server Hardening:** Confirm TLS certificate auto-renewal, `public/` docroot isolation (direct `/.env` returns `403`/`404`), and rotate `~/public_html/error_log`.
