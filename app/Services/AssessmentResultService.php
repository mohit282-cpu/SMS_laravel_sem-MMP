<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AssessmentResultService
{
    public const DISPLAY_SETTING_PREFIX = 'ar_disp_';

    public static function defaultDisplaySettings(): array
    {
        return [
            'show_logo' => true,
            'show_institution_name' => true,
            'show_department_name' => true,
            'show_assessment_title' => true,
            'show_generated_date' => true,
            'show_student_name' => true,
            'show_roll_no' => true,
            'show_dob' => true,
            'show_semester' => true,
            'show_academic_year' => false,
            'show_registration_no' => false,
            'show_subject_name' => true,
            'show_full_marks' => true,
            'show_pass_marks' => true,
            'show_obtained_marks' => true,
            'show_attendance' => true,
            'show_remarks' => true,
            'show_total_marks' => true,
            'show_percentage' => false,
            'show_overall_result' => true,
            'show_prepared_by' => true,
            'show_hod' => true,
            'prepared_by_label' => 'Prepared By:',
            'hod_label' => 'Head of Department',
            'footer_text' => '',
            'header_text' => '',
        ];
    }

    public function getDisplaySettings(): array
    {
        $defaults = self::defaultDisplaySettings();
        $rows = Setting::where('type', 'like', self::DISPLAY_SETTING_PREFIX . '%')->pluck('description', 'type');
        if ($rows->isEmpty()) {
            return $defaults;
        }
        $merged = $defaults;
        foreach ($defaults as $key => $defaultVal) {
            $settingKey = self::DISPLAY_SETTING_PREFIX . $key;
            if (!$rows->has($settingKey)) {
                continue;
            }
            $raw = $rows->get($settingKey);
            $merged[$key] = is_bool($defaultVal) ? ($raw === '1') : (string) $raw;
        }
        return $merged;
    }

    public function saveDisplaySettings(array $input): array
    {
        $defaults = self::defaultDisplaySettings();
        $saved = [];
        foreach ($defaults as $key => $defaultVal) {
            if (is_bool($defaultVal)) {
                $val = !empty($input[$key]) && $input[$key] !== '0';
                $saved[$key] = $val;
                $dbVal = $val ? '1' : '0';
            } else {
                $val = mb_substr(trim((string) ($input[$key] ?? $defaultVal)), 0, 250);
                $saved[$key] = $val;
                $dbVal = $val;
            }

            Setting::updateOrCreate(
                ['type' => self::DISPLAY_SETTING_PREFIX . $key],
                ['description' => $dbVal]
            );
        }

        app(CacheService::class)->forgetSettings();

        return $saved;
    }

    public static function normalizeName(?string $name): string
    {
        $trimmed = trim(str_replace("\xC2\xA0", ' ', (string) $name));
        $trimmed = rtrim($trimmed, '. ');
        $collapsed = preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;
        return mb_strtolower($collapsed, 'UTF-8');
    }

    public static function normalizeRoll(?string $roll): string
    {
        return trim(str_replace("\xC2\xA0", ' ', (string) $roll));
    }

    public static function normalizeStudentId(?string $studentId): string
    {
        return trim(str_replace("\xC2\xA0", ' ', (string) $studentId));
    }

    public static function normalizeDob(?string $dob): string
    {
        $clean = trim(str_replace("\xC2\xA0", ' ', (string) $dob));
        if ($clean === '') {
            return '';
        }
        $clean = str_replace('/', '-', $clean);
        $clean = preg_replace('/\s+/', '', $clean) ?? $clean;

        // Canonical YYYY-MM-DD / YYYY-M-D
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $clean, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }

        // Handle Excel-reformatted M-D-YYYY (e.g. 2-28-2065 -> 2065-02-28)
        if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $clean, $m)) {
            $first = (int) $m[1];
            $second = (int) $m[2];
            $year = (int) $m[3];
            // If first > 12, it must be D-M-YYYY; otherwise treat as Excel US M-D-YYYY
            if ($first > 12 && $second <= 12) {
                return sprintf('%04d-%02d-%02d', $year, $second, $first);
            }
            return sprintf('%04d-%02d-%02d', $year, $first, $second);
        }

        return $clean;
    }

    /**
     * Validate and compute subject-wise & overall assessment metrics strictly on the server.
     *
     * @param  array<int, array<string, mixed>>  $subjectsInput
     * @param  string  $passRule  'all_subjects' | 'overall_percentage'
     * @return array{subjects: array<int, array<string, mixed>>, total_full: float, total_pass: float, total_obtained: float, percentage: float, overall_status: string}
     */
    public function computeMarks(array $subjectsInput, string $passRule = 'all_subjects'): array
    {
        $computed = [];
        $totalFull = 0.0;
        $totalPass = 0.0;
        $totalObtained = 0.0;
        $allPassed = true;

        foreach (array_values($subjectsInput) as $idx => $row) {
            $name = trim((string) ($row['subject_name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $isAbsent = !empty($row['is_absent']);
            $rawObt = $row['obtained_marks'] ?? null;
            if (!$isAbsent && is_string($rawObt)) {
                $normObt = strtolower(trim($rawObt));
                if (in_array($normObt, ['abs', 'absent', 'a'], true)) {
                    $isAbsent = true;
                }
            }

            if (!isset($row['full_marks'], $row['pass_marks'])
                || !is_numeric($row['full_marks'])
                || !is_numeric($row['pass_marks'])
                || (!$isAbsent && (!isset($row['obtained_marks']) || !is_numeric($row['obtained_marks'])))) {
                throw new InvalidArgumentException("Numeric full, pass, and obtained marks are required for '{$name}'.");
            }

            $full = round((float) $row['full_marks'], 2);
            $pass = round((float) $row['pass_marks'], 2);
            $obtained = $isAbsent ? 0.0 : round((float) $row['obtained_marks'], 2);

            if ($full <= 0) {
                throw new InvalidArgumentException("Full marks must be greater than 0 for '{$name}'.");
            }
            if ($pass < 0 || $pass > $full) {
                throw new InvalidArgumentException("Pass marks must be between 0 and {$full} for '{$name}'.");
            }
            if (!$isAbsent && ($obtained < 0 || $obtained > $full)) {
                throw new InvalidArgumentException("Obtained marks must be between 0 and {$full} for '{$name}'.");
            }

            $attendance = null;
            if (isset($row['attendance_percentage']) && $row['attendance_percentage'] !== '' && $row['attendance_percentage'] !== null) {
                $rawAtt = is_string($row['attendance_percentage']) ? rtrim(trim($row['attendance_percentage']), '%') : $row['attendance_percentage'];
                if ($rawAtt !== '' && !is_numeric($rawAtt)) {
                    throw new InvalidArgumentException("Attendance percentage must be numeric for '{$name}'.");
                }
                if ($rawAtt !== '') {
                    $attendance = round((float) $rawAtt, 2);
                    if ($attendance < 0 || $attendance > 100) {
                        throw new InvalidArgumentException("Attendance percentage must be between 0 and 100 for '{$name}'.");
                    }
                }
            }

            if ($isAbsent) {
                $remarks = 'Absent';
                $allPassed = false;
            } else {
                $remarks = $obtained >= $pass ? 'Pass' : 'Fail';
                if ($remarks !== 'Pass') {
                    $allPassed = false;
                }
            }

            $totalFull += $full;
            $totalPass += $pass;
            $totalObtained += $obtained;

            $computed[] = [
                'subject_id' => !empty($row['subject_id']) ? (int) $row['subject_id'] : null,
                'subject_name' => $name,
                'full_marks' => $full,
                'pass_marks' => $pass,
                'obtained_marks' => $obtained,
                'attendance_percentage' => $attendance,
                'remarks' => $remarks,
                'sort_order' => $idx + 1,
            ];
        }

        if (empty($computed)) {
            throw new InvalidArgumentException('At least one subject with valid marks is required.');
        }

        $totalFull = round($totalFull, 2);
        $totalPass = round($totalPass, 2);
        $totalObtained = round($totalObtained, 2);
        $percentage = $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 2) : 0.0;

        if ($passRule === 'overall_percentage') {
            $overallStatus = $totalObtained >= $totalPass ? 'Pass' : 'Fail';
        } else {
            $overallStatus = $allPassed ? 'Pass' : 'Fail';
        }

        return [
            'subjects' => $computed,
            'total_full' => $totalFull,
            'total_pass' => $totalPass,
            'total_obtained' => $totalObtained,
            'percentage' => $percentage,
            'overall_status' => $overallStatus,
        ];
    }

    public function saveResult(Assessment $assessment, array $studentData, array $subjectsInput, ?AssessmentResult $existing = null): AssessmentResult
    {
        $calc = $this->computeMarks($subjectsInput, $assessment->pass_rule ?: 'all_subjects');

        return DB::transaction(function () use ($assessment, $studentData, $calc, $existing) {
            $studentName = trim((string) $studentData['student_name']);
            $rollNo = self::normalizeRoll($studentData['roll_no']);

            $payload = [
                'assessment_id' => $assessment->id,
                'student_record_id' => !empty($studentData['student_record_id']) ? (int) $studentData['student_record_id'] : null,
                'student_name' => $studentName,
                'normalized_name' => self::normalizeName($studentName),
                'roll_no' => $rollNo,
                'dob' => isset($studentData['dob']) && trim((string) $studentData['dob']) !== '' ? trim((string) $studentData['dob']) : null,
                'semester' => isset($studentData['semester']) && trim((string) $studentData['semester']) !== '' ? trim((string) $studentData['semester']) : $assessment->semester,
                'department_name' => isset($studentData['department_name']) && trim((string) $studentData['department_name']) !== '' ? trim((string) $studentData['department_name']) : $assessment->department_name,
                'academic_year' => isset($studentData['academic_year']) && trim((string) $studentData['academic_year']) !== '' ? trim((string) $studentData['academic_year']) : $assessment->academic_year,
                'registration_no' => isset($studentData['registration_no']) && trim((string) $studentData['registration_no']) !== '' ? trim((string) $studentData['registration_no']) : null,
                'total_full_marks' => $calc['total_full'],
                'total_pass_marks' => $calc['total_pass'],
                'total_obtained_marks' => $calc['total_obtained'],
                'percentage' => $calc['percentage'],
                'overall_status' => $calc['overall_status'],
            ];

            if (array_key_exists('is_published', $studentData)) {
                $pub = (bool) $studentData['is_published'];
                $payload['is_published'] = $pub;
                $payload['published_at'] = $pub ? (($existing && $existing->published_at) ? $existing->published_at : now()) : null;
            }

            if ($existing) {
                $existing->update($payload);
                $result = $existing;
                $result->subjects()->delete();
            } else {
                $payload['public_token'] = bin2hex(random_bytes(16));
                $result = AssessmentResult::create($payload);
            }

            foreach ($calc['subjects'] as $subRow) {
                $result->subjects()->create($subRow);
            }

            return $result->load(['assessment', 'subjects']);
        });
    }

    /**
     * Public lookup strictly scoped to published assessment results.
     * Requires at least one verified pair:
     *   - (Student ID + DOB in BS), OR
     *   - (Student Name + Roll Number)
     * Every non-empty criterion supplied by the student MUST match.
     */
    public function lookupPublished(?string $studentName, ?string $rollNo, ?string $studentId = null, ?string $dob = null)
    {
        $normalizedName = self::normalizeName($studentName);
        $roll = self::normalizeRoll($rollNo);
        $sid = self::normalizeStudentId($studentId);
        $normDob = self::normalizeDob($dob);

        $hasNameRollPair = ($normalizedName !== '' && $roll !== '');
        $hasIdDobPair = ($sid !== '' && $normDob !== '');

        if (!$hasNameRollPair && !$hasIdDobPair) {
            return collect();
        }

        $query = AssessmentResult::query()
            ->where('is_published', true)
            ->whereHas('assessment', function ($q) {
                $q->where('is_published', true);
            });

        if ($normalizedName !== '') {
            $query->where('normalized_name', $normalizedName);
        }
        if ($roll !== '') {
            $query->where('roll_no', $roll);
        }
        if ($sid !== '') {
            $query->where('registration_no', $sid);
        }

        $candidates = $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        if ($normDob !== '') {
            $candidates = $candidates->filter(function (AssessmentResult $r) use ($normDob) {
                return self::normalizeDob($r->dob) === $normDob;
            })->values();
        }

        if ($candidates->isNotEmpty()) {
            $candidates->load(['assessment', 'subjects']);
        }

        return $candidates;
    }
}
