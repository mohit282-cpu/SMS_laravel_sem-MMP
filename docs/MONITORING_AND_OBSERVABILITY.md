# Monitoring and Observability Guide

This document describes request correlation, latency metrics, distributed tracing, and structured JSON logging implemented in `SMS_laravel_sem-MMP`.

## 1. Request Correlation & W3C TraceContext (`App\Http\Middleware\RequestObservability`)
Every HTTP response includes:
- `X-Request-Id` — preserved from valid incoming header or generated (`32` hex chars)
- `traceparent` — W3C TraceContext header (`00-{trace_id}-{span_id}-01`)
- `Server-Timing` — `app;dur={ms}`

Slow requests (`>= SLOW_REQUEST_MS`, default `1000ms`) and `5xx` responses emit structured warnings with `event`, `request_id`, `trace_id`, `method`, `route`, `status`, and `duration_ms` (zero PII or request bodies).

## 2. P50 / P95 / P99 & Average Latency Monitoring (`App\Services\LatencyMetricsService`)
- Tracks a rolling window of up to `200` samples per route group (`TTL 3600s`, capped at `50` groups).
- Exposed via `GET /health/metrics` (protected by Super Admin session or `X-Health-Key` / Bearer `HEALTH_CHECK_SECRET`).
- Reported fields per route group:
  - `requests`
  - `errors_5xx`
  - `error_rate`
  - `sample_size`
  - `avg_ms`
  - `p50_ms`
  - `p95_ms`
  - `p99_ms`
  - `max_ms`
  - `p95_alert` (`true` when `p95_ms > P95_ALERT_MS`, default `800ms`)

## 3. OpenTelemetry Distributed Tracing (`App\Services\TracingService`)
- Captures OpenTelemetry-shaped spans (`trace_id`, `span_id`, `parent_span_id`, `name`, `start_time_unix_nano`, `end_time_unix_nano`, `duration_ms`, `status`, `attributes`), capped at `50` spans per request.
- Emits slow-query telemetry (`>= SLOW_QUERY_MS`, default `250ms`) via `DB::listen()` in `AppServiceProvider` without logging bound SQL parameter values.
- `flushToOtlp()` exports spans as OTLP/HTTP JSON to `OTEL_EXPORTER_OTLP_ENDPOINT` (appending `/v1/traces` if omitted) with short connect/read timeouts and zero exceptions propagated if the collector is unreachable.

## 4. Structured JSON Logging with Rotation & Redaction
- `config/logging.php` defines the `json` channel using `Monolog\Handler\RotatingFileHandler` (`storage/logs/laravel-json.log`, retained for `LOG_MAX_DAYS`, default `14` days) and `Monolog\Formatter\JsonFormatter`.
- `App\Logging\TapJsonLogger` attaches `App\Logging\RedactSensitiveDataProcessor`, which adds `service` and `environment` metadata and recursively redacts sensitive keys (`password`, `token`, `api_key`, `secret`, `authorization`, `cookie`, card/CVV fields, `vapid_private_key`).
