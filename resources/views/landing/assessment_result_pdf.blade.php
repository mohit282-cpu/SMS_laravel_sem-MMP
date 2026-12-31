<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assessment Result - {{ $result->student_name }}</title>
    <style>
        @page { margin: 22px 26px; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }
        .sheet {
            border: 1px solid #d1d5db;
            border-radius: 10px;
            padding: 24px 28px;
        }
        .header-note {
            text-align: center;
            font-size: 10px;
            color: #4b5563;
            padding-bottom: 8px;
            margin-bottom: 12px;
            border-bottom: 1px dashed #d1d5db;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: middle;
            padding-bottom: 14px;
        }
        .logo-cell {
            width: 72px;
        }
        .logo {
            width: 64px;
            height: 64px;
        }
        .inst-name {
            color: #c81e1e;
            font-size: 18px;
            font-weight: bold;
            line-height: 1.15;
            margin: 0;
        }
        .dept-name {
            color: #1f2937;
            font-size: 12px;
            margin: 4px 0 0;
        }
        .meta-right {
            width: 195px;
            text-align: left;
            padding-left: 14px;
        }
        .assessment-title {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
            margin: 0;
        }
        .generated {
            font-size: 11px;
            color: #111827;
            margin: 6px 0 0;
        }
        .student-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .student-table td {
            padding: 4px 6px 4px 0;
            font-size: 11px;
            width: 50%;
            vertical-align: top;
        }
        .marks-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .marks-table th {
            padding: 9px 7px;
            font-size: 11px;
            font-weight: bold;
            color: #111827;
            border-bottom: 1px solid #e5e7eb;
            text-align: center;
        }
        .marks-table th.left {
            text-align: left;
        }
        .marks-table td {
            padding: 11px 7px;
            font-size: 11px;
            color: #111827;
            border-bottom: 1px solid #e5e7eb;
            text-align: center;
        }
        .marks-table td.subject {
            text-align: left;
            font-weight: bold;
        }
        .marks-table tfoot td {
            font-weight: bold;
            border-top: 1px solid #e5e7eb;
            border-bottom: none;
            padding-top: 12px;
        }
        .pass { color: #15803d; font-weight: bold; }
        .fail { color: #b91c1c; font-weight: bold; }
        .absent { color: #b45309; font-weight: bold; }
        .pct-row {
            text-align: right;
            font-size: 10.5px;
            font-weight: bold;
            color: #374151;
            margin-top: 6px;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 62px;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 36px;
        }
        .sig-line {
            border-top: 1px solid #475569;
            margin-bottom: 6px;
            height: 1px;
        }
        .sig-label {
            font-size: 11px;
            color: #111827;
        }
        .footer-note {
            margin-top: 26px;
            padding-top: 10px;
            border-top: 1px dashed #d1d5db;
            font-size: 9.5px;
            color: #6b7280;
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
@endphp

<div class="sheet">
    @if($headerText !== '')
        <div class="header-note">{{ $headerText }}</div>
    @endif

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
            @if($show('show_assessment_title') || $show('show_generated_date'))
                <td class="meta-right">
                    @if($show('show_assessment_title'))
                        <p class="assessment-title">{{ $title }}</p>
                    @endif
                    @if($show('show_generated_date'))
                        <p class="generated">Generated: {{ $genDate }}</p>
                    @endif
                </td>
            @endif
        </tr>
    </table>

    <table class="student-table">
        <tr>
            <td>
                @if($show('show_student_name'))
                    <strong>Student Name:</strong>&nbsp; {{ $result->student_name }}
                @endif
            </td>
            <td>
                @if($show('show_roll_no'))
                    <strong>Roll No:</strong>&nbsp; {{ $result->roll_no }}
                @endif
            </td>
        </tr>
        @if(($show('show_semester') && $result->semester) || ($show('show_dob') && $result->dob))
            <tr>
                <td>
                    @if($show('show_semester') && $result->semester)
                        <strong>Semester:</strong>&nbsp; {{ $result->semester }}
                    @endif
                </td>
                <td>
                    @if($show('show_dob') && $result->dob)
                        <strong>DOB:</strong>&nbsp; {{ $result->dob }}
                    @endif
                </td>
            </tr>
        @endif
        @if(($show('show_academic_year', false) && $result->academic_year) || ($show('show_registration_no', false) && $result->registration_no))
            <tr>
                <td>
                    @if($show('show_academic_year', false) && $result->academic_year)
                        <strong>Academic Year:</strong>&nbsp; {{ $result->academic_year }}
                    @endif
                </td>
                <td>
                    @if($show('show_registration_no', false) && $result->registration_no)
                        <strong>Registration No:</strong>&nbsp; {{ $result->registration_no }}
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
                @if($show('show_remarks'))<th>Remarks</th>@endif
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
                    @if($show('show_obtained_marks'))<td>{{ $subAbsent ? 'abs' : $fmt($sub->obtained_marks) }}</td>@endif
                    @if($show('show_attendance'))<td>{{ $sub->attendance_percentage !== null ? $fmt($sub->attendance_percentage) . '%' : '—' }}</td>@endif
                    @if($show('show_remarks'))
                        <td>
                            <span class="{{ $subPass ? 'pass' : ($subAbsent ? 'absent' : 'fail') }}">{{ $subPass ? '✓ Pass' : ($subAbsent ? 'Absent' : '✗ Fail') }}</span>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
        @if($show('show_total_marks') || $show('show_overall_result'))
            <tfoot>
                <tr>
                    @if($show('show_subject_name'))<td>Total</td>@endif
                    @if($show('show_full_marks'))<td>{{ $show('show_total_marks') ? $fmt($result->total_full_marks) : '' }}</td>@endif
                    @if($show('show_pass_marks'))<td></td>@endif
                    @if($show('show_obtained_marks'))<td>{{ $show('show_total_marks') ? number_format((float) $result->total_obtained_marks, 2) : '' }}</td>@endif
                    @if($show('show_attendance'))<td></td>@endif
                    @if($show('show_remarks'))
                        <td>
                            @if($show('show_overall_result'))
                                <span class="{{ $isOverallPass ? 'pass' : 'fail' }}">{{ $isOverallPass ? '✓ Pass' : '✗ Fail' }}</span>
                            @endif
                        </td>
                    @endif
                </tr>
            </tfoot>
        @endif
    </table>

    @if($show('show_percentage', false))
        <div class="pct-row">Overall Percentage: {{ number_format((float) $result->percentage, 2) }}%</div>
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
