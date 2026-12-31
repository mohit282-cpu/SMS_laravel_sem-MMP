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
    $logoUrl = str_starts_with($logoRel, 'http') ? $logoRel : asset($logoRel);
    $headerText = trim((string) (($a && $a->header_text) ? $a->header_text : ($disp['header_text'] ?? '')));
    $footerText = trim((string) (($a && $a->footer_text) ? $a->footer_text : ($disp['footer_text'] ?? '')));
    $preparedLabel = trim((string) ($disp['prepared_by_label'] ?? 'Prepared By:')) ?: 'Prepared By:';
    $hodLabel = trim((string) ($disp['hod_label'] ?? 'Head of Department')) ?: 'Head of Department';
    $isOverallPass = strcasecmp($result->overall_status, 'Pass') === 0;
    $sheetColCount = 0;
    foreach (['show_subject_name', 'show_full_marks', 'show_pass_marks', 'show_obtained_marks', 'show_attendance', 'show_remarks'] as $colKey) {
        if ($show($colKey, true)) {
            $sheetColCount++;
        }
    }
    $sheetColCount = max(1, $sheetColCount);
@endphp

@once
<style>
    .ar-sheet {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 32px 36px;
        max-width: 780px;
        margin: 0 auto;
        color: #111827;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .ar-sheet-header-note {
        font-size: 0.85rem;
        color: #4b5563;
        text-align: center;
        margin-bottom: 14px;
        padding-bottom: 10px;
        border-bottom: 1px dashed #e5e7eb;
    }
    .ar-sheet-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding-bottom: 18px;
        border-bottom: 1px solid #e5e7eb;
    }
    .ar-brand {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }
    .ar-logo {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        object-fit: contain;
        flex-shrink: 0;
    }
    .ar-inst-name {
        color: #c81e1e;
        font-size: 1.55rem;
        font-weight: 800;
        line-height: 1.15;
        margin: 0;
        letter-spacing: -0.01em;
    }
    .ar-dept-name {
        color: #1f2937;
        font-size: 1.02rem;
        font-weight: 500;
        margin: 4px 0 0;
    }
    .ar-meta-right {
        text-align: left;
        flex-shrink: 0;
        max-width: 240px;
    }
    .ar-assessment-title {
        font-size: 1.15rem;
        font-weight: 600;
        color: #111827;
        line-height: 1.25;
        margin: 0;
    }
    .ar-generated {
        font-size: 0.98rem;
        color: #111827;
        margin: 8px 0 0;
    }
    .ar-student-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 28px;
        margin: 18px 0 22px;
        font-size: 0.96rem;
    }
    .ar-student-item {
        display: flex;
        align-items: baseline;
        gap: 8px;
        flex-wrap: wrap;
    }
    .ar-student-label {
        font-weight: 700;
        color: #111827;
    }
    .ar-student-val {
        color: #1f2937;
        font-weight: 400;
    }
    .ar-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .ar-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.95rem;
    }
    .ar-table thead th {
        font-weight: 700;
        color: #111827;
        padding: 12px 10px;
        text-align: center;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
        background: transparent;
    }
    .ar-table thead th.ar-col-left {
        text-align: left;
    }
    .ar-table tbody td {
        padding: 14px 10px;
        text-align: center;
        color: #111827;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: middle;
    }
    .ar-table tbody td.ar-subject-cell {
        text-align: left;
        font-weight: 700;
        color: #111827;
        min-width: 170px;
    }
    .ar-table tfoot td {
        padding: 14px 10px;
        text-align: center;
        font-weight: 700;
        color: #111827;
        border-top: 1px solid #e5e7eb;
    }
    .ar-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-weight: 600;
        white-space: nowrap;
    }
    .ar-status-pass {
        color: #15803d;
    }
    .ar-status-fail {
        color: #b91c1c;
    }
    .ar-status-absent {
        color: #b45309;
    }
    .ar-status-icon {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }
    .ar-percentage-row {
        text-align: right;
        font-size: 0.92rem;
        font-weight: 600;
        color: #374151;
        margin-top: 8px;
        padding-right: 10px;
    }
    .ar-signatures {
        display: flex;
        justify-content: space-around;
        align-items: flex-end;
        gap: 40px;
        margin-top: 56px;
        padding-top: 8px;
    }
    .ar-sig-box {
        width: 210px;
        max-width: 45%;
        text-align: center;
    }
    .ar-sig-line {
        border-top: 1.5px solid #475569;
        margin-bottom: 8px;
    }
    .ar-sig-label {
        font-size: 0.94rem;
        color: #111827;
        font-weight: 500;
    }
    .ar-footer-note {
        margin-top: 28px;
        padding-top: 12px;
        border-top: 1px dashed #e5e7eb;
        font-size: 0.82rem;
        color: #6b7280;
        text-align: center;
    }
    @media (max-width: 640px) {
        .ar-sheet {
            padding: 20px 16px;
            border-radius: 12px;
        }
        .ar-sheet-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }
        .ar-logo {
            width: 56px;
            height: 56px;
        }
        .ar-inst-name {
            font-size: 1.25rem;
        }
        .ar-meta-right {
            max-width: 100%;
            text-align: left;
        }
        .ar-student-grid {
            grid-template-columns: 1fr;
            gap: 8px;
        }
        .ar-signatures {
            gap: 20px;
            margin-top: 40px;
        }
        .ar-sig-box {
            width: 140px;
        }
    }
    @media print {
        .ar-sheet {
            border: 1px solid #d1d5db;
            box-shadow: none;
            padding: 24px 28px;
            max-width: 100%;
        }
        .no-print {
            display: none !important;
        }
    }
</style>
@endonce

<div class="ar-sheet" id="assessment-result-sheet">
    @if($headerText !== '')
        <div class="ar-sheet-header-note">{{ $headerText }}</div>
    @endif

    <div class="ar-sheet-header">
        <div class="ar-brand">
            @if($show('show_logo'))
                <img src="{{ $logoUrl }}" alt="{{ $instName }} Logo" class="ar-logo" width="72" height="72" loading="eager">
            @endif
            <div>
                @if($show('show_institution_name'))
                    <h2 class="ar-inst-name">{{ $instName }}</h2>
                @endif
                @if($show('show_department_name') && $deptName !== '')
                    <p class="ar-dept-name">{{ $deptName }}</p>
                @endif
            </div>
        </div>
        @if($show('show_assessment_title') || $show('show_generated_date'))
            <div class="ar-meta-right">
                @if($show('show_assessment_title'))
                    <p class="ar-assessment-title">{{ $title }}</p>
                @endif
                @if($show('show_generated_date'))
                    <p class="ar-generated">Generated: {{ $genDate }}</p>
                @endif
            </div>
        @endif
    </div>

    @php
        $hasStudentMeta = ($show('show_student_name') && $result->student_name)
            || ($show('show_roll_no') && $result->roll_no)
            || ($show('show_semester') && $result->semester)
            || ($show('show_dob') && $result->dob)
            || ($show('show_academic_year', false) && $result->academic_year)
            || ($show('show_registration_no', false) && $result->registration_no);
    @endphp
    @if($hasStudentMeta)
        <div class="ar-student-grid">
            @if($show('show_student_name'))
                <div class="ar-student-item">
                    <span class="ar-student-label">Student Name:</span>
                    <span class="ar-student-val">{{ $result->student_name }}</span>
                </div>
            @endif
            @if($show('show_roll_no'))
                <div class="ar-student-item">
                    <span class="ar-student-label">Roll No:</span>
                    <span class="ar-student-val">{{ $result->roll_no }}</span>
                </div>
            @endif
            @if($show('show_semester') && $result->semester)
                <div class="ar-student-item">
                    <span class="ar-student-label">Semester:</span>
                    <span class="ar-student-val">{{ $result->semester }}</span>
                </div>
            @endif
            @if($show('show_dob') && $result->dob)
                <div class="ar-student-item">
                    <span class="ar-student-label">DOB:</span>
                    <span class="ar-student-val">{{ $result->dob }}</span>
                </div>
            @endif
            @if($show('show_academic_year', false) && $result->academic_year)
                <div class="ar-student-item">
                    <span class="ar-student-label">Academic Year:</span>
                    <span class="ar-student-val">{{ $result->academic_year }}</span>
                </div>
            @endif
            @if($show('show_registration_no', false) && $result->registration_no)
                <div class="ar-student-item">
                    <span class="ar-student-label">Registration No:</span>
                    <span class="ar-student-val">{{ $result->registration_no }}</span>
                </div>
            @endif
        </div>
    @endif

    <div class="ar-table-wrap">
        <table class="ar-table">
            <thead>
                <tr>
                    @if($show('show_subject_name'))
                        <th class="ar-col-left">Subject</th>
                    @endif
                    @if($show('show_full_marks'))
                        <th>Full</th>
                    @endif
                    @if($show('show_pass_marks'))
                        <th>Pass</th>
                    @endif
                    @if($show('show_obtained_marks'))
                        <th>Obtained</th>
                    @endif
                    @if($show('show_attendance'))
                        <th>Attendance</th>
                    @endif
                    @if($show('show_remarks'))
                        <th>Remarks</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($result->subjects as $sub)
                    @php
                        $subStatus = strtolower((string) $sub->remarks);
                        $isSubPass = $subStatus === 'pass';
                        $isSubAbsent = $subStatus === 'absent';
                    @endphp
                    <tr>
                        @if($show('show_subject_name'))
                            <td class="ar-subject-cell">{{ $sub->subject_name }}</td>
                        @endif
                        @if($show('show_full_marks'))
                            <td>{{ $fmt($sub->full_marks) }}</td>
                        @endif
                        @if($show('show_pass_marks'))
                            <td>{{ $fmt($sub->pass_marks) }}</td>
                        @endif
                        @if($show('show_obtained_marks'))
                            <td>{{ $isSubAbsent ? 'abs' : $fmt($sub->obtained_marks) }}</td>
                        @endif
                        @if($show('show_attendance'))
                            <td>{{ $sub->attendance_percentage !== null ? $fmt($sub->attendance_percentage) . '%' : '—' }}</td>
                        @endif
                        @if($show('show_remarks'))
                            <td>
                                <span class="ar-status {{ $isSubPass ? 'ar-status-pass' : ($isSubAbsent ? 'ar-status-absent' : 'ar-status-fail') }}">
                                    @if($isSubPass)
                                        <svg class="ar-status-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                        Pass
                                    @elseif($isSubAbsent)
                                        <svg class="ar-status-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v4a1 1 0 102 0V7zm-1 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                                        Absent
                                    @else
                                        <svg class="ar-status-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                        Fail
                                    @endif
                                </span>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $sheetColCount }}" style="color:#6b7280;">No subjects recorded.</td>
                    </tr>
                @endforelse
            </tbody>
            @if($show('show_total_marks') || $show('show_overall_result'))
                <tfoot>
                    <tr>
                        @if($show('show_subject_name'))
                            <td>Total</td>
                        @endif
                        @if($show('show_full_marks'))
                            <td>{{ $show('show_total_marks') ? $fmt($result->total_full_marks) : '' }}</td>
                        @endif
                        @if($show('show_pass_marks'))
                            <td></td>
                        @endif
                        @if($show('show_obtained_marks'))
                            <td>{{ $show('show_total_marks') ? number_format((float) $result->total_obtained_marks, 2) : '' }}</td>
                        @endif
                        @if($show('show_attendance'))
                            <td></td>
                        @endif
                        @if($show('show_remarks'))
                            <td>
                                @if($show('show_overall_result'))
                                    <span class="ar-status {{ $isOverallPass ? 'ar-status-pass' : 'ar-status-fail' }}">
                                        @if($isOverallPass)
                                            <svg class="ar-status-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                            Pass
                                        @else
                                            <svg class="ar-status-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                            Fail
                                        @endif
                                    </span>
                                @endif
                            </td>
                        @endif
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    @if($show('show_percentage', false))
        <div class="ar-percentage-row">
            Overall Percentage: {{ number_format((float) $result->percentage, 2) }}%
        </div>
    @endif

    @if($show('show_prepared_by') || $show('show_hod'))
        <div class="ar-signatures">
            @if($show('show_prepared_by'))
                <div class="ar-sig-box">
                    <div class="ar-sig-line"></div>
                    <div class="ar-sig-label">{{ $preparedLabel }}</div>
                </div>
            @endif
            @if($show('show_hod'))
                <div class="ar-sig-box">
                    <div class="ar-sig-line"></div>
                    <div class="ar-sig-label">{{ $hodLabel }}</div>
                </div>
            @endif
        </div>
    @endif

    @if($footerText !== '')
        <div class="ar-footer-note">{{ $footerText }}</div>
    @endif
</div>
