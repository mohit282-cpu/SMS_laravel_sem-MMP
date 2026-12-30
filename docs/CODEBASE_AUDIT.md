# Codebase Audit Report

Initial discovery and engineering assessment for `SMS_laravel_sem-MMP` (Laravel `8.83.29`, PHP `8.5.13`).

## 1. Directory Inventory (Excluding `vendor`, `node_modules`, `.git`)

| Directory | Files | Size (MB) | Primary Responsibility |
|---|---:|---:|---|
| `public` | 2,550 | 106.16 | Compiled/static frontend assets, icons, Limitless theme, uploaded landing media |
| `docs` | 142 | 8.78 | Engineering docs, handover guides, audit reports, obsolete archives, design screenshots |
| `resources` | 236 | 2.62 | Blade views, translations, frontend JS/CSS sources |
| `app` | 272 | 1.25 | Controllers, Models, Services, Repositories, Middleware, Helpers, Logging, Jobs, Commands |
| `tests` | 101 | 0.86 | PHPUnit Feature and Unit test suites |
| `database` | 103 | 0.60 | Migrations, seeders, factories |
| `storage` | 56 | 0.32 | Logs, framework cache/sessions/views |
| `.github` | 13 | 0.14 | CI/CD workflows and security policy baselines |
| `config` | 15 | 0.05 | Laravel configuration files |
| `routes` | 4 | 0.04 | `web.php`, `api.php`, `console.php`, `channels.php` |
| `bootstrap` | 5 | 0.02 | Application bootstrap |

## 2. Verified Unnecessary Files / Directories (Safe to Delete)

| Path | Count | Size | Evidence |
|---|---:|---:|---|
| `public/global_assets/js/plugins/editors/ace/` | 300 files | 9.00 MB | Zero references to `editors/ace`, `ace.js`, `ace/ace`, or `worker-xquery` in `app/`, `resources/`, `routes/`, `config/`, `database/`, or `tests/`. |
| `docs/archive/` | 58 files | ~0.6 MB | Historical duplicate audit/remediation reports with zero references in code, tests, or `.github/`. |
| `public/landing_assets/images/facilities/sports.jpg` | 1 file | 0.85 MB | Exact SHA256 duplicate (`54A647831657E0B8`) of referenced `sports_ground.jpg` and `events/sports_day.jpg`; 0 code references. |
| `public/landing_assets/uploads/landing_favicon_1796392451.png` | 1 file | small | Exact SHA256 duplicate (`AEC80F845F560EC3`) of newer `landing_favicon_1796628798.png`; 0 code references. |
| `public/landing_assets/uploads/landing_logo_1796392451.png` | 1 file | small | Exact SHA256 duplicate (`96E731B0F40BDFFF`) of newer `landing_logo_1796628798.png`; 0 code references. |
| `.phpunit.result.cache` | 1 file | 5.5 KB | Gitignored temporary PHPUnit cache artifact in root directory. |

## 3. Preserved Items Flagged for Manual/Future Review

- **`public/landing_assets/sital00/` (74 files, 35.04 MB):** **PRESERVED.** `resources/views/landing/events.blade.php` lines 141–156 dynamically `glob()` all `*.mp4` and image files in this directory to render the Campus Videos & Photo Gallery. Contains exact SHA256 duplicates of assets in `public/landing_assets/uploads/` (including `nglPQdEL8rRQ7FqzFvkd6sebI3MLkkXUGoNM8dtq.mp4` matching `mmp_hero_bg.mp4`). Recommended future step: replace dynamic `glob()` with a curated DB/gallery manifest so duplicate uploads can be safely consolidated.
- **`public/global_assets/js/demo_pages/`:** **PRESERVED.** Referenced in `resources/views/partials/login/inc_top.blade.php` and `resources/views/partials/inc_bottom.blade.php`.
- **`docs/frontend-modernization.md`:** **PRESERVED.** Explicitly referenced by `.github/workflows/ci.yml` and `.github/security/npm-exceptions.json`.
- **Debug statements:** 0 `dd()`, `dump()`, `var_dump()`, `print_r()`, or `ray()` calls found in `app/` or `routes/`.
- **Empty directories:** 0 empty directories outside `vendor/`, `node_modules/`, `.git/`, and `storage/`.

## 4. Security & Technical Debt Summary

- `composer audit` reports **89 advisories affecting 17 packages** and **2 abandoned packages** (`fruitcake/laravel-cors`, `swiftmailer/swiftmailer`), driven by the Laravel 8 / Symfony 5.4 / Dompdf < 3.1.6 baseline. Documented in `docs/SECURITY_IMPLEMENTATION.md` with a staged upgrade roadmap.
- No credentials or `.env` files are tracked; `.gitignore` properly excludes `.env`, `*.bak`, `*.sql`, `*.dump`, `.phpunit.result.cache`, `vendor/`, and `node_modules/`.
