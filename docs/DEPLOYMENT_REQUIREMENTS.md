# Deployment Requirements Guide

This document lists the environment configuration and external infrastructure required to run the platform with all performance, security, reliability, and scalability features active.

## 1. Runtime Requirements
- PHP `^8.2` (tested on PHP `8.5.13` CLI with OPcache enabled)
- Extensions: `pdo_mysql` (or `pdo_pgsql`), `mbstring`, `openssl`, `json`, `ctype`, `gd` (with WebP support for image optimization), `curl`
- Database: MySQL 8+ (strict mode, `utf8mb4_unicode_ci`) or PostgreSQL
- Redis 6+ (recommended for cache, sessions, queues, rate limiting, circuit breakers, and idempotency keys)
- Node.js / npm (for compiling assets via `npm run production`)

## 2. Key Environment Variables (see `.env.example`)
- **Core:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `FORCE_HTTPS=true`, `HEALTH_CHECK_SECRET=...`
- **Redis & Stateless Tier:** `CACHE_DRIVER=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`, `FILESYSTEM_DRIVER=s3`, `REDIS_CLIENT=predis`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`
- **Security:** `HASH_DRIVER=argon2id`, `ARGON_MEMORY=65536`, `ARGON_TIME=4`, `ARGON_THREADS=1`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `CSP_REPORT_ONLY=`
- **Rate Limits:** `RATE_LIMIT_API=60`, `RATE_LIMIT_AUTH=10`, `RATE_LIMIT_SEARCH=60`, `RATE_LIMIT_MUTATIONS=30`
- **Timeouts & Observability:** `DB_TIMEOUT=5`, `HTTP_TIMEOUT=10`, `HTTP_CONNECT_TIMEOUT=5`, `LOG_CHANNEL=json`, `LOG_MAX_DAYS=14`, `SLOW_REQUEST_MS=1000`, `SLOW_QUERY_MS=250`, `P95_ALERT_MS=800`, `OTEL_EXPORTER_OTLP_ENDPOINT=`
- **Circuit Breaker:** `CIRCUIT_BREAKER_THRESHOLD=5`, `CIRCUIT_BREAKER_RECOVERY=60`
- **Cache TTLs:** `CACHE_SETTINGS_TTL=600`, `CACHE_PUBLIC_TTL=300`, `CACHE_LOCATIONS_TTL=3600`, `CACHE_DASHBOARD_TTL=120`

## 3. Infrastructure Components Requiring External Deployment
The following are configured/documented in the repository but require provisioning on the target hosting environment:
1. **Managed Redis / Sentinel** (for shared cache, sessions, queues, rate limiting, circuit breakers, idempotency).
2. **Object Storage (S3 / Cloudflare R2 / MinIO)** with `AWS_*` credentials for stateless file uploads.
3. **Reverse Proxy / Load Balancer** using `docs/deployment/nginx-production.conf` (TLS termination, Brotli + gzip compression, FastCGI upstream pool, health probes).
4. **Supervisor / Process Manager** running `php artisan queue:work redis --sleep=3 --tries=3 --timeout=60`.
5. **Cron Scheduler** running `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1` for daily compressed backups at `02:00`.
6. **Off-Site Encrypted Backup Storage** and periodic restore drills (`php artisan db:restore`).
7. **OpenTelemetry Collector** (optional) when exporting spans via `OTEL_EXPORTER_OTLP_ENDPOINT`.
