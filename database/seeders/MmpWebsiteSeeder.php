<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Notice;
use App\Models\SchoolProfile;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MmpWebsiteSeeder extends Seeder
{
    /**
     * Seed the official Manmohan Memorial Polytechnic (mmp.edu.np) portal content.
     */
    public function run(): void
    {
        $settings = [
            'system_name' => 'Manmohan Memorial Polytechnic',
            'system_title' => 'MMP',
            'system_email' => 'info@mmp.edu.np',
            'address' => 'Budhiganga-4, Hathimuda, Morang, Koshi Province, Nepal',
            'phone' => '+977 21 590696 / 590697',
            'landing_whatsapp' => '+977 21 590696',
            'established_year' => '2065 B.S.',
            'landing_location_tag' => 'Budhiganga-4, Morang, Koshi Province',
            'landing_logo' => 'landing_assets/uploads/mmp_brand_logo.png',
            'landing_favicon' => 'global_assets/images/favicon.png',
            'landing_footer_bio' => 'Manmohan Memorial Polytechnic (Budhiganga-4, Morang) — Best Technical College in Koshi Province, CTEVT-affiliated constituent college of Manmohan Technical University (MTU).',
            'landing_hours_sun_thu' => 'Sun - Thu: 7:00 AM - 4:00 PM',
            'landing_hours_fri' => 'Fri: 7:00 AM - 1:00 PM',
            'landing_hours_sat' => 'Sat: Closed',

            'admissions_open' => '0',
            'show_metrics_section' => '1',
            'show_programs_section' => '1',
            'show_facilities_section' => '1',
            'show_leadership_section' => '1',
            'show_notices_section' => '1',
            'show_events_section' => '1',

            'hero_video_url' => 'landing_assets/uploads/mmp_hero_bg.mp4',
            'hero_poster_url' => 'landing_assets/uploads/mmp_campus_poster.jpg',
            'hero_title' => 'Manmohan Memorial Polytechnic, Technical Education in Nepal',
            'hero_subtitle' => 'Constituent technical college of Manmohan Technical University (MTU) in Budhiganga-4, Morang. Offering 3-year / 6-semester CTEVT Diploma programs in IT, Civil, Electrical, Mechanical, and Electronics Engineering.',
            'hero_cta_primary_text' => 'Explore Campus & Events',
            'hero_cta_secondary_text' => 'Admissions Inquiry',

            'stat_experience' => '18+',
            'stat_experience_label' => 'Years of Technical Excellence',
            'stat_students' => '600+',
            'stat_students_label' => 'Enrolled Diploma Scholars',
            'stat_pass_rate' => '5+',
            'stat_pass_rate_label' => 'CTEVT Diploma Programs',
            'stat_teachers' => '35+',
            'stat_teachers_label' => 'Faculty & Technical Staff',

            'programs_tag' => 'CTEVT Diploma Programs',
            'programs_title' => 'Our Diploma Programs (3 Years / 6 Semesters)',
            'programs_subtitle' => 'CTEVT-affiliated diploma engineering programs combining classroom theory, workshops, and practical industrial training.',
            'program_1_title' => 'Diploma in Information Technology',
            'program_1_desc' => 'Software development, computer networks, database systems, and web engineering with dedicated computing labs.',
            'program_1_grade' => '3 Years / 6 Semesters',
            'program_1_image' => 'landing_assets/uploads/mmp_dept_it.jpg',
            'program_2_title' => 'Diploma in Civil Engineering',
            'program_2_desc' => 'Surveying, structural analysis, construction materials, CAD, and infrastructure field training.',
            'program_2_grade' => '3 Years / 6 Semesters',
            'program_2_image' => 'landing_assets/uploads/mmp_dept_civil.jpg',
            'program_3_title' => 'Diploma in Electrical Engineering',
            'program_3_desc' => 'Power generation, electrical machines, industrial wiring, and control systems laboratories.',
            'program_3_grade' => '3 Years / 6 Semesters',
            'program_3_image' => 'landing_assets/uploads/mmp_dept_electrical.jpg',
            'program_4_title' => 'Diploma in Mechanical & Electronics Engineering',
            'program_4_desc' => 'Manufacturing workshops, thermal systems, embedded electronics, and industrial automation.',
            'program_4_grade' => '3 Years / 6 Semesters',
            'program_4_image' => 'landing_assets/uploads/mmp_dept_mechanical.jpg',

            'facilities_tag' => 'Why Choose MMP',
            'facilities_title' => 'Campus Facilities & Technical Resources',
            'facilities_subtitle' => 'Practice-school engineering laboratories, industrial workshops, and career-oriented technical training in Budhiganga-4, Morang.',
            'facility_1_title' => 'CTEVT Affiliated Engineering Labs',
            'facility_1_desc' => 'Government-recognized practical laboratories and practice-school instruction across 5 engineering disciplines.',
            'facility_1_image' => 'landing_assets/uploads/mmp_dept_civil.jpg',
            'facility_2_title' => 'IT & Computing Center',
            'facility_2_desc' => 'Modern workstations, high-speed networking, software engineering tools, and digital library access.',
            'facility_2_image' => 'landing_assets/uploads/mmp_dept_it.jpg',
            'facility_3_title' => 'Electrical & Electronics Workshops',
            'facility_3_desc' => 'High-voltage testing benches, PLC/automation rigs, embedded electronics, and instrumentation labs.',
            'facility_3_image' => 'landing_assets/uploads/mmp_dept_electronics.jpg',
            'facility_4_title' => 'Mechanical & Fabrication Workshops',
            'facility_4_desc' => 'Heavy machining, lathe, welding, foundry, and thermodynamics labs for hands-on shop-floor mastery.',
            'facility_4_image' => 'landing_assets/uploads/mmp_dept_mechanical.jpg',
            'facility_5_title' => 'Industry Placements & OJT',
            'facility_5_desc' => 'Active internship, On-the-Job Training (OJT), and industrial corridor placement support in Morang-Sunsari.',
            'facility_5_image' => 'landing_assets/uploads/mmp_dept_electrical.jpg',
            'facility_6_title' => 'Scholarships & Inclusive Campus',
            'facility_6_desc' => 'CTEVT merit and classified scholarships, modular skill training, and supportive campus community.',
            'facility_6_image' => 'landing_assets/uploads/mmp_campus_poster.jpg',

            'leadership_tag' => 'Presidents & Principal',
            'leadership_title' => 'Institutional Leadership',
            'leadership_subtitle' => 'Messages from the leadership guiding Manmohan Memorial Polytechnic.',
            'principal_name' => 'Er. Sudip Adhikary',
            'principal_title' => 'Principal, Manmohan Memorial Polytechnic',
            'principal_badge' => 'Principal (2077 B.S. - Present)',
            'principal_image' => 'landing_assets/uploads/mmp_principal.jpg',
            'principal_quote' => 'We at Manmohan Memorial Polytechnic are confident you will attain your maximum potential through hands-on laboratory work, workshop exercises, and CTEVT-aligned technical training for national and global industry.',
            'director_name' => 'Mr. Ishwor Pokharel',
            'director_title' => 'President, Manmohan Memorial Polytechnic',
            'director_badge' => 'President (2076 B.S. - Present)',
            'director_image' => 'landing_assets/uploads/mmp_president.jpg',
            'director_quote' => 'MMP strives to produce skilled middle-level technical human resources with hands-on practical competency, institutional project-oriented study, and self-reliant vocational excellence.',

            'notices_tag' => 'Notice Board',
            'notices_title' => 'Recent Official Notices',

            'events_tag' => 'Campus Life & Notices',
            'events_title' => 'Recent Happenings & Events',
            'events_cta_text' => 'View all gallery events',
        ];

        foreach ($settings as $type => $description) {
            Setting::updateOrCreate(['type' => $type], ['description' => $description]);
        }

        if (Schema::hasTable('school_profiles')) {
            SchoolProfile::updateOrCreate(
                ['is_active' => true],
                [
                    'name' => 'Manmohan Memorial Polytechnic',
                    'name_ne' => 'मनमोहन मेमोरियल पोलिटेक्निक',
                    'emis_code' => 'CTEVT-MMP-2065',
                    'school_type' => 'technical',
                    'boarding_type' => 'day',
                    'local_level_manual' => 'Budhiganga Rural Municipality',
                    'ward_no' => 4,
                    'established_bs' => '2065',
                    'phone' => '+977 21 590696 / 590697',
                    'email' => 'info@mmp.edu.np',
                    'calendar_preference' => 'both',
                ]
            );
        }

        if (Schema::hasTable('notices')) {
            $notices = [
                [
                    'title' => '2081-06-15 रजिष्ट्रेशन फारम वापतको शुल्क बुझाउने सम्बन्धमा',
                    'content' => 'Notice regarding submission of CTEVT registration form fees within the designated deadline (2081 Aswin 15).',
                    'notice_date' => '2024-10-01',
                    'notice_date_bs' => '2081-06-15',
                    'role_visibility' => 'all',
                    'is_published' => true,
                ],
                [
                    'title' => '2081-06-16 दशैं तिहार विदा सम्बन्धी सूचना',
                    'content' => 'Dashain and Tihar vacation notice for all diploma departments and administrative offices (2081 Aswin 16).',
                    'notice_date' => '2024-10-02',
                    'notice_date_bs' => '2081-06-16',
                    'role_visibility' => 'all',
                    'is_published' => true,
                ],
                [
                    'title' => '2081-07-14 प्रि-डिप्लोमा इन इन्जिनियरिङका कार्यक्रमहरुको प्रवेश परीक्षाको नतिजा प्रकाशन सम्बन्धी सूचना',
                    'content' => 'Entrance examination result publication for Pre-Diploma in Engineering programs (2081 Kartik 14).',
                    'notice_date' => '2024-10-30',
                    'notice_date_bs' => '2081-07-14',
                    'role_visibility' => 'all',
                    'is_published' => true,
                ],
                [
                    'title' => '2081-07-20 २४ महिने प्रि-डिप्लोमा इलेक्ट्रिकल इन्जिनियरिङ विषयको नतिजा सच्याइएको सम्बन्धी सूचना',
                    'content' => 'Corrected result publication notice for 24-month Pre-Diploma in Electrical Engineering (2081 Kartik 20).',
                    'notice_date' => '2024-11-05',
                    'notice_date_bs' => '2081-07-20',
                    'role_visibility' => 'all',
                    'is_published' => true,
                ],
                [
                    'title' => '2082-04-29 - भर्ना हुन आउने सूचना',
                    'content' => 'Manmohan Memorial Polytechnic — Admission reporting notice for selected diploma candidates (2082 Shrawan 29).',
                    'notice_date' => '2025-08-14',
                    'notice_date_bs' => '2082-04-29',
                    'role_visibility' => 'all',
                    'is_published' => true,
                ],
                [
                    'title' => '2082-05-23 - बिदा सम्बन्धी सूचना',
                    'content' => 'Manmohan Memorial Polytechnic — Official Holiday Notice published on 2082 Bhadra 23.',
                    'notice_date' => '2025-09-08',
                    'notice_date_bs' => '2082-05-23',
                    'role_visibility' => 'all',
                    'is_published' => true,
                ],
            ];

            foreach ($notices as $n) {
                Notice::updateOrCreate(['title' => $n['title']], $n);
            }
        }

        if (Schema::hasTable('events')) {
            $hasImagePaths = Schema::hasColumn('events', 'image_paths');
            $events = [
                [
                    'title' => '2079-11-05 (17 Feb 2023) A spectacular Closing of Sports Meet 2079',
                    'description' => 'In a thrilling finale to the annual sports meet, the closing ceremony and prize distribution were held at the MMP playing ground in Budhiganga-4, Morang.',
                    'category' => 'sports_extracurricular',
                    'start_date' => '2023-02-17',
                    'end_date' => '2023-02-17',
                    'start_date_bs' => '2079-11-05',
                    'end_date_bs' => '2079-11-05',
                    'is_all_day' => true,
                    'is_published' => true,
                    'target_audience' => 'all',
                    'location' => 'Budhiganga-4, Morang',
                    'image_paths' => json_encode(['landing_assets/uploads/mmp_event_sports_closing.jpg']),
                ],
                [
                    'title' => '2079-11-02 स्पोर्ट्स मिट 2079 को उद्घाटन',
                    'description' => 'Inauguration ceremony of Sports Meet 2079 (2079/11/02 to 2079/11/05) at Manmohan Memorial Polytechnic, Budhiganga-4, Morang.',
                    'category' => 'sports_extracurricular',
                    'start_date' => '2023-02-14',
                    'end_date' => '2023-02-17',
                    'start_date_bs' => '2079-11-02',
                    'end_date_bs' => '2079-11-05',
                    'is_all_day' => true,
                    'is_published' => true,
                    'target_audience' => 'all',
                    'location' => 'Budhiganga-4, Morang',
                    'image_paths' => json_encode(['landing_assets/uploads/mmp_event_sports_opening.jpg']),
                ],
                [
                    'title' => '2079-10-12 सरस्वती पूजा एवं सांस्कृतिक कार्यक्रम सम्पन्न',
                    'description' => 'Saraswati Puja celebration and cultural program organized by students and faculty at Manmohan Memorial Polytechnic.',
                    'category' => 'cultural_program',
                    'start_date' => '2023-01-26',
                    'end_date' => '2023-01-26',
                    'start_date_bs' => '2079-10-12',
                    'end_date_bs' => '2079-10-12',
                    'is_all_day' => true,
                    'is_published' => true,
                    'target_audience' => 'all',
                    'location' => 'Budhiganga-4, Morang',
                    'image_paths' => json_encode(['landing_assets/uploads/mmp_event_saraswati_puja.jpg']),
                ],
                [
                    'title' => '2079-10-15 विभाग संयोजकको जिम्मेवारी प्रदान',
                    'description' => 'Principal Er. Sudip Adhikary formally handed over departmental coordinator responsibilities for the Information Technology department on 2079 Magh 15.',
                    'category' => 'school_event',
                    'start_date' => '2023-01-29',
                    'end_date' => '2023-01-29',
                    'start_date_bs' => '2079-10-15',
                    'end_date_bs' => '2079-10-15',
                    'is_all_day' => true,
                    'is_published' => true,
                    'target_audience' => 'all',
                    'location' => 'Budhiganga-4, Morang',
                    'image_paths' => json_encode(['landing_assets/uploads/mmp_event_dept_head.jpg']),
                ],
                [
                    'title' => '2079-06-13 पोलिटेक्निकका भू.पू. प्राचार्य गोविन्द गजुरेल प्रति श्रद्धाञ्जली अर्पण',
                    'description' => 'Tribute and remembrance ceremony held at MMP in honor of former Executive Director & Principal Late Govinda Gajurel.',
                    'category' => 'school_event',
                    'start_date' => '2022-09-29',
                    'end_date' => '2022-09-29',
                    'start_date_bs' => '2079-06-13',
                    'end_date_bs' => '2079-06-13',
                    'is_all_day' => true,
                    'is_published' => true,
                    'target_audience' => 'all',
                    'location' => 'Budhiganga-4, Morang',
                    'image_paths' => json_encode(['landing_assets/uploads/mmp_event_tribute.jpg']),
                ],
                [
                    'title' => 'Training with OJT (१६९६ घण्टाको कार्यगत अभ्यास तालिम)',
                    'description' => '1696-hour On-the-Job Training (OJT) skill program conducted for youths of Duhabi Municipality to promote self-employment and industrial readiness.',
                    'category' => 'school_event',
                    'start_date' => '2023-03-01',
                    'end_date' => '2023-03-01',
                    'start_date_bs' => '2079-11-17',
                    'end_date_bs' => '2079-11-17',
                    'is_all_day' => true,
                    'is_published' => true,
                    'target_audience' => 'all',
                    'location' => 'Budhiganga-4, Morang',
                    'image_paths' => json_encode(['landing_assets/uploads/mmp_campus_poster.jpg']),
                ],
            ];

            foreach ($events as $ev) {
                $payload = $ev;
                if (!$hasImagePaths) {
                    unset($payload['image_paths']);
                }
                Event::updateOrCreate(['title' => $ev['title']], $payload);
            }
        }
    }
}
