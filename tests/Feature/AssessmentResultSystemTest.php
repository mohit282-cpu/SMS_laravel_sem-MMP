<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Setting;
use App\Services\AssessmentResultService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AssessmentResultSystemTest extends TestCase
{
    use DatabaseTransactions;

    protected function getSuperAdmin(): User
    {
        return User::where('user_type', 'super_admin')->first();
    }

    protected function getStudent(): User
    {
        return User::where('user_type', 'student')->first();
    }

    public function test_super_admin_can_create_assessment_and_add_result_with_server_calculations()
    {
        $admin = $this->getSuperAdmin();

        $this->actingAs($admin)->post(route('landing_settings.assessments.store'), [
            'title' => '1st Internal Assessment Test',
            'institution_name' => 'Manmohan Memorial Polytechnic',
            'department_name' => 'Department of Information Technology',
            'academic_year' => '2082/83',
            'semester' => '3',
            'generated_date' => '2026-01-05',
            'pass_rule' => 'all_subjects',
            'is_published' => '1',
        ])->assertRedirect();

        $assessment = Assessment::where('title', '1st Internal Assessment Test')->first();
        $this->assertNotNull($assessment);
        $this->assertTrue((bool) $assessment->is_published);

        $this->actingAs($admin)->post(route('landing_settings.assessment_results.store'), [
            'assessment_id' => $assessment->id,
            'student_name' => 'Aarav  Gurung',
            'roll_no' => '9901',
            'dob' => '2064-12-06',
            'semester' => '3',
            'is_published' => '1',
            'subjects' => [
                ['subject_name' => 'Web Technology I', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 14.5, 'attendance_percentage' => 80],
                ['subject_name' => 'Digital Logic', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 5, 'attendance_percentage' => 50],
            ],
        ])->assertRedirect(route('landing_settings.entrance_results'));

        $result = AssessmentResult::where('assessment_id', $assessment->id)->where('roll_no', '9901')->first();
        $this->assertNotNull($result);
        $this->assertEquals('aarav gurung', $result->normalized_name);
        $this->assertEquals(40.00, (float) $result->total_full_marks);
        $this->assertEquals(19.50, (float) $result->total_obtained_marks);
        $this->assertEquals(48.75, (float) $result->percentage);
        $this->assertEquals('Fail', $result->overall_status);
        $this->assertEquals(32, strlen($result->public_token));
        $this->assertDatabaseHas('assessment_result_subjects', [
            'assessment_result_id' => $result->id,
            'subject_name' => 'Web Technology I',
            'remarks' => 'Pass',
        ]);
        $this->assertDatabaseHas('assessment_result_subjects', [
            'assessment_result_id' => $result->id,
            'subject_name' => 'Digital Logic',
            'remarks' => 'Fail',
        ]);
    }

    public function test_validation_rejects_obtained_marks_exceeding_full_marks_and_bad_attendance()
    {
        $admin = $this->getSuperAdmin();
        $assessment = Assessment::create([
            'title' => 'Validation Test Assessment',
            'pass_rule' => 'all_subjects',
            'is_published' => false,
        ]);

        // Obtained > full marks
        $res1 = $this->actingAs($admin)->post(route('landing_settings.assessment_results.store'), [
            'assessment_id' => $assessment->id,
            'student_name' => 'Sita Rai',
            'roll_no' => '9902',
            'subjects' => [
                ['subject_name' => 'C Programming', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 25, 'attendance_percentage' => 70],
            ],
        ]);
        $res1->assertSessionHas('flash_danger');
        $this->assertDatabaseMissing('assessment_results', ['assessment_id' => $assessment->id, 'roll_no' => '9902']);

        // Attendance > 100
        $res2 = $this->actingAs($admin)->post(route('landing_settings.assessment_results.store'), [
            'assessment_id' => $assessment->id,
            'student_name' => 'Sita Rai',
            'roll_no' => '9902',
            'subjects' => [
                ['subject_name' => 'C Programming', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 15, 'attendance_percentage' => 120],
            ],
        ]);
        $res2->assertSessionHasErrors('subjects.0.attendance_percentage');
    }

    public function test_public_lookup_normalizes_name_hides_unpublished_and_blocks_idor_pdf()
    {
        Setting::updateOrCreate(['type' => 'entrance_results_visible'], ['description' => '1']);
        app(\App\Services\CacheService::class)->forgetSettings();

        $service = app(AssessmentResultService::class);
        $pubAssessment = Assessment::create([
            'title' => 'Published Term Assessment',
            'department_name' => 'Department of Information Technology',
            'semester' => '3',
            'pass_rule' => 'all_subjects',
            'is_published' => true,
        ]);
        $draftAssessment = Assessment::create([
            'title' => 'Draft Hidden Assessment',
            'pass_rule' => 'all_subjects',
            'is_published' => false,
        ]);

        $pubResult = $service->saveResult($pubAssessment, [
            'student_name' => 'Prakash Shrestha',
            'roll_no' => '771',
            'registration_no' => '8377771',
            'semester' => '3',
            'dob' => '2063-05-12',
            'is_published' => true,
        ], [
            ['subject_name' => 'Database', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 16, 'attendance_percentage' => 90],
        ]);

        $draftResult = $service->saveResult($draftAssessment, [
            'student_name' => 'Prakash Shrestha',
            'roll_no' => '771',
            'registration_no' => '8377771',
            'dob' => '2063-05-12',
            'is_published' => true,
        ], [
            ['subject_name' => 'Hidden Subject', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 10, 'attendance_percentage' => 50],
        ]);

        // Unverified visitor cannot download PDF via token (IDOR protection)
        $this->get(route('admissions.results.pdf', $pubResult->public_token))->assertStatus(403);

        // Wrong DOB with right Student ID must fail
        $this->postJson(route('admissions.results.search'), [
            'student_id' => '8377771',
            'dob' => '2060-01-01',
        ])->assertStatus(404);

        // Student ID + DOB (BS) with slash format succeeds and hides draft assessment
        $jsonRes = $this->postJson(route('admissions.results.search'), [
            'student_id' => '8377771',
            'dob' => '2063/05/12',
        ]);
        $jsonRes->assertStatus(200);
        $jsonRes->assertJson(['success' => true]);
        $jsonRes->assertJsonCount(1, 'results');
        $jsonRes->assertDontSee('Hidden Subject');
        $this->assertArrayNotHasKey('id', $jsonRes->json('results.0'));

        // After verification in session, PDF download is authorized
        $pdfRes = $this->get(route('admissions.results.pdf', $pubResult->public_token));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Draft assessment PDF remains forbidden even if token is guessed
        $this->get(route('admissions.results.pdf', $draftResult->public_token))->assertStatus(403);
    }

    public function test_super_admin_can_update_display_settings_and_preview_result()
    {
        $admin = $this->getSuperAdmin();
        $service = app(AssessmentResultService::class);
        $assessment = Assessment::create([
            'title' => 'Preview Assessment',
            'department_name' => 'Department of Civil Engineering',
            'is_published' => false,
        ]);
        $result = $service->saveResult($assessment, [
            'student_name' => 'Nisha Tamang',
            'roll_no' => '881',
            'semester' => '2',
            'is_published' => false,
        ], [
            ['subject_name' => 'Surveying', 'full_marks' => 30, 'pass_marks' => 12, 'obtained_marks' => 24, 'attendance_percentage' => 88],
        ]);

        $this->actingAs($admin)->post(route('landing_settings.assessment_results.display_settings'), [
            'show_logo' => '1',
            'show_institution_name' => '1',
            'show_department_name' => '1',
            'show_assessment_title' => '1',
            'show_generated_date' => '1',
            'show_student_name' => '1',
            'show_roll_no' => '1',
            'show_dob' => '1',
            'show_semester' => '1',
            'show_subject_name' => '1',
            'show_full_marks' => '1',
            'show_pass_marks' => '1',
            'show_obtained_marks' => '1',
            'show_attendance' => '1',
            'show_remarks' => '1',
            'show_total_marks' => '1',
            'show_percentage' => '1',
            'show_overall_result' => '1',
            'show_prepared_by' => '1',
            'show_hod' => '1',
            'prepared_by_label' => 'Exam Officer:',
            'hod_label' => 'Department Chief',
            'footer_text' => 'Computer generated assessment sheet.',
            'entrance_results_visible' => '1',
        ])->assertRedirect();

        $preview = $this->actingAs($admin)->get(route('landing_settings.assessment_results.preview', $result->id));
        $preview->assertStatus(200);
        $preview->assertSee('Nisha Tamang');
        $preview->assertSee('Surveying');
        $preview->assertSee('Exam Officer:');
        $preview->assertSee('Department Chief');
        $preview->assertSee('Computer generated assessment sheet.');
        $preview->assertSee('Overall Percentage');
        $preview->assertSee('80.00%');
    }

    public function test_non_super_admin_cannot_manage_assessments()
    {
        $student = $this->getStudent();

        $res = $this->actingAs($student)->post(route('landing_settings.assessments.store'), [
            'title' => 'Unauthorized Assessment',
        ]);
        $this->assertTrue(in_array($res->getStatusCode(), [403, 302]));
    }

    public function test_super_admin_can_download_import_template_and_bulk_import_csv_with_absent_and_upsert()
    {
        $admin = $this->getSuperAdmin();

        $tpl = $this->actingAs($admin)->get(route('landing_settings.assessment_results.import_template'));
        $tpl->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $tpl->headers->get('content-type'));

        $assessment = Assessment::create([
            'title' => 'Bulk Import Test Assessment',
            'department_name' => 'Department of Information Technology',
            'semester' => '1',
            'academic_year' => '2083',
            'pass_rule' => 'all_subjects',
            'is_published' => false,
        ]);

        $csv = "Roll No,Student Name,DOB,Semester,Department,Subject Name,Full Marks,Pass Marks,Obtained Marks,Attendance %\n"
             . "101,Ramesh Karki,2064-01-10,1,Department of Information Technology,Applied Nepali,20,8,14,90%\n"
             . "101,Ramesh Karki,2064-01-10,1,Department of Information Technology,Applied English,20,8,abs,70%\n"
             . "102,Anita Sharma,2064-02-15,1,Department of Information Technology,Applied Nepali,20,8,15,95%\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('results.csv', $csv);

        $res = $this->actingAs($admin)->post(route('landing_settings.assessment_results.import'), [
            'import_file' => $file,
            'assessment_id' => $assessment->id,
            'overwrite_existing' => '1',
            'publish_results' => '0',
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('flash_success');

        $r101 = AssessmentResult::with('subjects')->where('assessment_id', $assessment->id)->where('roll_no', '101')->first();
        $this->assertNotNull($r101);
        $this->assertEquals('Fail', $r101->overall_status);
        $this->assertDatabaseHas('assessment_result_subjects', [
            'assessment_result_id' => $r101->id,
            'subject_name' => 'Applied English',
            'remarks' => 'Absent',
        ]);

        // Re-upload updated mark -> should upsert (update) rather than duplicate
        $csv2 = "Roll No,Student Name,DOB,Semester,Department,Subject Name,Full Marks,Pass Marks,Obtained Marks,Attendance %\n"
              . "101,Ramesh Karki,2064-01-10,1,Department of Information Technology,Applied Nepali,20,8,16,92%\n"
              . "101,Ramesh Karki,2064-01-10,1,Department of Information Technology,Applied English,20,8,12,80%\n";
        $file2 = \Illuminate\Http\UploadedFile::fake()->createWithContent('results_updated.csv', $csv2);

        $this->actingAs($admin)->post(route('landing_settings.assessment_results.import'), [
            'import_file' => $file2,
            'assessment_id' => $assessment->id,
            'overwrite_existing' => '1',
        ])->assertRedirect();

        $r101Fresh = AssessmentResult::where('assessment_id', $assessment->id)->where('roll_no', '101')->first();
        $this->assertEquals('Pass', $r101Fresh->overall_status);
        $this->assertEquals(28.0, (float) $r101Fresh->total_obtained_marks);
        $this->assertEquals(1, AssessmentResult::where('assessment_id', $assessment->id)->where('roll_no', '101')->count());
    }

    public function test_bulk_import_service_parses_real_mmp_xlsx_format()
    {
        $xlsxPath = 'z:/company and temp/2nd Internal assessment2083 paoush.xlsx';
        if (!file_exists($xlsxPath)) {
            $this->markTestSkipped('Sample XLSX file not available.');
        }

        $importer = app(\App\Services\AssessmentImportService::class);
        $summary = $importer->importFile($xlsxPath, 'xlsx', [
            'title' => 'XLSX Unit Test Assessment',
            'overwrite_existing' => true,
            'publish_assessment' => false,
            'publish_results' => false,
        ]);

        $this->assertEquals(46, $summary['created']);
        $this->assertEquals(0, $summary['skipped']);
        $this->assertEquals('1', $summary['assessment']->semester);
        $this->assertEquals('Department of Information Technology', $summary['assessment']->department_name);
        $this->assertEquals('Exam Date: 2083-09-16 B.S.', $summary['assessment']->header_text);
    }

    public function test_downloaded_mmp_csv_template_round_trips_cleanly_through_bulk_import()
    {
        $admin = $this->getSuperAdmin();
        $tpl = $this->actingAs($admin)->get(route('landing_settings.assessment_results.import_template'));
        $tpl->assertStatus(200);
        $csvContent = $tpl->streamedContent();

        $this->assertStringContainsString('MANMOHAN MEMORIAL POLYTECHNIC', $csvContent);
        $this->assertStringContainsString('INTERNAL ASSESSMENT RESULT 2083', $csvContent);
        $this->assertStringContainsString('Symbol No / Student ID', $csvContent);
        $this->assertStringContainsString('DOB (BS)', $csvContent);
        $this->assertStringContainsString('MARKS OBTAINED', $csvContent);
        $this->assertStringContainsString('Computer Application', $csvContent);
        $this->assertStringContainsString('Prepared By:', $csvContent);

        // Insert 2 student rows into the blank template and verify round-trip import
        $filledCsv = preg_replace(
            '/^,,,,,,,,,,,,,,,,\r?$/m',
            "1,SAMPLE STUDENT ONE,8370020,2065-02-28,12,90%,15,90%,11,100%,12,95%,15,100%,32,92%,Pass\n"
            . "2,SAMPLE STUDENT TWO,8370015,2063-06-10,10,68%,abs,56%,8,70%,5,60%,9,75%,17,69%,",
            $csvContent,
            1
        );

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('mmp_template.csv', $filledCsv);
        $res = $this->actingAs($admin)->post(route('landing_settings.assessment_results.import'), [
            'import_file' => $file,
            'title' => 'Template Round-Trip Assessment',
            'overwrite_existing' => '1',
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('flash_success');

        $assessment = Assessment::where('title', 'Template Round-Trip Assessment')->first();
        $this->assertNotNull($assessment);
        $this->assertEquals('1', $assessment->semester);
        $this->assertEquals(2, AssessmentResult::where('assessment_id', $assessment->id)->count());

        $r1 = AssessmentResult::where('assessment_id', $assessment->id)->where('roll_no', '1')->first();
        $this->assertEquals('8370020', $r1->registration_no);
        $this->assertEquals('2065-02-28', $r1->dob);
        $this->assertEquals(140.0, (float) $r1->total_full_marks);
        $this->assertEquals(97.0, (float) $r1->total_obtained_marks);
        $this->assertEquals('Pass', $r1->overall_status);

        $r2 = AssessmentResult::where('assessment_id', $assessment->id)->where('roll_no', '2')->first();
        $this->assertEquals('Fail', $r2->overall_status);
        $this->assertDatabaseHas('assessment_result_subjects', [
            'assessment_result_id' => $r2->id,
            'subject_name' => 'Applied English',
            'remarks' => 'Absent',
        ]);
    }

    public function test_publishing_or_unpublishing_assessment_cascades_to_all_student_results()
    {
        $admin = $this->getSuperAdmin();
        $service = app(AssessmentResultService::class);

        $assessment = Assessment::create([
            'title' => 'Cascade Publish Assessment',
            'department_name' => 'Department of Information Technology',
            'semester' => '1',
            'is_published' => false,
        ]);

        $r1 = $service->saveResult($assessment, [
            'student_name' => 'Student Alpha',
            'roll_no' => 'C1',
            'is_published' => false,
        ], [
            ['subject_name' => 'Applied Nepali', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 14, 'attendance_percentage' => 90],
        ]);
        $r2 = $service->saveResult($assessment, [
            'student_name' => 'Student Beta',
            'roll_no' => 'C2',
            'is_published' => false,
        ], [
            ['subject_name' => 'Applied Nepali', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 12, 'attendance_percentage' => 85],
        ]);

        // Publish assessment -> both student results automatically become published
        $this->actingAs($admin)->post(route('landing_settings.assessments.toggle_publish', $assessment->id))
            ->assertRedirect();

        $this->assertTrue((bool) $assessment->fresh()->is_published);
        $this->assertTrue((bool) $r1->fresh()->is_published);
        $this->assertNotNull($r1->fresh()->published_at);
        $this->assertTrue((bool) $r2->fresh()->is_published);

        // Unpublish assessment -> both student results automatically become draft
        $this->actingAs($admin)->post(route('landing_settings.assessments.toggle_publish', $assessment->id))
            ->assertRedirect();

        $this->assertFalse((bool) $assessment->fresh()->is_published);
        $this->assertFalse((bool) $r1->fresh()->is_published);
        $this->assertNull($r1->fresh()->published_at);
        $this->assertFalse((bool) $r2->fresh()->is_published);

        // Verify Results List no longer renders the per-row Visibility column
        $page = $this->actingAs($admin)->get(route('landing_settings.entrance_results'));
        $page->assertStatus(200);
        $page->assertDontSee('>Visibility<', false);

        // Verify /landing-settings no longer has the manual visibility toggle section
        $ls = $this->actingAs($admin)->get(route('landing_settings.index'));
        $ls->assertStatus(200);
        $ls->assertDontSee('Public Entrance Results Visibility Toggle');

        // Publishing assessment automatically turns on landing page visibility
        $this->assertEquals('0', \App\Models\Setting::where('type', 'entrance_results_visible')->value('description'));
        $this->actingAs($admin)->post(route('landing_settings.assessments.toggle_publish', $assessment->id))
            ->assertRedirect();
        $this->assertEquals('1', \App\Models\Setting::where('type', 'entrance_results_visible')->value('description'));
        $this->get(route('landing.home'))->assertSee(route('admissions.results'));
    }

    public function test_public_lookup_supports_student_id_and_dob_bs_normalization_and_four_field_verification()
    {
        Setting::updateOrCreate(['type' => 'entrance_results_visible'], ['description' => '1']);
        app(\App\Services\CacheService::class)->forgetSettings();

        $service = app(AssessmentResultService::class);
        $assessment = Assessment::create([
            'title' => 'IT Batch Lookup Assessment',
            'department_name' => 'Department of Information Technology',
            'semester' => '1',
            'is_published' => true,
        ]);

        $service->saveResult($assessment, [
            'student_name' => 'Dikshant Sah',
            'roll_no' => '13',
            'registration_no' => '8370011',
            'dob' => '2068-11-26',
            'semester' => '1',
            'is_published' => true,
        ], [
            ['subject_name' => 'Computer Application', 'full_marks' => 40, 'pass_marks' => 16, 'obtained_marks' => 28, 'attendance_percentage' => 92],
        ]);

        // 1. Single field (Student ID alone) must fail validation (422)
        $this->postJson(route('admissions.results.search'), [
            'student_id' => '8370011',
        ])->assertStatus(422);

        // 2. Student ID + DOB (BS) with slashes succeeds
        $resIdDob = $this->postJson(route('admissions.results.search'), [
            'student_id' => '8370011',
            'dob' => '2068/11/26',
        ]);
        $resIdDob->assertStatus(200)->assertJson(['success' => true])->assertJsonCount(1, 'results');

        // 2b. Excel-reformatted M-D-YYYY DOB (e.g. 11-26-2068) also matches cleanly
        $resExcelDob = $this->postJson(route('admissions.results.search'), [
            'student_id' => '8370011',
            'dob' => '11-26-2068',
        ]);
        $resExcelDob->assertStatus(200)->assertJson(['success' => true])->assertJsonCount(1, 'results');
        $this->assertEquals('2068-11-26', \App\Services\AssessmentResultService::normalizeDob('11-26-2068'));
        $this->assertEquals('2065-02-28', \App\Services\AssessmentResultService::normalizeDob('2-28-2065'));

        // 3. All four fields (Student ID + DOB + extra ignored fields) matching succeeds
        $resAll = $this->postJson(route('admissions.results.search'), [
            'student_id' => '8370011',
            'dob' => '2068-11-26',
            'student_name' => '  dikshant   sah ',
            'roll_no' => '13',
        ]);
        $resAll->assertStatus(200)->assertJson(['success' => true])->assertJsonCount(1, 'results');

        // 4. Wrong Student ID returns 404
        $this->postJson(route('admissions.results.search'), [
            'student_id' => '9999999',
            'dob' => '2068-11-26',
        ])->assertStatus(404);

        // 5. Right Student ID with wrong DOB must fail (404)
        $this->postJson(route('admissions.results.search'), [
            'student_id' => '8370011',
            'dob' => '2065-01-01',
        ])->assertStatus(404);

        // 6. Verify public lookup page no longer shows Student Name / Roll Number inputs
        $page = $this->get(route('admissions.results'));
        $page->assertStatus(200);
        $page->assertSee('Student ID / Symbol Number');
        $page->assertSee('DOB (BS)');
        $page->assertDontSee('name="student_name"', false);
        $page->assertDontSee('name="roll_no"', false);
    }
}
