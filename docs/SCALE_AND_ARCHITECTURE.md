# Production Scale, Security & Architecture Guide

This document summarizes the architectural decisions, trade-offs, and manual infrastructure steps supporting the 5-phase production-readiness refactor.

## Phase 1: Performance & Optimization
- **Centralized Caching (`App\Services\CacheService`):** Redis-ready cache layer (`CACHE_DRIVER=redis` in production) with versioned namespace keys and automatic invalidation on `Setting` model `saved`/`deleted` events. Falls back safely to origin if Redis is temporarily unreachable.
- **API Pagination:** Bounded offset pagination (`page`, `per_page`, default `50`, max `200`) on `NepalLocationController` API routes returning `{data, meta}` for backward compatibility.
- **Brotli + Gzip Compression:** Enabled in `public/.htaccess` (`mod_brotli` with `mod_deflate` fallback) and `docs/deployment/nginx-production.conf`.
- **WebP Optimization (`App\Services\ImageOptimizationService`):** Converts JPEG/PNG uploads to WebP with max-width capping (`1920px`) when `ext-gd` has WebP enabled; falls back cleanly to original format otherwise.
- **N+1 Elimination:** `HomeController::dashboard()` parent children metrics now run 3 batched `GROUP BY` aggregate queries instead of `3 * N` per-child queries.
- **Debounced Search:** `public/assets/js/smart-search.js` debounces at `300ms` and cancels stale requests via `AbortController` + jqXHR abort. Landing event filtering is debounced at `300ms` with an actionable empty state.

## Phase 2: Security Hardening
- **Argon2id Hashing (`config/hashing.php`):** Default driver `argon2id` (`65536` KiB memory, `4` iterations, `1` thread; configurable via `ARGON_*` / `HASH_DRIVER`). Legacy bcrypt hashes continue to verify seamlessly; Laravel can rehash on next login via `Hash::needsRehash()`.
- **Secure Cookies (`config/session.php`):** Env-configurable `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `SESSION_SECURE_COOKIE=true` (default in production), and `SESSION_ENCRYPT=true` (default in production).
- **Rate Limiting (`RouteServiceProvider`):** Named limiters (`api`, `auth`, `search`, `mutations`) keyed by authenticated user ID or client IP, configured via `config('app.rate_limits.*')`.
- **Server-Side Secrets & CSP:** Zero `env()` calls inside Blade views. Optional `CSP_REPORT_ONLY` header supported in `SecurityHeaders`.
- **SQL Injection & RBAC:** All queries use parameterized Eloquent/Query Builder bindings; protected routes enforce role middleware (`super_admin`, `admin`, `teamSA`, `teamSAT`, `teamAccount`, `teamLibrary`, `my_parent`).

## Phase 3: Reliability & Observability
- **W3C TraceContext & Request Correlation (`TracingService`, `RequestObservability`):** Every response includes `X-Request-Id`, `traceparent`, and `Server-Timing`. Slow queries (`>= SLOW_QUERY_MS`) and slow/5xx requests (`>= SLOW_REQUEST_MS`) emit structured JSON alerts without logging PII or bound SQL values.
- **Structured JSON Logging (`config/logging.php`):** Use `LOG_CHANNEL=json` in production to write structured JSON logs via `Monolog\Formatter\JsonFormatter` ready for Loki/ELK/Datadog/CloudWatch.
- **p95/p99 Latency Monitoring (`LatencyMetricsService`):** Rolling ring-buffer histogram per route group exposed at `GET /health/metrics` (protected by Super Admin session or `X-Health-Key` / Bearer `HEALTH_CHECK_SECRET`).
- **Explicit Timeouts:** `DB_TIMEOUT=5` applied via `PDO::ATTR_TIMEOUT` (`mysql` & `pgsql`), and `HTTP_TIMEOUT=10` / `HTTP_CONNECT_TIMEOUT=5` applied in `PwaService`.
- **OpenTelemetry Export:** `TracingService` captures OpenTelemetry-shaped spans and reads `OTEL_EXPORTER_OTLP_ENDPOINT` for collector forwarding when deploying an OTel sidecar/agent.

## Phase 4: UI/UX Polish
- **Shared Utilities (`public/assets/css/ux-polish.css`, `public/assets/js/ux-helpers.js`):**
  - GPU-accelerated transitions (`.sms-view-enter`) honoring `prefers-reduced-motion: reduce`.
  - Layout-matched skeleton loaders (`.sms-skeleton`, `.sms-skeleton-line`, `.sms-skeleton-card`).
  - Explicit `aspect-ratio` containers and `width`/`height` + `loading="lazy" decoding="async"` attributes on landing/event images to prevent CLS.
  - Actionable empty state (`.sms-empty-state`) and `window.smsOptimisticAction()` helper with automatic rollback on failure.

## Phase 5: Scalability (1M+ Users Readiness)
- **Circuit Breaker (`App\Services\CircuitBreaker`):** Redis/Cache-backed `closed -> open -> half_open` state machine guarding external push gateway calls in `PwaService` with fast-fail fallback.
- **Idempotency Keys (`EnforceIdempotencyKey` middleware):** Available as route middleware `idempotency` (optional when header sent) or `idempotency:required` (rejects missing header with `400`). Replays cached 2xx–4xx responses with `X-Idempotent-Replay: true` and rejects payload mismatches with `422`. Complements existing DB-backed `payment_idempotency_keys` in `BillingService`.
- **Stateless Horizontal Scaling:** Set `CACHE_DRIVER=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`, and `FILESYSTEM_DRIVER=s3` so multiple app instances share zero local disk or in-memory state.

## Manual Infrastructure Checklist (Cannot Be Handled in Code Alone)
1. **Redis Cluster / Sentinel:** Provision managed Redis for cache, sessions, rate limiters, circuit breaker state, idempotency keys, and Horizon/queue workers.
2. **Object Storage (S3 / R2):** Set `FILESYSTEM_DRIVER=s3` with `AWS_*` credentials and CDN origin fronting for static media & WebP assets.
3. **Load Balancer & Health Probes:**
   - Liveness probe: `GET /health/liveness`
   - Readiness probe: `GET /ready` (or `GET /health/readiness`)
   - Scrape/alert metrics: `GET /health/metrics` with `X-Health-Key: $HEALTH_CHECK_SECRET` (alert when `has_p95_alert == true`).
4. **Queue Workers (Supervisor / Kubernetes):** Run `php artisan queue:work redis --sleep=3 --tries=3 --timeout=60` in replicated worker pods.
5. **Automated Backups & DR:** Ensure cron runs `php artisan schedule:run` every minute so `db:backup --compress --include-files --retention-days=30` executes daily at `02:00`; configure off-site replication (S3 cross-region) and run quarterly restore drills (`php artisan db:restore`).
6. **Nginx / Edge Compression:** Deploy `docs/deployment/nginx-production.conf` or terminate TLS + Brotli at Cloudflare / AWS ALB / Envoy.
7. **OTel Collector:** Run an OpenTelemetry Collector sidecar and set `OTEL_EXPORTER_OTLP_ENDPOINT` if exporting spans to Jaeger/Tempo/Datadog.
8. **CI/CD Rollbacks:** `.github/workflows/cd.yml` validates commit SHA, CI gate, release archive, and readiness probe (`/health/readiness`) with automated rollback procedures documented in `docs/CI_CD_ROLLBACK_GUIDE.md`.
