# Codebase Cleanup Report

Summary of verified cleanup actions completed on `SMS_laravel_sem-MMP`.

## 1. Files & Directories Deleted (Zero-Reference Verified)

| Deleted Path | Count | Size Reclaimed | Reason |
|---|---:|---:|---|
| `public/global_assets/js/plugins/editors/ace/` | 300 files | 9.00 MB | Unused third-party Ace Editor bundle (`worker-xquery.js` alone was 4.72 MB); 0 references across the codebase. |
| `docs/archive/` | 58 files | ~0.60 MB | Obsolete, duplicated historical audit/remediation reports; 0 references in code, tests, or CI workflows. |
| `public/landing_assets/images/facilities/sports.jpg` | 1 file | 0.85 MB | Exact SHA256 duplicate (`54A647831657E0B8`) of referenced `sports_ground.jpg` and `events/sports_day.jpg`; 0 references. |
| `public/landing_assets/uploads/landing_favicon_1796392451.png` | 1 file | <0.1 MB | Superseded exact SHA256 duplicate (`AEC80F845F560EC3`) of `landing_favicon_1796628798.png`; 0 references. |
| `public/landing_assets/uploads/landing_logo_1796392451.png` | 1 file | <0.1 MB | Superseded exact SHA256 duplicate (`96E731B0F40BDFFF`) of `landing_logo_1796628798.png`; 0 references. |
| `.phpunit.result.cache` | 1 file | 5.5 KB | Temporary gitignored PHPUnit result cache in project root. |

**Total removed:** **362 files** (~**10.3+ MB** reclaimed).

## 2. Measured Before / After Directory Footprint

| Directory | Before | After | Delta |
|---|---|---|---|
| `public/` | 2,550 files (106.16 MB) | 2,247 files (96.24 MB) | **-303 files (-9.92 MB)** |
| `docs/` | 142 files (8.78 MB) | 85 files (8.43 MB)* | **-57 files (-0.35 MB)** |

\*Count prior to adding the final 3 reports (`CODEBASE_CLEANUP_REPORT.md`, `FINAL_PROJECT_STRUCTURE.md`, `TEST_RESULTS.md`).

## 3. Files Moved / Modified / Added

- **Files moved:** None (framework conventions preserved to avoid breaking routes, Blade includes, or autoloading).
- **Pre-existing uncommitted changes preserved untouched:** `D INSTALLATION_COMPLETE.txt`, `M resources/views/pages/pwa/offline.blade.php`.
- **New documentation created:**
  - `docs/CODEBASE_AUDIT.md`
  - `docs/CODEBASE_CLEANUP_REPORT.md`
  - `docs/FINAL_PROJECT_STRUCTURE.md`
  - `docs/TEST_RESULTS.md`

## 4. Intentionally Preserved Items (Safety Rule Enforcement)

- `public/landing_assets/sital00/` (74 files, 35.04 MB): Dynamically `glob()`ed by `resources/views/landing/events.blade.php` (lines 141–156) for the Campus Videos & Photo Gallery. Documented for future DB-backed gallery migration.
- `public/global_assets/js/demo_pages/`: Referenced by `resources/views/partials/login/inc_top.blade.php` and `resources/views/partials/inc_bottom.blade.php`.
- `public/global_assets/js/plugins/{editors,maps,visualization}/`: Follow-up scan confirmed `ckeditor` (73 hits), `summernote` (31 hits), `trumbowyg` (102 hits), `jvectormap` (16 hits), `echarts` (169 hits), and `dimple` (618 hits) inside `public/global_assets/js/demo_pages/`, so they were conservatively preserved to avoid breaking any Limitless demo/plugin reference.
- `docs/design/screenshots/` (32 PNG files, 8.2 MB): **Requires further verification** — 0 references in code, CI, or `docs/design/*.md`, but preserved as visual QA before/after artifacts unless explicitly approved for removal.
- `docs/frontend-modernization.md`: Referenced by `.github/workflows/ci.yml` and `.github/security/npm-exceptions.json`.
- Dependency manifests and lockfiles (`composer.json`, `composer.lock`, `package.json`, `package-lock.json`), migrations, seeders, and deployment configs.

## 5. Dependencies & Debug Code

- **Dependencies removed:** None (no breaking changes introduced during cleanup; `composer audit` findings and Laravel 8 → 10/11 upgrade path are documented in `docs/SECURITY_IMPLEMENTATION.md`).
- **Debug statements (`dd`, `dump`, `var_dump`, `print_r`, `ray`):** 0 found in `app/` and `routes/`.
- **Broken references to deleted paths:** 0 hits across `app/`, `resources/`, `routes/`, `config/`, `database/`, `tests/`, and `.github/`.
