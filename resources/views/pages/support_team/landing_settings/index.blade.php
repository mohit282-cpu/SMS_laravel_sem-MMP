@extends('layouts.master')
@section('page_title', __('Landing Page & Admissions Management'))

@section('content')

    {{-- Executive Header --}}
    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div class="d-flex align-items-center">
                    <div class="d-inline-flex align-items-center justify-content-center mr-3" style="width: 50px; height: 50px; border-radius: 14px; background: rgba(26, 61, 99, 0.08);">
                        <i class="icon-browser icon-2x" style="color: #1A3D63;"></i>
                    </div>
                    <div>
                        <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem; letter-spacing: -0.01em;">
                            {{ __('Landing Page & Admissions Management') }}
                        </h3>
                        <p class="text-muted mb-0 font-size-sm">
                            {{ __('Public school portal configuration, admissions banner toggles, leadership bios & entrance portal') }}
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-2 mt-md-0">
                    <a href="{{ route('landing.home') }}" target="_blank" class="btn btn-outline-primary btn-sm font-weight-semibold ml-md-2">
                        <i class="icon-eye mr-1"></i> {{ __('View Public Website') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- 4 Metric KPI Stat Cards --}}
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Pending Inquiries') }}</span>
                            <h3 class="font-weight-bold text-warning mb-0 mt-1">{{ number_format($inquiryCount) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Awaiting follow-up') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(245, 158, 11, 0.1);">
                            <i class="icon-enquiry icon-2x" style="color: #f59e0b;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Total Inquiries') }}</span>
                            <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ number_format($totalInquiries) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Admissions applications') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: #EAF0F5;">
                            <i class="icon-users4 icon-2x" style="color: #06b6d4;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Entrance Results') }}</span>
                            <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ number_format($totalEntranceResults) }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Across :count batches', ['count' => $batchesCount]) }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: #EAF0F5;">
                            <i class="icon-file-check icon-2x" style="color: #1A3D63;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            @php $isOpen = ($settings['admissions_open'] ?? '1') === '1'; @endphp
            <div class="card sms-stat-card border-0 shadow-sm h-100" style="border-radius: 10px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold tracking-wider">{{ __('Admissions Status') }}</span>
                            <h3 class="font-weight-bold {{ $isOpen ? 'text-success' : 'text-danger' }} mb-0 mt-1">{{ $isOpen ? __('OPEN') : __('CLOSED') }}</h3>
                            <span class="font-size-xs text-muted">{{ __('Public homepage banner') }}</span>
                        </div>
                        <div class="d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: {{ $isOpen ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)' }};">
                            <i class="icon-megaphone icon-2x" style="color: {{ $isOpen ? '#10b981' : '#ef4444' }};"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Navigation Bar --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body p-2 p-md-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('landing_settings.index') }}" class="btn text-white btn-sm font-weight-semibold mr-2" style="background: #1A3D63; border-color: #1A3D63; border-radius: 8px;">
                    <i class="icon-gear mr-1"></i> {{ __('General & Admissions Controls') }}
                </a>
                <a href="{{ route('landing_settings.inquiries') }}" class="btn btn-light border btn-sm mr-2 font-weight-semibold" style="border-radius: 8px;">
                    <i class="icon-bubbles4 mr-1 text-info"></i> {{ __('View Inquiries') }}
                    <span class="badge badge-info ml-1">{{ $totalInquiries }}</span>
                </a>
                <a href="{{ route('landing_settings.entrance_results') }}" class="btn btn-light border btn-sm font-weight-semibold" style="border-radius: 8px;">
                    <i class="icon-file-text2 mr-1 text-primary"></i> {{ __('Manage Entrance Exam Results') }}
                    <span class="badge badge-primary ml-1">{{ $totalEntranceResults }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Settings Editor Form --}}
    <div class="card shadow-sm border-0" style="border-radius: 14px;">
        <div class="card-header d-flex align-items-center justify-content-between bg-white border-bottom py-3">
            <h5 class="card-title font-weight-bold mb-0 text-dark" style="font-size: 1.05rem;">
                <i class="icon-browser mr-2" style="color: #1A3D63;"></i> {{ __('Public School Website & Admissions Settings') }}
            </h5>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body p-3 p-md-4">
            <form method="post" action="{{ route('landing_settings.update') }}" enctype="multipart/form-data" data-warn-unsaved="true">
                @csrf

                {{-- Section 1: Admissions Banner Status --}}
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-2" style="font-size: 1rem;">
                        <i class="icon-bell2 mr-1 text-warning"></i> {{ __('Public Admissions Banner Status') }}
                    </h6>
                    <p class="text-muted font-size-sm mb-3">
                        {{ __('Control whether the "Admissions Open for Academic Session 2083/84 B.S." announcement banner and CTA buttons are displayed on the public homepage.') }}
                    </p>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="custom-control custom-radio custom-control-inline p-3 border rounded w-100 mb-2 {{ ($settings['admissions_open'] ?? '1') === '1' ? 'border-success bg-light' : '' }}">
                                <input type="radio" id="adm_open" name="admissions_open" value="1" class="custom-control-input" {{ ($settings['admissions_open'] ?? '1') === '1' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-success cursor-pointer w-100" for="adm_open">
                                    {{ __('Admissions OPEN (Show Banner on Homepage & Enable Inquiries)') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="custom-control custom-radio custom-control-inline p-3 border rounded w-100 mb-2 {{ ($settings['admissions_open'] ?? '1') === '0' ? 'border-danger bg-light' : '' }}">
                                <input type="radio" id="adm_closed" name="admissions_open" value="0" class="custom-control-input" {{ ($settings['admissions_open'] ?? '1') === '0' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-danger cursor-pointer w-100" for="adm_closed">
                                    {{ __('Admissions CLOSED (Hide Announcement Banner)') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 2: Entrance Results Navigation & Portal Visibility Toggle --}}
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-2" style="font-size: 1rem;">
                        <i class="icon-file-check mr-1 text-primary"></i> {{ __('Public Entrance Results Visibility Toggle') }}
                    </h6>
                    <p class="text-muted font-size-sm mb-3">
                        {{ __('Toggle whether "Entrance Results" is displayed in the public header navigation, mobile dock, and footer links. Keep this OFF when results are not being published.') }}
                    </p>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="custom-control custom-radio custom-control-inline p-3 border rounded w-100 mb-2 {{ ($settings['entrance_results_visible'] ?? '0') === '1' ? 'border-success bg-light' : '' }}">
                                <input type="radio" id="res_visible_on" name="entrance_results_visible" value="1" class="custom-control-input" {{ ($settings['entrance_results_visible'] ?? '0') === '1' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-success cursor-pointer w-100" for="res_visible_on">
                                    {{ __('Entrance Results PUBLISHED (Show in Header Navigation, Mobile Dock & Footer)') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="custom-control custom-radio custom-control-inline p-3 border rounded w-100 mb-2 {{ ($settings['entrance_results_visible'] ?? '0') === '0' ? 'border-secondary bg-light' : '' }}">
                                <input type="radio" id="res_visible_off" name="entrance_results_visible" value="0" class="custom-control-input" {{ ($settings['entrance_results_visible'] ?? '0') === '0' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-secondary cursor-pointer w-100" for="res_visible_off">
                                    {{ __('Entrance Results HIDDEN (Hide from Navigation & Mobile Dock — Inactive)') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 2b: Homepage Section Visibility Controls --}}
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-2" style="font-size: 1rem;">
                        <i class="icon-eye mr-1 text-info"></i> {{ __('Homepage Section Visibility') }}
                    </h6>
                    <p class="text-muted font-size-sm mb-3">
                        {{ __('Show or hide individual sections on the public homepage.') }}
                    </p>
                    @php
                        $sectionToggles = [
                            'show_metrics_section' => 'Metrics Counter Strip',
                            'show_programs_section' => 'Academic Programs',
                            'show_facilities_section' => 'Campus Facilities',
                            'show_leadership_section' => 'Leadership Vision',
                            'show_events_section' => 'Recent Events Strip',
                        ];
                    @endphp
                    <div class="row">
                        @foreach($sectionToggles as $toggleKey => $toggleLabel)
                            <div class="col-md-4 col-lg mb-2">
                                <label class="font-weight-semibold text-dark font-size-sm d-block mb-1">{{ __($toggleLabel) }}</label>
                                <select name="{{ $toggleKey }}" class="form-control form-control-sm">
                                    <option value="1" {{ ($settings[$toggleKey] ?? '1') === '1' ? 'selected' : '' }}>{{ __('Visible') }}</option>
                                    <option value="0" {{ ($settings[$toggleKey] ?? '1') === '0' ? 'selected' : '' }}>{{ __('Hidden') }}</option>
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Section 3: Hero Section Text & Media --}}
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-3" style="font-size: 1rem;">
                        <i class="icon-pencil mr-1 text-primary"></i> {{ __('Hero Banner, Media & College Identity') }}
                    </h6>

                    {{-- College Identity --}}
                    <div class="form-group row mb-4">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark" for="system_name">{{ __('College / System Name') }}:</label>
                        <div class="col-lg-9">
                            <input name="system_name" value="{{ old('system_name', $settings['system_name'] ?? 'Manmohan Memorial Polytechnic') }}" type="text" class="form-control" required id="system_name">
                        </div>
                    </div>

                    <div class="form-group row mb-4">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark" for="system_title">{{ __('System Title / Tagline') }}:</label>
                        <div class="col-lg-9">
                            <input name="system_title" value="{{ old('system_title', $settings['system_title'] ?? 'MMP') }}" type="text" class="form-control" id="system_title">
                        </div>
                    </div>

                    <div class="form-group row mb-4">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('College Logo') }}:</label>
                        <div class="col-lg-5 mb-2 mb-lg-0">
                            <input name="landing_logo" value="{{ old('landing_logo', $settings['landing_logo'] ?? 'landing_assets/uploads/mmp_brand_logo.png') }}" type="text" class="form-control" placeholder="landing_assets/uploads/mmp_brand_logo.png">
                        </div>
                        <div class="col-lg-4">
                            <input name="landing_logo_file" type="file" accept="image/*" class="form-control-file font-size-sm">
                        </div>
                    </div>

                    <div class="form-group row mb-0">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('Site Favicon') }}:</label>
                        <div class="col-lg-5 mb-2 mb-lg-0">
                            <input name="landing_favicon" value="{{ old('landing_favicon', $settings['landing_favicon'] ?? 'global_assets/images/favicon.png') }}" type="text" class="form-control" placeholder="global_assets/images/favicon.png">
                        </div>
                        <div class="col-lg-4">
                            <input name="landing_favicon_file" type="file" accept="image/*" class="form-control-file font-size-sm">
                        </div>
                    </div>

                    <div class="form-group row mb-0">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('Campus Prospectus Image') }}:</label>
                        <div class="col-lg-5 mb-2 mb-lg-0">
                            <input name="pamphlet_image" value="{{ old('pamphlet_image', $settings['pamphlet_image'] ?? 'landing_assets/images/school_pamphlet.jpg') }}" type="text" class="form-control" placeholder="landing_assets/images/school_pamphlet.jpg">
                        </div>
                        <div class="col-lg-4">
                            <input name="pamphlet_image_file" type="file" accept="image/*" class="form-control-file font-size-sm">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark" for="hero_badge_text">{{ __('Admissions Badge Text') }}:</label>
                        <div class="col-lg-9">
                            <input name="hero_badge_text" value="{{ old('hero_badge_text', $settings['hero_badge_text'] ?? 'Admissions open for academic session 2083/84 B.S.') }}" type="text" class="form-control" id="hero_badge_text">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark" for="hero_title">{{ __('Hero Main Heading') }}:</label>
                        <div class="col-lg-9">
                            <input name="hero_title" value="{{ old('hero_title', $settings['hero_title'] ?? 'Inspiring Academic Excellence, Leadership & Character.') }}" type="text" class="form-control" required id="hero_title">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark" for="hero_subtitle">{{ __('Hero Subtitle / Description') }}:</label>
                        <div class="col-lg-9">
                            <textarea name="hero_subtitle" rows="3" class="form-control" required id="hero_subtitle">{{ old('hero_subtitle', $settings['hero_subtitle'] ?? 'Nurturing young minds from Early Childhood through Grade 12 with forward-thinking STEM laboratories, comprehensive humanities, and dedicated character discipline in Koshi Province.') }}</textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('Hero CTA Buttons') }}:</label>
                        <div class="col-lg-4 mb-2 mb-lg-0">
                            <input name="hero_cta_primary_text" value="{{ old('hero_cta_primary_text', $settings['hero_cta_primary_text'] ?? 'Explore campus life & events') }}" type="text" class="form-control" placeholder="Primary button label">
                        </div>
                        <div class="col-lg-5">
                            <input name="hero_cta_secondary_text" value="{{ old('hero_cta_secondary_text', $settings['hero_cta_secondary_text'] ?? 'Admissions inquiry') }}" type="text" class="form-control" placeholder="Secondary button label">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('Hero Background Video (MP4)') }}:</label>
                        <div class="col-lg-5 mb-2 mb-lg-0">
                            <input name="hero_video_url" value="{{ old('hero_video_url', $settings['hero_video_url'] ?? 'landing_assets/videos/hero-drone.mp4') }}" type="text" class="form-control" placeholder="landing_assets/videos/hero-drone.mp4">
                        </div>
                        <div class="col-lg-4">
                            <input name="hero_video_file" type="file" accept="video/mp4,video/webm,video/ogg" class="form-control-file font-size-sm">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('Hero Poster Image') }}:</label>
                        <div class="col-lg-5 mb-2 mb-lg-0">
                            <input name="hero_poster_url" value="{{ old('hero_poster_url', $settings['hero_poster_url'] ?? 'landing_assets/images/facilities/robotics_lab.jpg') }}" type="text" class="form-control" placeholder="landing_assets/images/facilities/robotics_lab.jpg">
                        </div>
                        <div class="col-lg-4">
                            <input name="hero_poster_file" type="file" accept="image/*" class="form-control-file font-size-sm">
                        </div>
                    </div>

                    <div class="form-group row mb-0">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('Established Heritage & Location') }}:</label>
                        <div class="col-lg-5 mb-2 mb-lg-0">
                            <input name="established_year" value="{{ old('established_year', $settings['established_year'] ?? '2052 B.S. (1995 A.D.)') }}" type="text" class="form-control" placeholder="Established Year">
                        </div>
                        <div class="col-lg-4">
                            <input name="landing_location_tag" value="{{ old('landing_location_tag', $settings['landing_location_tag'] ?? 'Koshi Province') }}" type="text" class="form-control" placeholder="Header Location Tag">
                        </div>
                    </div>
                </div>

                {{-- Section 4: Statistics Counters --}}
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-3" style="font-size: 1rem;">
                        <i class="icon-stats-growth mr-1 text-success"></i> {{ __('Homepage Key Statistics Counters') }}
                    </h6>

                    <div class="row">
                        <div class="col-md-3 mb-3 mb-md-0">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark" for="stat_experience">{{ __('Institutional Legacy Value') }}:</label>
                                    <input name="stat_experience" value="{{ old('stat_experience', $settings['stat_experience'] ?? '30+') }}" type="text" class="form-control" placeholder="e.g. 30+" id="stat_experience">
                                </div>
                                <div class="form-group mb-0">
                                    <label class="font-weight-semibold text-muted font-size-xs" for="stat_experience_label">{{ __('Label') }}:</label>
                                    <input name="stat_experience_label" value="{{ old('stat_experience_label', $settings['stat_experience_label'] ?? 'Years of Academic Heritage') }}" type="text" class="form-control form-control-sm" id="stat_experience_label">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3 mb-3 mb-md-0">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark" for="stat_students">{{ __('Enrolled Scholars Value') }}:</label>
                                    <input name="stat_students" value="{{ old('stat_students', $settings['stat_students'] ?? '1,850+') }}" type="text" class="form-control" placeholder="e.g. 1,850+" id="stat_students">
                                </div>
                                <div class="form-group mb-0">
                                    <label class="font-weight-semibold text-muted font-size-xs" for="stat_students_label">{{ __('Label') }}:</label>
                                    <input name="stat_students_label" value="{{ old('stat_students_label', $settings['stat_students_label'] ?? 'Active Enrolled Scholars') }}" type="text" class="form-control form-control-sm" id="stat_students_label">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3 mb-3 mb-md-0">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark" for="stat_pass_rate">{{ __('Board Pass Rate Value') }}:</label>
                                    <input name="stat_pass_rate" value="{{ old('stat_pass_rate', $settings['stat_pass_rate'] ?? '99.4%') }}" type="text" class="form-control" placeholder="e.g. 99.4%" id="stat_pass_rate">
                                </div>
                                <div class="form-group mb-0">
                                    <label class="font-weight-semibold text-muted font-size-xs" for="stat_pass_rate_label">{{ __('Label') }}:</label>
                                    <input name="stat_pass_rate_label" value="{{ old('stat_pass_rate_label', $settings['stat_pass_rate_label'] ?? 'Board Examination Success') }}" type="text" class="form-control form-control-sm" id="stat_pass_rate_label">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark" for="stat_teachers">{{ __('Dedicated Faculty Value') }}:</label>
                                    <input name="stat_teachers" value="{{ old('stat_teachers', $settings['stat_teachers'] ?? '95+') }}" type="text" class="form-control" placeholder="e.g. 95+" id="stat_teachers">
                                </div>
                                <div class="form-group mb-0">
                                    <label class="font-weight-semibold text-muted font-size-xs" for="stat_teachers_label">{{ __('Label') }}:</label>
                                    <input name="stat_teachers_label" value="{{ old('stat_teachers_label', $settings['stat_teachers_label'] ?? 'Dedicated Qualified Faculty') }}" type="text" class="form-control form-control-sm" id="stat_teachers_label">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 5: CTEVT Diploma Programs --}}
                @php
                    $programDefaults = [
                        1 => ['title' => 'Diploma in Information Technology', 'desc' => 'Software development, computer networks, database systems, and web engineering with dedicated computing labs.', 'grade' => '3 Years / 6 Semesters', 'image' => 'landing_assets/uploads/mmp_dept_it.jpg'],
                        2 => ['title' => 'Diploma in Civil Engineering', 'desc' => 'Surveying, structural analysis, construction materials, CAD, and infrastructure field training.', 'grade' => '3 Years / 6 Semesters', 'image' => 'landing_assets/uploads/mmp_dept_civil.jpg'],
                        3 => ['title' => 'Diploma in Electrical Engineering', 'desc' => 'Power generation, electrical machines, industrial wiring, and control systems laboratories.', 'grade' => '3 Years / 6 Semesters', 'image' => 'landing_assets/uploads/mmp_dept_electrical.jpg'],
                        4 => ['title' => 'Diploma in Mechanical & Electronics Engineering', 'desc' => 'Manufacturing workshops, thermal systems, embedded electronics, and industrial automation.', 'grade' => '3 Years / 6 Semesters', 'image' => 'landing_assets/uploads/mmp_dept_mechanical.jpg'],
                    ];
                @endphp
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-3" style="font-size: 1rem;">
                        <i class="icon-graduation2 mr-1 text-primary"></i> {{ __('CTEVT Diploma Programs Section') }}
                    </h6>

                    <div class="row mb-3">
                        <div class="col-md-3 mb-2 mb-md-0">
                            <label class="font-weight-semibold text-dark font-size-sm" for="programs_tag">{{ __('Section Tag') }}:</label>
                            <input name="programs_tag" value="{{ old('programs_tag', $settings['programs_tag'] ?? 'CTEVT Diploma Programs') }}" type="text" class="form-control form-control-sm" id="programs_tag">
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <label class="font-weight-semibold text-dark font-size-sm" for="programs_title">{{ __('Section Heading') }}:</label>
                            <input name="programs_title" value="{{ old('programs_title', $settings['programs_title'] ?? 'Our Diploma Programs (3 Years / 6 Semesters)') }}" type="text" class="form-control form-control-sm" id="programs_title">
                        </div>
                        <div class="col-md-5">
                            <label class="font-weight-semibold text-dark font-size-sm" for="programs_subtitle">{{ __('Section Subtitle') }}:</label>
                            <input name="programs_subtitle" value="{{ old('programs_subtitle', $settings['programs_subtitle'] ?? 'CTEVT-affiliated diploma engineering programs combining classroom theory, workshops, and practical industrial training.') }}" type="text" class="form-control form-control-sm" id="programs_subtitle">
                        </div>
                    </div>

                    <div class="row">
                        @foreach($programDefaults as $idx => $def)
                            <div class="col-md-6 mb-3">
                                <div class="p-3 bg-light rounded border h-100">
                                    <div class="font-weight-bold text-primary font-size-sm mb-2">{{ __('Program Card') }} #{{ $idx }}</div>
                                    <div class="row">
                                        <div class="col-sm-7 form-group mb-2">
                                            <label class="font-weight-semibold text-dark font-size-xs">{{ __('Title') }}</label>
                                            <input name="program_{{ $idx }}_title" value="{{ old('program_' . ($idx) . '_title', $settings["program_{$idx}_title"] ?? $def['title']) }}" type="text" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-sm-5 form-group mb-2">
                                            <label class="font-weight-semibold text-dark font-size-xs">{{ __('Grade Range') }}</label>
                                            <input name="program_{{ $idx }}_grade" value="{{ old('program_' . ($idx) . '_grade', $settings["program_{$idx}_grade"] ?? $def['grade']) }}" type="text" class="form-control form-control-sm">
                                        </div>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="font-weight-semibold text-dark font-size-xs">{{ __('Description') }}</label>
                                        <textarea name="program_{{ $idx }}_desc" rows="2" class="form-control form-control-sm">{{ $settings["program_{$idx}_desc"] ?? $def['desc'] }}</textarea>
                                    </div>
                                    <div class="row align-items-center">
                                        <div class="col-sm-7 mb-1 mb-sm-0">
                                            <input name="program_{{ $idx }}_image" value="{{ old('program_' . ($idx) . '_image', $settings["program_{$idx}_image"] ?? $def['image']) }}" type="text" class="form-control form-control-sm" placeholder="Image path">
                                        </div>
                                        <div class="col-sm-5">
                                            <input name="program_{{ $idx }}_image_file" type="file" accept="image/*" class="form-control-file font-size-xs">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Section 6: Campus Facilities --}}
                @php
                    $facilityDefaults = [
                        1 => ['title' => 'Advanced STEM & Robotics Lab', 'desc' => 'Equipped with 3D printers, microcontroller kits, and robotic assembly stations empowering practical engineering mindset.', 'image' => 'landing_assets/images/facilities/robotics_lab.jpg'],
                        2 => ['title' => 'High-Speed Computer Lab', 'desc' => 'Fully networked workstations with high-speed fiber connectivity, programming IDEs, and multimedia software.', 'image' => 'landing_assets/images/facilities/computer_lab.jpg'],
                        3 => ['title' => 'Knowledge Resource Center', 'desc' => 'Comprehensive physical and digital library featuring over 10,000 academic titles, periodicals, and quiet study zones.', 'image' => 'landing_assets/images/facilities/library.jpg'],
                        4 => ['title' => 'Sports Complex & Futsal Ground', 'desc' => 'Dedicated basketball courts, badminton courts, track grounds, and futsal arena supporting house championships.', 'image' => 'landing_assets/images/facilities/sports_ground.jpg'],
                        5 => ['title' => 'Safe Student Transport Fleets', 'desc' => 'Modern bus fleet covering major transportation corridors across Koshi Province with trained safety attendants.', 'image' => 'landing_assets/images/facilities/school_bus.jpg'],
                        6 => ['title' => 'Integrated Science Laboratories', 'desc' => 'Individual Physics, Chemistry, and Biology laboratories enabling real-world scientific experimentation.', 'image' => 'landing_assets/images/events/science_fair.jpg'],
                    ];
                @endphp
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-3" style="font-size: 1rem;">
                        <i class="icon-office mr-1 text-info"></i> {{ __('Campus Facilities Section') }}
                    </h6>

                    <div class="row mb-3">
                        <div class="col-md-3 mb-2 mb-md-0">
                            <label class="font-weight-semibold text-dark font-size-sm" for="facilities_tag">{{ __('Section Tag') }}:</label>
                            <input name="facilities_tag" value="{{ old('facilities_tag', $settings['facilities_tag'] ?? 'Campus Infrastructure') }}" type="text" class="form-control form-control-sm" id="facilities_tag">
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <label class="font-weight-semibold text-dark font-size-sm" for="facilities_title">{{ __('Section Heading') }}:</label>
                            <input name="facilities_title" value="{{ old('facilities_title', $settings['facilities_title'] ?? 'World-Class Learning Facilities') }}" type="text" class="form-control form-control-sm" id="facilities_title">
                        </div>
                        <div class="col-md-5">
                            <label class="font-weight-semibold text-dark font-size-sm" for="facilities_subtitle">{{ __('Section Subtitle') }}:</label>
                            <input name="facilities_subtitle" value="{{ old('facilities_subtitle', $settings['facilities_subtitle'] ?? 'State-of-the-art infrastructure designed to foster hands-on exploration, physical health, and technological mastery.') }}" type="text" class="form-control form-control-sm" id="facilities_subtitle">
                        </div>
                    </div>

                    <div class="row">
                        @foreach($facilityDefaults as $idx => $def)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="p-3 bg-light rounded border h-100">
                                    <div class="font-weight-bold text-info font-size-sm mb-2">{{ __('Facility Card') }} #{{ $idx }}</div>
                                    <div class="form-group mb-2">
                                        <label class="font-weight-semibold text-dark font-size-xs">{{ __('Title') }}</label>
                                        <input name="facility_{{ $idx }}_title" value="{{ old('facility_' . ($idx) . '_title', $settings["facility_{$idx}_title"] ?? $def['title']) }}" type="text" class="form-control form-control-sm">
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="font-weight-semibold text-dark font-size-xs">{{ __('Description') }}</label>
                                        <textarea name="facility_{{ $idx }}_desc" rows="2" class="form-control form-control-sm">{{ $settings["facility_{$idx}_desc"] ?? $def['desc'] }}</textarea>
                                    </div>
                                    <div class="form-group mb-1">
                                        <input name="facility_{{ $idx }}_image" value="{{ old('facility_' . ($idx) . '_image', $settings["facility_{$idx}_image"] ?? $def['image']) }}" type="text" class="form-control form-control-sm" placeholder="Image path">
                                    </div>
                                    <div>
                                        <input name="facility_{{ $idx }}_image_file" type="file" accept="image/*" class="form-control-file font-size-xs">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Section 7: Leadership Details --}}
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-3" style="font-size: 1rem;">
                        <i class="icon-users mr-1 text-info"></i> {{ __('Institutional Leadership Vision') }}
                    </h6>

                    <div class="row mb-3">
                        <div class="col-md-3 mb-2 mb-md-0">
                            <label class="font-weight-semibold text-dark font-size-sm" for="leadership_tag">{{ __('Section Tag') }}:</label>
                            <input name="leadership_tag" value="{{ old('leadership_tag', $settings['leadership_tag'] ?? 'Leadership Vision') }}" type="text" class="form-control form-control-sm" id="leadership_tag">
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <label class="font-weight-semibold text-dark font-size-sm" for="leadership_title">{{ __('Section Heading') }}:</label>
                            <input name="leadership_title" value="{{ old('leadership_title', $settings['leadership_title'] ?? 'Guided by Educational Pioneers') }}" type="text" class="form-control form-control-sm" id="leadership_title">
                        </div>
                        <div class="col-md-5">
                            <label class="font-weight-semibold text-dark font-size-sm" for="leadership_subtitle">{{ __('Section Subtitle') }}:</label>
                            <input name="leadership_subtitle" value="{{ old('leadership_subtitle', $settings['leadership_subtitle'] ?? '') }}" type="text" class="form-control form-control-sm" placeholder="Leave blank for default school message" id="leadership_subtitle">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark" for="principal_name">{{ __('Principal Name') }}:</label>
                                    <input name="principal_name" value="{{ old('principal_name', $settings['principal_name'] ?? '') }}" type="text" class="form-control form-control-sm" placeholder="e.g. Principal" id="principal_name">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark font-size-xs" for="principal_title">{{ __('Principal Title') }}:</label>
                                    <input name="principal_title" value="{{ old('principal_title', $settings['principal_title'] ?? 'Principal & Academic Head') }}" type="text" class="form-control form-control-sm" id="principal_title">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark font-size-xs" for="principal_badge">{{ __('Department Badge') }}:</label>
                                    <input name="principal_badge" value="{{ old('principal_badge', $settings['principal_badge'] ?? 'Academic Administration') }}" type="text" class="form-control form-control-sm" id="principal_badge">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark font-size-xs">{{ __('Vision Quote') }}:</label>
                                    <textarea name="principal_quote" rows="2" class="form-control form-control-sm">{{ old('principal_quote', $settings['principal_quote'] ?? 'Our institution stands as a beacon of academic excellence and holistic student formation. Our mission is to inspire critical thinking, foster ethical leadership, and equip scholars with 21st-century competencies.') }}</textarea>
                                </div>
                                <div class="form-group mb-1">
                                    <input name="principal_image" value="{{ old('principal_image', $settings['principal_image'] ?? 'landing_assets/images/principal.jpg') }}" type="text" class="form-control form-control-sm">
                                </div>
                                <input name="principal_image_file" type="file" accept="image/*" class="form-control-file font-size-xs">
                            </div>
                        </div>

                        <div class="col-md-4 mb-3 mb-md-0">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark" for="director_name">{{ __('Executive Director Name') }}:</label>
                                    <input name="director_name" value="{{ old('director_name', $settings['director_name'] ?? '') }}" type="text" class="form-control form-control-sm" placeholder="e.g. Academic Director" id="director_name">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark font-size-xs" for="director_title">{{ __('Director Title') }}:</label>
                                    <input name="director_title" value="{{ old('director_title', $settings['director_title'] ?? 'Director of Academics & Curriculum') }}" type="text" class="form-control form-control-sm" id="director_title">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark font-size-xs" for="director_badge">{{ __('Department Badge') }}:</label>
                                    <input name="director_badge" value="{{ old('director_badge', $settings['director_badge'] ?? 'Curriculum Directorate') }}" type="text" class="form-control form-control-sm" id="director_badge">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark font-size-xs">{{ __('Vision Quote') }}:</label>
                                    <textarea name="director_quote" rows="2" class="form-control form-control-sm">{{ old('director_quote', $settings['director_quote'] ?? 'Our forward-thinking curriculum integrates rigorous STEM inquiry, modern robotics laboratories, and rich co-curricular engagement, ensuring every student discovers their potential and leads with integrity.') }}</textarea>
                                </div>
                                <div class="form-group mb-1">
                                    <input name="director_image" value="{{ old('director_image', $settings['director_image'] ?? 'landing_assets/images/director.jpg') }}" type="text" class="form-control form-control-sm">
                                </div>
                                <input name="director_image_file" type="file" accept="image/*" class="form-control-file font-size-xs">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold text-dark" for="vice_principal_name">{{ __('Vice Principal Name') }}:</label>
                                    <input name="vice_principal_name" value="{{ old('vice_principal_name', $settings['vice_principal_name'] ?? '') }}" type="text" class="form-control form-control-sm" placeholder="e.g. Vice Principal" id="vice_principal_name">
                                </div>
                                <div class="form-group mb-0">
                                    <label class="font-weight-semibold text-dark font-size-xs" for="vice_principal_title">{{ __('Vice Principal Title') }}:</label>
                                    <input name="vice_principal_title" value="{{ old('vice_principal_title', $settings['vice_principal_title'] ?? 'Vice Principal (Student Welfare)') }}" type="text" class="form-control form-control-sm" id="vice_principal_title">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 8: Recent Events Strip --}}
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="font-weight-bold text-dark mb-3" style="font-size: 1rem;">
                        <i class="icon-calendar mr-1 text-warning"></i> {{ __('Recent Events Strip') }}
                    </h6>
                    <div class="row">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <label class="font-weight-semibold text-dark font-size-sm" for="events_tag">{{ __('Section Tag') }}:</label>
                            <input name="events_tag" value="{{ old('events_tag', $settings['events_tag'] ?? 'Campus Life') }}" type="text" class="form-control form-control-sm" id="events_tag">
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <label class="font-weight-semibold text-dark font-size-sm" for="events_title">{{ __('Section Heading') }}:</label>
                            <input name="events_title" value="{{ old('events_title', $settings['events_title'] ?? 'Recent Happenings & Events') }}" type="text" class="form-control form-control-sm" id="events_title">
                        </div>
                        <div class="col-md-4">
                            <label class="font-weight-semibold text-dark font-size-sm" for="events_cta_text">{{ __('View All Button Label') }}:</label>
                            <input name="events_cta_text" value="{{ old('events_cta_text', $settings['events_cta_text'] ?? 'View all gallery events') }}" type="text" class="form-control form-control-sm" id="events_cta_text">
                        </div>
                    </div>
                </div>

                {{-- Section 9: Campus Contacts, Hours & Footer --}}
                <div class="mb-4">
                    <h6 class="font-weight-bold text-dark mb-3" style="font-size: 1rem;">
                        <i class="icon-phone mr-1 text-primary"></i> {{ __('Campus Address, Communications & Footer') }}
                    </h6>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark" for="address">{{ __('Campus Address') }}:</label>
                        <div class="col-lg-9">
                            <input name="address" value="{{ old('address', $settings['address'] ?? 'Ward No. 3, Main Highway Corridor, Itahari-5, Sunsari, Koshi Province, Nepal') }}" type="text" class="form-control" required id="address">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('Telephone & WhatsApp') }}:</label>
                        <div class="col-lg-5 mb-2 mb-lg-0">
                            <input name="phone" value="{{ old('phone', $settings['phone'] ?? '+977-25-560000') }}" type="text" class="form-control" required>
                        </div>
                        <div class="col-lg-4">
                            <input name="landing_whatsapp" value="{{ old('landing_whatsapp', $settings['landing_whatsapp'] ?? '+977-9800000000') }}" type="text" class="form-control" placeholder="WhatsApp number">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark" for="system_email">{{ __('Official Email') }}:</label>
                        <div class="col-lg-9">
                            <input name="system_email" value="{{ old('system_email', $settings['system_email'] ?? 'info@mmp.edu.np') }}" type="email" class="form-control" required id="system_email">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark">{{ __('Campus Hours') }}:</label>
                        <div class="col-lg-3 mb-2 mb-lg-0">
                            <input name="landing_hours_sun_thu" value="{{ old('landing_hours_sun_thu', $settings['landing_hours_sun_thu'] ?? 'Sunday – Thursday: 9:00 AM – 4:00 PM') }}" type="text" class="form-control form-control-sm">
                        </div>
                        <div class="col-lg-3 mb-2 mb-lg-0">
                            <input name="landing_hours_fri" value="{{ old('landing_hours_fri', $settings['landing_hours_fri'] ?? 'Friday: 9:00 AM – 1:30 PM') }}" type="text" class="form-control form-control-sm">
                        </div>
                        <div class="col-lg-3">
                            <input name="landing_hours_sat" value="{{ old('landing_hours_sat', $settings['landing_hours_sat'] ?? 'Saturday: Closed') }}" type="text" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="form-group row mb-0">
                        <label class="col-lg-3 col-form-label font-weight-semibold text-dark" for="landing_footer_bio">{{ __('Footer Bio Description') }}:</label>
                        <div class="col-lg-9">
                            <textarea name="landing_footer_bio" rows="2" class="form-control" placeholder="Leave blank for default school bio" id="landing_footer_bio">{{ old('landing_footer_bio', $settings['landing_footer_bio'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="text-right border-top pt-3">
                    <button type="submit" class="btn text-white px-4 font-weight-semibold shadow-sm" style="background: #1A3D63; border-color: #1A3D63; border-radius: 8px;">
                        <i class="icon-checkmark mr-1"></i> {{ __('Save Landing Page Settings') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection
