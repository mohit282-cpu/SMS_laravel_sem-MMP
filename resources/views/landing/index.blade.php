@extends('layouts.landing')

@section('title', ($settings['system_name'] ?? 'Manmohan Memorial Polytechnic') . ' - Official Campus Portal')
@section('meta_description', 'Manmohan Memorial Polytechnic (Budhiganga-4, Morang) — Best Technical College in Koshi Province, CTEVT-affiliated constituent college of Manmohan Technical University (MTU).')

@section('content')
    <!-- Dynamic Hero Section -->
    @php
        $heroVideoPath = !empty($settings['hero_video_url']) ? $settings['hero_video_url'] : 'landing_assets/uploads/mmp_hero_bg.mp4';
        $heroPosterPath = !empty($settings['hero_poster_url']) ? $settings['hero_poster_url'] : 'landing_assets/uploads/mmp_campus_poster.jpg';
        $heroVideoSrc = str_starts_with($heroVideoPath, 'http') ? $heroVideoPath : asset($heroVideoPath);
        $heroPosterSrc = str_starts_with($heroPosterPath, 'http') ? $heroPosterPath : asset($heroPosterPath);
        $heroBadgeText = !empty($settings['hero_badge_text']) ? $settings['hero_badge_text'] : 'Admissions open for semester session 2083 B.S.';
        $heroCtaPrimary = !empty($settings['hero_cta_primary_text']) ? $settings['hero_cta_primary_text'] : 'Explore Campus & Events';
        $heroCtaSecondary = !empty($settings['hero_cta_secondary_text']) ? $settings['hero_cta_secondary_text'] : 'Admissions Inquiry';
    @endphp
    <section class="hero-section">
        <video class="hero-video-bg" autoplay loop muted playsinline poster="{{ $heroPosterSrc }}">
            <source src="{{ $heroVideoSrc }}" type="video/mp4">
        </video>
        <div class="hero-overlay"></div>
        <div class="container">
            <div class="hero-content">
                @if(($settings['admissions_open'] ?? '1') == '1')
                    <div class="hero-badge-pill">
                        {{ $heroBadgeText }}
                    </div>
                @endif

                @php
                    $heroTitle = !empty($settings['hero_title']) ? $settings['hero_title'] : 'Inspiring Academic Excellence, Research & Leadership.';
                    $heroSubtitle = !empty($settings['hero_subtitle']) ? $settings['hero_subtitle'] : 'Empowering undergraduate and graduate scholars across BCA, BBA, and B.Sc. CSIT semester programs with modern computing labs, applied research, and career mentorship.';
                @endphp

                <h1 class="hero-h1">
                    @if(str_contains($heroTitle, ','))
                        @php [$heroLead, $heroTail] = explode(',', $heroTitle, 2); @endphp
                        {{ trim($heroLead) }},<br><span>{{ trim($heroTail) }}</span>
                    @else
                        {{ $heroTitle }}
                    @endif
                </h1>

                <p class="hero-body-text prose-constrained">
                    {{ $heroSubtitle }}
                </p>

                <div class="hero-cta-group">
                    <a href="{{ route('landing.events') }}" class="btn btn-primary">
                        {{ $heroCtaPrimary }}
                    </a>
                    <a href="{{ route('landing.contact') }}" class="btn btn-gold">
                        {{ $heroCtaSecondary }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Rolling Metrics Counter Strip (Exact School-Demo) -->
    @if(($settings['show_metrics_section'] ?? '1') === '1')
    @php
        $parseMetric = function (?string $raw, string $fallbackNum, string $fallbackSuffix) {
            if (empty($raw)) {
                return [$fallbackNum, $fallbackSuffix];
            }
            $clean = str_replace(',', '', trim($raw));
            if (preg_match('/^(\d+(?:\.\d+)?)\s*(.*)$/', $clean, $m)) {
                return [$m[1], $m[2] !== '' ? $m[2] : $fallbackSuffix];
            }
            return [$fallbackNum, $fallbackSuffix];
        };
        [$heritageNum, $heritageSuffix] = $parseMetric($settings['stat_experience'] ?? null, (string) ($settings['stats_heritage_years'] ?? 18), '+');
        [$studentsNum, $studentsSuffix] = $parseMetric($settings['stat_students'] ?? null, (string) ($settings['stats_enrolled_scholars'] ?? 600), '+');
        [$passNum, $passSuffix] = $parseMetric($settings['stat_pass_rate'] ?? null, (string) ($settings['stats_pass_rate'] ?? 5), '+');
        [$teachersNum, $teachersSuffix] = $parseMetric($settings['stat_teachers'] ?? null, (string) ($settings['stats_faculty_count'] ?? 35), '+');

        $heritageLabel = !empty($settings['stat_experience_label']) ? $settings['stat_experience_label'] : 'Years of Technical Excellence';
        $studentsLabel = !empty($settings['stat_students_label']) ? $settings['stat_students_label'] : 'Enrolled Diploma Scholars';
        $passLabel = !empty($settings['stat_pass_rate_label']) ? $settings['stat_pass_rate_label'] : 'CTEVT Diploma Programs';
        $teachersLabel = !empty($settings['stat_teachers_label']) ? $settings['stat_teachers_label'] : 'Faculty & Technical Staff';
    @endphp
    <div class="container">
        <div class="metrics-strip scroll-anim" data-anim="up">
            <div class="metrics-grid">
                <div class="metric-item">
                    <div class="metric-number"><span class="counter-val" data-target="{{ $heritageNum }}">{{ $heritageNum }}</span><span>{{ $heritageSuffix }}</span></div>
                    <div class="metric-label">{{ $heritageLabel }}</div>
                </div>
                <div class="metric-item">
                    <div class="metric-number"><span class="counter-val" data-target="{{ $studentsNum }}">{{ $studentsNum }}</span><span>{{ $studentsSuffix }}</span></div>
                    <div class="metric-label">{{ $studentsLabel }}</div>
                </div>
                <div class="metric-item">
                    <div class="metric-number"><span class="counter-val" data-target="{{ $passNum }}">{{ $passNum }}</span><span>{{ $passSuffix }}</span></div>
                    <div class="metric-label">{{ $passLabel }}</div>
                </div>
                <div class="metric-item">
                    <div class="metric-number"><span class="counter-val" data-target="{{ $teachersNum }}">{{ $teachersNum }}</span><span>{{ $teachersSuffix }}</span></div>
                    <div class="metric-label">{{ $teachersLabel }}</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- CTEVT Diploma Semester Programs Section -->
    @if(($settings['show_programs_section'] ?? '1') === '1')
    @php
        $programDefaults = [
            1 => ['title' => 'Diploma in Information Technology', 'desc' => 'Software development, computer networks, database systems, and web engineering with dedicated computing labs.', 'grade' => '3 Years / 6 Semesters', 'image' => 'landing_assets/uploads/mmp_dept_it.jpg', 'anim' => 'left'],
            2 => ['title' => 'Diploma in Civil Engineering', 'desc' => 'Surveying, structural analysis, construction materials, CAD, and infrastructure field training.', 'grade' => '3 Years / 6 Semesters', 'image' => 'landing_assets/uploads/mmp_dept_civil.jpg', 'anim' => 'up'],
            3 => ['title' => 'Diploma in Electrical Engineering', 'desc' => 'Power generation, electrical machines, industrial wiring, and control systems laboratories.', 'grade' => '3 Years / 6 Semesters', 'image' => 'landing_assets/uploads/mmp_dept_electrical.jpg', 'anim' => 'up'],
            4 => ['title' => 'Diploma in Mechanical & Electronics Engineering', 'desc' => 'Manufacturing workshops, thermal systems, embedded electronics, and industrial automation.', 'grade' => '3 Years / 6 Semesters', 'image' => 'landing_assets/uploads/mmp_dept_mechanical.jpg', 'anim' => 'right'],
        ];
    @endphp
    <section class="section">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">{{ !empty($settings['programs_tag']) ? $settings['programs_tag'] : 'CTEVT Diploma Programs' }}</span>
                <h2 class="section-h2">{{ !empty($settings['programs_title']) ? $settings['programs_title'] : 'Our Diploma Programs (3 Years / 6 Semesters)' }}</h2>
                <p class="section-desc prose-constrained">{{ !empty($settings['programs_subtitle']) ? $settings['programs_subtitle'] : 'CTEVT-affiliated diploma engineering programs combining classroom theory, workshops, and practical industrial training.' }}</p>
            </div>

            <div class="streams-grid">
                @foreach($programDefaults as $idx => $def)
                    @php
                        $pTitle = !empty($settings["program_{$idx}_title"]) ? $settings["program_{$idx}_title"] : $def['title'];
                        $pDesc = !empty($settings["program_{$idx}_desc"]) ? $settings["program_{$idx}_desc"] : $def['desc'];
                        $pGrade = !empty($settings["program_{$idx}_grade"]) ? $settings["program_{$idx}_grade"] : $def['grade'];
                        $pImgPath = !empty($settings["program_{$idx}_image"]) ? $settings["program_{$idx}_image"] : $def['image'];
                        $pImgSrc = str_starts_with($pImgPath, 'http') ? $pImgPath : (file_exists(public_path($pImgPath)) ? asset($pImgPath) : asset($def['image']));
                    @endphp
                    <div class="stream-card scroll-anim" data-anim="{{ $def['anim'] }}">
                        <img src="{{ $pImgSrc }}" alt="{{ $pTitle }}" class="stream-card-img" loading="lazy" decoding="async" width="480" height="280" style="aspect-ratio: 16 / 9; object-fit: cover;">
                        <div class="stream-card-body">
                            <h3>{{ $pTitle }}</h3>
                            <p>{{ $pDesc }}</p>
                            <span style="font-size: 0.8rem; font-weight: 700; color: var(--navy-800, #1A3D63);">{{ $pGrade }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- Facilities Showcase Section (Exact School-Demo) -->
    @if(($settings['show_facilities_section'] ?? '1') === '1')
    @php
        $facilityDefaults = [
            1 => ['title' => 'CTEVT Affiliated Engineering Labs', 'desc' => 'Government-recognized practical laboratories and practice-school instruction across 5 engineering disciplines.', 'image' => 'landing_assets/uploads/mmp_dept_civil.jpg', 'anim' => 'left'],
            2 => ['title' => 'IT & Computing Center', 'desc' => 'Modern workstations, high-speed networking, software engineering tools, and digital library access.', 'image' => 'landing_assets/uploads/mmp_dept_it.jpg', 'anim' => 'up'],
            3 => ['title' => 'Electrical & Electronics Workshops', 'desc' => 'High-voltage testing benches, PLC/automation rigs, embedded electronics, and instrumentation labs.', 'image' => 'landing_assets/uploads/mmp_dept_electronics.jpg', 'anim' => 'right'],
            4 => ['title' => 'Mechanical & Fabrication Workshops', 'desc' => 'Heavy machining, lathe, welding, foundry, and thermodynamics labs for hands-on shop-floor mastery.', 'image' => 'landing_assets/uploads/mmp_dept_mechanical.jpg', 'anim' => 'left'],
            5 => ['title' => 'Industry Placements & OJT', 'desc' => 'Active internship, On-the-Job Training (OJT), and industrial corridor placement support in Morang-Sunsari.', 'image' => 'landing_assets/uploads/mmp_dept_electrical.jpg', 'anim' => 'up'],
            6 => ['title' => 'Scholarships & Inclusive Campus', 'desc' => 'CTEVT merit and classified scholarships, modular skill training, and supportive campus community.', 'image' => 'landing_assets/uploads/mmp_campus_poster.jpg', 'anim' => 'right'],
        ];
    @endphp
    <section class="section section-alt">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">{{ !empty($settings['facilities_tag']) ? $settings['facilities_tag'] : 'Why Choose MMP' }}</span>
                <h2 class="section-h2">{{ !empty($settings['facilities_title']) ? $settings['facilities_title'] : 'Campus Facilities & Technical Resources' }}</h2>
                <p class="section-desc prose-constrained">{{ !empty($settings['facilities_subtitle']) ? $settings['facilities_subtitle'] : 'Practice-school engineering laboratories, industrial workshops, and career-oriented technical training in Budhiganga-4, Morang.' }}</p>
            </div>

            <div class="facilities-grid">
                @foreach($facilityDefaults as $idx => $def)
                    @php
                        $fTitle = !empty($settings["facility_{$idx}_title"]) ? $settings["facility_{$idx}_title"] : $def['title'];
                        $fDesc = !empty($settings["facility_{$idx}_desc"]) ? $settings["facility_{$idx}_desc"] : $def['desc'];
                        $fImgPath = !empty($settings["facility_{$idx}_image"]) ? $settings["facility_{$idx}_image"] : $def['image'];
                        $fImgSrc = str_starts_with($fImgPath, 'http') ? $fImgPath : (file_exists(public_path($fImgPath)) ? asset($fImgPath) : asset($def['image']));
                    @endphp
                    <div class="facility-card scroll-anim" data-anim="{{ $def['anim'] }}">
                        <div class="facility-img-wrap" style="aspect-ratio: 16 / 10;">
                            <img src="{{ $fImgSrc }}" alt="{{ $fTitle }}" loading="lazy" decoding="async" width="480" height="300" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div class="facility-body">
                            <h3>{{ $fTitle }}</h3>
                            <p>{{ $fDesc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- School Leadership Vision Section (Exact School-Demo) -->
    @if(($settings['show_leadership_section'] ?? '1') === '1')
    @php
        $principalImgPath = !empty($settings['principal_image']) ? $settings['principal_image'] : 'landing_assets/uploads/mmp_principal.jpg';
        $principalImgSrc = str_starts_with($principalImgPath, 'http') ? $principalImgPath : (file_exists(public_path($principalImgPath)) ? asset($principalImgPath) : asset('landing_assets/uploads/mmp_principal.jpg'));
        $directorImgPath = !empty($settings['director_image']) ? $settings['director_image'] : 'landing_assets/uploads/mmp_president.jpg';
        $directorImgSrc = str_starts_with($directorImgPath, 'http') ? $directorImgPath : (file_exists(public_path($directorImgPath)) ? asset($directorImgPath) : asset('landing_assets/uploads/mmp_president.jpg'));
    @endphp
    <section class="section">
        <div class="container">
            <div class="section-header">
                <span class="section-tag">{{ !empty($settings['leadership_tag']) ? $settings['leadership_tag'] : 'Presidents & Principal' }}</span>
                <h2 class="section-h2">{{ !empty($settings['leadership_title']) ? $settings['leadership_title'] : 'Institutional Leadership' }}</h2>
                <p class="section-desc prose-constrained">{{ !empty($settings['leadership_subtitle']) ? $settings['leadership_subtitle'] : 'Messages from the leadership guiding Manmohan Memorial Polytechnic.' }}</p>
            </div>

            <div class="leadership-grid">
                <div class="leader-card scroll-anim" data-anim="left">
                    <div class="leader-header-block">
                        <img src="{{ $principalImgSrc }}" alt="{{ !empty($settings['principal_name']) ? $settings['principal_name'] : 'Er. Sudip Adhikary' }}" class="leader-avatar-lg" loading="lazy" decoding="async" width="84" height="84">
                        <div>
                            <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--primary-navy);">{{ !empty($settings['principal_name']) ? $settings['principal_name'] : 'Er. Sudip Adhikary' }}</h3>
                            <p style="font-size: 0.85rem; color: var(--accent-gold); font-weight: 700; margin-top: 0.2rem;">{{ !empty($settings['principal_title']) ? $settings['principal_title'] : 'Principal, Manmohan Memorial Polytechnic' }}</p>
                            <span style="font-size: 0.75rem; background-color: #dbeafe; color: #1e40af; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 4px; display: inline-block; margin-top: 0.4rem;">{{ !empty($settings['principal_badge']) ? $settings['principal_badge'] : 'Principal (2077 B.S. - Present)' }}</span>
                        </div>
                    </div>
                    <div class="leader-quote">
                        "{{ !empty($settings['principal_quote']) ? $settings['principal_quote'] : 'We at Manmohan Memorial Polytechnic are confident you will attain your maximum potential through hands-on laboratory work, workshop exercises, and CTEVT-aligned technical training for national and global industry.' }}"
                    </div>
                </div>

                <div class="leader-card scroll-anim" data-anim="right">
                    <div class="leader-header-block">
                        <img src="{{ $directorImgSrc }}" alt="{{ !empty($settings['director_name']) ? $settings['director_name'] : 'Mr. Ishwor Pokharel' }}" class="leader-avatar-lg" loading="lazy" decoding="async" width="84" height="84">
                        <div>
                            <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--primary-navy);">{{ !empty($settings['director_name']) ? $settings['director_name'] : 'Mr. Ishwor Pokharel' }}</h3>
                            <p style="font-size: 0.85rem; color: var(--accent-gold); font-weight: 700; margin-top: 0.2rem;">{{ !empty($settings['director_title']) ? $settings['director_title'] : 'President, Manmohan Memorial Polytechnic' }}</p>
                            <span style="font-size: 0.75rem; background-color: #dcfce7; color: #166534; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 4px; display: inline-block; margin-top: 0.4rem;">{{ !empty($settings['director_badge']) ? $settings['director_badge'] : 'President (2076 B.S. - Present)' }}</span>
                        </div>
                    </div>
                    <div class="leader-quote">
                        "{{ !empty($settings['director_quote']) ? $settings['director_quote'] : 'MMP strives to produce skilled middle-level technical human resources with hands-on practical competency, institutional project-oriented study, and self-reliant vocational excellence.' }}"
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- Notice Board Section -->
    @if(($settings['show_notices_section'] ?? '1') === '1' && isset($recentNotices) && $recentNotices->isNotEmpty())
    <section class="section">
        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <span class="section-tag">{{ !empty($settings['notices_tag']) ? $settings['notices_tag'] : 'Notice Board' }}</span>
                    <h2 class="section-h2" style="margin-bottom: 0;">{{ !empty($settings['notices_title']) ? $settings['notices_title'] : 'Recent Official Notices' }}</h2>
                </div>
                <a href="{{ route('login') }}" class="btn btn-outline btn-sm">View All in Portal</a>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                @foreach($recentNotices as $notice)
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04); display: flex; flex-direction: column; gap: 0.5rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                            <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--primary-navy); background: #e0e7ff; padding: 0.2rem 0.6rem; border-radius: 999px;">Notice</span>
                            @if(!empty($notice->notice_date_bs))
                                <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">{{ $notice->notice_date_bs }} B.S.</span>
                            @endif
                        </div>
                        <h3 style="font-size: 1rem; font-weight: 700; color: var(--primary-navy); margin: 0.25rem 0 0; line-height: 1.4;">{{ $notice->title }}</h3>
                        @if(!empty($notice->content))
                            <p style="font-size: 0.875rem; color: #475569; margin: 0; line-height: 1.5;">{{ \Illuminate\Support\Str::limit(strip_tags($notice->content), 140, '...') }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- Recent School Life & Events Strip (Exact School-Demo) -->
    @if(($settings['show_events_section'] ?? '1') === '1')
    <section class="section section-alt">
        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2.5rem; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <span class="section-tag">{{ !empty($settings['events_tag']) ? $settings['events_tag'] : 'Campus Life' }}</span>
                    <h2 class="section-h2" style="margin-bottom: 0;">{{ !empty($settings['events_title']) ? $settings['events_title'] : 'Recent Happenings & Events' }}</h2>
                </div>
                <a href="{{ route('landing.events') }}" class="btn btn-outline btn-sm">{{ !empty($settings['events_cta_text']) ? $settings['events_cta_text'] : 'View all gallery events' }}</a>
            </div>

            <div class="events-grid">
                @foreach(($recentEvents ?? $recent_events ?? []) as $event)
                    @php
                        $fallbackImg = 'landing_assets/images/events/annual_function.jpg';
                        $rawImgs = json_decode($event->image_paths ?? '', true);
                        $imgs = is_array($rawImgs) ? array_values(array_filter($rawImgs)) : (!empty($event->image_paths) ? [$event->image_paths] : []);
                        $formattedImgs = [];
                        foreach ($imgs as $im) {
                            $relPath = strpos($im, 'assets/') === 0 ? ('landing_assets/' . substr($im, 7)) : ltrim($im, '/');
                            if (file_exists(public_path($relPath))) {
                                $formattedImgs[] = $relPath;
                            }
                        }
                        $imgCount = max(1, count($formattedImgs));
                        $firstImg = $formattedImgs[0] ?? $fallbackImg;
                        $categoryLabel = ucwords(str_replace('_', ' ', strtolower($event->category ?: 'Campus Event')));
                    @endphp
                    <div class="event-card" onclick="location.href='{{ route('landing.events') }}'">
                        <div class="event-img-wrap">
                            <span class="category-pill">{{ $categoryLabel }}</span>
                            @if($imgCount > 1)
                                <span class="multi-photo-badge"><x-icon name="camera" size="13" /> {{ $imgCount }} Photos</span>
                            @endif
                            <img src="{{ asset($firstImg) }}" alt="{{ $event->title }}" loading="lazy" decoding="async" width="480" height="280" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div class="event-body">
                            <div class="event-date"><x-icon name="calendar" size="14" /> {{ $event->event_date_bs }} B.S.</div>
                            <h3>{{ $event->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($event->description, 110, '...') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif
@endsection
