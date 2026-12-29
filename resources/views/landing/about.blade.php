@extends('layouts.landing')

@php
    $schoolName = !empty($settings['system_name']) ? $settings['system_name'] : 'Manmohan Memorial Polytechnic';
    $estYear = !empty($settings['established_year']) ? $settings['established_year'] : '2065 B.S.';
    $statStudents = !empty($settings['stat_students']) ? $settings['stat_students'] : '600+';
    $pamphletUrl = !empty($settings['pamphlet_image'])
        ? (str_starts_with($settings['pamphlet_image'], 'http') ? $settings['pamphlet_image'] : (file_exists(public_path($settings['pamphlet_image'])) ? asset($settings['pamphlet_image']) : asset('landing_assets/images/school_pamphlet.jpg')))
        : asset('landing_assets/images/school_pamphlet.jpg');
@endphp

@section('title', 'About Us - ' . $schoolName)
@section('meta_description', 'Learn about ' . $schoolName . '\'s legacy of academic excellence, leadership development, and character discipline in Koshi Province, Nepal.')

@section('content')
    <!-- Page Banner Hero with School Pamphlet Background Image -->
    <section class="hero-section">
        <div class="hero-video-bg" style="background-image: url('{{ $pamphletUrl }}'); background-size: cover; background-position: center; opacity: 0.65;"></div>
        <div class="hero-overlay" style="background: linear-gradient(180deg, rgba(11, 30, 56, 0.82) 0%, rgba(11, 30, 56, 0.65) 50%, rgba(11, 30, 56, 0.9) 100%);"></div>
        <div class="container">
            <div class="hero-content">
                <div class="hero-badge-pill">
                    CTEVT Constituent Technical College &bull; MTU
                </div>
                <h1 class="hero-h1" style="font-size: 2.85rem;">
                    About {{ $schoolName }}
                </h1>
                <p class="hero-body-text prose-constrained" style="font-size: 1.15rem; margin-bottom: 2rem;">
                    Developing skilled engineering technicians and diploma graduates through practice-school workshops, CTEVT curricula, and industrial training in Koshi Province, Nepal.
                </p>
                <div class="hero-cta-group">
                    <button type="button" onclick="openPamphletModal()" class="btn btn-gold">
                        <x-icon name="image" size="16" /> View official campus prospectus
                    </button>
                    <a href="{{ route('landing.contact') }}" class="btn btn-primary">
                        Admissions &amp; programs inquiry
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Institutional Background & Heritage -->
    <section class="section">
        <div class="container">
            <div style="align-items: center;" class="admin-dashboard-grid">
                <div class="scroll-anim" data-anim="left">
                    <span class="section-tag">Established {{ $estYear }}</span>
                    <h2 class="section-h2">A Legacy of Technical &amp; Engineering Education</h2>
                    <p style="font-size: 1.05rem; color: var(--text-body); line-height: 1.7; margin-bottom: 1.25rem; max-width: 68ch; text-wrap: pretty;">
                        Founded in {{ $estYear }}, {{ $schoolName }} is a premier constituent technical college of Manmohan Technical University (MTU) located in Budhiganga-4, Hathimuda, Morang, Koshi Province.
                    </p>
                    <p style="font-size: 1rem; color: var(--text-body); line-height: 1.7; margin-bottom: 1.75rem; max-width: 68ch; text-wrap: pretty;">
                        Affiliated with the Council for Technical Education and Vocational Training (CTEVT), Nepal, our campus trains {{ $statStudents }} diploma scholars across 3-year / 6-semester engineering programs in Information Technology, Civil, Electrical, Mechanical, and Electronics Engineering, alongside On-the-Job Training (OJT) and skill development programs.
                    </p>

                    <div class="admin-grid-2col">
                        <div style="background-color: #EAF0F5; padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle);">
                            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--primary-navy);">CTEVT Affiliated</h3>
                            <p style="font-size: 0.875rem; color: var(--text-body); margin-bottom: 0; text-wrap: pretty;">Government-recognized 3-year / 6-semester Diploma in Engineering programs with continuous assessment.</p>
                        </div>
                        <div style="background-color: #EAF0F5; padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle);">
                            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--primary-navy);">MTU Constituent College</h3>
                            <p style="font-size: 0.875rem; color: var(--text-body); margin-bottom: 0; text-wrap: pretty;">Practice-school laboratories, industrial workshops, and Morang-Sunsari corridor OJT placements.</p>
                        </div>
                    </div>
                </div>

                <div class="scroll-anim" data-anim="right">
                    <img src="{{ asset('landing_assets/uploads/mmp_dept_civil.jpg') }}" alt="{{ $schoolName }} Engineering Workshops &amp; Labs" loading="lazy" decoding="async" style="border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); border: 1px solid var(--border-subtle); width: 100%; aspect-ratio: 16 / 10; object-fit: cover;">
                </div>
            </div>
        </div>
    </section>

    <!-- Vision, Mission & Core Values Grid -->
    <section class="section section-alt">
        <div class="container">
            <div class="section-header">
                <h2 class="section-h2">Vision, Mission &amp; Core Values</h2>
            </div>

            <div class="streams-grid streams-grid-3">
                <div class="stream-card scroll-anim" data-anim="left">
                    <div class="stream-card-body">
                        <div class="stream-icon">
                            <x-icon name="eye" size="22" />
                        </div>
                        <h3>Our Vision</h3>
                        <p style="margin-bottom: 0; text-wrap: pretty;">To be Nepal's benchmark polytechnic institute producing competent, ethical, and self-reliant engineering technicians for national and global industry.</p>
                    </div>
                </div>

                <div class="stream-card scroll-anim" data-anim="up">
                    <div class="stream-card-body">
                        <div class="stream-icon">
                            <x-icon name="file-text" size="22" />
                        </div>
                        <h3>Our Mission</h3>
                        <p style="margin-bottom: 0; text-wrap: pretty;">To deliver CTEVT-affiliated semester-system technical education integrating rigorous engineering theory, hands-on workshops, and industrial OJT.</p>
                    </div>
                </div>

                <div class="stream-card scroll-anim" data-anim="right">
                    <div class="stream-card-body">
                        <div class="stream-icon">
                            <x-icon name="shield-check" size="22" />
                        </div>
                        <h3>Core Values</h3>
                        <p style="margin-bottom: 0; text-wrap: pretty;">Technical Competency, Integrity, Industrial Safety, Inclusive Scholarships, and Lifelong Innovation.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Executive Leadership Profiles -->
    <section class="section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-h2">Academic Leadership Team</h2>
            </div>

            <div class="leadership-grid">
                <div class="leader-card scroll-anim" data-anim="left">
                    <div class="leader-quote">
                        "Education is not merely the transmission of information; it is the ignition of character and purpose. We ensure every student gains the confidence to lead in an interconnected world."
                    </div>
                    <div class="leader-meta">
                        @php
                            $principalImgPath = !empty($settings['principal_image']) ? $settings['principal_image'] : 'landing_assets/uploads/mmp_principal.jpg';
                            $principalImgSrc = str_starts_with($principalImgPath, 'http') ? $principalImgPath : (file_exists(public_path($principalImgPath)) ? asset($principalImgPath) : asset('landing_assets/uploads/mmp_principal.jpg'));
                        @endphp
                        <img src="{{ $principalImgSrc }}" alt="{{ !empty($settings['principal_name']) ? $settings['principal_name'] : 'Er. Sudip Adhikary' }}" class="leader-avatar" loading="lazy" decoding="async">
                        <div>
                            <h3>{{ !empty($settings['principal_name']) ? $settings['principal_name'] : 'Er. Sudip Adhikary' }}</h3>
                            <p>{{ !empty($settings['principal_title']) ? $settings['principal_title'] : 'Principal, Manmohan Memorial Polytechnic' }}</p>
                        </div>
                    </div>
                </div>

                <div class="leader-card scroll-anim" data-anim="right">
                    <div class="leader-quote">
                        "We continuously upgrade our laboratory infrastructure, teacher training frameworks, and digital learning assets to provide scholars with exceptional academic opportunities."
                    </div>
                    <div class="leader-meta">
                        @php
                            $directorImgPath = !empty($settings['director_image']) ? $settings['director_image'] : 'landing_assets/uploads/mmp_president.jpg';
                            $directorImgSrc = str_starts_with($directorImgPath, 'http') ? $directorImgPath : (file_exists(public_path($directorImgPath)) ? asset($directorImgPath) : asset('landing_assets/uploads/mmp_president.jpg'));
                        @endphp
                        <img src="{{ $directorImgSrc }}" alt="{{ !empty($settings['director_name']) ? $settings['director_name'] : 'Mr. Ishwor Pokharel' }}" class="leader-avatar" loading="lazy" decoding="async">
                        <div>
                            <h3>{{ !empty($settings['director_name']) ? $settings['director_name'] : 'Mr. Ishwor Pokharel' }}</h3>
                            <p>{{ !empty($settings['director_title']) ? $settings['director_title'] : 'President, Manmohan Memorial Polytechnic' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Campus Prospectus Lightbox Modal -->
    <div id="pamphletBackdrop" class="modal-backdrop" onclick="closePamphletModal()"></div>
    <div id="pamphletModal" class="modal-window" role="dialog" aria-modal="true" aria-labelledby="pamphletModalTitle" style="max-width: 860px; max-height: 90vh; overflow-y: auto; text-align: center;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; gap: 1rem;">
            <h3 id="pamphletModalTitle" style="font-size: 1.2rem; font-weight: 800; color: var(--primary-navy); margin: 0; text-align: left;">{{ $schoolName }} — Official Prospectus</h3>
            <button type="button" onclick="closePamphletModal()" aria-label="Close modal" style="background: none; border: none; font-size: 1.5rem; line-height: 1; cursor: pointer; color: var(--text-muted); padding: 0.25rem 0.5rem;">&times;</button>
        </div>
        <img src="{{ $pamphletUrl }}" alt="Official Campus Prospectus" loading="lazy" decoding="async" style="width: 100%; height: auto; border-radius: var(--radius-md); box-shadow: var(--shadow-lg);">
    </div>
@endsection

@push('scripts')
<script>
    function openPamphletModal() {
        document.getElementById('pamphletBackdrop').classList.add('active');
        document.getElementById('pamphletModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function closePamphletModal() {
        document.getElementById('pamphletBackdrop').classList.remove('active');
        document.getElementById('pamphletModal').classList.remove('active');
        document.body.style.overflow = '';
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closePamphletModal();
        }
    });
</script>
@endpush
