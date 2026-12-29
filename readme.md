<div align="center">

# 🎓 Manmohan Memorial Polytechnic — CTEVT Semester-System ERP
### *Budhiganga-4, Morang, Koshi Province, Nepal &bull; 3-Year / 6-Semester Diploma Portal & College Management System*

[![Laravel](https://img.shields.io/badge/Laravel-8.40-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B%20%2F%208.4-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%20InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![CTEVT Diploma](https://img.shields.io/badge/CTEVT-6_Semester_Diploma-0F4C81?style=for-the-badge)](https://ctevt.org.np)
[![PWA Ready](https://img.shields.io/badge/PWA-Installable%20%2B%20Offline-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white)](https://web.dev/progressive-web-apps/)
[![Nepal Localization](https://img.shields.io/badge/Nepal_Engine-Bikram_Sambat_BS%20%2B%20AD-DC143C?style=for-the-badge)](https://en.wikipedia.org/wiki/Bikram_Sambat)
[![RBAC Security](https://img.shields.io/badge/RBAC-7%20User%20Roles-0D9488?style=for-the-badge)](https://en.wikipedia.org/wiki/Role-based_access_control)
[![License](https://img.shields.io/badge/License-MIT-3B82F6?style=for-the-badge)](LICENSE)

<br/>

The **Manmohan Memorial Polytechnic (MMP) College Management System** is a multi-role **CTEVT Semester-System ERP & Public Campus Portal** built for Nepal's **3-Year (6-Semester) Diploma & Technical Programs**. It pairs the public campus portal (programs, facilities, notices, entrance results, events, media archive, and admissions desk) with a complete collegiate backend: Faculties, Departments, Programs (`DCOM`, `DIT`, `DCE`, `DEE` seed defaults alongside Mechanical & Electronics offerings), Semesters (`Sem I`–`Sem VI`), Core & Elective Courses, Internal/Final Assessments, SGPA/CGPA + CTEVT Division calculation, Backlogs/Retake clearance, Semester Billing, Official Academic Transcripts (HTML & PDF), **dual BS/AD calendars**, **Nepal 7-Province / 753-Palika localization**, **PWA offline readiness**, **VAPID Web Push**, and **production hardening for high-scale deployments**.

[📐 System Architecture](#-system-architecture) • [✨ Feature Modules](#-comprehensive-feature-modules) • [👥 Role Matrix](#-role-based-access-control-matrix) • [⚡ Production Hardening](#-production-architecture--observability) • [🚀 Quick Start](#-installation--quick-start) • [📖 Documentation](#-documentation-hub)

---

</div>

## 📐 System Architecture

Built on **Laravel 8**, **PHP 8.2+ / 8.4**, and **MySQL 8.0 InnoDB** with service-driven academic computation (`SemesterAcademicService`), centralized caching (`CacheService`), distributed request observability (`RequestObservability`, `LatencyMetricsService`, `TracingService`), downstream fault isolation (`CircuitBreaker`), and automated brand icon synchronization (`BrandIconSyncService`).

```mermaid
flowchart TD
    subgraph CLIENTS["🌐 Client Layer"]
        A1["💻 Desktop Browsers\n(Public Portal & ERP)"]
        A2["📱 Mobile & Tablet PWA\n(Touch Dock & Offline Cache)"]
    end

    subgraph SECURITY["🛡️ Security & Observability Gateway"]
        B1["🔒 HTTPS / TLS + SecurityHeaders (CSP)"]
        B2["📏 RequestObservability\n(X-Request-Id, traceparent, Server-Timing)"]
        B3["🚦 Named Rate Limiters\n(api, auth, search, mutations)"]
        B4["🚫 NoStorePrivateResponses & Idempotency Keys"]
        B5["🔐 Argon2id + 7-Role RBAC + Anti-SSRF Push Guard"]
    end

    subgraph CORE["⚙️ Core CTEVT Semester Engines"]
        C1["🎓 Departments, Programs & 6-Semesters"]
        C2["📊 SemesterAcademicService\n(Internal+Final, SGPA/CGPA, Division, Backlogs)"]
        C3["💳 BillingService & Idempotent Ledger (lockForUpdate)"]
        C4["🇳🇵 Nepal Engine (Dual BS/AD + 753 Palikas)"]
        C5["📚 Library, Timetable & Attendance"]
        C6["⚡ CacheService, ImageOptimizationService (WebP)"]
        C7["🔌 PwaService + CircuitBreaker (VAPID Web Push)"]
    end

    subgraph STORAGE["💾 Data & Infrastructure Layer"]
        D1[("🗄️ MySQL 8.0 / MariaDB\n(InnoDB, Timeout-bounded)")]
        D2[("⚡ Redis / File Cache & Queue")]
        D3["📁 Public & Private Storage\n(/media/storage fallback route)"]
    end

    CLIENTS --> SECURITY --> CORE --> STORAGE
```

---

## 👥 Role-Based Access Control Matrix

| Feature Module | Super Admin | Admin | Accountant | Librarian | Teacher | Student | Parent |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **System, Branding & Landing Settings** | ✅ Full | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Audit Logs & Metrics (`/health/metrics`)** | ✅ Full | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Programs, Departments & HODs** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | ❌ | ❌ |
| **Semesters, Batches & Electives** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | 👁️ Enrolled | ❌ |
| **Student Registration (Reg/Symbol No.)** | ✅ Full | ✅ Full | 👁️ Read | 👁️ Read | 👁️ Assigned | 👁️ Self | 👁️ Linked Wards |
| **Semester Promotion & Probation (PB)** | ✅ Full | ✅ Full | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Class Routine & Exam Routine** | ✅ Full | ✅ Full | 👁️ Read | 👁️ Read | 👁️ Assigned | 👁️ Enrolled | 👁️ Linked Wards |
| **Student & Staff Attendance** | ✅ Full | ✅ Full | ❌ | ❌ | ✅ Mark/Edit | 👁️ Self | 👁️ Linked Wards |
| **Board / Internal Exam Setup** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | 👁️ Read | 👁️ Read |
| **Internal + Final Marks Entry** | ✅ Full | ✅ Full | ❌ | ❌ | ✅ Assigned Courses | ❌ | ❌ |
| **Backlog & Re-exam Clearance Tracker** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | 👁️ Self Backlogs | ❌ |
| **Official Semester Transcript & PDF** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | 👁️ Self (PIN) | 👁️ Linked (PIN) |
| **Semester Fee Billing & Invoices** | ✅ Full | 👁️ Read | ✅ Full | ❌ | ❌ | 👁️ Self Invoices | 👁️ Linked Wards |
| **Payment Recording & Receipts** | ✅ Full | ❌ | ✅ Full | ❌ | ❌ | 👁️ Download | 👁️ Download |
| **Library Catalog, Loans & Fines** | ✅ Full | 👁️ Read | ❌ | ✅ Full | 👁️ Request | 👁️ Request | ❌ |
| **Study Materials & Syllabus** | ✅ Full | ✅ Full | ❌ | ❌ | ✅ Upload/Edit | 👁️ Download | 👁️ Download |
| **Notices & VAPID Push Alerts** | ✅ Publish | ✅ Publish | 👁️ Read | 👁️ Read | 👁️ Read | 👁️ Read | 👁️ Read |

*Legend: ✅ Full Access & Mutations • 👁️ Read-Only Scope • ❌ Access Prohibited*

---

## ✨ Comprehensive Feature Modules

### 🌐 1. Public Campus Portal (MMP)
- **Institutional Homepage (`/`)**: Campus hero video/poster, CTEVT Diploma programs (Information Technology, Civil, Electrical, Mechanical & Electronics Engineering), campus facilities, leadership messages, recent official notices, and happenings/events.
- **About (`/about`), Events & Media Archive (`/campus-events`), Entrance Results (`/entrance-results`), Contact & Admissions Desk (`/contact`)**: Responsive layouts with WCAG-compliant contrast, focus-trapped modals, debounced event search, lazy-loaded media, and empty states.

### 🎓 2. Programs, Departments & 6-Semester Hierarchy
- **Departments & HODs**: Manage academic departments (`COMP`, `CIVIL`, `ELEC`, `SCI`) with Head of Department assignments.
- **CTEVT Diploma Programs**: Seeded 3-Year / 6-Semester programs (`DCOM`, `DIT`, `DCE`, `DEE`) with automated semester (`Sem I`–`Sem VI`) and cohort/section provisioning.
- **Course & Elective Catalog**: Course codes, credit hours, lecture/tutorial/practical (`L-T-P`), core/elective/lab/project types, and per-course Internal + Final marking schemes.

### 📊 3. CTEVT Grading, SGPA/CGPA, Division & Transcripts
- **Internal + Final Evaluation**: Separate pass thresholds for Theory Internal, Theory Final, Practical Internal, and Practical Final assessments.
- **Semester & Cumulative Metrics (`SemesterAcademicService`)**: Automatic computation of **SGPA**, **CGPA**, **Aggregate Percentage**, **Earned Credits**, and official **CTEVT Division**.
- **Backlog & Re-exam Tracker**: Flags failed/`NG` papers into `student_backlogs`, tracks supplementary attempts, and clears backlogs into updated transcripts (`/marks/transcript/{student_id}` HTML & PDF).

### 💳 4. Semester Fee Billing & Financial Ledger
- **Batch Semester Invoices (`/payments/semester-billing`)**: Generate tuition, lab, exam, and hostel invoices per Program and Semester.
- **Idempotent Ledger (`BillingService`)**: InnoDB `lockForUpdate` transactions and idempotency keys prevent double charges; dual-dated BS/AD PDF receipts.

### 🏫 5. Branding, Favicons, Storage Fallback & PWA Sync
- **Logo vs. Favicon Separation (`/landing-settings`)**: `landing_logo` updates crests/headers; `landing_favicon` regenerates all favicons and PWA manifest icons (`72×72`–`512×512`) via `BrandIconSyncService`.
- **Deployment-Safe Storage Fallback**: `app/User.php::getPhotoAttribute()` and `app/Helpers/Qs.php` serve files via `asset('storage/...')` when the symlink exists and fall back to the path-traversal-safe `/media/storage/{path}` route when symlinks are unavailable on shared hosting.

### 🇳🇵 6. Nepal Localization, Library, Attendance & Routines
- **Dual BS/AD Calendar**: Algorithmic Bikram Sambat conversion across admissions, notices, receipts, and exam routines.
- **Nepal 753-Palika Cascade**: Paginated API (`/api/provinces`, districts, local governments, wards) with `page`/`per_page` bounds.
- **Library, Attendance & Routines**: Book circulation & overdue fines, daily/monthly student & staff attendance, and conflict-free class/exam routines.

---

## ⚡ Production Architecture & Observability

| Pillar | Implementation |
|---|---|
| **Performance** | `CacheService` (Redis/file TTLs + automatic invalidation on `Setting` updates across controllers), `ImageOptimizationService` (WebP conversion), bounded API pagination (`{data, meta}`), batched queries eliminating N+1 on dashboards, Brotli/Gzip in `public/.htaccess` & `docs/deployment/nginx-production.conf`, debounced search with `AbortController`, native `loading="lazy"`. |
| **Security** | `argon2id` password hashing (`config/hashing.php`), hardened session cookies (`HttpOnly`, `Secure`, `SameSite=Lax`), named rate limiters (`api`, `auth`, `search`, `mutations`), `SecurityHeaders` (with optional `CSP_REPORT_ONLY`), parameterized Eloquent/query builder access, granular RBAC, `PushEndpointValidator` anti-SSRF guard. |
| **Reliability & Observability** | `RequestObservability` middleware (`X-Request-Id`, W3C `traceparent`, `Server-Timing`), `LatencyMetricsService` (p95/p99), `TracingService`, structured `json` Monolog channel (`config/logging.php`), explicit DB & HTTP timeouts, slow-query listener, `/health/liveness`, `/ready`, and protected `/health/metrics`. |
| **UI/UX & Accessibility** | Shared `sms-design-system.css`, `ux-polish.css`, and `ux-helpers.js`; keyboard shortcuts (`Ctrl+K` global search, `Escape` & focus trap in modals), `:focus-visible` outlines, `44×44px` touch targets, `data-warn-unsaved` form guard, skeleton loaders, and semantic empty states. |
| **Scalability** | `CircuitBreaker` around external Web Push calls, `EnforceIdempotencyKey` middleware (`idempotency` alias), stateless Redis/S3-ready `.env.example` configuration documented in [`docs/SCALE_AND_ARCHITECTURE.md`](docs/SCALE_AND_ARCHITECTURE.md). |

---

## 🗂️ Project Structure & Directory Layout

```text
SMS_laravel_sem-MMP/
├── app/
│   ├── Console/Commands/        # Artisan CLI (college:seed, sms:install, db:backup, db:restore)
│   ├── Helpers/                 # Qs, Mk, Pay, NepaliHelper
│   ├── Http/
│   │   ├── Controllers/         # Landing, SupportTeam, Billing, SuperAdmin, HealthCheck, Ajax
│   │   └── Middleware/          # RequestObservability, SecurityHeaders, EnforceIdempotencyKey,
│   │                            # NoStorePrivateResponses, EnforcePasswordChange, SetLocale
│   ├── Models/                  # Program, Department, MyClass, Subject, StudentRecord, Setting, etc.
│   ├── Repositories/            # Data access layer
│   └── Services/                # SemesterAcademicService, BillingService, CacheService,
│                                # CircuitBreaker, LatencyMetricsService, TracingService,
│                                # ImageOptimizationService, BrandIconSyncService, PwaService
├── config/                      # app, cache, database, hashing, logging, services, session
├── database/
│   ├── migrations/              # Core SMS + CTEVT semester system tables
│   └── seeders/                 # CollegeSemesterSeeder, MmpWebsiteSeeder, ProductionReferenceSeeder
├── docs/
│   ├── archive/                 # Historical point-in-time audit & remediation reports
│   ├── audit/                   # Audit artifacts
│   ├── deployment/              # Nginx & deployment configs
│   ├── design/                  # Design references
│   ├── handover/                # Admin, backup, security & configuration handover guides
│   └── *.md                     # Active operational guides (SCALE_AND_ARCHITECTURE, DESIGN_SYSTEM, etc.)
├── public/
│   ├── assets/                  # CSS (sms-design-system, ux-polish, pwa), JS (custom, pwa, smart-search, ux-helpers)
│   ├── landing_assets/          # MMP portal CSS/JS, uploads, sital00 media, favicons & PWA icons
│   ├── manifest.json            # PWA Web Application Manifest
│   └── sw.js                    # Service Worker (offline cache & Web Push)
├── resources/
│   ├── js/                      # Laravel Mix entry (app.js, bootstrap.js)
│   ├── lang/                    # English & Nepali translations
│   └── views/                   # Public landing pages, auth, billing, dashboards & CTEVT modules
├── routes/                      # api.php, channels.php, console.php, web.php
└── tests/                       # Feature & unit test suites (PHPUnit 9)
```

---

## 🚀 Installation & Quick Start

### Prerequisites
- **PHP**: `8.2+` / `8.4` (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` with WebP, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, Argon2id)
- **Web Server**: Apache 2.4+ (`mod_rewrite`, `mod_brotli`/`mod_deflate`) or Nginx 1.20+ pointing to `public/`
- **Database**: MySQL `8.0+` or MariaDB `10.4+` (`InnoDB`, `utf8mb4`)
- **Composer**: `2.x`

### Local Setup

```bash
# 1. Install dependencies and configure environment
composer install --optimize-autoloader
cp .env.example .env
php artisan key:generate

# 2. Migrate and seed reference + CTEVT semester + MMP public portal data
php artisan migrate --force
php artisan db:seed --class=ProductionReferenceSeeder --force
php artisan db:seed --class=DormsTableSeeder --force
php artisan college:seed --full
php artisan db:seed --class=MmpWebsiteSeeder --force

# 3. Link storage and warm config/route/view caches
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Run locally
php artisan serve
```

> **Production Caches:** All closure routes have been moved to `UtilityController` and `TrustProxies` reads from `config()`, so `config:cache`, `route:cache`, and `view:cache` all succeed cleanly.
>
> **Production Web Push:** Generate VAPID keys and add `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, and `VAPID_SUBJECT` to `.env`:
> ```bash
> php -r "require 'vendor/autoload.php'; echo json_encode(\Minishlink\WebPush\VAPID::createVapidKeys()), PHP_EOL;"
> ```
>
> **Initial Super Admin:** Set `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_USERNAME`, `INITIAL_ADMIN_EMAIL`, and `INITIAL_ADMIN_PASSWORD` and run `php artisan db:seed --class=UsersTableSeeder --force`.

---

## 🧪 Testing & Quality Assurance

Tests run against the isolated `sms_laravel_test` database configured in `.env`. On PHPUnit 9, pass one test file per invocation so all files execute:

```bash
php vendor/bin/phpunit tests/Feature/ProductionArchitectureTest.php
php vendor/bin/phpunit tests/Feature/CollegeSemesterSystemTest.php
php vendor/bin/phpunit tests/Feature/DashboardTest.php
php vendor/bin/phpunit tests/Feature/LandingSettingsTest.php
php vendor/bin/phpunit tests/Feature/UiShellAndNavigationTest.php
```

---

## 📖 Documentation Hub

- ⚡ [**Scale & Production Architecture**](docs/SCALE_AND_ARCHITECTURE.md)
- 🎨 [**Design System**](docs/DESIGN_SYSTEM.md)
- 🚀 [**Deployment & Rollback Guide**](docs/DEPLOYMENT_AND_ROLLBACK_GUIDE.md)
- 🔄 [**CI/CD Pipeline**](docs/CI-CD.md) &bull; [**Rollback Procedure**](docs/ROLLBACK-PROCEDURE.md)
- 💾 [**Database Backup & Restore Guide**](docs/DATABASE_BACKUP_RESTORE_GUIDE.md)
- 🧪 [**Testing Guide**](docs/TESTING.md)
- 🇳🇵 [**Nepal Administrative & Location System**](docs/NEPAL_LOCATION_SYSTEM.md)
- 🔒 [**Security Policy**](SECURITY.md) &bull; [**Handover Guides**](docs/handover/)
- 🗄️ [**Archived Audit & Remediation Reports**](docs/archive/)

---

## 📄 License & Attribution

Licensed under the [MIT License](LICENSE).  
Copyright &copy; 2021 **Chinedu Okemiri** &bull; Adapted for **Manmohan Memorial Polytechnic** (CTEVT 6-Semester Diploma System).
