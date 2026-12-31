<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (function () {
            var isStandalone = (window.matchMedia && (
                window.matchMedia('(display-mode: standalone)').matches ||
                window.matchMedia('(display-mode: fullscreen)').matches ||
                window.matchMedia('(display-mode: minimal-ui)').matches
            )) || window.navigator.standalone === true || window.location.search.indexOf('pwa=1') !== -1;
            if (isStandalone) {
                document.documentElement.style.display = 'none';
                window.location.replace(@json(auth()->check() ? route('dashboard') : route('login')));
            }
        })();
    </script>
    <title>@yield('title', 'Manmohan Memorial Polytechnic - Official Campus Portal')</title>
    <meta name="description" content="@yield('meta_description', 'Manmohan Memorial Polytechnic (Budhiganga-4, Morang) — Best Technical College in Koshi Province, CTEVT-affiliated constituent college of Manmohan Technical University (MTU).')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'Manmohan Memorial Polytechnic - Official Campus Portal')">
    <meta property="og:description" content="@yield('meta_description', 'Manmohan Memorial Polytechnic (Budhiganga-4, Morang) — Best Technical College in Koshi Province, CTEVT-affiliated constituent college of Manmohan Technical University (MTU).')">
    <meta property="og:image" content="{{ !empty($settings['landing_logo']) ? Qs::versionedAsset($settings['landing_logo']) : asset('landing_assets/uploads/mmp_brand_logo.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0A1931">

    <!-- Favicon & PWA -->
    <link rel="icon" type="image/png" href="{{ !empty($settings['landing_favicon']) ? Qs::versionedAsset($settings['landing_favicon']) : Qs::getSiteFavicon() }}">
    <link rel="shortcut icon" href="{{ !empty($settings['landing_favicon']) ? Qs::versionedAsset($settings['landing_favicon']) : Qs::getSiteFavicon() }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ Qs::versionedAsset('global_assets/images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ Qs::versionedAsset('assets/images/icons/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">

    <!-- Institutional Stylesheet & Lucide Icons -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/lucide/font/lucide.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/lucide-icons.css') }}?v={{ @filemtime(public_path('assets/css/lucide-icons.css')) }}">
    <link rel="stylesheet" href="{{ asset('landing_assets/css/style.css') }}?v={{ @filemtime(public_path('landing_assets/css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/ux-polish.css') }}?v={{ @filemtime(public_path('assets/css/ux-polish.css')) }}">
    @yield('extra_css')
</head>
<body>

    <!-- Institutional Navigation Header -->
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('landing.home') }}" class="brand-block">
                <img src="{{ Qs::getSchoolLogo($settings['landing_logo'] ?? 'landing_assets/uploads/mmp_brand_logo.png') }}" alt="{{ $settings['system_name'] ?? 'Manmohan Memorial Polytechnic' }} Crest" class="brand-crest">
                <div class="brand-text-block">
                    <div class="brand-title">{{ $settings['system_name'] ?? 'Manmohan Memorial Polytechnic' }}</div>
                    <span class="brand-subtitle">Estd. {{ !empty($settings['established_year']) ? $settings['established_year'] : '2065 B.S.' }} • {{ !empty($settings['landing_location_tag']) ? $settings['landing_location_tag'] : 'Budhiganga-4, Morang, Koshi Province' }}</span>
                </div>
            </a>

            <nav>
                <ul class="main-nav-list">
                    <li>
                        <a href="{{ route('landing.home') }}" class="main-nav-link {{ request()->routeIs('landing.home') ? 'active' : '' }}">
                            <x-icon name="home" size="16" />
                            <span>Home</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('landing.about') }}" class="main-nav-link {{ request()->routeIs('landing.about') ? 'active' : '' }}">
                            <x-icon name="info" size="16" />
                            <span>About Us</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('landing.events') }}" class="main-nav-link {{ request()->routeIs('landing.events') ? 'active' : '' }}">
                            <x-icon name="calendar" size="16" />
                            <span>Events & Life</span>
                        </a>
                    </li>
                    @if(($settings['entrance_results_visible'] ?? '0') === '1')
                    <li>
                        <a href="{{ route('admissions.results') }}" class="main-nav-link {{ request()->routeIs('admissions.results*') ? 'active' : '' }}">
                            <x-icon name="clipboard-check" size="16" />
                            <span>Entrance Results</span>
                        </a>
                    </li>
                    @endif
                    <li>
                        <a href="{{ route('landing.contact') }}" class="main-nav-link {{ request()->routeIs('landing.contact') ? 'active' : '' }}">
                            <x-icon name="mail" size="16" />
                            <span>Contact</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Dynamic Page Content -->
    @yield('content')

    <!-- Institutional Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <div class="footer-brand">
                        <img src="{{ Qs::getSchoolLogo($settings['landing_logo'] ?? 'landing_assets/uploads/mmp_brand_logo.png') }}" alt="{{ $settings['system_name'] ?? 'Manmohan Memorial Polytechnic' }} Logo" loading="lazy" decoding="async">
                        <h2>{{ $settings['system_name'] ?? 'Manmohan Memorial Polytechnic' }}</h2>
                    </div>
                    <p class="footer-p prose-constrained-sm">{{ !empty($settings['landing_footer_bio']) ? $settings['landing_footer_bio'] : 'Manmohan Memorial Polytechnic (Budhiganga-4, Morang) — Best Technical College in Koshi Province, CTEVT-affiliated constituent college of Manmohan Technical University (MTU).' }}</p>
                </div>

                <div>
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="{{ route('landing.home') }}">Home Page</a></li>
                        <li><a href="{{ route('landing.about') }}">About Institution</a></li>
                        <li><a href="{{ route('landing.events') }}">Events & Gallery</a></li>
                        @if(($settings['entrance_results_visible'] ?? '0') === '1')
                            <li><a href="{{ route('admissions.results') }}">Entrance Exam Results</a></li>
                        @endif
                        <li><a href="{{ route('landing.contact') }}">Admissions &amp; Programs</a></li>
                        @guest
                            <li><a href="{{ route('login') }}">Faculty &amp; Student Portal</a></li>
                        @else
                            <li><a href="{{ route('dashboard') }}">Control Dashboard</a></li>
                        @endguest
                    </ul>
                </div>

                <div>
                    <h3>Contact Information</h3>
                    <p class="footer-p">{{ !empty($settings['address']) ? $settings['address'] : 'Budhiganga-4, Hathimuda, Morang, Koshi Province, Nepal' }}</p>
                    <p class="footer-p">Phone: {{ !empty($settings['phone']) ? $settings['phone'] : '+977 21 590696 / 590697' }}<br>WhatsApp: {{ !empty($settings['landing_whatsapp']) ? $settings['landing_whatsapp'] : '+977 21 590696' }}</p>
                    <p class="footer-p">Email: {{ !empty($settings['system_email']) ? $settings['system_email'] : 'info@mmp.edu.np' }}</p>
                </div>

                <div>
                    <h3>Campus Hours</h3>
                    <p class="footer-p">{{ !empty($settings['landing_hours_sun_thu']) ? $settings['landing_hours_sun_thu'] : 'Sun - Thu: 7:00 AM - 4:00 PM' }}</p>
                    <p class="footer-p">{{ !empty($settings['landing_hours_fri']) ? $settings['landing_hours_fri'] : 'Fri: 7:00 AM - 1:00 PM' }}</p>
                    <p class="footer-p" style="color: #ef4444;">{{ !empty($settings['landing_hours_sat']) ? $settings['landing_hours_sat'] : 'Sat: Closed' }}</p>
                </div>
            </div>

            <div class="footer-bottom">
                <div>
                    &copy; {{ date('Y') }} {{ $settings['system_name'] ?? 'Manmohan Memorial Polytechnic' }}. All Rights Reserved.
                    <span class="d-inline-flex align-items-center" style="display: inline-flex; align-items: center; gap: 6px; margin-left: 10px; opacity: 0.9;">
                        <span>&bull; Powered by</span>
                        <img src="{{ asset('assets/images/brand/sovryx-icon.png') }}" alt="Sovryx Tech" loading="lazy" decoding="async" width="18" height="18" style="height: 18px; width: 18px; object-fit: contain; background: #ffffff; border-radius: 4px; padding: 1px 2px;">
                        <a href="https://www.sovryxtech.com.np/" target="_blank" rel="noopener noreferrer" style="color: inherit; text-decoration: underline;"><strong>Sovryx Tech</strong></a>
                    </span>
                </div>
                <div>
                    @auth
                        <a href="{{ route('dashboard') }}" class="footer-portal-btn footer-portal-btn-auth">
                            <x-icon name="layout-dashboard" size="15" />
                            <span>Open Control Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="footer-portal-btn">
                            <x-icon name="lock" size="15" />
                            <span>Faculty &amp; Student ERP Portal</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </footer>

    <!-- Mobile Bottom Navigation Bar -->
    <nav class="mobile-bottom-dock" aria-label="Mobile navigation">
        <ul class="dock-items">
            <li class="dock-item"><a href="{{ route('landing.home') }}" class="{{ request()->routeIs('landing.home') ? 'active' : '' }}">
                <x-icon name="home" size="20" />
                <span>Home</span>
            </a></li>
            <li class="dock-item"><a href="{{ route('landing.about') }}" class="{{ request()->routeIs('landing.about') ? 'active' : '' }}">
                <x-icon name="info" size="20" />
                <span>About</span>
            </a></li>
            <li class="dock-item"><a href="{{ route('landing.events') }}" class="{{ request()->routeIs('landing.events') ? 'active' : '' }}">
                <x-icon name="calendar" size="20" />
                <span>Events</span>
            </a></li>
            @if(($settings['entrance_results_visible'] ?? '0') === '1')
            <li class="dock-item"><a href="{{ route('admissions.results') }}" class="{{ request()->routeIs('admissions.results*') ? 'active' : '' }}">
                <x-icon name="clipboard-check" size="20" />
                <span>Results</span>
            </a></li>
            @endif
            <li class="dock-item"><a href="{{ route('landing.contact') }}" class="{{ request()->routeIs('landing.contact') ? 'active' : '' }}">
                <x-icon name="mail" size="20" />
                <span>Contact</span>
            </a></li>
        </ul>
    </nav>

    <!-- Global Modal Handlers -->
    <div id="modalBackdrop" class="modal-backdrop" onclick="closeModal()"></div>
    <div id="modalWindow" class="modal-window">
        <div id="modalBody" class="modal-body"></div>
    </div>

    <script src="{{ asset('assets/js/ux-helpers.js') }}?v={{ @filemtime(public_path('assets/js/ux-helpers.js')) }}" defer></script>
    <script src="{{ asset('landing_assets/js/main.js') }}"></script>
    @stack('scripts')
</body>
</html>
