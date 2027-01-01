<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\MyClass;
use App\Models\Setting;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicPortalSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected function getSuperAdmin(): User
    {
        return User::where('user_type', 'super_admin')->first();
    }

    /**
     * 1. Public homepage and events gallery only show published events with 'all' target audience.
     */
    public function test_public_landing_page_shows_only_published_all_audience_events()
    {
        // 1. Draft event (should be hidden)
        $draftEvent = Event::create([
            'title' => 'Secret Draft Gala ' . rand(1000, 9999),
            'category' => 'school_event',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'start_date_bs' => '2083-05-01',
            'end_date_bs' => '2083-05-01',
            'is_all_day' => true,
            'is_published' => false,
            'target_audience' => 'all',
        ]);

        // 2. Teacher-only published event (should be hidden from public)
        $teacherEvent = Event::create([
            'title' => 'Confidential Staff Sync ' . rand(1000, 9999),
            'category' => 'staff_meeting',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'start_date_bs' => '2083-05-01',
            'end_date_bs' => '2083-05-01',
            'is_all_day' => true,
            'is_published' => true,
            'target_audience' => 'teachers',
        ]);

        // 3. Class-specific published event (should be hidden from public)
        $myClass = MyClass::first();
        $classEvent = Event::create([
            'title' => 'Internal Class Quiz ' . rand(1000, 9999),
            'category' => 'school_event',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'start_date_bs' => '2083-05-01',
            'end_date_bs' => '2083-05-01',
            'is_all_day' => true,
            'is_published' => true,
            'target_audience' => 'classes',
            'my_class_id' => $myClass ? $myClass->id : 1,
        ]);

        // 4. Public all-audience published event (must be visible)
        $publicEvent = Event::create([
            'title' => 'Annual Grand Sports Meet ' . rand(1000, 9999),
            'category' => 'sports_extracurricular',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'start_date_bs' => '2083-05-01',
            'end_date_bs' => '2083-05-01',
            'is_all_day' => true,
            'is_published' => true,
            'target_audience' => 'all',
        ]);

        // Test institutional homepage
        $resHome = $this->get(route('landing.home'));
        $resHome->assertStatus(200);
        $resHome->assertSee($publicEvent->title);
        $resHome->assertDontSee($draftEvent->title);
        $resHome->assertDontSee($teacherEvent->title);
        $resHome->assertDontSee($classEvent->title);

        // Test campus-events gallery page
        $resEvents = $this->get(route('landing.events'));
        $resEvents->assertStatus(200);
        $resEvents->assertSee($publicEvent->title);
        $resEvents->assertDontSee($draftEvent->title);
        $resEvents->assertDontSee($teacherEvent->title);
        $resEvents->assertDontSee($classEvent->title);
    }

    /**
     * 2. Assessment results search requires both Student ID / Symbol Number and DOB (BS).
     */
    public function test_entrance_results_rejects_empty_symbol_and_partial_name_enumeration()
    {
        Setting::updateOrCreate(['type' => 'entrance_results_visible'], ['description' => '1']);
        app(\App\Services\CacheService::class)->forgetSettings();

        $assessment = \App\Models\Assessment::create([
            'title' => 'Portal Security Assessment',
            'department_name' => 'Department of Information Technology',
            'semester' => '3',
            'pass_rule' => 'all_subjects',
            'is_published' => true,
        ]);

        $studentId = '837' . rand(1000, 9999);
        $dob = '2065-04-12';
        $studentName = 'Ashmita Thapa Magar';

        app(\App\Services\AssessmentResultService::class)->saveResult($assessment, [
            'student_name' => $studentName,
            'roll_no' => '12',
            'registration_no' => $studentId,
            'dob' => $dob,
            'semester' => '3',
            'is_published' => true,
        ], [
            ['subject_name' => 'Web Technology', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 15, 'attendance_percentage' => 85],
        ]);

        // 1. Missing DOB must return 422
        $resPartial = $this->postJson(route('admissions.results.search'), [
            'student_id' => $studentId,
        ]);
        $resPartial->assertStatus(422);
        $resPartial->assertJson(['success' => false, 'status' => 'error']);

        // 2. Empty inputs must return 422
        $resEmpty = $this->postJson(route('admissions.results.search'), [
            'student_id' => '',
            'dob' => '',
        ]);
        $resEmpty->assertStatus(422);

        // 3. Exact Student ID + DOB (BS) lookup succeeds
        $resExact = $this->postJson(route('admissions.results.search'), [
            'student_id' => $studentId,
            'dob' => '2065/04/12',
        ]);
        $resExact->assertStatus(200);
        $resExact->assertJson(['success' => true]);
        $this->assertEquals($studentId, $resExact->json('results.0.registration_no'));
        $this->assertEquals($studentName, $resExact->json('results.0.student_name'));
    }

    /**
     * 3. Disabled assessment results remain inaccessible to ordinary visitors.
     */
    public function test_disabled_entrance_results_inaccessible_to_guests()
    {
        Setting::updateOrCreate(['type' => 'entrance_results_visible'], ['description' => '0']);
        app(\App\Services\CacheService::class)->forgetSettings();

        $resGuest = $this->postJson(route('admissions.results.search'), [
            'student_name' => 'Test Student',
            'roll_no' => '1001',
        ]);
        $resGuest->assertStatus(403);
        $resGuest->assertJson(['success' => false, 'status' => 'inactive']);

        // Super Admin can preview even when hidden
        $sa = $this->getSuperAdmin();
        $resSa = $this->actingAs($sa)->postJson(route('admissions.results.search'), [
            'student_id' => 'NONEXISTENT_ID',
            'dob' => '2065-01-01',
        ]);
        $resSa->assertStatus(404); // Passed 403 check, hit 404 not found
    }

    /**
     * 4. Assessment result creation rejects invalid/non-numeric subject marks.
     */
    public function test_csv_upload_rejects_non_numeric_and_out_of_range_marks()
    {
        $sa = $this->getSuperAdmin();
        $assessment = \App\Models\Assessment::create([
            'title' => 'Range Validation Assessment',
            'is_published' => false,
        ]);

        $response = $this->actingAs($sa)->post(route('landing_settings.assessment_results.store'), [
            'assessment_id' => $assessment->id,
            'student_name' => 'Ram Sharma',
            'roll_no' => 'SYM101',
            'subjects' => [
                ['subject_name' => 'Science', 'full_marks' => 20, 'pass_marks' => 8, 'obtained_marks' => 'INVALID_MARK', 'attendance_percentage' => 50],
            ],
        ]);

        $response->assertSessionHasErrors('subjects.0.obtained_marks');
        $this->assertDatabaseMissing('assessment_results', ['roll_no' => 'SYM101']);
    }

    /**
     * 5. Landing settings update allowlist rejects unauthorized attributes.
     */
    public function test_landing_settings_update_enforces_allowlist()
    {
        $sa = $this->getSuperAdmin();

        $response = $this->actingAs($sa)->put(route('landing_settings.update'), [
            'system_title' => 'Updated SMS Portal',
            'unauthorized_setting_key' => 'malicious_injected_value',
        ]);

        $response->assertSessionHas('flash_success');
        $this->assertEquals('Updated SMS Portal', Setting::where('type', 'system_title')->value('description'));
        $this->assertNull(Setting::where('type', 'unauthorized_setting_key')->first());
    }

    /**
     * 6. Non-AJAX assessment result search renders blade view with all required variables.
     */
    public function test_non_ajax_entrance_result_search_flow_renders_view_with_expected_variables()
    {
        Setting::updateOrCreate(['type' => 'entrance_results_visible'], ['description' => '1']);
        app(\App\Services\CacheService::class)->forgetSettings();

        $assessment = \App\Models\Assessment::create([
            'title' => 'Non-AJAX Term Assessment',
            'department_name' => 'Department of Information Technology',
            'semester' => '3',
            'pass_rule' => 'all_subjects',
            'is_published' => true,
        ]);

        $studentId = '837' . rand(1000, 9999);
        $dob = '2064-08-19';
        $studentName = 'Bibek Shrestha';

        app(\App\Services\AssessmentResultService::class)->saveResult($assessment, [
            'student_name' => $studentName,
            'roll_no' => '42',
            'registration_no' => $studentId,
            'dob' => $dob,
            'semester' => '3',
            'is_published' => true,
        ], [
            ['subject_name' => 'Mathematics', 'full_marks' => 30, 'pass_marks' => 12, 'obtained_marks' => 24, 'attendance_percentage' => 88],
        ]);

        $response = $this->post(route('admissions.results.search'), [
            'student_id' => $studentId,
            'dob' => $dob,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('landing.entrance_results');
        $response->assertViewHas(['isVisible', 'isSuperAdmin', 'settings', 'display', 'results', 'searchStudentId', 'searchDob']);
        $response->assertSee($studentName);
        $response->assertSee('Mathematics');
    }
}
