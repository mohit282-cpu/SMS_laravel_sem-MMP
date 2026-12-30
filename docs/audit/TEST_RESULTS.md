# TEST RESULTS

**Project:** Manmohan Memorial Polytechnic – CTEVT Semester-System ERP (SMS_laravel_sem-MMP)
**Test Date:** 2026-12-30
**Framework:** PHPUnit 9.6.39
**Environment:** PHP 8.5.13 (XAMPP), MySQL (sms_laravel_test database)

---

## 1. TEST EXECUTION SUMMARY

| Metric | Value |
|--------|-------|
| Total tests | 702 |
| Total assertions | 8,473 |
| Failures | 11 |
| Errors | 0 |
| Skipped | 0 |
| Test execution time | ~15 seconds |
| Memory usage | ~18 MB |

---

## 2. PRE-EXISTING FAILURES (11)

All 11 failures existed before any cleanup changes were made. They were verified by running the test suite on a clean tree (git stash) before applying changes.

| # | Test | File | Reason |
|---|------|------|--------|
| 1 | `CompleteFeatureImplementationTest::test_timetable_conflict_detection` | `tests/Feature/CompleteFeatureImplementationTest.php` | Likely related to test data or timetable setup |
| 2 | `NepaliLocalizationTest::test_authenticated_portal_pages_render_in_nepali_when_locale_is_ne` | `tests/Feature/NepaliLocalizationTest.php` | Locale rendering issue (pre-existing) |
| 3 | `PasswordManagementSecurityTest::test_admin_can_reset_student_password_with_strong_temporary_credentials` | `tests/Feature/PasswordManagementSecurityTest.php:87` | Session missing `temp_password` key |
| 4 | `PasswordManagementSecurityTest::test_super_admin_can_reset_user_password_with_strong_temporary_credent ials` | `tests/Feature/PasswordManagementSecurityTest.php:109` | Session missing `temp_password` key |
| 5 | `SchoolBrandingTest::test_qs_helpers_return_updated_branding` | `tests/Feature/SchoolBrandingTest.php` | Branding assertion mismatch (pre-existing) |
| 6 | `SchoolBrandingTest::test_login_page_displays_updated_school_branding` | `tests/Feature/SchoolBrandingTest.php` | Branding assertion mismatch (pre-existing) |
| 7 | `SchoolBrandingTest::test_dashboard_displays_updated_school_branding` | `tests/Feature/SchoolBrandingTest.php` | Branding assertion mismatch (pre-existing) |
| 8 | `SchoolBrandingTest::test_pwa_manifest_returns_updated_branding` | `tests/Feature/SchoolBrandingTest.php` | Branding assertion mismatch (pre-existing) |
| 9 | `SchoolBrandingTest::test_offline_page_displays_updated_branding` | `tests/Feature/SchoolBrandingTest.php` | Branding assertion mismatch (pre-existing) |
| 10 | `SchoolBrandingTest::test_settings_page_displays_updated_branding` | `tests/Feature/SchoolBrandingTest.php` | Branding assertion mismatch (pre-existing) |
| 11 | `StudentAdmissionStoreTest::test_admission_with_nepal_location_blank_email_and_unicode_parent_succeeds` | `tests/Feature/StudentAdmissionStoreTest.php:352` | Nepal location hierarchy validation fails (province/district/local level not found in test DB) |

---

## 3. CLEANUP IMPACT ON TESTS

| Change | Tests Affected | Result |
|--------|---------------|--------|
| Removed `console.log` from `custom_js.blade.php` | None (view test) | No impact |
| Removed duplicate routes from `web.php` | Route smoke tests | No new failures |
| Deleted `DormitoriesTableSeeder.php` | Seeder safety tests | No impact (was unused) |
| Added constants to `Qs.php` and `PaymentController.php` | None | No impact (identical values) |
| Fixed duplicate GPA condition in `NepalGradingService.php` | Grading tests | No new failures |
| Replaced `date('Y') + 57` in `ExamController.php` | Exam tests | No new failures |
| Standardized middleware responses (reverted) | 10 security tests | Reverted to preserve test expectations |

---

## 4. TEST COMMANDS USED

```bash
# Full test suite
vendor/bin/phpunit --no-coverage

# Individual test classes
vendor/bin/phpunit --no-coverage --filter SchoolBrandingTest
vendor/bin/phpunit --no-coverage --filter StudentAdmissionStoreTest
vendor/bin/phpunit --no-coverage --filter PasswordManagementSecurityTest

# PHP syntax checks
php -l app/Helpers/Qs.php
php -l app/Http/Controllers/SupportTeam/PaymentController.php
php -l app/Http/Controllers/SupportTeam/ExamController.php
php -l app/Services/NepalGradingService.php
php -l routes/web.php

# Route verification
php artisan route:list
```

---

## 5. ENVIRONMENT LIMITATIONS

1. **PHP binary** — System `php.exe` is blocked by Application Control policy. Must use `Z:\Xampp\php\php.exe`.
2. **Database** — Tests use `mysql_test` connection pointing to `sms_laravel_test` database. Database must be seeded with Nepal geography data for location tests to pass.
3. **Branding tests** — Require specific branding settings in the test database that may not match the current seed data.
4. **Node.js/npm** — Not verified during this audit. Frontend build (`npm run prod`) should be run separately.
5. **Laravel server** — Running at `http://127.0.0.1:8000` for manual verification.
