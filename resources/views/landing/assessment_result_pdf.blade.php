<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assessment Result - {{ $result->student_name }}</title>
    <style>
        @page { margin: 22px 26px; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #111827;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }
        .sheet {
            border: 1px solid #d8dee6;
            padding: 26px 30px 24px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1.5px solid #1e293b;
            margin-bottom: 16px;
        }
        .header-table td {
            vertical-align: middle;
            padding-bottom: 16px;
        }
        .logo-cell { width: 68px; }
        .logo { width: 58px; height: 58px; }
        .inst-name {
            color: #991b1b;
            font-size: 17px;
            font-weight: bold;
            line-height: 1.18;
            margin: 0;
        }
        .dept-name {
            color: #475569;
            font-size: 11px;
            margin: 3px 0 0;
        }
        .meta-cell {
            width: 210px;
            text-align: right;
            padding-left: 12px;
        }
        .assessment-title {
            font-size: 11.5px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .meta-line {
            font-size: 9px;
            color: #64748b;
            margin: 3px 0 0;
        }
        .student-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .student-table td {
            padding: 4px 10px 4px 0;
            vertical-align: top;
        }
        .st-label {
            font-size: 8.5px;
            color: #64748b;
            display: block;
            margin-bottom: 1px;
        }
        .st-val {
            font-size: 10.5px;
            font-weight: bold;
            color: #0f172a;
        }
        .marks-table {
            width: 100%;
            border-collapse: collapse;
        }
        .marks-table th {
            background: #fafbfc;
            padding: 9px 8px;
            font-size: 8.5px;
            font-weight: bold;
            color: #475569;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            text-align: right;
        }
        .marks-table th.left { text-align: left; padding-left: 6px; }
        .marks-table th.center { text-align: center; }
        .marks-table td {
            padding: 10px 8px;
            font-size: 10px;
            color: #1f2937;
            border-bottom: 1px solid #eef2f6;
            text-align: right;
        }
        .marks-table td.subject {
            text-align: left;
            padding-left: 6px;
            color: #0f172a;
        }
        .marks-table td.obt { font-weight: bold; color: #0f172a; }
        .marks-table td.obt-abs { color: #92400e; }
        .marks-table td.center { text-align: center; }
        .marks-table tfoot td {
            font-weight: bold;
            color: #0f172a;
            border-top: 1.5px solid #1e293b;
            border-bottom: 1px solid #cbd5e1;
            padding: 10px 8px;
        }
        .marks-table tfoot td.left { text-align: left; padding-left: 6px; }
        .pass { color: #065f46; font-weight: bold; }
        .fail { color: #991b1b; font-weight: bold; }
        .absent { color: #92400e; font-weight: bold; }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        .summary-table td {
            padding: 4px 12px 0 6px;
            vertical-align: top;
        }
        .sum-label { font-size: 8.5px; color: #64748b; }
        .sum-val { font-size: 11px; font-weight: bold; color: #0f172a; margin-top: 1px; }
        .sum-val.is-pass { color: #065f46; }
        .sum-val.is-fail { color: #991b1b; }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 62px;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 34px;
        }
        .sig-line {
            border-top: 1px solid #475569;
            margin-bottom: 6px;
            height: 1px;
        }
        .sig-label {
            font-size: 10px;
            font-weight: bold;
            color: #1e293b;
        }
        .footer-note {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #eef2f6;
            font-size: 8.5px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    $a = $result->assessment;
    $disp = $display ?? [];
    $show = function (string $key, bool $default = true) use ($disp): bool {
        return array_key_exists($key, $disp) ? (bool) $disp[$key] : $default;
    };
    $fmt = function ($val): string {
        if ($val === null || $val === '') {
            return '';
        }
        return rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.');
    };
    $settingsMap = isset($settings) ? (is_array($settings) ? $settings : $settings->toArray()) : [];
    $instName = ($a && $a->institution_name)
        ? $a->institution_name
        : ($settingsMap['system_name'] ?? 'Manmohan Memorial Polytechnic');
    $deptName = $result->department_name ?: ($a ? ($a->department_name ?? '') : '');
    $title = $a ? $a->title : 'Assessment Result';
    $genDate = ($a && $a->generated_date)
        ? $a->generated_date->format('n/j/Y')
        : ($result->published_at ? $result->published_at->format('n/j/Y') : now()->format('n/j/Y'));
    $logoRel = ($a && $a->logo_path)
        ? $a->logo_path
        : ($settingsMap['landing_logo'] ?? 'landing_assets/uploads/mmp_brand_logo.png');
    $logoFile = public_path(ltrim($logoRel, '/'));
    $headerText = trim((string) (($a && $a->header_text) ? $a->header_text : ($disp['header_text'] ?? '')));
    $footerText = trim((string) (($a && $a->footer_text) ? $a->footer_text : ($disp['footer_text'] ?? '')));
    $preparedLabel = trim((string) ($disp['prepared_by_label'] ?? 'Prepared By:')) ?: 'Prepared By:';
    $hodLabel = trim((string) ($disp['hod_label'] ?? 'Head of Department')) ?: 'Head of Department';
    $isOverallPass = strcasecmp($result->overall_status, 'Pass') === 0;
    $totalSubjects = $result->subjects->count();
    $passedSubjects = $result->subjects->filter(fn ($s) => strcasecmp((string) $s->remarks, 'Pass') === 0)->count();
@endphp

<div class="sheet">
    <table class="header-table">
        <tr>
            @if($show('show_logo') && file_exists($logoFile))
                <td class="logo-cell">
                    <img src="{{ $logoFile }}" class="logo" alt="Logo">
                </td>
            @endif
            <td>
                @if($show('show_institution_name'))
                    <p class="inst-name">{{ $instName }}</p>
                @endif
                @if($show('show_department_name') && $deptName !== '')
                    <p class="dept-name">{{ $deptName }}</p>
                @endif
            </td>
            @if($show('show_assessment_title') || $show('show_generated_date') || $headerText !== '')
                <td class="meta-cell">
                    @if($show('show_assessment_title'))
                        <p class="assessment-title">{{ $title }}</p>
                    @endif
                    @if($headerText !== '')
                        <p class="meta-line">{{ $headerText }}</p>
                    @endif
                    @if($show('show_generated_date'))
                        <p class="meta-line">Generated {{ $genDate }}</p>
                    @endif
                </td>
            @endif
        </tr>
    </table>

    <table class="student-table">
        <tr>
            <td style="width:50%;">
                @if($show('show_student_name'))
                    <span class="st-label">Student Name</span>
                    <span class="st-val">{{ $result->student_name }}</span>
                @endif
            </td>
            <td style="width:25%;">
                @if($show('show_roll_no'))
                    <span class="st-label">Roll No</span>
                    <span class="st-val">{{ $result->roll_no }}</span>
                @endif
            </td>
            <td style="width:25%;">
                @if($show('show_semester') && $result->semester)
                    <span class="st-label">Semester</span>
                    <span class="st-val">{{ $result->semester }}</span>
                @endif
            </td>
        </tr>
        @if(($show('show_dob') && $result->dob) || ($show('show_academic_year', false) && $result->academic_year) || ($show('show_registration_no', false) && $result->registration_no))
            <tr>
                <td>
                    @if($show('show_dob') && $result->dob)
                        <span class="st-label">Date of Birth</span>
                        <span class="st-val">{{ \App\Services\AssessmentResultService::normalizeDob($result->dob) }}</span>
                    @endif
                </td>
                <td>
                    @if($show('show_academic_year', false) && $result->academic_year)
                        <span class="st-label">Academic Year</span>
                        <span class="st-val">{{ $result->academic_year }}</span>
                    @endif
                </td>
                <td>
                    @if($show('show_registration_no', false) && $result->registration_no)
                        <span class="st-label">Student ID</span>
                        <span class="st-val">{{ $result->registration_no }}</span>
                    @endif
                </td>
            </tr>
        @endif
    </table>

    <table class="marks-table">
        <thead>
            <tr>
                @if($show('show_subject_name'))<th class="left">Subject</th>@endif
                @if($show('show_full_marks'))<th>Full</th>@endif
                @if($show('show_pass_marks'))<th>Pass</th>@endif
                @if($show('show_obtained_marks'))<th>Obtained</th>@endif
                @if($show('show_attendance'))<th>Attendance</th>@endif
                @if($show('show_remarks'))<th class="center">Remarks</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach($result->subjects as $sub)
                @php
                    $subStatus = strtolower((string) $sub->remarks);
                    $subPass = $subStatus === 'pass';
                    $subAbsent = $subStatus === 'absent';
                @endphp
                <tr>
                    @if($show('show_subject_name'))<td class="subject">{{ $sub->subject_name }}</td>@endif
                    @if($show('show_full_marks'))<td>{{ $fmt($sub->full_marks) }}</td>@endif
                    @if($show('show_pass_marks'))<td>{{ $fmt($sub->pass_marks) }}</td>@endif
                    @if($show('show_obtained_marks'))<td class="{{ $subAbsent ? 'obt-abs' : 'obt' }}">{{ $subAbsent ? 'abs' : $fmt($sub->obtained_marks) }}</td>@endif
                    @if($show('show_attendance'))<td>{{ $sub->attendance_percentage !== null ? $fmt($sub->attendance_percentage) . '%' : '—' }}</td>@endif
                    @if($show('show_remarks'))
                        <td class="center">
                            <span class="{{ $subPass ? 'pass' : ($subAbsent ? 'absent' : 'fail') }}">● {{ $subPass ? 'Pass' : ($subAbsent ? 'Absent' : 'Fail') }}</span>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
        @if($show('show_total_marks') || $show('show_overall_result'))
            <tfoot>
                <tr>
                    @if($show('show_subject_name'))<td class="left">Total</td>@endif
                    @if($show('show_full_marks'))<td>{{ $show('show_total_marks') ? $fmt($result->total_full_marks) : '' }}</td>@endif
                    @if($show('show_pass_marks'))<td></td>@endif
                    @if($show('show_obtained_marks'))<td>{{ $show('show_total_marks') ? number_format((float) $result->total_obtained_marks, 2) : '' }}</td>@endif
                    @if($show('show_attendance'))<td></td>@endif
                    @if($show('show_remarks'))
                        <td class="center">
                            @if($show('show_overall_result'))
                                <span class="{{ $isOverallPass ? 'pass' : 'fail' }}">● {{ $isOverallPass ? 'Pass' : 'Fail' }}</span>
                            @endif
                        </td>
                    @endif
                </tr>
            </tfoot>
        @endif
    </table>

    @if($show('show_total_marks') || $show('show_percentage', false) || $show('show_overall_result'))
        <table class="summary-table">
            <tr>
                @if($show('show_total_marks'))
                    <td>
                        <div class="sum-label">Total Score</div>
                        <div class="sum-val">{{ number_format((float) $result->total_obtained_marks, 2) }} / {{ $fmt($result->total_full_marks) }}</div>
                    </td>
                @endif
                <td>
                    <div class="sum-label">Subjects Passed</div>
                    <div class="sum-val">{{ $passedSubjects }} of {{ $totalSubjects }}</div>
                </td>
                @if($show('show_percentage', false))
                    <td>
                        <div class="sum-label">Overall Percentage</div>
                        <div class="sum-val">{{ number_format((float) $result->percentage, 2) }}%</div>
                    </td>
                @endif
                @if($show('show_overall_result'))
                    <td style="text-align:right;">
                        <div class="sum-label">Final Result</div>
                        <div class="sum-val {{ $isOverallPass ? 'is-pass' : 'is-fail' }}">{{ $result->overall_status }}</div>
                    </td>
                @endif
            </tr>
        </table>
    @endif

    @if($show('show_prepared_by') || $show('show_hod'))
        <table class="sig-table">
            <tr>
                @if($show('show_prepared_by'))
                    <td>
                        <div class="sig-line"></div>
                        <div class="sig-label">{{ $preparedLabel }}</div>
                    </td>
                @endif
                @if($show('show_hod'))
                    <td>
                        <div class="sig-line"></div>
                        <div class="sig-label">{{ $hodLabel }}</div>
                    </td>
                @endif
            </tr>
        </table>
    @endif

    @if($footerText !== '')
        <div class="footer-note">{{ $footerText }}</div>
    @endif
</div>
</body>
</html>
