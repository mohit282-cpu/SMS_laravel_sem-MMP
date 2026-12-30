# Reliability Engineering Guide

This document details fault-tolerance, timeout, backup, rollback, and idempotency mechanisms implemented in the application.

## 1. Idempotency Keys (`App\Http\Middleware\EnforceIdempotencyKey`)
- Attached as `idempotency` middleware on financial/payment routes (and usable as `idempotency:required`).
- Uses atomic `Cache::add()` for in-flight lock acquisition, preventing duplicate concurrent execution across requests and horizontal instances (eliminating the `get()`-then-`put()` race condition).
- Returns:
  - `400` if missing in `required` mode or invalid format
  - `409 Conflict` if an identical request is currently processing
  - `422 Unprocessable Entity` if the same key is reused with a different request payload
  - Cached 2xx–4xx response with `X-Idempotent-Replay: true` for safe retries
  - Clears lock on 5xx errors to allow safe retries
- Falls back gracefully if Redis/cache is unreachable so database-level unique constraints (`payment_idempotency_keys`) continue protecting integrity.

## 2. Circuit Breaker (`App\Services\CircuitBreaker`)
- Cache/Redis-backed `closed → open → half_open → closed` state machine guarding external service calls (e.g. Web Push gateway in `PwaService`).
- Configurable via `CIRCUIT_BREAKER_THRESHOLD` (default `5`) and `CIRCUIT_BREAKER_RECOVERY` (default `60s`).
- Wraps cache reads/writes in `try/catch` so a cache outage fails open rather than crashing requests.
- Exposes `getStatus(string $serviceName)` and `snapshot(array $services)` for monitoring dashboards.

## 3. Explicit Timeouts
- **Database:** `DB_TIMEOUT` (default `5s`) applied via `PDO::ATTR_TIMEOUT` for `mysql` and `pgsql` in `config/database.php`.
- **HTTP Clients:** `HTTP_TIMEOUT` (default `10s`) and `HTTP_CONNECT_TIMEOUT` (default `5s`) in `config/app.php`.
- **OTLP Export:** Hard-capped at `min(3, http_timeout)` and `min(2, http_connect_timeout)` so telemetry never blocks user requests.
- **Nginx FastCGI:** `fastcgi_connect_timeout 5s`, `fastcgi_read_timeout 30s`, `fastcgi_send_timeout 30s` in `docs/deployment/nginx-production.conf`.

## 4. Automated Database Backups
- Scheduled in `App\Console\Kernel::schedule()`:
  ```php
  $schedule->command('db:backup --compress --include-files --retention-days=30')
      ->dailyAt('02:00')
      ->withoutOverlapping();
  ```
- Restoration command: `php artisan db:restore` (see `docs/DATABASE_BACKUP_RESTORE_GUIDE.md` for DR drill instructions).
- **Production requirement:** Ensure system cron executes `php artisan schedule:run` every minute and replicate backups off-site (e.g., S3 cross-region with encryption at rest).

## 5. Deployment & Automatic Rollback
- `.github/workflows/cd.yml` validates commit SHA, CI gate, release archive, and readiness probe (`/health/readiness`).
- Rollback procedures are documented in `docs/DEPLOYMENT_AND_ROLLBACK_GUIDE.md` and `docs/ROLLBACK-PROCEDURE.md`.
- Destructive database migrations are never automatically reversed; backward-compatible expand/contract migrations are required.
