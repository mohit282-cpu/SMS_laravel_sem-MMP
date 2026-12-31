<?php

namespace App\Http\Controllers\SupportTeam;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Department;
use App\Models\MyClass;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Services\AssessmentImportService;
use App\Services\AssessmentResultService;
use App\Services\CacheService;
use App\Services\ImageOptimizationService;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class AssessmentResultController extends Controller
{
    protected AssessmentResultService $service;

    public function __construct(AssessmentResultService $service)
    {
        $this->middleware('auth');
        $this->middleware('super_admin');
        $this->service = $service;
    }

    /**
     * Assessment Result Settings & Management Dashboard (/landing-settings/entrance-results)
     */
    public function index(Request $request)
    {
        $display = $this->service->getDisplaySettings();
        $settings = collect(app(CacheService::class)->getSettingsMap());

        $hasTables = Schema::hasTable('assessments') && Schema::hasTable('assessment_results');
        if (!$hasTables) {
            $assessments = collect();
            $results = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
            $departments = collect();
            $semesters = collect();
            $academicYears = collect();
            $assessmentTitles = collect();
            $students = collect();
            $subjectsList = collect();
            $stats = ['assessments' => 0, 'results' => 0, 'published' => 0, 'passed' => 0];
            $filters = $request->only(['assessment_id', 'semester', 'department_name', 'academic_year', 'search', 'status']);
            return view('pages.support_team.landing_settings.assessment_results', compact(
                'assessments', 'results', 'display', 'settings', 'departments', 'semesters',
                'academicYears', 'assessmentTitles', 'students', 'subjectsList', 'stats', 'filters'
            ));
        }

        $filters = [
            'assessment_id' => trim((string) $request->query('assessment_id', '')),
            'semester' => trim((string) $request->query('semester', '')),
            'department_name' => trim((string) $request->query('department_name', '')),
            'academic_year' => trim((string) $request->query('academic_year', '')),
            'search' => trim((string) $request->query('search', '')),
            'status' => trim((string) $request->query('status', '')),
        ];

        $query = AssessmentResult::with('assessment:id,title,is_published')
            ->withCount('subjects')
            ->orderByDesc('id');

        if ($filters['assessment_id'] !== '') {
            $query->where('assessment_id', (int) $filters['assessment_id']);
        }
        if ($filters['semester'] !== '') {
            $query->where('semester', $filters['semester']);
        }
        if ($filters['department_name'] !== '') {
            $query->where('department_name', $filters['department_name']);
        }
        if ($filters['academic_year'] !== '') {
            $query->where('academic_year', $filters['academic_year']);
        }
        if ($filters['status'] === 'published') {
            $query->where('is_published', true);
        } elseif ($filters['status'] === 'draft') {
            $query->where('is_published', false);
        }
        if ($filters['search'] !== '') {
            $term = $filters['search'];
            $query->where(function ($q) use ($term) {
                $q->where('student_name', 'like', '%' . $term . '%')
                  ->orWhere('roll_no', 'like', '%' . $term . '%')
                  ->orWhere('registration_no', 'like', '%' . $term . '%');
            });
        }

        $results = $query->paginate(20)->appends($request->query());

        $assessments = Assessment::withCount('results')->orderByDesc('id')->get();
        $departments = Schema::hasTable('departments')
            ? Department::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();
        $semesters = AssessmentResult::whereNotNull('semester')->where('semester', '!=', '')->distinct()->orderBy('semester')->pluck('semester');
        if ($semesters->isEmpty() && Schema::hasTable('my_classes')) {
            $semesters = MyClass::whereNotNull('semester_number')->distinct()->orderBy('semester_number')->pluck('semester_number')->map(fn ($n) => (string) $n);
        }
        $academicYears = Assessment::whereNotNull('academic_year')->where('academic_year', '!=', '')->distinct()->orderByDesc('academic_year')->pluck('academic_year');
        $assessmentTitles = $assessments->pluck('title')->unique()->values();

        $students = Schema::hasTable('student_records')
            ? StudentRecord::with(['user:id,name,dob', 'program:id,name,department_id', 'program.department:id,name'])
                ->where('grad', 0)
                ->orderBy('roll_no')
                ->take(200)
                ->get()
            : collect();

        $subjectsList = Schema::hasTable('subjects')
            ? Subject::orderBy('name')->get(['id', 'name', 'theory_internal_max', 'theory_internal_pass', 'theory_max', 'theory_pass'])
            : collect();

        $stats = [
            'assessments' => Assessment::count(),
            'results' => AssessmentResult::count(),
            'published' => AssessmentResult::where('is_published', true)->count(),
            'passed' => AssessmentResult::where('overall_status', 'Pass')->count(),
        ];

        return view('pages.support_team.landing_settings.assessment_results', compact(
            'assessments', 'results', 'display', 'settings', 'departments', 'semesters',
            'academicYears', 'assessmentTitles', 'students', 'subjectsList', 'stats', 'filters'
        ));
    }

    public function storeAssessment(Request $request)
    {
        $validated = $this->validateAssessment($request);

        if ($request->hasFile('logo_file') && $request->file('logo_file')->isValid()) {
            $validated['logo_path'] = $this->storeLogo($request->file('logo_file'));
        }
        unset($validated['logo_file']);

        if (!empty($validated['department_id']) && empty($validated['department_name'])) {
            $dept = Department::find($validated['department_id']);
            if ($dept) {
                $validated['department_name'] = $dept->name;
            }
        }

        $validated['is_published'] = $request->boolean('is_published');
        $validated['created_by'] = Auth::id();

        Assessment::create($validated);
        $this->syncPublicPortalVisibility();

        return redirect()->route('landing_settings.entrance_results', ['tab' => 'assessments'])
            ->with('flash_success', __('Assessment created successfully.'));
    }

    public function updateAssessment(Request $request, $id)
    {
        $assessment = Assessment::findOrFail($id);
        $validated = $this->validateAssessment($request);

        if ($request->hasFile('logo_file') && $request->file('logo_file')->isValid()) {
            $validated['logo_path'] = $this->storeLogo($request->file('logo_file'));
        }
        unset($validated['logo_file']);

        if (!empty($validated['department_id']) && empty($validated['department_name'])) {
            $dept = Department::find($validated['department_id']);
            if ($dept) {
                $validated['department_name'] = $dept->name;
            }
        }

        $wasPublished = (bool) $assessment->is_published;
        $validated['is_published'] = $request->boolean('is_published');
        $assessment->update($validated);

        if ($wasPublished !== $assessment->is_published) {
            AssessmentResult::where('assessment_id', $assessment->id)->update([
                'is_published' => $assessment->is_published,
                'published_at' => $assessment->is_published ? now() : null,
            ]);
            $this->syncPublicPortalVisibility();
        }

        return redirect()->route('landing_settings.entrance_results', ['tab' => 'assessments'])
            ->with('flash_success', __('Assessment updated successfully.'));
    }

    public function toggleAssessmentPublish($id)
    {
        $assessment = Assessment::findOrFail($id);
        $assessment->is_published = !$assessment->is_published;
        $assessment->save();

        $affected = AssessmentResult::where('assessment_id', $assessment->id)->update([
            'is_published' => $assessment->is_published,
            'published_at' => $assessment->is_published ? now() : null,
        ]);

        $this->syncPublicPortalVisibility();

        return back()->with('flash_success', $assessment->is_published
            ? __('Assessment published. All :count student results are now published and visible on the landing page.', ['count' => $affected])
            : __('Assessment unpublished. All :count student results are now hidden from public lookup.', ['count' => $affected]));
    }

    public function destroyAssessment($id)
    {
        $assessment = Assessment::findOrFail($id);
        $assessment->delete();
        $this->syncPublicPortalVisibility();

        return back()->with('flash_success', __('Assessment and its associated results were deleted.'));
    }

    /**
     * Automatically show/hide the public Assessment Results page on the landing page
     * whenever assessments are published, unpublished, or deleted.
     */
    protected function syncPublicPortalVisibility(): void
    {
        $hasPublished = Assessment::where('is_published', true)->exists();
        Setting::updateOrCreate(
            ['type' => 'entrance_results_visible'],
            ['description' => $hasPublished ? '1' : '0']
        );
        app(CacheService::class)->forgetSettings();
    }

    public function storeResult(Request $request)
    {
        $assessment = Assessment::findOrFail($request->input('assessment_id'));
        $validated = $this->validateResultRequest($request, $assessment->id);

        try {
            $studentData = $validated;
            $studentData['is_published'] = $request->boolean('is_published') || (bool) $assessment->is_published;
            $this->service->saveResult($assessment, $studentData, $validated['subjects']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('flash_danger', $e->getMessage());
        }

        return redirect()->route('landing_settings.entrance_results')
            ->with('flash_success', __('Student assessment result saved successfully.'));
    }

    public function editResult($id)
    {
        $result = AssessmentResult::with(['assessment', 'subjects'])->findOrFail($id);
        $assessments = Assessment::orderByDesc('id')->get();
        $departments = Schema::hasTable('departments')
            ? Department::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();
        $subjectsList = Schema::hasTable('subjects')
            ? Subject::orderBy('name')->get(['id', 'name', 'theory_internal_max', 'theory_internal_pass', 'theory_max', 'theory_pass'])
            : collect();

        return view('pages.support_team.landing_settings.assessment_result_edit', compact(
            'result', 'assessments', 'departments', 'subjectsList'
        ));
    }

    public function updateResult(Request $request, $id)
    {
        $result = AssessmentResult::findOrFail($id);
        $assessment = Assessment::findOrFail($request->input('assessment_id', $result->assessment_id));
        $validated = $this->validateResultRequest($request, $assessment->id, $result->id);

        try {
            $studentData = $validated;
            $studentData['is_published'] = $request->boolean('is_published');
            $this->service->saveResult($assessment, $studentData, $validated['subjects'], $result);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('flash_danger', $e->getMessage());
        }

        return redirect()->route('landing_settings.entrance_results')
            ->with('flash_success', __('Student assessment result updated successfully.'));
    }

    public function toggleResultPublish($id)
    {
        $result = AssessmentResult::findOrFail($id);
        $result->is_published = !$result->is_published;
        $result->published_at = $result->is_published ? now() : null;
        $result->save();

        return back()->with('flash_success', $result->is_published
            ? __('Result published successfully.')
            : __('Result unpublished and hidden from public lookup.'));
    }

    public function destroyResult($id)
    {
        $result = AssessmentResult::findOrFail($id);
        $result->delete();

        return back()->with('flash_success', __('Assessment result deleted successfully.'));
    }

    public function previewResult($id)
    {
        $result = AssessmentResult::with(['assessment', 'subjects'])->findOrFail($id);
        $display = $this->service->getDisplaySettings();
        $settings = collect(app(CacheService::class)->getSettingsMap());

        return view('pages.support_team.landing_settings.assessment_result_preview', compact(
            'result', 'display', 'settings'
        ));
    }

    public function downloadPdf($id)
    {
        $result = AssessmentResult::with(['assessment', 'subjects'])->findOrFail($id);
        $display = $this->service->getDisplaySettings();
        $settings = collect(app(CacheService::class)->getSettingsMap());

        $pdf = PDF::loadView('landing.assessment_result_pdf', [
            'result' => $result,
            'display' => $display,
            'settings' => $settings,
        ])->setPaper('a4', 'portrait');

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $result->student_name . '_roll_' . $result->roll_no);
        return $pdf->download("assessment_result_{$safeName}.pdf");
    }

    public function updateDisplaySettings(Request $request)
    {
        $request->validate([
            'prepared_by_label' => 'nullable|string|max:100',
            'hod_label' => 'nullable|string|max:100',
            'header_text' => 'nullable|string|max:500',
            'footer_text' => 'nullable|string|max:500',
            'entrance_results_visible' => 'nullable|in:0,1',
        ]);

        $this->service->saveDisplaySettings($request->all());

        if ($request->has('entrance_results_visible')) {
            Setting::updateOrCreate(
                ['type' => 'entrance_results_visible'],
                ['description' => $request->input('entrance_results_visible') === '1' ? '1' : '0']
            );
            app(CacheService::class)->forgetSettings();
        }

        return redirect()->route('landing_settings.entrance_results', ['tab' => 'display'])
            ->with('flash_success', __('Assessment Result display settings updated successfully.'));
    }

    /**
     * Bulk import student assessment results from an .xlsx or .csv file.
     */
    public function importResults(Request $request, AssessmentImportService $importer)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,csv,txt|max:5120',
            'assessment_id' => 'nullable|integer|exists:assessments,id',
            'title' => 'nullable|string|max:200',
            'department_name' => 'nullable|string|max:150',
            'academic_year' => 'nullable|string|max:50',
            'semester' => 'nullable|string|max:50',
            'pass_rule' => ['nullable', Rule::in(['all_subjects', 'overall_percentage'])],
        ], [
            'import_file.required' => __('Please choose an .xlsx or .csv file to import.'),
            'import_file.mimes' => __('Only .xlsx and .csv files are supported for bulk import.'),
        ]);

        $file = $request->file('import_file');
        $ext = strtolower($file->getClientOriginalExtension());

        try {
            $summary = $importer->importFile($file->getRealPath(), $ext, [
                'assessment_id' => $request->input('assessment_id'),
                'title' => $request->input('title'),
                'department_name' => $request->input('department_name'),
                'academic_year' => $request->input('academic_year'),
                'semester' => $request->input('semester'),
                'pass_rule' => $request->input('pass_rule', 'all_subjects'),
                'overwrite_existing' => $request->boolean('overwrite_existing', true),
                'publish_results' => $request->boolean('publish_results'),
                'publish_assessment' => $request->boolean('publish_assessment'),
                'apply_publish_flag' => $request->has('publish_results'),
            ]);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('landing_settings.entrance_results', ['tab' => 'import'])
                ->withInput()
                ->with('flash_danger', $e->getMessage());
        }

        $msg = sprintf(
            'Bulk import completed for "%s": %d created, %d updated, %d skipped (from %d students).',
            $summary['assessment']->title,
            $summary['created'],
            $summary['updated'],
            $summary['skipped'],
            $summary['total_students']
        );

        $redirect = redirect()->route('landing_settings.entrance_results', [
            'assessment_id' => $summary['assessment']->id,
        ])->with('flash_success', $msg);

        if (!empty($summary['errors'])) {
            $redirect->with('flash_danger', 'Some rows had issues: ' . implode(' | ', array_slice($summary['errors'], 0, 5)));
        }

        return $redirect;
    }

    /**
     * Download an MMP-format CSV template matching the wide Assessment Result sheet layout.
     */
    public function downloadImportTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="assessment_results_mmp_template.csv"',
        ];

        $callback = function () {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($out, "\xEF\xBB\xBF");

            // Header metadata rows (same layout as MMP internal assessment sheet)
            fputcsv($out, ['MANMOHAN MEMORIAL POLYTECHNIC']);
            fputcsv($out, ['BUDHIGANGA-4, MORANG']);
            fputcsv($out, ['DEPARTMENT OF INFORMATION TECHNOLOGY']);
            fputcsv($out, ['FIRST INTERNAL ASSESSMENT RESULT 2083']);
            fputcsv($out, ['Year/Part: I/I']);
            fputcsv($out, ['FM:-20 PM:-08', '', '', '', '', '', '', '', '', '', '', '', 'Date:-2083-09-16']);

            // Subject header row (each subject spans Marks Obtained + Attendance columns)
            fputcsv($out, [
                'Roll No.',
                'NAME',
                'Applied Nepali', '',
                'Applied English', '',
                'Engineering Mathematics-I', '',
                'Engineering Physics-I', '',
                'Engineering Chemistry-I', '',
                'Computer Application', '',
                'REMARKS',
            ]);

            // Explicit F.M. / P.M. per subject (CSV has no merged cells)
            fputcsv($out, [
                '', '',
                'F.M: 20 P.M: 08', '',
                'F.M: 20 P.M: 08', '',
                'F.M: 20 P.M: 08', '',
                'F.M: 20 P.M: 08', '',
                'F.M: 20 P.M: 08', '',
                'F.M: 40 P.M: 16', '',
                '',
            ]);

            // Subheader row
            fputcsv($out, [
                '', '',
                'MARKS OBTAINED', 'ATTENDANCE',
                'MARKS OBTAINED', 'ATTENDANCE',
                'MARKS OBTAINED', 'ATTENDANCE',
                'MARKS OBTAINED', 'ATTENDANCE',
                'MARKS OBTAINED', 'ATTENDANCE',
                'MARKS OBTAINED', 'ATTENDANCE',
                '',
            ]);

            // Sample student rows (replace with actual student data)
            fputcsv($out, ['1', 'SAMPLE STUDENT ONE', '12', '90%', '15', '90%', '11', '100%', '12', '95%', '15', '100%', '32', '92%', 'Pass']);
            fputcsv($out, ['2', 'SAMPLE STUDENT TWO', '10', '68%', 'abs', '56%', '8', '70%', '5', '60%', '9', '75%', '17', '69%', '']);

            // Optional summary / signature footer (automatically skipped on import)
            fputcsv($out, ['', 'Number of Pass Students:', '1', '', '1', '', '1', '', '1', '', '1', '', '2', '', '1']);
            fputcsv($out, ['', 'Number of Fail Students:', '1', '', '0', '', '1', '', '1', '', '1', '', '0', '', '1']);
            fputcsv($out, ['', 'Number of Absentees:', '0', '', '1', '', '0', '', '0', '', '0', '', '0', '', '']);
            fputcsv($out, []);
            fputcsv($out, ['', 'Prepared By:', '', '', '', 'Checked By:', '', '', '', '', '', '', '', 'Coordinator:']);
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function validateAssessment(Request $request): array
    {
        return $request->validate([
            'institution_name' => 'nullable|string|max:150',
            'department_id' => 'nullable|integer|exists:departments,id',
            'department_name' => 'nullable|string|max:150',
            'title' => 'required|string|max:200',
            'academic_year' => 'nullable|string|max:50',
            'semester' => 'nullable|string|max:50',
            'assessment_date' => 'nullable|date',
            'generated_date' => 'nullable|date',
            'header_text' => 'nullable|string|max:500',
            'footer_text' => 'nullable|string|max:500',
            'pass_rule' => ['nullable', Rule::in(['all_subjects', 'overall_percentage'])],
            'logo_file' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);
    }

    protected function validateResultRequest(Request $request, int $assessmentId, ?int $ignoreId = null): array
    {
        $rollRule = Rule::unique('assessment_results', 'roll_no')
            ->where(fn ($q) => $q->where('assessment_id', $assessmentId));
        if ($ignoreId) {
            $rollRule = $rollRule->ignore($ignoreId);
        }

        return $request->validate([
            'assessment_id' => 'required|integer|exists:assessments,id',
            'student_record_id' => 'nullable|integer|exists:student_records,id',
            'student_name' => 'required|string|max:150',
            'roll_no' => ['required', 'string', 'max:60', $rollRule],
            'dob' => 'nullable|string|max:40',
            'semester' => 'nullable|string|max:50',
            'department_name' => 'nullable|string|max:150',
            'academic_year' => 'nullable|string|max:50',
            'registration_no' => 'nullable|string|max:80',
            'subjects' => 'required|array|min:1',
            'subjects.*.subject_id' => 'nullable|integer',
            'subjects.*.subject_name' => 'required|string|max:150',
            'subjects.*.full_marks' => 'required|numeric|gt:0|max:1000',
            'subjects.*.pass_marks' => 'required|numeric|min:0|max:1000',
            'subjects.*.obtained_marks' => 'required|numeric|min:0|max:1000',
            'subjects.*.attendance_percentage' => 'nullable|numeric|min:0|max:100',
        ], [
            'roll_no.unique' => __('A result for this Roll Number already exists in the selected assessment.'),
            'subjects.required' => __('Please add at least one subject with marks.'),
        ]);
    }

    protected function storeLogo($file): string
    {
        $uploadDir = public_path('landing_assets/uploads');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $stored = app(ImageOptimizationService::class)
            ->storeOptimized($file, $uploadDir, 'assessment_logo_' . time(), 85, 512);
        return 'landing_assets/uploads/' . $stored['filename'];
    }
}
