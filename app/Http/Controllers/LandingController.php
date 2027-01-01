<?php

namespace App\Http\Controllers;

use App\Helpers\Qs;
use App\Models\AdmissionInquiry;
use App\Models\Event;
use App\Models\Notice;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    protected function getCommonSettings(): array
    {
        $allSettings = collect(app(\App\Services\CacheService::class)->getSettingsMap());
        $settings = $allSettings->toArray();

        $settings['system_name'] = $allSettings->get('system_name') ?: Qs::getSystemName();
        $settings['system_title'] = $allSettings->get('system_title') ?: Qs::getSystemTitle();
        $settings['admissions_open'] = (string) ($allSettings->get('admissions_open') ?? '0');
        $settings['entrance_results_visible'] = (string) ($allSettings->get('entrance_results_visible') ?? '0');
        $settings['hero_title'] = (string) ($allSettings->get('hero_title') ?: 'Manmohan Memorial Polytechnic, Technical Education in Nepal');
        $settings['hero_subtitle'] = (string) ($allSettings->get('hero_subtitle') ?: 'Constituent technical college of Manmohan Technical University (MTU) in Budhiganga-4, Morang. Offering 3-year / 6-semester CTEVT Diploma programs in IT, Civil, Electrical, Mechanical, and Electronics Engineering.');

        return $settings;
    }

    /**
     * Institutional Homepage
     */
    public function index()
    {
        $settings = $this->getCommonSettings();
        $cache = app(\App\Services\CacheService::class);
        $ttl = (int) config('cache.ttls.public', 300);

        // Fetch latest 3 campus events explicitly published and visible to guests
        $recentEvents = $cache->remember(\App\Services\CacheService::KEY_PUBLIC_EVENTS, $ttl, function () {
            return Event::visibleTo(null)
                ->orderBy('id', 'desc')
                ->take(3)
                ->get();
        });

        // Fetch latest 6 published public notices for the homepage Notice Board
        $recentNotices = $cache->remember(\App\Services\CacheService::KEY_PUBLIC_NOTICES, $ttl, function () {
            return Notice::published()
                ->where(function ($q) {
                    $q->where('role_visibility', 'all')
                      ->orWhereNull('role_visibility');
                })
                ->orderBy('id', 'desc')
                ->take(6)
                ->get();
        });

        return view('landing.index', compact('settings', 'recentEvents', 'recentNotices'));
    }

    /**
     * About Us & Institutional Profile
     */
    public function about()
    {
        $settings = $this->getCommonSettings();

        return view('landing.about', compact('settings'));
    }

    /**
     * Campus Life & Events
     */
    public function events()
    {
        $settings = $this->getCommonSettings();

        $events = Event::visibleTo(null)
            ->orderBy('id', 'desc')
            ->paginate(9);

        return view('landing.events', compact('settings', 'events'));
    }

    /**
     * Contact & Admissions Desk
     */
    public function contact()
    {
        $settings = $this->getCommonSettings();

        return view('landing.contact', compact('settings'));
    }

    /**
     * Handle Public Prospective Student Inquiry
     */
    public function submit_inquiry(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:100',
            'email' => 'nullable|email|max:255',
            'academic_level' => 'nullable|string|max:255',
            'message' => 'required|string|max:2000',
        ]);

        AdmissionInquiry::create($validated);

        return back()->with('success_msg', 'Thank you, ' . $validated['full_name'] . '. Your admissions inquiry has been recorded successfully. Our admissions desk will contact you shortly.');
    }

    /**
     * Public Assessment Result Lookup Portal (/admissions/results)
     */
    public function entrance_results(Request $request)
    {
        $settings = $this->getCommonSettings();
        $isVisible = ($settings['entrance_results_visible'] ?? '0') === '1';
        $isSuperAdmin = auth()->check() && Qs::userIsSuperAdmin();
        $display = app(\App\Services\AssessmentResultService::class)->getDisplaySettings();

        return view('landing.entrance_results', compact('settings', 'isVisible', 'isSuperAdmin', 'display'));
    }

    /**
     * Search Endpoint for Published Assessment Results (Student Name + Roll Number).
     * Never exposes internal database IDs or unpublished records.
     */
    public function entrance_result_search(Request $request)
    {
        $settings = $this->getCommonSettings();
        $isVisible = ($settings['entrance_results_visible'] ?? '0') === '1';
        $isSuperAdmin = auth()->check() && Qs::userIsSuperAdmin();
        $service = app(\App\Services\AssessmentResultService::class);
        $display = $service->getDisplaySettings();

        if (!$isVisible && !$isSuperAdmin) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'status' => 'inactive',
                    'message' => 'Assessment Results are currently closed or under administrative review.'
                ], 403);
            }
            return redirect()->route('admissions.results');
        }

        $studentId = trim((string) ($request->input('student_id') ?? $request->input('symbol_no', '')));
        $dob = trim((string) $request->input('dob', ''));

        $validator = \Illuminate\Support\Facades\Validator::make([
            'student_id' => $studentId,
            'dob' => $dob,
        ], [
            'student_id' => 'required|string|max:80',
            'dob' => 'required|string|max:40',
        ], [
            'student_id.required' => 'Please enter your Student ID / Symbol Number.',
            'dob.required' => 'Please enter your DOB (BS).',
        ]);

        if ($validator->fails()) {
            $firstErr = $validator->errors()->first();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => $firstErr,
                    'errors' => $validator->errors(),
                ], 422);
            }
            return redirect()->route('admissions.results')
                ->withInput()
                ->with('error_msg', $firstErr);
        }

        $matches = $service->lookupPublished(null, null, $studentId, $dob);

        // Store authorized opaque tokens in session so student can download PDF without IDOR
        $sessionTokens = (array) $request->session()->get('verified_assessment_tokens', []);
        foreach ($matches as $m) {
            $sessionTokens[] = $m->public_token;
        }
        $request->session()->put('verified_assessment_tokens', array_values(array_unique(array_slice($sessionTokens, -25))));

        $payload = $matches->map(function (\App\Models\AssessmentResult $r) use ($settings) {
            $a = $r->assessment;
            $logoPath = ($a && $a->logo_path) ? $a->logo_path : ($settings['landing_logo'] ?? 'landing_assets/uploads/mmp_brand_logo.png');
            $logoUrl = str_starts_with($logoPath, 'http') ? $logoPath : asset($logoPath);
            $genDate = ($a && $a->generated_date)
                ? $a->generated_date->format('n/j/Y')
                : ($r->published_at ? $r->published_at->format('n/j/Y') : now()->format('n/j/Y'));

            return [
                'token' => $r->public_token,
                'pdf_url' => route('admissions.results.pdf', $r->public_token),
                'institution_name' => ($a && $a->institution_name) ? $a->institution_name : ($settings['system_name'] ?? 'Manmohan Memorial Polytechnic'),
                'department_name' => $r->department_name ?: ($a ? $a->department_name : ''),
                'assessment_title' => $a ? $a->title : 'Assessment Result',
                'generated_date' => $genDate,
                'header_text' => $a ? ($a->header_text ?? '') : '',
                'footer_text' => $a ? ($a->footer_text ?? '') : '',
                'logo_url' => $logoUrl,
                'student_name' => $r->student_name,
                'roll_no' => $r->roll_no,
                'dob' => $r->dob ?: '',
                'semester' => $r->semester ?: '',
                'academic_year' => $r->academic_year ?: '',
                'registration_no' => $r->registration_no ?: '',
                'total_full_marks' => number_format((float) $r->total_full_marks, 2),
                'total_pass_marks' => number_format((float) $r->total_pass_marks, 2),
                'total_obtained_marks' => number_format((float) $r->total_obtained_marks, 2),
                'percentage' => number_format((float) $r->percentage, 2),
                'overall_status' => $r->overall_status,
                'subjects' => $r->subjects->map(function ($s) {
                    return [
                        'subject_name' => $s->subject_name,
                        'full_marks' => rtrim(rtrim(number_format((float) $s->full_marks, 2, '.', ''), '0'), '.'),
                        'pass_marks' => rtrim(rtrim(number_format((float) $s->pass_marks, 2, '.', ''), '0'), '.'),
                        'obtained_marks' => rtrim(rtrim(number_format((float) $s->obtained_marks, 2, '.', ''), '0'), '.'),
                        'attendance_percentage' => $s->attendance_percentage !== null
                            ? (rtrim(rtrim(number_format((float) $s->attendance_percentage, 2, '.', ''), '0'), '.') . '%')
                            : '—',
                        'remarks' => $s->remarks,
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        if ($matches->isEmpty()) {
            $msg = 'No published assessment result matched the Student ID / Symbol Number and DOB (BS) entered. Please verify both fields and try again.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'status' => 'not_found',
                    'message' => $msg,
                ], 404);
            }
            return view('landing.entrance_results', [
                'settings' => $settings,
                'isVisible' => $isVisible,
                'isSuperAdmin' => $isSuperAdmin,
                'display' => $display,
                'results' => collect(),
                'resultsPayload' => [],
                'searchStudentId' => $studentId,
                'searchDob' => $dob,
                'errorMsg' => $msg,
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => 'success',
                'results' => $payload,
                'display' => $display,
            ]);
        }

        return view('landing.entrance_results', [
            'settings' => $settings,
            'isVisible' => $isVisible,
            'isSuperAdmin' => $isSuperAdmin,
            'display' => $display,
            'results' => $matches,
            'resultsPayload' => $payload,
            'searchStudentId' => $studentId,
            'searchDob' => $dob,
        ]);
    }

    /**
     * Download PDF for a verified published Assessment Result using opaque token.
     */
    public function assessment_result_pdf(Request $request, string $token)
    {
        $isSuperAdmin = auth()->check() && Qs::userIsSuperAdmin();
        $verifiedTokens = (array) $request->session()->get('verified_assessment_tokens', []);

        if (!$isSuperAdmin && !in_array($token, $verifiedTokens, true)) {
            abort(403, 'Please verify your Student Name and Roll Number before downloading this result.');
        }

        $query = \App\Models\AssessmentResult::with(['assessment', 'subjects'])
            ->where('public_token', $token);

        if (!$isSuperAdmin) {
            $query->where('is_published', true)
                  ->whereHas('assessment', fn ($q) => $q->where('is_published', true));
        }

        $result = $query->firstOrFail();
        $settings = collect($this->getCommonSettings());
        $display = app(\App\Services\AssessmentResultService::class)->getDisplaySettings();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('landing.assessment_result_pdf', [
            'result' => $result,
            'display' => $display,
            'settings' => $settings,
        ])->setPaper('a4', 'portrait');

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $result->student_name . '_roll_' . $result->roll_no);
        return $pdf->download("assessment_result_{$safeName}.pdf");
    }
}
