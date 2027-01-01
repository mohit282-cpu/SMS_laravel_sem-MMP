<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Zero-dependency XLSX & CSV bulk importer for Assessment Results.
 *
 * Supports:
 * 1) MMP Wide Assessment Sheet (.xlsx / .csv) with merged subject headers,
 *    "F.M: X P.M: Y" row, "MARKS OBTAINED" / "ATTENDENCE" subheaders,
 *    "abs" entries, and automatic header metadata extraction.
 * 2) Standard Long Template (.csv / .xlsx):
 *    Roll No | Student Name | DOB | Semester | Department | Subject Name | Full Marks | Pass Marks | Obtained Marks | Attendance %
 */
class AssessmentImportService
{
    private const MAX_XML_BYTES = 10485760; // 10 MB decompressed XML guard

    protected AssessmentResultService $resultService;

    public function __construct(AssessmentResultService $resultService)
    {
        $this->resultService = $resultService;
    }

    /**
     * Import results from an uploaded XLSX or CSV file path.
     *
     * @param  string  $filePath  Absolute path to file on disk
     * @param  string  $extension  'xlsx' | 'csv'
     * @param  array<string, mixed>  $options
     * @return array{assessment: Assessment, created: int, updated: int, skipped: int, errors: array<int, string>, total_students: int}
     */
    public function importFile(string $filePath, string $extension, array $options = []): array
    {
        $ext = strtolower(trim($extension));
        if ($ext === 'xlsx') {
            $parsed = $this->parseXlsx($filePath);
        } elseif ($ext === 'csv' || $ext === 'txt') {
            $parsed = $this->parseCsv($filePath);
        } else {
            throw new InvalidArgumentException("Unsupported file format '.{$ext}'. Please upload an .xlsx or .csv file.");
        }

        $grid = $parsed['rows'];
        $merges = $parsed['merges'];
        if (empty($grid)) {
            throw new InvalidArgumentException('The uploaded spreadsheet appears to be empty.');
        }

        $long = $this->tryParseLongTemplateFormat($grid);
        if ($long !== null) {
            $meta = [];
            $students = $long;
        } else {
            $wide = $this->tryParseWideMmpFormat($grid, $merges);
            if ($wide === null) {
                throw new InvalidArgumentException(
                    'Could not recognize the spreadsheet layout. Use either the MMP Assessment Sheet format (.xlsx) or the downloadable CSV template.'
                );
            }
            $meta = $wide['meta'];
            $students = $wide['students'];
        }

        if (empty($students)) {
            throw new InvalidArgumentException('No valid student rows were found in the uploaded file.');
        }

        $assessment = $this->resolveAssessment($meta, $options);
        $publish = !empty($options['publish_results']);
        $overwrite = array_key_exists('overwrite_existing', $options) ? (bool) $options['overwrite_existing'] : true;

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($students as $student) {
            $rollNo = AssessmentResultService::normalizeRoll($student['roll_no']);
            $name = trim((string) $student['student_name']);
            if ($rollNo === '' || $name === '' || empty($student['subjects'])) {
                $skipped++;
                continue;
            }

            $existing = AssessmentResult::where('assessment_id', $assessment->id)
                ->where('roll_no', $rollNo)
                ->first();

            if ($existing && !$overwrite) {
                $skipped++;
                continue;
            }

            try {
                $payload = [
                    'student_name' => $name,
                    'roll_no' => $rollNo,
                    'dob' => $student['dob'] ?? null,
                    'semester' => ($student['semester'] ?? null) ?: $assessment->semester,
                    'department_name' => ($student['department_name'] ?? null) ?: $assessment->department_name,
                    'academic_year' => ($student['academic_year'] ?? null) ?: $assessment->academic_year,
                    'registration_no' => $student['registration_no'] ?? null,
                ];
                if (!empty($options['apply_publish_flag'])) {
                    $payload['is_published'] = $publish;
                } elseif (!$existing) {
                    $payload['is_published'] = $publish;
                }

                $this->resultService->saveResult($assessment, $payload, $student['subjects'], $existing);

                if ($existing) {
                    $updated++;
                } else {
                    $created++;
                }
            } catch (InvalidArgumentException $e) {
                $skipped++;
                $errors[] = "Roll {$rollNo} ({$name}): " . $e->getMessage();
            }
        }

        return [
            'assessment' => $assessment,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
            'total_students' => count($students),
        ];
    }

    /**
     * Resolve target Assessment (existing ID or create new from extracted metadata / overrides).
     */
    protected function resolveAssessment(array $meta, array $options): Assessment
    {
        if (!empty($options['assessment_id'])) {
            return Assessment::findOrFail((int) $options['assessment_id']);
        }

        $title = trim((string) ($options['title'] ?? ($meta['title'] ?? '')));
        if ($title === '') {
            $title = 'Imported Assessment Result';
        }

        $institution = trim((string) ($options['institution_name'] ?? ($meta['institution_name'] ?? 'Manmohan Memorial Polytechnic')));
        $department = trim((string) ($options['department_name'] ?? ($meta['department_name'] ?? '')));
        $academicYear = trim((string) ($options['academic_year'] ?? ($meta['academic_year'] ?? '')));
        $semester = trim((string) ($options['semester'] ?? ($meta['semester'] ?? '')));
        $headerText = trim((string) ($options['header_text'] ?? ($meta['header_text'] ?? '')));

        $assessment = Assessment::where('title', $title)
            ->when($department !== '', fn ($q) => $q->where('department_name', $department))
            ->when($academicYear !== '', fn ($q) => $q->where('academic_year', $academicYear))
            ->when($semester !== '', fn ($q) => $q->where('semester', $semester))
            ->first();

        if ($assessment) {
            return $assessment;
        }

        return Assessment::create([
            'institution_name' => $institution ?: 'Manmohan Memorial Polytechnic',
            'department_name' => $department !== '' ? $department : null,
            'title' => $title,
            'academic_year' => $academicYear !== '' ? $academicYear : null,
            'semester' => $semester !== '' ? $semester : null,
            'generated_date' => now()->toDateString(),
            'header_text' => $headerText !== '' ? $headerText : null,
            'pass_rule' => in_array($options['pass_rule'] ?? '', ['all_subjects', 'overall_percentage'], true)
                ? $options['pass_rule']
                : 'all_subjects',
            'is_published' => !empty($options['publish_assessment']),
            'created_by' => Auth::id(),
        ]);
    }

    /**
     * Parse the first non-empty worksheet of an .xlsx file using ZipArchive + SimpleXML.
     *
     * @return array{rows: array<int, array<int, string>>, merges: array<int, array{r1:int,c1:int,r2:int,c2:int}>}
     */
    protected function parseXlsx(string $filePath): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new InvalidArgumentException('PHP ZipArchive extension is required to read .xlsx files.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('Could not open the .xlsx file. Please verify it is a valid Excel workbook.');
        }

        try {
            $sharedStrings = $this->readSharedStrings($zip);
            $percentStyleIndexes = $this->readPercentStyleIndexes($zip);
            $sheetXml = $this->readFirstSheetXml($zip);
        } finally {
            $zip->close();
        }

        if ($sheetXml === null) {
            throw new InvalidArgumentException('No readable worksheet found in the .xlsx workbook.');
        }

        $sx = $this->safeLoadXml($sheetXml);
        if (!$sx) {
            throw new InvalidArgumentException('Failed to parse worksheet XML in the .xlsx file.');
        }

        $merges = [];
        if (isset($sx->mergeCells)) {
            foreach ($sx->mergeCells->mergeCell as $mc) {
                $ref = (string) $mc['ref'];
                if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/i', $ref, $m)) {
                    $merges[] = [
                        'c1' => $this->colLettersToIndex($m[1]),
                        'r1' => (int) $m[2],
                        'c2' => $this->colLettersToIndex($m[3]),
                        'r2' => (int) $m[4],
                    ];
                }
            }
        }

        $rows = [];
        if (isset($sx->sheetData)) {
            foreach ($sx->sheetData->row as $rowNode) {
                $rowNum = (int) $rowNode['r'];
                foreach ($rowNode->c as $cell) {
                    $ref = (string) $cell['r'];
                    if (!preg_match('/^([A-Z]+)(\d+)$/i', $ref, $m)) {
                        continue;
                    }
                    $colIdx = $this->colLettersToIndex($m[1]);
                    $type = (string) $cell['t'];
                    $styleIdx = isset($cell['s']) ? (int) $cell['s'] : -1;

                    $value = '';
                    if ($type === 's') {
                        $ssIdx = (int) $cell->v;
                        $value = $sharedStrings[$ssIdx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = $this->extractInlineString($cell);
                    } elseif ($type === 'str') {
                        $value = (string) $cell->v;
                    } elseif ($type === 'b') {
                        $value = ((string) $cell->v === '1') ? 'TRUE' : 'FALSE';
                    } elseif ($type === 'e') {
                        $value = (string) $cell->v;
                    } elseif (isset($cell->v)) {
                        $raw = (string) $cell->v;
                        if (is_numeric($raw) && isset($percentStyleIndexes[$styleIdx])) {
                            $value = rtrim(rtrim(number_format(((float) $raw) * 100, 2, '.', ''), '0'), '.') . '%';
                        } else {
                            $value = $raw;
                        }
                    }

                    $rows[$rowNum][$colIdx] = trim($value);
                }
            }
        }

        // Propagate merged cell values for top header region (rows 1..15) so FM/PM & Subject spans are readable
        foreach ($merges as $mg) {
            if ($mg['r1'] > 15) {
                continue;
            }
            $originVal = $rows[$mg['r1']][$mg['c1']] ?? '';
            if ($originVal === '') {
                continue;
            }
            for ($r = $mg['r1']; $r <= min($mg['r2'], 15); $r++) {
                for ($c = $mg['c1']; $c <= $mg['c2']; $c++) {
                    if (!isset($rows[$r][$c]) || $rows[$r][$c] === '') {
                        $rows[$r][$c] = $originVal;
                    }
                }
            }
        }

        ksort($rows);
        foreach ($rows as &$r) {
            ksort($r);
        }

        return ['rows' => $rows, 'merges' => $merges];
    }

    /**
     * @return array{rows: array<int, array<int, string>>, merges: array<int, array>}
     */
    protected function parseCsv(string $filePath): array
    {
        $handle = @fopen($filePath, 'r');
        if (!$handle) {
            throw new InvalidArgumentException('Could not open the uploaded CSV file.');
        }

        $rows = [];
        $rowNum = 1;
        while (($data = fgetcsv($handle)) !== false) {
            if ($rowNum === 1 && isset($data[0])) {
                // Strip UTF-8 BOM
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
            }
            $row = [];
            foreach ($data as $cIdx => $val) {
                $row[$cIdx + 1] = trim((string) $val);
            }
            if (implode('', $row) !== '') {
                $rows[$rowNum] = $row;
            }
            $rowNum++;
        }
        fclose($handle);

        return ['rows' => $rows, 'merges' => []];
    }

    /**
     * Detect and parse the wide MMP Polytechnic Assessment Result sheet format.
     *
     * @return array{meta: array<string, string>, students: array<int, array<string, mixed>>}|null
     */
    protected function tryParseWideMmpFormat(array $rows, array $merges): ?array
    {
        $headerRowNum = null;
        $rollCol = null;
        $nameCol = null;
        $symbolCol = null;
        $dobCol = null;

        foreach ($rows as $rNum => $cols) {
            if ($rNum > 20) {
                break;
            }
            foreach ($cols as $cIdx => $val) {
                $low = strtolower(preg_replace('/\s+/', ' ', trim($val)));
                if (in_array($low, ['roll no.', 'roll no', 'roll number', 'roll'], true)) {
                    $rollCol = $cIdx;
                    $headerRowNum = $rNum;
                }
                if ($headerRowNum === $rNum && in_array($low, ['name', 'student name', 'full name'], true)) {
                    $nameCol = $cIdx;
                }
                if ($headerRowNum === $rNum && in_array($low, ['symbol no', 'symbol no.', 'symbol number', 'student id', 'symbol no / student id', 'reg no', 'registration no'], true)) {
                    $symbolCol = $cIdx;
                }
                if ($headerRowNum === $rNum && in_array($low, ['dob', 'dob (bs)', 'date of birth', 'dob(bs)'], true)) {
                    $dobCol = $cIdx;
                }
            }
            if ($headerRowNum !== null && $nameCol !== null) {
                break;
            }
            $headerRowNum = null;
            $rollCol = null;
            $nameCol = null;
            $symbolCol = null;
            $dobCol = null;
        }

        if ($headerRowNum === null || $rollCol === null || $nameCol === null) {
            return null;
        }

        // Extract top header metadata (rows above headerRowNum)
        $meta = $this->extractWideMetadata($rows, $headerRowNum);
        $defaultFm = isset($meta['_default_fm']) ? (float) $meta['_default_fm'] : 20.0;
        $defaultPm = isset($meta['_default_pm']) ? (float) $meta['_default_pm'] : 8.0;
        unset($meta['_default_fm'], $meta['_default_pm']);

        // Locate subheader row ("MARKS OBTAINED") & optional FM/PM row
        $fmPmRowNum = null;
        $subHeaderRowNum = null;
        for ($r = $headerRowNum + 1; $r <= $headerRowNum + 4; $r++) {
            if (!isset($rows[$r])) {
                continue;
            }
            $joined = strtolower(implode(' ', $rows[$r]));
            if ($fmPmRowNum === null && (strpos($joined, 'f.m') !== false || strpos($joined, 'fm:') !== false)) {
                $fmPmRowNum = $r;
            }
            if ($subHeaderRowNum === null && (strpos($joined, 'marks obtained') !== false || strpos($joined, 'attendence') !== false || strpos($joined, 'attendance') !== false)) {
                $subHeaderRowNum = $r;
            }
        }

        $dataStartRow = ($subHeaderRowNum ?? $fmPmRowNum ?? $headerRowNum) + 1;

        // Build subject column map
        $subjectCols = [];
        $headerRow = $rows[$headerRowNum];
        $subRow = $subHeaderRowNum !== null ? ($rows[$subHeaderRowNum] ?? []) : [];
        $fmRow = $fmPmRowNum !== null ? ($rows[$fmPmRowNum] ?? []) : [];

        $maxCol = max(array_keys($headerRow));
        for ($c = $nameCol + 1; $c <= $maxCol; $c++) {
            if ($c === $symbolCol || $c === $dobCol) {
                continue;
            }
            $rawTitle = trim((string) ($headerRow[$c] ?? ''));
            if ($rawTitle === '') {
                continue;
            }
            $lowTitle = strtolower(preg_replace('/\s+/', ' ', $rawTitle));
            if (in_array($lowTitle, ['remarks', 'remark', 'total', 'result', 'percentage', 'gpa', 'symbol no', 'symbol no.', 'symbol number', 'student id', 'symbol no / student id', 'dob', 'dob (bs)', 'date of birth'], true)) {
                continue;
            }

            // Detect paired Marks + Attendance columns
            $marksCol = $c;
            $attCol = null;

            $subCurr = strtolower($subRow[$c] ?? '');
            $subNext = strtolower($subRow[$c + 1] ?? '');
            $nextHeader = trim((string) ($headerRow[$c + 1] ?? ''));

            if (strpos($subCurr, 'attend') !== false) {
                // Skip attendance half of already-mapped subject
                continue;
            }

            if (strpos($subNext, 'attend') !== false || ($nextHeader !== '' && strcasecmp($nextHeader, $rawTitle) === 0)) {
                $attCol = $c + 1;
            }

            // Parse FM / PM from merged row for this column
            $fm = $defaultFm;
            $pm = $defaultPm;
            $fmCell = $fmRow[$c] ?? '';
            if ($fmCell !== '' && preg_match('/f\.?\s*m\.?\s*[:\-]?\s*(\d+(?:\.\d+)?)/i', $fmCell, $fmM)) {
                $fm = (float) $fmM[1];
            }
            if ($fmCell !== '' && preg_match('/p\.?\s*m\.?\s*[:\-]?\s*(\d+(?:\.\d+)?)/i', $fmCell, $pmM)) {
                $pm = (float) $pmM[1];
            }

            $cleanTitle = $this->cleanSubjectTitle($rawTitle);

            $subjectCols[] = [
                'subject_name' => $cleanTitle,
                'marks_col' => $marksCol,
                'att_col' => $attCol,
                'full_marks' => $fm,
                'pass_marks' => $pm,
            ];

            if ($attCol !== null) {
                $c = $attCol; // advance past attendance column
            }
        }

        if (empty($subjectCols)) {
            return null;
        }

        $students = [];
        foreach ($rows as $rNum => $cols) {
            if ($rNum < $dataStartRow) {
                continue;
            }

            $rollRaw = trim((string) ($cols[$rollCol] ?? ''));
            $nameRaw = trim((string) ($cols[$nameCol] ?? ''));

            // Stop at summary/footer rows
            $checkLine = strtolower($rollRaw . ' ' . $nameRaw);
            if (strpos($checkLine, 'number of pass') !== false
                || strpos($checkLine, 'number of fail') !== false
                || strpos($checkLine, 'number of absentee') !== false
                || strpos($checkLine, 'prepared by') !== false
                || strpos($checkLine, 'checked by') !== false
                || strpos($checkLine, 'coordinator') !== false) {
                break;
            }

            if ($rollRaw === '' || $nameRaw === '') {
                continue;
            }

            $cleanName = rtrim(trim(preg_replace('/\s+/', ' ', $nameRaw)), '.');
            $subjects = [];
            foreach ($subjectCols as $sc) {
                $rawMark = trim((string) ($cols[$sc['marks_col']] ?? ''));
                $rawAtt = $sc['att_col'] !== null ? trim((string) ($cols[$sc['att_col']] ?? '')) : '';

                $isAbsent = false;
                $obt = null;
                if ($rawMark === '' || in_array(strtolower($rawMark), ['abs', 'absent', 'a', '-'], true)) {
                    $isAbsent = true;
                    $obt = 0;
                } elseif (is_numeric($rawMark)) {
                    $obt = (float) $rawMark;
                } else {
                    continue;
                }

                $attVal = null;
                if ($rawAtt !== '') {
                    $numAtt = rtrim($rawAtt, '% ');
                    if (is_numeric($numAtt)) {
                        $attVal = (float) $numAtt;
                        if ($attVal > 0 && $attVal <= 1 && strpos($rawAtt, '%') === false) {
                            $attVal = round($attVal * 100, 2);
                        }
                    }
                }

                $subjects[] = [
                    'subject_name' => $sc['subject_name'],
                    'full_marks' => $sc['full_marks'],
                    'pass_marks' => $sc['pass_marks'],
                    'obtained_marks' => $obt,
                    'is_absent' => $isAbsent,
                    'attendance_percentage' => $attVal,
                ];
            }

            if (!empty($subjects)) {
                $students[] = [
                    'roll_no' => $rollRaw,
                    'student_name' => $cleanName,
                    'registration_no' => $symbolCol !== null ? AssessmentResultService::normalizeStudentId($cols[$symbolCol] ?? '') : null,
                    'dob' => $dobCol !== null ? AssessmentResultService::normalizeDob($cols[$dobCol] ?? '') : null,
                    'subjects' => $subjects,
                ];
            }
        }

        return ['meta' => $meta, 'students' => $students];
    }

    /**
     * Detect and parse standard long-format template (one subject mark per row).
     *
     * @return array<int, array<string, mixed>>|null
     */
    protected function tryParseLongTemplateFormat(array $rows): ?array
    {
        $headerRowNum = null;
        $colMap = [];

        foreach ($rows as $rNum => $cols) {
            if ($rNum > 5) {
                break;
            }
            $candidate = [];
            foreach ($cols as $cIdx => $val) {
                $norm = preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($val)));
                $norm = trim($norm, '_');
                if (in_array($norm, ['roll_no', 'roll', 'roll_number'], true)) {
                    $candidate['roll_no'] = $cIdx;
                } elseif (in_array($norm, ['student_name', 'name', 'full_name'], true)) {
                    $candidate['student_name'] = $cIdx;
                } elseif (in_array($norm, ['subject_name', 'subject'], true)) {
                    $candidate['subject_name'] = $cIdx;
                } elseif (in_array($norm, ['full_marks', 'full', 'fm'], true)) {
                    $candidate['full_marks'] = $cIdx;
                } elseif (in_array($norm, ['pass_marks', 'pass', 'pm'], true)) {
                    $candidate['pass_marks'] = $cIdx;
                } elseif (in_array($norm, ['obtained_marks', 'obtained', 'marks', 'marks_obtained'], true)) {
                    $candidate['obtained_marks'] = $cIdx;
                } elseif (in_array($norm, ['attendance', 'attendance_percentage', 'attendence', 'att'], true)) {
                    $candidate['attendance_percentage'] = $cIdx;
                } elseif (in_array($norm, ['dob', 'date_of_birth'], true)) {
                    $candidate['dob'] = $cIdx;
                } elseif (in_array($norm, ['semester', 'sem'], true)) {
                    $candidate['semester'] = $cIdx;
                } elseif (in_array($norm, ['department', 'department_name'], true)) {
                    $candidate['department_name'] = $cIdx;
                } elseif (in_array($norm, ['academic_year', 'year'], true)) {
                    $candidate['academic_year'] = $cIdx;
                } elseif (in_array($norm, ['registration_no', 'reg_no'], true)) {
                    $candidate['registration_no'] = $cIdx;
                }
            }

            if (isset($candidate['roll_no'], $candidate['student_name'], $candidate['subject_name'], $candidate['obtained_marks'])) {
                $headerRowNum = $rNum;
                $colMap = $candidate;
                break;
            }
        }

        if ($headerRowNum === null) {
            return null;
        }

        $grouped = [];
        foreach ($rows as $rNum => $cols) {
            if ($rNum <= $headerRowNum) {
                continue;
            }
            $roll = trim((string) ($cols[$colMap['roll_no']] ?? ''));
            $name = trim((string) ($cols[$colMap['student_name']] ?? ''));
            $subjectName = trim((string) ($cols[$colMap['subject_name']] ?? ''));
            if ($roll === '' || $name === '' || $subjectName === '') {
                continue;
            }

            $key = $roll . '||' . AssessmentResultService::normalizeName($name);
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'roll_no' => $roll,
                    'student_name' => $name,
                    'dob' => isset($colMap['dob']) ? trim((string) ($cols[$colMap['dob']] ?? '')) : null,
                    'semester' => isset($colMap['semester']) ? trim((string) ($cols[$colMap['semester']] ?? '')) : null,
                    'department_name' => isset($colMap['department_name']) ? trim((string) ($cols[$colMap['department_name']] ?? '')) : null,
                    'academic_year' => isset($colMap['academic_year']) ? trim((string) ($cols[$colMap['academic_year']] ?? '')) : null,
                    'registration_no' => isset($colMap['registration_no']) ? trim((string) ($cols[$colMap['registration_no']] ?? '')) : null,
                    'subjects' => [],
                ];
            }

            $rawMark = trim((string) ($cols[$colMap['obtained_marks']] ?? ''));
            $isAbsent = $rawMark === '' || in_array(strtolower($rawMark), ['abs', 'absent', 'a', '-'], true);
            $attRaw = isset($colMap['attendance_percentage']) ? trim((string) ($cols[$colMap['attendance_percentage']] ?? '')) : '';

            $grouped[$key]['subjects'][] = [
                'subject_name' => $subjectName,
                'full_marks' => isset($colMap['full_marks']) && is_numeric($cols[$colMap['full_marks']] ?? null) ? (float) $cols[$colMap['full_marks']] : 20,
                'pass_marks' => isset($colMap['pass_marks']) && is_numeric($cols[$colMap['pass_marks']] ?? null) ? (float) $cols[$colMap['pass_marks']] : 8,
                'obtained_marks' => $isAbsent ? 0 : (float) $rawMark,
                'is_absent' => $isAbsent,
                'attendance_percentage' => $attRaw !== '' ? rtrim($attRaw, '% ') : null,
            ];
        }

        return array_values($grouped);
    }

    protected function extractWideMetadata(array $rows, int $headerRowNum): array
    {
        $meta = [];
        for ($r = 1; $r < $headerRowNum; $r++) {
            if (!isset($rows[$r])) {
                continue;
            }
            $unique = array_values(array_unique(array_filter(array_map('trim', $rows[$r]), fn ($v) => $v !== '')));
            foreach ($unique as $text) {
                if (!isset($meta['institution_name']) && stripos($text, 'polytechnic') !== false) {
                    $meta['institution_name'] = $this->titleCaseIfAllCaps($text);
                } elseif (!isset($meta['department_name']) && stripos($text, 'department') !== false) {
                    $meta['department_name'] = $this->titleCaseIfAllCaps($text);
                } elseif (!isset($meta['title']) && (stripos($text, 'assessment') !== false || stripos($text, 'internal') !== false)) {
                    $cleanTitle = preg_replace('/\s+result\b/i', '', $text) ?? $text;
                    $meta['title'] = $this->titleCaseIfAllCaps(trim($cleanTitle));
                    if (preg_match('/\b(20\d{2}(?:\/\d{2,4})?)\b/', $text, $ym)) {
                        $meta['academic_year'] = $ym[1];
                    }
                } elseif (stripos($text, 'year/part') !== false) {
                    if (preg_match('/year\/part\s*[:\-]?\s*([ivx\d]+)\s*\/\s*([ivx\d]+)/i', $text, $yp)) {
                        $year = $this->romanToInt($yp[1]);
                        $part = $this->romanToInt($yp[2]);
                        if ($year > 0 && $part > 0) {
                            $meta['semester'] = (string) (($year - 1) * 2 + $part);
                        }
                    }
                } elseif (preg_match('/f\.?\s*m\.?\s*[:\-]?\s*(\d+(?:\.\d+)?)/i', $text, $fmM) && preg_match('/p\.?\s*m\.?\s*[:\-]?\s*(\d+(?:\.\d+)?)/i', $text, $pmM)) {
                    $meta['_default_fm'] = $fmM[1];
                    $meta['_default_pm'] = $pmM[1];
                } elseif (preg_match('/date\s*[:\-]+\s*([0-9\-\/]+)/i', $text, $dm)) {
                    $meta['header_text'] = 'Exam Date: ' . ltrim($dm[1], '- ') . ' B.S.';
                }
            }
        }
        return $meta;
    }

    protected function cleanSubjectTitle(string $title): string
    {
        $title = trim(preg_replace('/\s+/', ' ', $title) ?? $title);
        $title = str_ireplace('Enginnering', 'Engineering', $title);
        $title = preg_replace('/\s+-\s*/', '-', $title) ?? $title;
        return $title;
    }

    protected function titleCaseIfAllCaps(string $text): string
    {
        if (strtoupper($text) === $text && strlen($text) > 3) {
            $titled = ucwords(strtolower($text));
            return str_replace([' Of ', ' And ', ' In '], [' of ', ' and ', ' in '], $titled);
        }
        return $text;
    }

    protected function romanToInt(string $val): int
    {
        $v = strtoupper(trim($val));
        if (ctype_digit($v)) {
            return (int) $v;
        }
        $map = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6];
        return $map[$v] ?? 0;
    }

    protected function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $this->readZipEntrySafe($zip, 'xl/sharedStrings.xml');
        if ($xml === null) {
            return [];
        }
        $sx = $this->safeLoadXml($xml);
        if (!$sx) {
            return [];
        }
        $out = [];
        foreach ($sx->si as $si) {
            if (isset($si->t)) {
                $out[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $buf = '';
                foreach ($si->r as $run) {
                    $buf .= (string) $run->t;
                }
                $out[] = $buf;
            } else {
                $out[] = '';
            }
        }
        return $out;
    }

    protected function readPercentStyleIndexes(ZipArchive $zip): array
    {
        $xml = $this->readZipEntrySafe($zip, 'xl/styles.xml');
        if ($xml === null) {
            return [];
        }
        $sx = $this->safeLoadXml($xml);
        if (!$sx) {
            return [];
        }
        $percentFmtIds = [9 => true, 10 => true];
        if (isset($sx->numFmts)) {
            foreach ($sx->numFmts->numFmt as $nf) {
                $code = (string) $nf['formatCode'];
                if (strpos($code, '%') !== false) {
                    $percentFmtIds[(int) $nf['numFmtId']] = true;
                }
            }
        }
        $styles = [];
        if (isset($sx->cellXfs)) {
            $idx = 0;
            foreach ($sx->cellXfs->xf as $xf) {
                $fmtId = (int) $xf['numFmtId'];
                if (isset($percentFmtIds[$fmtId])) {
                    $styles[$idx] = true;
                }
                $idx++;
            }
        }
        return $styles;
    }

    protected function readFirstSheetXml(ZipArchive $zip): ?string
    {
        for ($i = 1; $i <= 5; $i++) {
            $xml = $this->readZipEntrySafe($zip, "xl/worksheets/sheet{$i}.xml");
            if ($xml !== null) {
                return $xml;
            }
        }
        return null;
    }

    protected function readZipEntrySafe(ZipArchive $zip, string $name): ?string
    {
        $stat = $zip->statName($name);
        if (!$stat) {
            return null;
        }
        if (($stat['size'] ?? 0) > self::MAX_XML_BYTES) {
            throw new InvalidArgumentException("Spreadsheet component '{$name}' exceeds the maximum safe size limit.");
        }
        $data = $zip->getFromName($name);
        return is_string($data) ? $data : null;
    }

    protected function safeLoadXml(string $xml): ?SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        try {
            $el = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            return $el instanceof SimpleXMLElement ? $el : null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    protected function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index;
    }
}
