# Security Implementation Guide

This document summarizes the security controls verified in the codebase, along with known dependency advisories and operational hardening steps.

## 1. Password Hashing (Argon2id)
- `config/hashing.php` defaults to `argon2id` (`HASH_DRIVER=argon2id`) when `PASSWORD_ARGON2ID` is available, with OWASP-aligned defaults:
  - `ARGON_MEMORY=65536` (64 MiB)
  - `ARGON_TIME=4` iterations
  - `ARGON_THREADS=1`
- Legacy bcrypt hashes verify seamlessly and are transparently rehashed on successful login via `Hash::needsRehash()` inside `LoginController::authenticated()`.

## 2. Cookies, Sessions & Security Headers
- `config/session.php`:
  - `http_only`: `SESSION_HTTP_ONLY` (default `true`)
  - `same_site`: `SESSION_SAME_SITE` (default `lax`)
  - `secure`: `SESSION_SECURE_COOKIE` (defaults to `true` in `production`)
  - `encrypt`: `SESSION_ENCRYPT` (defaults to `true` in `production`)
  - `lifetime`: `SESSION_LIFETIME` (default `120` minutes)
- `App\Http\Middleware\SecurityHeaders` sets:
  - `X-Frame-Options: SAMEORIGIN`
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
  - `X-Permitted-Cross-Domain-Policies: none`
  - `Strict-Transport-Security` on HTTPS requests
  - Optional `Content-Security-Policy-Report-Only` via `CSP_REPORT_ONLY`.

## 3. API Rate Limiting
- Named limiters in `App\Providers\RouteServiceProvider` keyed by authenticated user ID or client IP (distributed automatically when `CACHE_DRIVER=redis`):
  - `api`: `RATE_LIMIT_API` (default `60`/min) — applied to `routes/api.php`
  - `auth`: `RATE_LIMIT_AUTH` (default `10`/min, keyed by normalized identity + IP)
  - `search`: `RATE_LIMIT_SEARCH` (default `60`/min)
  - `mutations`: `RATE_LIMIT_MUTATIONS` (default `30`/min)
- `LoginController` enforces `$maxAttempts = 5`, `$decayMinutes = 1` with IP-bound throttle keys.

## 4. Server-Side Secrets & Log Redaction
- All secrets are read via `env()` only inside `config/*.php` (safe for `php artisan config:cache`).
- `App\Logging\RedactSensitiveDataProcessor` (attached to the `json` log channel via `App\Logging\TapJsonLogger`) recursively redacts `password`, `password_confirmation`, `current_password`, `new_password`, `token`, `access_token`, `refresh_token`, `api_key`, `apikey`, `secret`, `client_secret`, `authorization`, `cookie`, `set-cookie`, `credit_card`, `card_number`, `cvv`, `cvc`, `pin`, and `vapid_private_key`.
- `public/.htaccess` and `docs/deployment/nginx-production.conf` block direct access to dotfiles and sensitive configuration files.

## 5. SQL Injection Prevention & RBAC
- Database access uses Eloquent and parameterized Query Builder bindings (`PDO::ATTR_EMULATE_PREPARES => false` on MySQL).
- Route groups enforce server-side RBAC middleware: `super_admin`, `admin`, `teamSA`, `teamSAT`, `teamAccount`, `teamLibrary`, `my_parent`, and `no_store` on sensitive downloads.
- Financial mutation routes attach both `idempotency` and `throttle:mutations` middleware.

## 6. Dependency Audit Findings (Honest Status)
Running `composer audit --no-interaction` on the current Laravel 8 lockfile reported **89 advisories affecting 17 packages** (including `dompdf/dompdf < 3.1.6` and `symfony/routing` 5.x) and **2 abandoned packages** (`fruitcake/laravel-cors`, `swiftmailer/swiftmailer`).
- No breaking major-version framework upgrade (Laravel 8 → 10/11) was applied during this enhancement pass.
- **Recommended remediation roadmap:** Plan a dedicated staged upgrade branch to migrate Laravel 8 → 10/11, replace `swiftmailer/swiftmailer` with `symfony/mailer`, remove `fruitcake/laravel-cors` in favor of built-in CORS, and upgrade `dompdf/dompdf` to `>=3.1.6`.
