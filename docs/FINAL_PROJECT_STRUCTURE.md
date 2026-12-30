# Final Project Structure

Overview of the cleaned `SMS_laravel_sem-MMP` repository following standard Laravel 8 conventions.

```text
SMS_laravel_sem-MMP/
├── .github/                  # CI/CD workflows (ci.yml, cd.yml) and security policy baselines
├── app/
│   ├── Console/Commands/     # Artisan CLI commands (backup, restore, install, VAPID, Nepal locations)
│   ├── Helpers/              # Shared helpers (Qs, Mk, Pay, NepaliHelper)
│   ├── Http/
│   │   ├── Controllers/      # HTTP controllers (Auth, Billing, MyParent, SuperAdmin, SupportTeam, API/Health)
│   │   ├── Middleware/       # SecurityHeaders, RequestObservability, EnforceIdempotencyKey, RBAC guards
│   │   └── View/Composers/   # Shared shell view composers
│   ├── Jobs/                 # Async queue jobs (SendWebPushNotification)
│   ├── Logging/              # Structured JSON logger tap & sensitive data redaction processor
│   ├── Models/               # Eloquent domain models
│   ├── Providers/            # Service providers (App, Auth, Event, Route/rate-limiters)
│   ├── Repositories/         # Data access repositories
│   ├── Services/             # Domain & platform services (Cache, CircuitBreaker, ImageOptimization, LatencyMetrics, Tracing, Billing, etc.)
│   └── Support/Testing/      # Database safety guard for isolated PHPUnit runs
├── bootstrap/                # Laravel application bootstrap
├── config/                   # Centralized env-backed configuration (cache, database, hashing, logging, queue, session, services)
├── database/                 # Migrations, seeders, factories
├── docs/
│   ├── deployment/           # Production Nginx config & deployment assessments
│   ├── design/               # Design plan, QA checklist, before/after screenshots
│   ├── handover/             # School handover & operations guides
│   ├── audit/                # Focused audit summaries
│   └── *.md                  # Active engineering, security, reliability, scalability, observability, cleanup & test docs
├── public/
│   ├── assets/               # Application-specific CSS, JS (smart-search, ux-helpers), images, icons
│   ├── global_assets/        # Limitless UI assets (unused Ace Editor bundle removed)
│   ├── landing_assets/       # Public portal media (verified duplicates removed; dynamic sital00 gallery preserved)
│   └── .htaccess             # Rewrite rules, Brotli + gzip compression, cache headers, dotfile blocking
├── resources/                # Blade views, lang translations, source CSS/JS
├── routes/                   # web.php, api.php, console.php, channels.php
├── storage/                  # Rotating logs, cache, sessions, compiled views
├── tests/                    # PHPUnit Feature & Unit suites
├── .env.example              # Documented environment template
├── composer.json / .lock     # PHP dependencies
├── package.json / .lock      # Frontend build dependencies
├── phpunit.xml               # Test runner configuration
└── webpack.mix.js            # Laravel Mix asset build configuration
```
