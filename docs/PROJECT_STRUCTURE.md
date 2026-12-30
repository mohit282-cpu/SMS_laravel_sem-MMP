# Project Structure

Clean, Laravel 8 convention-aligned directory layout for `SMS_laravel_sem-MMP`.

```text
SMS_laravel_sem-MMP/
├── .github/                  # CI/CD workflows (ci.yml, cd.yml) and security policy baselines
├── app/
│   ├── Console/
│   │   ├── Commands/         # Artisan CLI commands (db:backup, db:restore, sms:install, webpush:vapid, Nepal locations)
│   │   └── Kernel.php        # Scheduled tasks (daily compressed DB backup at 02:00)
│   ├── Helpers/              # Shared helpers (Qs, Mk, Pay, NepaliHelper)
│   ├── Http/
│   │   ├── Controllers/      # HTTP controllers (Auth, Billing, MyParent, SuperAdmin, SupportTeam, API, HealthCheck)
│   │   ├── Middleware/       # SecurityHeaders, RequestObservability, EnforceIdempotencyKey, RBAC guards
│   │   └── View/Composers/   # Shared navigation/shell view composers
│   ├── Jobs/                 # Async queue jobs (SendWebPushNotification)
│   ├── Logging/              # TapJsonLogger & RedactSensitiveDataProcessor (structured JSON + secret redaction)
│   ├── Models/               # Eloquent domain models
│   ├── Providers/            # App, Auth, Event, and RouteServiceProvider (named rate limiters)
│   ├── Repositories/         # Data access repositories
│   ├── Services/             # CacheService, CircuitBreaker, ImageOptimizationService, LatencyMetricsService, TracingService, Billing/Academic/Nepal services
│   └── Support/Testing/      # DatabaseSafetyGuard (isolated test DB protection)
├── bootstrap/                # Laravel application bootstrap & cache
├── config/                   # Env-backed config (app, cache, database, hashing, logging, queue, session, services)
├── database/                 # Migrations, seeders, factories
├── docs/
│   ├── deployment/           # Reference Nginx config & deployment assessments
│   ├── design/               # Design plan, QA report, responsive checklist
│   ├── handover/             # Operational & school handover guides
│   ├── audit/                # Focused audit summaries
│   └── *.md                  # Active engineering, cleanup, architecture, security, reliability, observability, and test reports
├── public/
│   ├── assets/               # Application-specific CSS, JS (smart-search.js, ux-helpers.js, ux-polish.css), images, icons
│   ├── global_assets/        # Limitless UI template assets (unused Ace Editor bundle removed)
│   ├── landing_assets/       # Public portal media (verified duplicates removed; dynamic sital00 gallery preserved)
│   └── .htaccess             # Rewrite rules, Brotli + gzip compression, cache headers, dotfile blocking
├── resources/                # Blade templates, localization strings, frontend source assets
├── routes/                   # web.php, api.php, console.php, channels.php
├── storage/                  # Rotating logs, framework cache/sessions/views
├── tests/                    # PHPUnit Feature and Unit test suites
├── .env.example              # Documented environment variable template
├── composer.json / .lock     # PHP dependencies and lockfile
├── package.json / .lock      # Node/Mix build dependencies and lockfile
├── phpunit.xml               # PHPUnit configuration
└── webpack.mix.js            # Laravel Mix asset pipeline configuration
```

## Key Responsibilities

- **`app/Http/Controllers/`** — Handles HTTP request validation, authorization delegation, and responses.
- **`app/Services/`** — Encapsulates reusable business logic and platform infrastructure (caching, circuit breakers, tracing, metrics, image optimization, grading, billing).
- **`app/Http/Middleware/`** — Cross-cutting security headers, observability headers/metrics, atomic idempotency keys, and role-based access guards.
- **`app/Logging/`** — Attaches structured service metadata and recursively redacts sensitive fields before logs are persisted.
- **`config/`** — Single source of truth for environment variables (`config:cache` safe).
- **`routes/api.php` & `routes/web.php`** — API and web routing with named rate limiters (`api`, `auth`, `search`, `mutations`) and RBAC middleware.
