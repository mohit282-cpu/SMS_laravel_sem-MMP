@extends('layouts.master')
@section('page_title', __('Edit Assessment Result'))

@section('content')
    <div class="card mb-3">
        <div class="card-body p-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('landing_settings.entrance_results') }}" class="btn btn-light btn-sm font-weight-semibold">
                <i class="icon-arrow-left8 mr-1"></i> {{ __('Back to Assessment Results') }}
            </a>
            <div class="d-flex align-items-center" style="gap: 6px;">
                <a href="{{ route('landing_settings.assessment_results.preview', $result->id) }}" class="btn btn-outline-info btn-sm font-weight-semibold">
                    <i class="icon-eye mr-1"></i> {{ __('Preview Sheet') }}
                </a>
                <a href="{{ route('landing_settings.assessment_results.pdf', $result->id) }}" class="btn btn-outline-primary btn-sm font-weight-semibold">
                    <i class="icon-file-pdf mr-1"></i> {{ __('Download PDF') }}
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header header-elements-inline">
            <h2 class="card-title font-weight-bold mb-0" style="font-size: 1.1rem;">
                <i class="icon-pencil mr-2 text-primary"></i> {{ __('Edit Result') }}: {{ $result->student_name }} ({{ __('Roll') }} {{ $result->roll_no }})
            </h2>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 pl-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('landing_settings.assessment_results.update', $result->id) }}" method="POST" id="editResultForm">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold">{{ __('Assessment') }} <span class="text-danger">*</span></label>
                        <select name="assessment_id" class="form-control" required>
                            @foreach($assessments as $ass)
                                <option value="{{ $ass->id }}" {{ old('assessment_id', $result->assessment_id) == $ass->id ? 'selected' : '' }}>
                                    {{ $ass->title }}{{ $ass->semester ? ' — Sem ' . $ass->semester : '' }}{{ $ass->academic_year ? ' (' . $ass->academic_year . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold">{{ __('Student Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="student_name" class="form-control" value="{{ old('student_name', $result->student_name) }}" required maxlength="150">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold">{{ __('Roll Number') }} <span class="text-danger">*</span></label>
                        <input type="text" name="roll_no" class="form-control" value="{{ old('roll_no', $result->roll_no) }}" required maxlength="60">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold">{{ __('Date of Birth') }}</label>
                        <input type="text" name="dob" class="form-control" value="{{ old('dob', $result->dob) }}" placeholder="YYYY-MM-DD (BS)" maxlength="40">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold">{{ __('Semester') }}</label>
                        <input type="text" name="semester" class="form-control" value="{{ old('semester', $result->semester) }}" maxlength="50">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold">{{ __('Department / Faculty') }}</label>
                        <input type="text" name="department_name" class="form-control" value="{{ old('department_name', $result->department_name) }}" list="editDeptOptions" maxlength="150">
                        <datalist id="editDeptOptions">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->name }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold">{{ __('Academic Year') }}</label>
                        <input type="text" name="academic_year" class="form-control" value="{{ old('academic_year', $result->academic_year) }}" maxlength="50">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold">{{ __('Student ID / Registration No (Optional)') }}</label>
                        <input type="text" name="registration_no" class="form-control" value="{{ old('registration_no', $result->registration_no) }}" placeholder="{{ __('Enter Student ID') }}" maxlength="80">
                    </div>
                    <div class="col-md-4 form-group d-flex align-items-end">
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="editPublishSwitch" name="is_published" value="1" {{ old('is_published', $result->is_published) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-semibold" for="editPublishSwitch">{{ __('Published (Visible Publicly)') }}</label>
                        </div>
                    </div>
                </div>

                <hr>
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap: 8px;">
                    <h5 class="font-weight-bold mb-0"><i class="icon-list mr-1 text-primary"></i> {{ __('Subject-Wise Marks') }}</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary font-weight-semibold" id="editAddSubjectRow">
                        <i class="icon-plus2 mr-1"></i> {{ __('Add Subject') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="editSubjectsTable">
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
                            @php
                                $rows = old('subjects', $result->subjects->map(fn ($s) => [
                                    'subject_id' => $s->subject_id,
                                    'subject_name' => $s->subject_name,
                                    'full_marks' => (float) $s->full_marks,
                                    'pass_marks' => (float) $s->pass_marks,
                                    'obtained_marks' => (float) $s->obtained_marks,
                                    'attendance_percentage' => $s->attendance_percentage !== null ? (float) $s->attendance_percentage : '',
                                ])->toArray());
                            @endphp
                            @foreach($rows as $idx => $row)
                                <tr class="subject-row">
                                    <td>
                                        <input type="text" name="subjects[{{ $idx }}][subject_name]" class="form-control form-control-sm" value="{{ $row['subject_name'] ?? '' }}" list="editSubjectsDatalist" required>
                                    </td>
                                    <td><input type="number" step="0.01" min="0.01" max="1000" name="subjects[{{ $idx }}][full_marks]" class="form-control form-control-sm calc-full" value="{{ $row['full_marks'] ?? 20 }}" required></td>
                                    <td><input type="number" step="0.01" min="0" max="1000" name="subjects[{{ $idx }}][pass_marks]" class="form-control form-control-sm calc-pass" value="{{ $row['pass_marks'] ?? 8 }}" required></td>
                                    <td><input type="number" step="0.01" min="0" max="1000" name="subjects[{{ $idx }}][obtained_marks]" class="form-control form-control-sm calc-obt" value="{{ $row['obtained_marks'] ?? 0 }}" required></td>
                                    <td><input type="number" step="0.01" min="0" max="100" name="subjects[{{ $idx }}][attendance_percentage]" class="form-control form-control-sm" value="{{ $row['attendance_percentage'] ?? '' }}" placeholder="0-100"></td>
                                    <td class="text-center align-middle"><span class="badge row-remark badge-secondary">—</span></td>
                                    <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-subject-row" title="Remove"><i class="icon-cross2"></i></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td class="text-right">{{ __('Totals:') }}</td>
                                <td id="editTotalFull">0</td>
                                <td id="editTotalPass">0</td>
                                <td id="editTotalObt">0.00</td>
                                <td id="editTotalPct">0%</td>
                                <td class="text-center"><span id="editOverallStatus" class="badge badge-secondary">—</span></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <datalist id="editSubjectsDatalist">
                    @foreach($subjectsList as $sub)
                        <option value="{{ $sub->name }}"></option>
                    @endforeach
                </datalist>

                <div class="d-flex justify-content-end mt-3" style="gap: 8px;">
                    <a href="{{ route('landing_settings.entrance_results') }}" class="btn btn-light font-weight-semibold">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary font-weight-semibold">
                        <i class="icon-checkmark3 mr-1"></i> {{ __('Save Changes') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
<script>
(function () {
    const tbody = document.querySelector('#editSubjectsTable tbody');
    let nextIdx = tbody.querySelectorAll('tr.subject-row').length;

    function recalc() {
        let totalFull = 0, totalPass = 0, totalObt = 0, allPass = true, count = 0;
        tbody.querySelectorAll('tr.subject-row').forEach(function (tr) {
            const full = parseFloat(tr.querySelector('.calc-full').value) || 0;
            const pass = parseFloat(tr.querySelector('.calc-pass').value) || 0;
            const obt = parseFloat(tr.querySelector('.calc-obt').value) || 0;
            totalFull += full; totalPass += pass; totalObt += obt; count++;
            const badge = tr.querySelector('.row-remark');
            if (obt >= pass) {
                badge.className = 'badge row-remark badge-success';
                badge.textContent = 'Pass';
            } else {
                badge.className = 'badge row-remark badge-danger';
                badge.textContent = 'Fail';
                allPass = false;
            }
        });
        document.getElementById('editTotalFull').textContent = Number(totalFull.toFixed(2));
        document.getElementById('editTotalPass').textContent = Number(totalPass.toFixed(2));
        document.getElementById('editTotalObt').textContent = totalObt.toFixed(2);
        const pct = totalFull > 0 ? (totalObt / totalFull * 100) : 0;
        document.getElementById('editTotalPct').textContent = pct.toFixed(2) + '%';
        const overall = document.getElementById('editOverallStatus');
        if (count === 0) {
            overall.className = 'badge badge-secondary';
            overall.textContent = '—';
        } else {
            overall.className = allPass ? 'badge badge-success' : 'badge badge-danger';
            overall.textContent = allPass ? 'Pass' : 'Fail';
        }
    }

    document.getElementById('editAddSubjectRow').addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.className = 'subject-row';
        tr.innerHTML =
            '<td><input type="text" name="subjects[' + nextIdx + '][subject_name]" class="form-control form-control-sm" list="editSubjectsDatalist" required placeholder="Subject name"></td>' +
            '<td><input type="number" step="0.01" min="0.01" max="1000" name="subjects[' + nextIdx + '][full_marks]" class="form-control form-control-sm calc-full" value="20" required></td>' +
            '<td><input type="number" step="0.01" min="0" max="1000" name="subjects[' + nextIdx + '][pass_marks]" class="form-control form-control-sm calc-pass" value="8" required></td>' +
            '<td><input type="number" step="0.01" min="0" max="1000" name="subjects[' + nextIdx + '][obtained_marks]" class="form-control form-control-sm calc-obt" value="0" required></td>' +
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
