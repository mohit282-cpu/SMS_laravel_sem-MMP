# Scalability Architecture Guide

This document defines how the platform scales horizontally as a stateless application tier.

## 1. Stateless Application Server Design
To run multiple PHP-FPM / app instances behind a load balancer with zero local state:

| Subsystem | Env Variable | Recommended Production Value |
|---|---|---|
| Cache | `CACHE_DRIVER` | `redis` |
| Sessions | `SESSION_DRIVER` | `redis` |
| Queues | `QUEUE_CONNECTION` | `redis` |
| File Storage | `FILESYSTEM_DRIVER` | `s3` (S3 / Cloudflare R2 / MinIO) |
| Structured Logs | `LOG_CHANNEL` | `json` (collected centrally) |
| Distributed Rate Limiting | `CACHE_DRIVER` | `redis` |
| Circuit Breaker State | `CACHE_DRIVER` | `redis` |
| Idempotency Keys | `CACHE_DRIVER` | `redis` |

## 2. Background Job Queue
- Queue connections (`sync`, `database`, `beanstalkd`, `sqs`, `redis`) are configured in `config/queue.php`.
- Failed jobs are tracked in `failed_jobs`.
- Expensive async work (e.g. `App\Jobs\SendWebPushNotification`) is dispatched out of synchronous requests.
- **Worker command (production):**
  ```bash
  php artisan queue:work redis --sleep=3 --tries=3 --timeout=60 --max-time=3600
  ```

## 3. Load Balancing & Health Probes
- Reference upstream pool configuration is provided in `docs/deployment/nginx-production.conf` (`least_conn`, `max_fails=3`, `fail_timeout=15s`, `keepalive 32`).
- Probe endpoints (excluded from access logs and latency percentile skew):
  - Liveness: `GET /health/liveness`
  - Readiness: `GET /ready` and `GET /health/readiness`
  - Diagnostics: `GET /health/diagnostic` (requires Super Admin or `X-Health-Key` / Bearer `HEALTH_CHECK_SECRET`)
  - Metrics: `GET /health/metrics` (requires Super Admin or `X-Health-Key` / Bearer `HEALTH_CHECK_SECRET`)

## 4. Capacity Note
Supporting very high user counts (e.g. 1M+ users) is an architectural target requiring real infrastructure (managed Redis cluster, primary/read-replica database, autoscaling app tier, CDN + object storage, dedicated queue workers) and validated load testing in an isolated staging environment.
