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

    $totalSubjects = $result->subjects->count();
    $passedSubjects = $result->subjects->filter(fn ($s) => strcasecmp((string) $s->remarks, 'Pass') === 0)->count();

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
        border: 1px solid #d8dee6;
        border-radius: 6px;
        max-width: 780px;
        margin: 0 auto;
        padding: 40px 44px 36px;
        color: #111827;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 10px 26px -18px rgba(15, 23, 42, 0.14);
        -webkit-font-smoothing: antialiased;
    }

    /* Letterhead */
    .ar-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
        padding-bottom: 22px;
        border-bottom: 1.5px solid #1e293b;
    }
    .ar-brand {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }
    .ar-logo {
        width: 66px;
        height: 66px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .ar-inst-name {
        color: #991b1b;
        font-size: 1.42rem;
        font-weight: 700;
        line-height: 1.18;
        margin: 0;
        letter-spacing: -0.015em;
    }
    .ar-dept-name {
        color: #475569;
        font-size: 0.94rem;
        font-weight: 400;
        margin: 4px 0 0;
    }
    .ar-doc-meta {
        text-align: right;
        flex-shrink: 0;
        max-width: 240px;
    }
    .ar-assessment-title {
        font-size: 1rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.3;
        margin: 0;
    }
    .ar-meta-line {
        font-size: 0.82rem;
        color: #64748b;
        margin: 4px 0 0;
        line-height: 1.35;
    }

    /* Student details */
    .ar-student-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 14px 20px;
        padding: 18px 0;
    }
    .ar-field {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }
    .ar-field-label {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 500;
    }
    .ar-field-val {
        font-size: 0.96rem;
        color: #0f172a;
        font-weight: 600;
        word-break: break-word;
    }

    /* Marks ledger table */
    .ar-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .ar-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.92rem;
        font-variant-numeric: tabular-nums;
    }
    .ar-table thead th {
        padding: 11px 10px;
        font-size: 0.78rem;
        font-weight: 600;
        color: #475569;
        text-align: right;
        border-top: 1px solid #cbd5e1;
        border-bottom: 1px solid #cbd5e1;
        background: #fafbfc;
        white-space: nowrap;
    }
    .ar-table thead th.ar-left {
        text-align: left;
        padding-left: 8px;
    }
    .ar-table thead th.ar-center {
        text-align: center;
    }
    .ar-table tbody td {
        padding: 13px 10px;
        text-align: right;
        color: #1f2937;
        border-bottom: 1px solid #eef2f6;
        vertical-align: middle;
    }
    .ar-table tbody td.ar-subject {
        text-align: left;
        padding-left: 8px;
        font-weight: 500;
        color: #0f172a;
        min-width: 190px;
    }
    .ar-table tbody td.ar-obt {
        font-weight: 600;
        color: #0f172a;
    }
    .ar-table tbody td.ar-obt-abs {
        color: #92400e;
        font-weight: 500;
    }
    .ar-table tbody td.ar-center {
        text-align: center;
    }
    .ar-table tfoot td {
        padding: 13px 10px;
        text-align: right;
        font-weight: 700;
        color: #0f172a;
        border-top: 1.5px solid #1e293b;
        border-bottom: 1px solid #cbd5e1;
    }
    .ar-table tfoot td.ar-total-label {
        text-align: left;
        padding-left: 8px;
    }
    .ar-table tfoot td.ar-center {
        text-align: center;
    }

    /* Quiet inline status indicator */
    .ar-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.86rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .ar-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .ar-pass { color: #065f46; }
    .ar-pass .ar-dot { background: #10b981; }
    .ar-fail { color: #991b1b; }
    .ar-fail .ar-dot { background: #dc2626; }
    .ar-absent { color: #92400e; }
    .ar-absent .ar-dot { background: #d97706; }

    /* Restrained summary row */
    .ar-summary {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 14px 28px;
        padding: 18px 8px 0;
    }
    .ar-sum-item {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .ar-sum-label {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 500;
    }
    .ar-sum-val {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    .ar-sum-val.is-pass { color: #065f46; }
    .ar-sum-val.is-fail { color: #991b1b; }

    /* Signatures */
    .ar-signatures {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 40px;
        margin-top: 64px;
        padding: 0 20px;
    }
    .ar-sig-block {
        width: 210px;
        max-width: 46%;
        text-align: center;
    }
    .ar-sig-line {
        border-top: 1px solid #475569;
        margin-bottom: 8px;
    }
    .ar-sig-label {
        font-size: 0.88rem;
        font-weight: 600;
        color: #1e293b;
    }

    .ar-footer {
        margin-top: 28px;
        padding-top: 12px;
        border-top: 1px solid #eef2f6;
        font-size: 0.78rem;
        color: #64748b;
        text-align: center;
    }

    @media (max-width: 680px) {
        .ar-sheet {
            padding: 24px 18px 22px;
            border-radius: 4px;
        }
        .ar-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 14px;
            padding-bottom: 16px;
        }
        .ar-logo {
            width: 52px;
            height: 52px;
        }
        .ar-inst-name {
            font-size: 1.18rem;
        }
        .ar-doc-meta {
            text-align: left;
            max-width: 100%;
        }
        .ar-student-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 16px;
        }
        .ar-student-grid .ar-field:first-child {
            grid-column: span 2;
        }
        .ar-signatures {
            padding: 0;
            gap: 20px;
            margin-top: 44px;
        }
        .ar-sig-block {
            width: 145px;
        }
    }

    @media print {
        .ar-sheet {
            border: 1px solid #cbd5e1;
            box-shadow: none;
            padding: 32px 36px;
            max-width: 100%;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .no-print {
            display: none !important;
        }
    }
</style>
@endonce

<article class="ar-sheet" id="assessment-result-sheet">
    <div class="ar-header">
        <div class="ar-brand">
            @if($show('show_logo'))
                <img src="{{ $logoUrl }}" alt="{{ $instName }}" class="ar-logo" width="66" height="66" loading="eager">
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

        @if($show('show_assessment_title') || $show('show_generated_date') || $headerText !== '')
            <div class="ar-doc-meta">
                @if($show('show_assessment_title'))
                    <p class="ar-assessment-title">{{ $title }}</p>
                @endif
                @if($headerText !== '')
                    <p class="ar-meta-line">{{ $headerText }}</p>
                @endif
                @if($show('show_generated_date'))
                    <p class="ar-meta-line">Generated {{ $genDate }}</p>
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
                <div class="ar-field">
                    <span class="ar-field-label">Student Name</span>
                    <span class="ar-field-val">{{ $result->student_name }}</span>
                </div>
            @endif
            @if($show('show_roll_no'))
                <div class="ar-field">
                    <span class="ar-field-label">Roll No</span>
                    <span class="ar-field-val">{{ $result->roll_no }}</span>
                </div>
            @endif
            @if($show('show_semester') && $result->semester)
                <div class="ar-field">
                    <span class="ar-field-label">Semester</span>
                    <span class="ar-field-val">{{ $result->semester }}</span>
                </div>
            @endif
            @if($show('show_dob') && $result->dob)
                <div class="ar-field">
                    <span class="ar-field-label">Date of Birth</span>
                    <span class="ar-field-val">{{ \App\Services\AssessmentResultService::normalizeDob($result->dob) }}</span>
                </div>
            @endif
            @if($show('show_academic_year', false) && $result->academic_year)
                <div class="ar-field">
                    <span class="ar-field-label">Academic Year</span>
                    <span class="ar-field-val">{{ $result->academic_year }}</span>
                </div>
            @endif
            @if($show('show_registration_no', false) && $result->registration_no)
                <div class="ar-field">
                    <span class="ar-field-label">Student ID</span>
                    <span class="ar-field-val">{{ $result->registration_no }}</span>
                </div>
            @endif
        </div>
    @endif

    <div class="ar-table-wrap">
        <table class="ar-table">
            <thead>
                <tr>
                    @if($show('show_subject_name'))<th class="ar-left">Subject</th>@endif
                    @if($show('show_full_marks'))<th>Full</th>@endif
                    @if($show('show_pass_marks'))<th>Pass</th>@endif
                    @if($show('show_obtained_marks'))<th>Obtained</th>@endif
                    @if($show('show_attendance'))<th>Attendance</th>@endif
                    @if($show('show_remarks'))<th class="ar-center">Remarks</th>@endif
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
                            <td class="ar-subject">{{ $sub->subject_name }}</td>
                        @endif
                        @if($show('show_full_marks'))
                            <td>{{ $fmt($sub->full_marks) }}</td>
                        @endif
                        @if($show('show_pass_marks'))
                            <td>{{ $fmt($sub->pass_marks) }}</td>
                        @endif
                        @if($show('show_obtained_marks'))
                            <td class="{{ $isSubAbsent ? 'ar-obt-abs' : 'ar-obt' }}">{{ $isSubAbsent ? 'abs' : $fmt($sub->obtained_marks) }}</td>
                        @endif
                        @if($show('show_attendance'))
                            <td>{{ $sub->attendance_percentage !== null ? $fmt($sub->attendance_percentage) . '%' : '—' }}</td>
                        @endif
                        @if($show('show_remarks'))
                            <td class="ar-center">
                                <span class="ar-status {{ $isSubPass ? 'ar-pass' : ($isSubAbsent ? 'ar-absent' : 'ar-fail') }}">
                                    <span class="ar-dot" aria-hidden="true"></span>
                                    {{ $isSubPass ? 'Pass' : ($isSubAbsent ? 'Absent' : 'Fail') }}
                                </span>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $sheetColCount }}" style="text-align:center;color:#64748b;padding:24px;">No subjects recorded.</td>
                    </tr>
                @endforelse
            </tbody>
            @if($show('show_total_marks') || $show('show_overall_result'))
                <tfoot>
                    <tr>
                        @if($show('show_subject_name'))<td class="ar-total-label">Total</td>@endif
                        @if($show('show_full_marks'))<td>{{ $show('show_total_marks') ? $fmt($result->total_full_marks) : '' }}</td>@endif
                        @if($show('show_pass_marks'))<td></td>@endif
                        @if($show('show_obtained_marks'))<td>{{ $show('show_total_marks') ? number_format((float) $result->total_obtained_marks, 2) : '' }}</td>@endif
                        @if($show('show_attendance'))<td></td>@endif
                        @if($show('show_remarks'))
                            <td class="ar-center">
                                @if($show('show_overall_result'))
                                    <span class="ar-status {{ $isOverallPass ? 'ar-pass' : 'ar-fail' }}">
                                        <span class="ar-dot" aria-hidden="true"></span>
                                        {{ $isOverallPass ? 'Pass' : 'Fail' }}
                                    </span>
                                @endif
                            </td>
                        @endif
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    @if($show('show_total_marks') || $show('show_percentage', false) || $show('show_overall_result'))
        <div class="ar-summary">
            @if($show('show_total_marks'))
                <div class="ar-sum-item">
                    <span class="ar-sum-label">Total Score</span>
                    <span class="ar-sum-val">{{ number_format((float) $result->total_obtained_marks, 2) }} / {{ $fmt($result->total_full_marks) }}</span>
                </div>
            @endif
            <div class="ar-sum-item">
                <span class="ar-sum-label">Subjects Passed</span>
                <span class="ar-sum-val">{{ $passedSubjects }} of {{ $totalSubjects }}</span>
            </div>
            @if($show('show_percentage', false))
                <div class="ar-sum-item">
                    <span class="ar-sum-label">Overall Percentage</span>
                    <span class="ar-sum-val">{{ number_format((float) $result->percentage, 2) }}%</span>
                </div>
            @endif
            @if($show('show_overall_result'))
                <div class="ar-sum-item">
                    <span class="ar-sum-label">Final Result</span>
                    <span class="ar-sum-val {{ $isOverallPass ? 'is-pass' : 'is-fail' }}">{{ $result->overall_status }}</span>
                </div>
            @endif
        </div>
    @endif

    @if($show('show_prepared_by') || $show('show_hod'))
        <div class="ar-signatures">
            @if($show('show_prepared_by'))
                <div class="ar-sig-block">
                    <div class="ar-sig-line"></div>
                    <div class="ar-sig-label">{{ $preparedLabel }}</div>
                </div>
            @endif
            @if($show('show_hod'))
                <div class="ar-sig-block">
                    <div class="ar-sig-line"></div>
                    <div class="ar-sig-label">{{ $hodLabel }}</div>
                </div>
            @endif
        </div>
    @endif

    @if($footerText !== '')
        <div class="ar-footer">{{ $footerText }}</div>
    @endif
</article>
