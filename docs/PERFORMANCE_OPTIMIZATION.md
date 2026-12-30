# Performance Optimization Guide

This document describes the performance engineering implemented in the School Management System (`SMS_laravel_sem-MMP`) and what requires production infrastructure to activate.

## 1. Redis Caching (`App\Services\CacheService`)
- **Backend:** Configured for Redis (`predis/predis` ^3.8) via `CACHE_DRIVER=redis`, `REDIS_CLIENT=predis`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `REDIS_CACHE_DB`. Falls back gracefully to origin callbacks when Redis is unavailable.
- **Cache Keys & TTLs (from `config/cache.php`):**
  - `sms:v1:settings:map` / `sms:v1:settings:all` (`CACHE_SETTINGS_TTL`, default `600s`)
  - `dashboard:statistics` (`CACHE_DASHBOARD_TTL`, default `120s`) — caches TeamSA aggregate dashboard counts (`total_students`, `total_classes`, `total_sections`, `total_books`, `total_exams`, `total_programs`, `total_departments`, `total_courses`, `pending_backlogs_count`, `programs_summary`)
  - `departments:active` (`CACHE_SETTINGS_TTL`, default `600s`)
  - `sms:v1:public:recent_events` / `sms:v1:public:recent_notices` (`CACHE_PUBLIC_TTL`, default `300s`)
  - `nepal_loc_provinces`, `nepal_loc_districts_p_{id}`, `nepal_loc_locals_d_{id}` (`CACHE_LOCATIONS_TTL`, default `3600s`)
- **Stampede Protection:** `CacheService::rememberWithLock()` acquires an atomic lock (`sms:lock:{key}`) with double-checked reads when supported by the cache store, falling back cleanly to `remember()`.
- **Invalidation:** Automatic invalidation on `Setting` mutations (`forgetSettings()`), public content (`forgetPublicContent()`), dashboard stats (`forgetDashboardStats()`), and departments (`forgetDepartments()`). Namespace versioning (`getNamespaceVersion()` / `bumpNamespaceVersion()`) supports grouped invalidation without requiring Redis tags.

## 2. API Pagination (`App\Http\Controllers\NepalLocationController`)
- `provinces()`, `districts()`, `localLevels()`, `apiProvinceDistricts()`, and `apiDistrictLocalGovernments()` enforce bounded pagination (`default: 50`, `max: 200`).
- Preserves the backward-compatible `{ "data": [...], "meta": { "current_page", "per_page", "total", "last_page", "has_more" } }` response contract.
- Supports search (`q`) and filtering (`province_id`, `district_id`) alongside pagination.

## 3. Brotli and HTTP Compression
- **Apache:** `public/.htaccess` enables `mod_brotli` with `mod_deflate` gzip fallback for text/CSS/JS/JSON/manifest/SVG/woff/woff2 assets, plus `Expires` and `Cache-Control` headers (`30d` static assets; `no-cache, no-store, must-revalidate` for `sw.js` and `manifest.json`).
- **Nginx:** `docs/deployment/nginx-production.conf` configures `brotli on` (`brotli_comp_level 5`), `gzip on` fallback, `gzip_vary on`, and immutable asset caching.
- **Verification note:** Live compression headers must be verified against the deployed reverse proxy/web server (`curl -H "Accept-Encoding: br" -I <url>`).

## 4. Image Optimization & WebP Pipeline (`App\Services\ImageOptimizationService`)
- Converts eligible JPEG/PNG uploads to WebP (default quality `82`, max width `1920px`) when `ext-gd` supports `imagewebp()`.
- **Decompression Bomb Guard:** `isWithinSafeDimensions()` checks `getimagesize()` against `MAX_PIXELS` (`25,000,000`) before decoding into memory.
- **Optional Thumbnails:** Supports `$thumbnailWidth` parameter to emit `{base}_thumb.webp` without modifying the original format if conversion fails.
- Preserves transparency for PNG uploads and leaves SVG/GIF/ICO untouched.

## 5. N+1 Query Elimination & Dashboard Optimization
- `HomeController::dashboard()` parent view uses 3 batched `GROUP BY` aggregate queries instead of `3 * N` per-child queries.
- `HomeController::dashboard()` TeamSA view uses `CacheService::getDashboardAdminStats()` instead of running 9+ aggregate queries on every page load.
- `NepalLocationController` selects only required columns and caches read-heavy location hierarchies.

## 6. Search Debouncing & Asset Loading
- `public/assets/js/smart-search.js` debounces search requests at `300ms` and cancels stale requests (`AbortController` / jqXHR abort).
- `public/assets/css/ux-polish.css` and `public/assets/js/ux-helpers.js` provide reduced-motion-safe transitions, skeleton loaders, explicit image aspect-ratio helpers to reduce CLS, actionable empty states, and `window.smsOptimisticAction()`.
