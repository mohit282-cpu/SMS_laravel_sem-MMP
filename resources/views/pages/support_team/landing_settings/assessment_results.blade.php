@extends('layouts.master')
@section('page_title', __('Assessment Result Settings'))

@section('content')
@php
    $activeTab = request('tab', old('_active_tab', 'results'));
    if ($errors->has('import_file')) {
        $activeTab = 'import';
    } elseif ($errors->has('title') || $errors->has('pass_rule') || $errors->has('logo_file')) {
        $activeTab = 'assessments';
    } elseif ($errors->has('student_name') || $errors->has('roll_no') || $errors->has('subjects') || $errors->has('assessment_id')) {
        $activeTab = 'add';
    }
    $portalVisible = ($settings->get('entrance_results_visible') ?? '0') === '1';
@endphp

<!-- Subnav -->
<div class="card mb-3">
    <div class="card-body p-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
            <a href="{{ route('landing_settings.index') }}" class="btn btn-light btn-sm font-weight-semibold">
                <i class="icon-gear mr-1"></i> {{ __('General & Admissions Controls') }}
            </a>
            <a href="{{ route('landing_settings.inquiries') }}" class="btn btn-light btn-sm font-weight-semibold">
                <i class="icon-bubbles4 mr-1"></i> {{ __('View Inquiries') }}
            </a>
            <a href="{{ route('landing_settings.entrance_results') }}" class="btn btn-primary btn-sm font-weight-semibold">
                <i class="icon-file-text2 mr-1"></i> {{ __('Assessment Result Settings') }}
            </a>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
            <span class="badge {{ $portalVisible ? 'badge-success' : 'badge-secondary' }} px-2 py-1">
                <i class="icon-{{ $portalVisible ? 'checkmark-circle' : 'eye-blocked' }} mr-1"></i>
                {{ $portalVisible ? __('Public Portal: Visible') : __('Public Portal: Hidden') }}
            </span>
            <a href="{{ route('admissions.results') }}" target="_blank" class="btn btn-outline-dark btn-sm font-weight-semibold">
                <i class="icon-eye mr-1"></i> {{ __('View Public Lookup') }}
            </a>
        </div>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2 mb-md-0">
        <div class="card h-100 mb-0">
            <div class="card-body py-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted font-size-sm">{{ __('Assessments') }}</div>
                    <div class="h4 font-weight-bold mb-0">{{ $stats['assessments'] }}</div>
                </div>
                <i class="icon-clipboard3 icon-2x text-primary opacity-75"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2 mb-md-0">
        <div class="card h-100 mb-0">
            <div class="card-body py-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted font-size-sm">{{ __('Student Results') }}</div>
                    <div class="h4 font-weight-bold mb-0">{{ $stats['results'] }}</div>
                </div>
                <i class="icon-users icon-2x text-info opacity-75"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card h-100 mb-0">
            <div class="card-body py-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted font-size-sm">{{ __('Published Results') }}</div>
                    <div class="h4 font-weight-bold mb-0 text-success">{{ $stats['published'] }}</div>
                </div>
                <i class="icon-checkmark-circle icon-2x text-success opacity-75"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card h-100 mb-0">
            <div class="card-body py-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted font-size-sm">{{ __('Overall Passed') }}</div>
                    <div class="h4 font-weight-bold mb-0 text-primary">{{ $stats['passed'] }}</div>
                </div>
                <i class="icon-graduation2 icon-2x text-primary opacity-75"></i>
            </div>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <strong>{{ __('Please fix the following errors:') }}</strong>
        <ul class="mb-0 pl-3 mt-1">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Main Tabbed Card -->
<div class="card">
    <div class="card-header bg-white pb-0 border-bottom">
        <ul class="nav nav-tabs nav-tabs-highlight border-0 mb-0" role="tablist">
            <li class="nav-item">
                <a href="#tab-results" class="nav-link {{ $activeTab === 'results' ? 'active' : '' }} font-weight-semibold" data-toggle="tab">
                    <i class="icon-table2 mr-1"></i> {{ __('Results List') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#tab-add" class="nav-link {{ $activeTab === 'add' ? 'active' : '' }} font-weight-semibold" data-toggle="tab">
                    <i class="icon-plus-circle2 mr-1"></i> {{ __('Add Student Result') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#tab-import" class="nav-link {{ $activeTab === 'import' ? 'active' : '' }} font-weight-semibold" data-toggle="tab">
                    <i class="icon-file-excel mr-1"></i> {{ __('Bulk Import (.xlsx / .csv)') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#tab-assessments" class="nav-link {{ $activeTab === 'assessments' ? 'active' : '' }} font-weight-semibold" data-toggle="tab">
                    <i class="icon-clipboard3 mr-1"></i> {{ __('Assessments') }} ({{ $assessments->count() }})
                </a>
            </li>
            <li class="nav-item">
                <a href="#tab-display" class="nav-link {{ $activeTab === 'display' ? 'active' : '' }} font-weight-semibold" data-toggle="tab">
                    <i class="icon-sliders mr-1"></i> {{ __('Display Settings') }}
                </a>
            </li>
        </ul>
    </div>

    <div class="card-body tab-content">
        {{-- TAB 1: RESULTS LIST --}}
        <div class="tab-pane fade {{ $activeTab === 'results' ? 'show active' : '' }}" id="tab-results">
            <form method="GET" action="{{ route('landing_settings.entrance_results') }}" class="mb-3 p-3 bg-light border rounded">
                <div class="form-row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                        <label class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Search Student / Roll / Student ID') }}</label>
                        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('Name, Roll No, or Student ID...') }}">
                    </div>
                    <div class="col-lg-2 col-md-6 mb-2 mb-lg-0">
                        <label class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Assessment') }}</label>
                        <select name="assessment_id" class="form-control form-control-sm">
                            <option value="">{{ __('All Assessments') }}</option>
                            @foreach($assessments as $ass)
                                <option value="{{ $ass->id }}" {{ ($filters['assessment_id'] ?? '') == $ass->id ? 'selected' : '' }}>{{ $ass->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2 mb-lg-0">
                        <label class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Department') }}</label>
                        <select name="department_name" class="form-control form-control-sm">
                            <option value="">{{ __('All Departments') }}</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->name }}" {{ ($filters['department_name'] ?? '') === $dept->name ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-1 col-md-2 col-6 mb-2 mb-lg-0">
                        <label class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Sem') }}</label>
                        <select name="semester" class="form-control form-control-sm">
                            <option value="">{{ __('All') }}</option>
                            @foreach($semesters as $sem)
                                <option value="{{ $sem }}" {{ ($filters['semester'] ?? '') === (string) $sem ? 'selected' : '' }}>{{ $sem }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6 mb-2 mb-lg-0">
                        <label class="font-size-xs font-weight-semibold text-muted mb-1">{{ __('Status') }}</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('All Status') }}</option>
                            <option value="published" {{ ($filters['status'] ?? '') === 'published' ? 'selected' : '' }}>{{ __('Published') }}</option>
                            <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>{{ __('Draft') }}</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 d-flex align-items-end" style="gap: 6px;">
                        <button type="submit" class="btn btn-sm btn-primary flex-fill font-weight-semibold">
                            <i class="icon-search4 mr-1"></i> {{ __('Filter') }}
                        </button>
                        <a href="{{ route('landing_settings.entrance_results') }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Reset Filters') }}">
                            <i class="icon-reset"></i>
                        </a>
                    </div>
                </div>
            </form>

            @if($results->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-sm mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="text-center text-nowrap" style="width: 64px;">{{ __('Roll') }}</th>
                                <th class="text-nowrap">{{ __('Student Name') }}</th>
                                <th class="text-nowrap">{{ __('Student ID') }}</th>
                                <th class="text-nowrap">{{ __('DOB (BS)') }}</th>
                                <th class="text-nowrap">{{ __('Assessment') }}</th>
                                <th class="text-right text-nowrap">{{ __('Obtained / Full') }}</th>
                                <th class="text-right text-nowrap">{{ __('%') }}</th>
                                <th class="text-center text-nowrap">{{ __('Result') }}</th>
                                <th class="text-right text-nowrap">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($results as $res)
                                @php $isPass = strcasecmp($res->overall_status, 'Pass') === 0; @endphp
                                <tr>
                                    <td class="text-center align-middle font-weight-bold text-nowrap">{{ $res->roll_no }}</td>
                                    <td class="align-middle">
                                        <div class="font-weight-semibold text-dark">{{ $res->student_name }}</div>
                                        <div class="text-muted font-size-xs">
                                            @if($res->semester)Sem {{ $res->semester }}@endif
                                            @if($res->semester && $res->department_name) &middot; @endif
                                            {{ $res->department_name }}
                                        </div>
                                    </td>
                                    <td class="align-middle text-nowrap">
                                        @if($res->registration_no)
                                            <span class="font-weight-semibold">{{ $res->registration_no }}</span>
                                        @else
                                            <span class="badge badge-warning badge-pill font-size-xs">{{ __('Missing') }}</span>
                                        @endif
                                    </td>
                                    <td class="align-middle text-nowrap">
                                        @if($res->dob)
                                            {{ $res->dob }}
                                        @else
                                            <span class="badge badge-warning badge-pill font-size-xs">{{ __('Missing DOB') }}</span>
                                        @endif
                                    </td>
                                    <td class="align-middle font-size-sm">
                                        <div>{{ $res->assessment ? $res->assessment->title : '—' }}</div>
                                        @if($res->assessment && !$res->assessment->is_published)
                                            <span class="badge badge-warning badge-pill font-size-xs">{{ __('Draft') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right align-middle font-weight-semibold text-nowrap">
                                        {{ number_format((float) $res->total_obtained_marks, 2) }} / {{ rtrim(rtrim(number_format((float) $res->total_full_marks, 2, '.', ''), '0'), '.') }}
                                    </td>
                                    <td class="text-right align-middle text-nowrap">{{ number_format((float) $res->percentage, 1) }}%</td>
                                    <td class="text-center align-middle text-nowrap">
                                        <span class="badge {{ $isPass ? 'badge-success' : 'badge-danger' }}">{{ $res->overall_status }}</span>
                                    </td>
                                    <td class="text-right align-middle text-nowrap">
                                        <a href="{{ route('landing_settings.assessment_results.preview', $res->id) }}" class="btn btn-sm btn-outline-info py-0 px-2" title="{{ __('Preview Sheet') }}">
                                            <i class="icon-eye"></i>
                                        </a>
                                        <a href="{{ route('landing_settings.assessment_results.pdf', $res->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="{{ __('Download PDF') }}">
                                            <i class="icon-file-pdf"></i>
                                        </a>
                                        <a href="{{ route('landing_settings.assessment_results.edit', $res->id) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" title="{{ __('Edit') }}">
                                            <i class="icon-pencil"></i>
                                        </a>
                                        <form action="{{ route('landing_settings.entrance_results.delete', $res->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this student assessment result permanently?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="{{ __('Delete') }}">
                                                <i class="icon-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap">
                    <span class="text-muted font-size-sm">
                        {{ __('Showing') }} {{ $results->firstItem() }}–{{ $results->lastItem() }} {{ __('of') }} {{ $results->total() }}
                    </span>
                    {{ $results->links() }}
                </div>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="icon-file-empty icon-3x mb-2 d-block opacity-50"></i>
                    <h5 class="font-weight-semibold text-dark">{{ __('No assessment results found') }}</h5>
                    <p class="mb-3">{{ $assessments->isEmpty() ? __('Start by creating an Assessment in the Assessments tab, then add student results.') : __('Add a student result or adjust your filters to see records.') }}</p>
                    @if($assessments->isEmpty())
                        <a href="#tab-assessments" data-toggle="tab" class="btn btn-primary btn-sm font-weight-semibold" onclick="document.querySelector('a[href=\'#tab-assessments\']').click();">
                            <i class="icon-plus2 mr-1"></i> {{ __('Create First Assessment') }}
                        </a>
                    @else
                        <a href="#tab-add" data-toggle="tab" class="btn btn-primary btn-sm font-weight-semibold" onclick="document.querySelector('a[href=\'#tab-add\']').click();">
                            <i class="icon-plus2 mr-1"></i> {{ __('Add Student Result') }}
                        </a>
                    @endif
                </div>
            @endif
        </div>

        {{-- TAB 2: ADD STUDENT RESULT --}}
        <div class="tab-pane fade {{ $activeTab === 'add' ? 'show active' : '' }}" id="tab-add">
            @if($assessments->isEmpty())
                <div class="alert alert-info mb-0">
                    <i class="icon-info22 mr-2"></i>
                    {{ __('Please create at least one Assessment in the') }}
                    <a href="#tab-assessments" data-toggle="tab" class="font-weight-bold" onclick="document.querySelector('a[href=\'#tab-assessments\']').click();">{{ __('Assessments') }}</a>
                    {{ __('tab before entering student marks.') }}
                </div>
            @else
                <form action="{{ route('landing_settings.assessment_results.store') }}" method="POST" id="addResultForm">
                    @csrf
                    <input type="hidden" name="_active_tab" value="add">

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Assessment') }} <span class="text-danger">*</span></label>
                            <select name="assessment_id" id="addAssessmentSelect" class="form-control" required>
                                <option value="">{{ __('Select Assessment...') }}</option>
                                @foreach($assessments as $ass)
                                    <option value="{{ $ass->id }}"
                                            data-semester="{{ $ass->semester }}"
                                            data-dept="{{ $ass->department_name }}"
                                            data-year="{{ $ass->academic_year }}"
                                            {{ old('assessment_id') == $ass->id ? 'selected' : '' }}>
                                        {{ $ass->title }}{{ $ass->semester ? ' — Sem ' . $ass->semester : '' }}{{ $ass->academic_year ? ' (' . $ass->academic_year . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if($students->count() > 0)
                            <div class="col-md-4 form-group">
                                <label class="font-weight-semibold">{{ __('Autofill from Student Record (Optional)') }}</label>
                                <select id="studentAutofillSelect" name="student_record_id" class="form-control">
                                    <option value="">{{ __('— Enter manually or pick a student —') }}</option>
                                    @foreach($students as $st)
                                        <option value="{{ $st->id }}"
                                                data-name="{{ $st->user->name ?? '' }}"
                                                data-roll="{{ $st->roll_no ?? '' }}"
                                                data-dob="{{ $st->user->dob ?? '' }}"
                                                data-reg="{{ $st->adm_no ?? '' }}"
                                                data-dept="{{ optional(optional($st->program)->department)->name ?? '' }}">
                                            {{ $st->user->name ?? 'Student #' . $st->id }} {{ $st->roll_no ? '(Roll ' . $st->roll_no . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Student Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="student_name" id="addStudentName" class="form-control" value="{{ old('student_name') }}" placeholder="{{ __('Full Name') }}" required maxlength="150">
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="font-weight-semibold">{{ __('Roll Number') }} <span class="text-danger">*</span></label>
                            <input type="text" name="roll_no" id="addRollNo" class="form-control" value="{{ old('roll_no') }}" placeholder="{{ __('e.g. 24') }}" required maxlength="60">
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="font-weight-semibold">{{ __('Date of Birth') }}</label>
                            <input type="text" name="dob" id="addDob" class="form-control" value="{{ old('dob') }}" placeholder="{{ __('YYYY-MM-DD (BS)') }}" maxlength="40">
                        </div>
                        <div class="col-md-2 form-group">
                            <label class="font-weight-semibold">{{ __('Semester') }}</label>
                            <input type="text" name="semester" id="addSemester" class="form-control" value="{{ old('semester') }}" placeholder="{{ __('e.g. 3') }}" maxlength="50">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Department / Faculty') }}</label>
                            <input type="text" name="department_name" id="addDeptName" class="form-control" value="{{ old('department_name') }}" list="deptOptionsList" placeholder="{{ __('e.g. Department of Information Technology') }}" maxlength="150">
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="font-weight-semibold">{{ __('Academic Year') }}</label>
                            <input type="text" name="academic_year" id="addAcademicYear" class="form-control" value="{{ old('academic_year') }}" placeholder="{{ __('e.g. 2082/83') }}" maxlength="50">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Student ID / Registration No (Optional)') }}</label>
                            <input type="text" name="registration_no" id="addRegNo" class="form-control" value="{{ old('registration_no') }}" placeholder="{{ __('Enter Student ID') }}" maxlength="80">
                        </div>
                        <div class="col-md-5 form-group d-flex align-items-end">
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input" id="addPublishSwitch" name="is_published" value="1" {{ old('is_published') ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-semibold" for="addPublishSwitch">{{ __('Publish immediately (if assessment is also published)') }}</label>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap: 8px;">
                        <h5 class="font-weight-bold mb-0"><i class="icon-list mr-1 text-primary"></i> {{ __('Subject-Wise Marks Entry') }}</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary font-weight-semibold" id="addSubjectRowBtn">
                            <i class="icon-plus2 mr-1"></i> {{ __('Add Subject') }}
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm" id="addSubjectsTable">
                            <thead class="bg-light">
                                <tr>
                                    <th style="min-width: 210px;">{{ __('Subject Name') }} *</th>
                                    <th style="width: 105px;">{{ __('Full Marks') }} *</th>
                                    <th style="width: 105px;">{{ __('Pass Marks') }} *</th>
                                    <th style="width: 115px;">{{ __('Obtained') }} *</th>
                                    <th style="width: 115px;">{{ __('Attendance %') }}</th>
                                    <th style="width: 90px;" class="text-center">{{ __('Remarks') }}</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $oldSubjects = old('subjects', [['subject_name' => '', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => '', 'attendance_percentage' => '']]); @endphp
                                @foreach($oldSubjects as $idx => $sRow)
                                    <tr class="subject-row">
                                        <td><input type="text" name="subjects[{{ $idx }}][subject_name]" class="form-control form-control-sm" value="{{ $sRow['subject_name'] ?? '' }}" list="subjectsDatalist" placeholder="{{ __('Enter or choose subject') }}" required></td>
                                        <td><input type="number" step="0.01" min="0.01" max="1000" name="subjects[{{ $idx }}][full_marks]" class="form-control form-control-sm calc-full" value="{{ $sRow['full_marks'] ?? 20 }}" required></td>
                                        <td><input type="number" step="0.01" min="0" max="1000" name="subjects[{{ $idx }}][pass_marks]" class="form-control form-control-sm calc-pass" value="{{ $sRow['pass_marks'] ?? 8 }}" required></td>
                                        <td><input type="number" step="0.01" min="0" max="1000" name="subjects[{{ $idx }}][obtained_marks]" class="form-control form-control-sm calc-obt" value="{{ $sRow['obtained_marks'] ?? '' }}" required></td>
                                        <td><input type="number" step="0.01" min="0" max="100" name="subjects[{{ $idx }}][attendance_percentage]" class="form-control form-control-sm" value="{{ $sRow['attendance_percentage'] ?? '' }}" placeholder="0-100"></td>
                                        <td class="text-center align-middle"><span class="badge row-remark badge-secondary">—</span></td>
                                        <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-subject-row" title="{{ __('Remove') }}"><i class="icon-cross2"></i></button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td class="text-right">{{ __('Totals (Live Preview):') }}</td>
                                    <td id="addTotalFull">0</td>
                                    <td id="addTotalPass">0</td>
                                    <td id="addTotalObt">0.00</td>
                                    <td id="addTotalPct">0%</td>
                                    <td class="text-center"><span id="addOverallStatus" class="badge badge-secondary">—</span></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary font-weight-semibold">
                            <i class="icon-checkmark3 mr-1"></i> {{ __('Save Student Assessment Result') }}
                        </button>
                    </div>
                </form>
            @endif
        </div>

        {{-- TAB 3: ASSESSMENTS CRUD --}}
        <div class="tab-pane fade {{ $activeTab === 'assessments' ? 'show active' : '' }}" id="tab-assessments">
            <div class="border rounded p-3 mb-4 bg-light">
                <h5 class="font-weight-bold mb-3"><i class="icon-plus-circle2 mr-1 text-primary"></i> {{ __('Create New Assessment') }}</h5>
                <form action="{{ route('landing_settings.assessments.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Assessment Title') }} <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control form-control-sm" value="{{ old('title') }}" placeholder="{{ __('e.g. 1st Internal Assessment') }}" required maxlength="200">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Institution Name') }}</label>
                            <input type="text" name="institution_name" class="form-control form-control-sm" value="{{ old('institution_name', $settings->get('system_name') ?: 'Manmohan Memorial Polytechnic') }}" maxlength="150">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Department') }}</label>
                            <input type="text" name="department_name" class="form-control form-control-sm" value="{{ old('department_name') }}" list="deptOptionsList" placeholder="{{ __('e.g. Department of Information Technology') }}" maxlength="150">
                        </div>
                        <div class="col-md-2 form-group">
                            <label class="font-weight-semibold">{{ __('Academic Year') }}</label>
                            <input type="text" name="academic_year" class="form-control form-control-sm" value="{{ old('academic_year') }}" placeholder="2082/83" maxlength="50">
                        </div>
                        <div class="col-md-2 form-group">
                            <label class="font-weight-semibold">{{ __('Semester') }}</label>
                            <input type="text" name="semester" class="form-control form-control-sm" value="{{ old('semester') }}" placeholder="3" maxlength="50">
                        </div>
                        <div class="col-md-2 form-group">
                            <label class="font-weight-semibold">{{ __('Assessment Date') }}</label>
                            <input type="date" name="assessment_date" class="form-control form-control-sm" value="{{ old('assessment_date') }}">
                        </div>
                        <div class="col-md-2 form-group">
                            <label class="font-weight-semibold">{{ __('Generated Date') }}</label>
                            <input type="date" name="generated_date" class="form-control form-control-sm" value="{{ old('generated_date', now()->toDateString()) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Overall Pass Rule') }}</label>
                            <select name="pass_rule" class="form-control form-control-sm">
                                <option value="all_subjects" {{ old('pass_rule') === 'all_subjects' ? 'selected' : '' }}>{{ __('Must pass every subject') }}</option>
                                <option value="overall_percentage" {{ old('pass_rule') === 'overall_percentage' ? 'selected' : '' }}>{{ __('Based on total pass marks') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Optional Header Text') }}</label>
                            <input type="text" name="header_text" class="form-control form-control-sm" value="{{ old('header_text') }}" maxlength="500">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">{{ __('Optional Institution Logo (PNG/JPG/WebP)') }}</label>
                            <input type="file" name="logo_file" class="form-control-file" accept=".png,.jpg,.jpeg,.webp">
                        </div>
                        <div class="col-md-4 form-group d-flex align-items-end justify-content-between">
                            <div class="custom-control custom-switch mb-1">
                                <input type="checkbox" class="custom-control-input" id="newAssPublish" name="is_published" value="1">
                                <label class="custom-control-label font-weight-semibold" for="newAssPublish">{{ __('Published') }}</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm font-weight-semibold">
                                <i class="icon-plus2 mr-1"></i> {{ __('Create Assessment') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            @if($assessments->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-sm mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>{{ __('Title') }}</th>
                                <th>{{ __('Department') }}</th>
                                <th>{{ __('Year / Sem') }}</th>
                                <th>{{ __('Pass Rule') }}</th>
                                <th class="text-center">{{ __('Results') }}</th>
                                <th class="text-center">{{ __('Status') }}</th>
                                <th class="text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assessments as $ass)
                                <tr>
                                    <td class="font-weight-semibold align-middle">{{ $ass->title }}</td>
                                    <td class="align-middle">{{ $ass->department_name ?: '—' }}</td>
                                    <td class="align-middle">{{ $ass->academic_year ?: '—' }}{{ $ass->semester ? ' / Sem ' . $ass->semester : '' }}</td>
                                    <td class="align-middle font-size-sm">{{ $ass->pass_rule === 'overall_percentage' ? __('Total pass marks') : __('All subjects') }}</td>
                                    <td class="text-center align-middle"><span class="badge badge-light border">{{ $ass->results_count }}</span></td>
                                    <td class="text-center align-middle">
                                        <form action="{{ route('landing_settings.assessments.toggle_publish', $ass->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-xs {{ $ass->is_published ? 'btn-outline-success' : 'btn-outline-secondary' }}">
                                                {{ $ass->is_published ? __('Published') : __('Draft') }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-right align-middle text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-toggle="modal" data-target="#editAssessmentModal{{ $ass->id }}" title="{{ __('Edit') }}">
                                            <i class="icon-pencil"></i>
                                        </button>
                                        <form action="{{ route('landing_settings.assessments.destroy', $ass->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this assessment and ALL student results under it?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="{{ __('Delete') }}">
                                                <i class="icon-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @foreach($assessments as $ass)
                    <div class="modal fade" id="editAssessmentModal{{ $ass->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <form action="{{ route('landing_settings.assessments.update', $ass->id) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header">
                                        <h5 class="modal-title font-weight-bold">{{ __('Edit Assessment') }}: {{ $ass->title }}</h5>
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-6 form-group">
                                                <label class="font-weight-semibold">{{ __('Assessment Title') }} *</label>
                                                <input type="text" name="title" class="form-control" value="{{ $ass->title }}" required maxlength="200">
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label class="font-weight-semibold">{{ __('Institution Name') }}</label>
                                                <input type="text" name="institution_name" class="form-control" value="{{ $ass->institution_name }}" maxlength="150">
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label class="font-weight-semibold">{{ __('Department') }}</label>
                                                <input type="text" name="department_name" class="form-control" value="{{ $ass->department_name }}" list="deptOptionsList" maxlength="150">
                                            </div>
                                            <div class="col-md-3 form-group">
                                                <label class="font-weight-semibold">{{ __('Academic Year') }}</label>
                                                <input type="text" name="academic_year" class="form-control" value="{{ $ass->academic_year }}" maxlength="50">
                                            </div>
                                            <div class="col-md-3 form-group">
                                                <label class="font-weight-semibold">{{ __('Semester') }}</label>
                                                <input type="text" name="semester" class="form-control" value="{{ $ass->semester }}" maxlength="50">
                                            </div>
                                            <div class="col-md-4 form-group">
                                                <label class="font-weight-semibold">{{ __('Assessment Date') }}</label>
                                                <input type="date" name="assessment_date" class="form-control" value="{{ $ass->assessment_date ? $ass->assessment_date->toDateString() : '' }}">
                                            </div>
                                            <div class="col-md-4 form-group">
                                                <label class="font-weight-semibold">{{ __('Generated Date') }}</label>
                                                <input type="date" name="generated_date" class="form-control" value="{{ $ass->generated_date ? $ass->generated_date->toDateString() : '' }}">
                                            </div>
                                            <div class="col-md-4 form-group">
                                                <label class="font-weight-semibold">{{ __('Pass Rule') }}</label>
                                                <select name="pass_rule" class="form-control">
                                                    <option value="all_subjects" {{ $ass->pass_rule === 'all_subjects' ? 'selected' : '' }}>{{ __('Must pass every subject') }}</option>
                                                    <option value="overall_percentage" {{ $ass->pass_rule === 'overall_percentage' ? 'selected' : '' }}>{{ __('Based on total pass marks') }}</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label class="font-weight-semibold">{{ __('Optional Header Text') }}</label>
                                                <input type="text" name="header_text" class="form-control" value="{{ $ass->header_text }}" maxlength="500">
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label class="font-weight-semibold">{{ __('Replace Logo (Optional)') }}</label>
                                                <input type="file" name="logo_file" class="form-control-file" accept=".png,.jpg,.jpeg,.webp">
                                            </div>
                                            <div class="col-md-12">
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="assPub{{ $ass->id }}" name="is_published" value="1" {{ $ass->is_published ? 'checked' : '' }}>
                                                    <label class="custom-control-label font-weight-semibold" for="assPub{{ $ass->id }}">{{ __('Published') }}</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Cancel') }}</button>
                                        <button type="submit" class="btn btn-primary font-weight-semibold">{{ __('Save Assessment') }}</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="text-center py-4 text-muted">
                    {{ __('No assessments created yet.') }}
                </div>
            @endif
        </div>

        {{-- TAB 3: BULK IMPORT (.XLSX / .CSV) --}}
        <div class="tab-pane fade {{ $activeTab === 'import' ? 'show active' : '' }}" id="tab-import">
            <div class="row">
                <div class="col-lg-8">
                    <form action="{{ route('landing_settings.assessment_results.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="_active_tab" value="import">

                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Upload Spreadsheet File') }} <span class="text-danger">*</span></label>
                            <input type="file" name="import_file" class="form-control-file border rounded p-2 bg-light" accept=".xlsx,.csv,.txt" required>
                            <small class="form-text text-muted">
                                {{ __('Supports MMP Assessment Result Excel sheets (.xlsx, max 5 MB) with merged subject headers, F.M./P.M. rows, and "abs" values, OR the standard long CSV template.') }}
                            </small>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">{{ __('Target Assessment') }}</label>
                                <select name="assessment_id" class="form-control">
                                    <option value="">{{ __('— Auto-create / detect from file header —') }}</option>
                                    @foreach($assessments as $ass)
                                        <option value="{{ $ass->id }}" {{ old('assessment_id') == $ass->id ? 'selected' : '' }}>
                                            {{ $ass->title }}{{ $ass->semester ? ' — Sem ' . $ass->semester : '' }}{{ $ass->academic_year ? ' (' . $ass->academic_year . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">{{ __('Assessment Title Override (Optional)') }}</label>
                                <input type="text" name="title" class="form-control" value="{{ old('title') }}" placeholder="{{ __('Leave blank to read from sheet header') }}" maxlength="200">
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="font-weight-semibold">{{ __('Department Override') }}</label>
                                <input type="text" name="department_name" class="form-control" value="{{ old('department_name') }}" list="deptOptionsList" placeholder="{{ __('Auto-detect') }}" maxlength="150">
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="font-weight-semibold">{{ __('Academic Year') }}</label>
                                <input type="text" name="academic_year" class="form-control" value="{{ old('academic_year') }}" placeholder="{{ __('e.g. 2083') }}" maxlength="50">
                            </div>
                            <div class="col-md-2 form-group">
                                <label class="font-weight-semibold">{{ __('Semester') }}</label>
                                <input type="text" name="semester" class="form-control" value="{{ old('semester') }}" placeholder="{{ __('e.g. 1') }}" maxlength="50">
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="font-weight-semibold">{{ __('Overall Pass Rule') }}</label>
                                <select name="pass_rule" class="form-control">
                                    <option value="all_subjects" {{ old('pass_rule') === 'all_subjects' ? 'selected' : '' }}>{{ __('Pass every subject') }}</option>
                                    <option value="overall_percentage" {{ old('pass_rule') === 'overall_percentage' ? 'selected' : '' }}>{{ __('Total pass marks') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="border rounded p-3 bg-light mb-3">
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="hidden" name="overwrite_existing" value="0">
                                <input type="checkbox" class="custom-control-input" id="impOverwrite" name="overwrite_existing" value="1" checked>
                                <label class="custom-control-label font-weight-semibold" for="impOverwrite">{{ __('Update existing student results if Roll Number already exists in this assessment') }}</label>
                            </div>
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input" id="impPublishAss" name="publish_assessment" value="1">
                                <label class="custom-control-label" for="impPublishAss">{{ __('Publish newly created assessment immediately') }}</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="impPublishRes" name="publish_results" value="1">
                                <label class="custom-control-label" for="impPublishRes">{{ __('Publish imported student results immediately') }}</label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary font-weight-semibold">
                            <i class="icon-upload mr-1"></i> {{ __('Import Assessment Results') }}
                        </button>
                    </form>
                </div>

                <div class="col-lg-4 mt-3 mt-lg-0">
                    <div class="border rounded p-3 bg-light h-100">
                        <h6 class="font-weight-bold mb-2"><i class="icon-info22 text-primary mr-1"></i> {{ __('Supported Formats') }}</h6>
                        <p class="font-size-sm text-muted mb-2">
                            <strong>1. MMP Wide Sheet (.xlsx):</strong> Directly upload department assessment sheets containing Roll No., NAME, merged Subject columns (Marks Obtained + Attendance %), F.M./P.M. headers, and <code>abs</code> entries. Summary and signature rows are skipped automatically.
                        </p>
                        <p class="font-size-sm text-muted mb-3">
                            <strong>2. MMP Sheet CSV Template (.csv):</strong> Matches the wide department assessment sheet layout with <code>Symbol No / Student ID</code>, <code>DOB (BS)</code>, subject pairs, F.M./P.M., <code>abs</code> marks, and summary footer. Ready to edit in Excel and upload back directly.
                        </p>
                        <a href="{{ route('landing_settings.assessment_results.import_template') }}" class="btn btn-outline-primary btn-sm font-weight-semibold btn-block">
                            <i class="icon-download4 mr-1"></i> {{ __('Download MMP CSV Template') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 4: DISPLAY SETTINGS --}}
        <div class="tab-pane fade {{ $activeTab === 'display' ? 'show active' : '' }}" id="tab-display">
            <form action="{{ route('landing_settings.assessment_results.display_settings') }}" method="POST">
                @csrf

                <div class="border rounded p-3 mb-4 bg-light">
                    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                        <div>
                            <h6 class="font-weight-bold mb-1">{{ __('Public Portal Visibility') }}</h6>
                            <p class="text-muted font-size-sm mb-0">{{ __('Enable or disable the public Assessment Result Lookup page (/admissions/results) for students and visitors.') }}</p>
                        </div>
                        <select name="entrance_results_visible" class="form-control form-control-sm" style="width: 180px;">
                            <option value="1" {{ $portalVisible ? 'selected' : '' }}>{{ __('Visible (Live)') }}</option>
                            <option value="0" {{ !$portalVisible ? 'selected' : '' }}>{{ __('Hidden (Closed)') }}</option>
                        </select>
                    </div>
                </div>

                @php
                    $toggleGroups = [
                        __('Header Section') => [
                            'show_logo' => __('Institution Logo'),
                            'show_institution_name' => __('Institution Name'),
                            'show_department_name' => __('Department Name'),
                            'show_assessment_title' => __('Assessment Title'),
                            'show_generated_date' => __('Generated Date'),
                        ],
                        __('Student Information') => [
                            'show_student_name' => __('Student Name'),
                            'show_roll_no' => __('Roll Number'),
                            'show_dob' => __('Date of Birth'),
                            'show_semester' => __('Semester'),
                            'show_academic_year' => __('Academic Year'),
                            'show_registration_no' => __('Registration Number'),
                        ],
                        __('Marks Table & Totals') => [
                            'show_subject_name' => __('Subject Name'),
                            'show_full_marks' => __('Full Marks'),
                            'show_pass_marks' => __('Pass Marks'),
                            'show_obtained_marks' => __('Obtained Marks'),
                            'show_attendance' => __('Attendance (%)'),
                            'show_remarks' => __('Remarks (Pass/Fail)'),
                            'show_total_marks' => __('Total Marks'),
                            'show_percentage' => __('Overall Percentage'),
                            'show_overall_result' => __('Overall Result'),
                        ],
                        __('Signatures') => [
                            'show_prepared_by' => __('Prepared By Line'),
                            'show_hod' => __('Head of Department Line'),
                        ],
                    ];
                @endphp

                <div class="row">
                    @foreach($toggleGroups as $groupLabel => $items)
                        <div class="col-md-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <h6 class="font-weight-bold text-primary mb-3">{{ $groupLabel }}</h6>
                                <div class="row">
                                    @foreach($items as $fieldKey => $fieldLabel)
                                        <div class="col-sm-6 mb-2">
                                            <div class="custom-control custom-checkbox">
                                                <input type="hidden" name="{{ $fieldKey }}" value="0">
                                                <input type="checkbox" class="custom-control-input" id="disp_{{ $fieldKey }}" name="{{ $fieldKey }}" value="1" {{ !empty($display[$fieldKey]) ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="disp_{{ $fieldKey }}">{{ $fieldLabel }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="row mt-2">
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold">{{ __('Prepared By Label') }}</label>
                        <input type="text" name="prepared_by_label" class="form-control" value="{{ $display['prepared_by_label'] ?? 'Prepared By:' }}" maxlength="100">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold">{{ __('Head of Department Label') }}</label>
                        <input type="text" name="hod_label" class="form-control" value="{{ $display['hod_label'] ?? 'Head of Department' }}" maxlength="100">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold">{{ __('Default Header Text (Optional)') }}</label>
                        <input type="text" name="header_text" class="form-control" value="{{ $display['header_text'] ?? '' }}" maxlength="500">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold">{{ __('Default Footer Text (Optional)') }}</label>
                        <input type="text" name="footer_text" class="form-control" value="{{ $display['footer_text'] ?? '' }}" maxlength="500">
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary font-weight-semibold">
                        <i class="icon-checkmark3 mr-1"></i> {{ __('Save Display Settings') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<datalist id="deptOptionsList">
    @foreach($departments as $dept)
        <option value="{{ $dept->name }}"></option>
    @endforeach
</datalist>
<datalist id="subjectsDatalist">
    @foreach($subjectsList as $sub)
        <option value="{{ $sub->name }}"></option>
    @endforeach
</datalist>
@endsection

@section('scripts')
<script>
(function () {
    const assSelect = document.getElementById('addAssessmentSelect');
    if (assSelect) {
        assSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            const sem = document.getElementById('addSemester');
            const dept = document.getElementById('addDeptName');
            const yr = document.getElementById('addAcademicYear');
            if (sem && !sem.value) sem.value = opt.dataset.semester || '';
            if (dept && !dept.value) dept.value = opt.dataset.dept || '';
            if (yr && !yr.value) yr.value = opt.dataset.year || '';
        });
    }

    const stSelect = document.getElementById('studentAutofillSelect');
    if (stSelect) {
        stSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('addStudentName').value = opt.dataset.name || '';
            document.getElementById('addRollNo').value = opt.dataset.roll || '';
            if (opt.dataset.dob) document.getElementById('addDob').value = opt.dataset.dob;
            if (opt.dataset.reg) document.getElementById('addRegNo').value = opt.dataset.reg;
            if (opt.dataset.dept && !document.getElementById('addDeptName').value) {
                document.getElementById('addDeptName').value = opt.dataset.dept;
            }
        });
    }

    const table = document.getElementById('addSubjectsTable');
    if (!table) return;
    const tbody = table.querySelector('tbody');
    let nextIdx = tbody.querySelectorAll('tr.subject-row').length;

    function recalc() {
        let totalFull = 0, totalPass = 0, totalObt = 0, allPass = true, count = 0;
        tbody.querySelectorAll('tr.subject-row').forEach(function (tr) {
            const full = parseFloat(tr.querySelector('.calc-full').value) || 0;
            const pass = parseFloat(tr.querySelector('.calc-pass').value) || 0;
            const obtRaw = tr.querySelector('.calc-obt').value;
            const obt = parseFloat(obtRaw) || 0;
            totalFull += full; totalPass += pass; totalObt += obt; count++;
            const badge = tr.querySelector('.row-remark');
            if (obtRaw === '') {
                badge.className = 'badge row-remark badge-secondary';
                badge.textContent = '—';
            } else if (obt >= pass) {
                badge.className = 'badge row-remark badge-success';
                badge.textContent = 'Pass';
            } else {
                badge.className = 'badge row-remark badge-danger';
                badge.textContent = 'Fail';
                allPass = false;
            }
        });
        document.getElementById('addTotalFull').textContent = Number(totalFull.toFixed(2));
        document.getElementById('addTotalPass').textContent = Number(totalPass.toFixed(2));
        document.getElementById('addTotalObt').textContent = totalObt.toFixed(2);
        const pct = totalFull > 0 ? (totalObt / totalFull * 100) : 0;
        document.getElementById('addTotalPct').textContent = pct.toFixed(2) + '%';
        const overall = document.getElementById('addOverallStatus');
        if (count === 0) {
            overall.className = 'badge badge-secondary';
            overall.textContent = '—';
        } else {
            overall.className = allPass ? 'badge badge-success' : 'badge badge-danger';
            overall.textContent = allPass ? 'Pass' : 'Fail';
        }
    }

    document.getElementById('addSubjectRowBtn').addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.className = 'subject-row';
        tr.innerHTML =
            '<td><input type="text" name="subjects[' + nextIdx + '][subject_name]" class="form-control form-control-sm" list="subjectsDatalist" placeholder="Enter or choose subject" required></td>' +
            '<td><input type="number" step="0.01" min="0.01" max="1000" name="subjects[' + nextIdx + '][full_marks]" class="form-control form-control-sm calc-full" value="20" required></td>' +
            '<td><input type="number" step="0.01" min="0" max="1000" name="subjects[' + nextIdx + '][pass_marks]" class="form-control form-control-sm calc-pass" value="8" required></td>' +
            '<td><input type="number" step="0.01" min="0" max="1000" name="subjects[' + nextIdx + '][obtained_marks]" class="form-control form-control-sm calc-obt" required></td>' +
            '<td><input type="number" step="0.01" min="0" max="100" name="subjects[' + nextIdx + '][attendance_percentage]" class="form-control form-control-sm" placeholder="0-100"></td>' +
            '<td class="text-center align-middle"><span class="badge row-remark badge-secondary">—</span></td>' +
            '<td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-subject-row" title="Remove"><i class="icon-cross2"></i></button></td>';
        tbody.appendChild(tr);
        nextIdx++;
        recalc();
    });

    tbody.addEventListener('input', recalc);
    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-subject-row');
        if (!btn) return;
        if (tbody.querySelectorAll('tr.subject-row').length <= 1) return;
        btn.closest('tr').remove();
        recalc();
    });

    recalc();
})();
</script>
@endsection
