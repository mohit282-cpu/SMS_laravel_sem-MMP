<!-- Main navbar -->
<div class="navbar navbar-expand-md navbar-dark sms-auth-navbar py-2 px-3" style="background: #0A1931; border-bottom: 1px solid rgba(179, 207, 229, 0.16);">
    <div class="mr-auto mr-md-4 d-flex align-items-center" style="min-width: 0;">
        <a href="{{ route('dashboard') }}" class="d-inline-flex align-items-center text-decoration-none" style="gap: 0.6rem; min-width: 0;">
            <img src="{{ Qs::getSchoolLogo() }}"
                 alt=""
                 width="28" height="28"
                 class="flex-shrink-0"
                 style="width: 28px; height: 28px; object-fit: contain; background: #ffffff; border-radius: 4px; padding: 2px;">
            <span class="font-weight-semibold text-white mb-0 app-brand-title">{{ Qs::getSystemName() }}</span>
        </a>
    </div>

    <div class="d-md-none flex-shrink-0">
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbar-mobile" aria-label="Toggle navigation" style="min-width: 44px; min-height: 44px;">
            <i class="icon-more2 text-white"></i>
        </button>
    </div>

    <div class="collapse navbar-collapse" id="navbar-mobile">
        <ul class="navbar-nav ml-auto align-items-md-center">
            {{-- Language Switcher Pill --}}
            <li class="nav-item dropdown mr-md-2">
                <a href="#" class="navbar-nav-link dropdown-toggle d-flex align-items-center" data-toggle="dropdown">
                    <i class="icon-earth mr-1"></i>
                    <span>{{ app()->getLocale() == 'ne' ? 'नेपाली' : 'English' }}</span>
                </a>
                <div class="dropdown-menu dropdown-menu-right language-switcher-dropdown">
                    <a href="{{ route('set_locale', 'ne') }}" class="dropdown-item {{ app()->getLocale() == 'ne' ? 'active' : '' }}">
                        <i class="icon-check {{ app()->getLocale() == 'ne' ? '' : 'invisible' }}"></i> नेपाली (Nepali)
                    </a>
                    <a href="{{ route('set_locale', 'en') }}" class="dropdown-item {{ app()->getLocale() == 'en' ? 'active' : '' }}">
                        <i class="icon-check {{ app()->getLocale() == 'en' ? '' : 'invisible' }}"></i> English
                    </a>
                </div>
            </li>

            <li class="nav-item sms-hide-in-pwa">
                <a href="{{ route('home') }}" class="navbar-nav-link d-flex align-items-center">
                    <i class="icon-home2 mr-1"></i>
                    <span>{{ __('Portal Home') }}</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('login') }}" class="navbar-nav-link d-flex align-items-center active font-weight-semibold">
                    <i class="icon-user-lock mr-1" aria-hidden="true"></i>
                    <span>{{ __('Sign In') }}</span>
                </a>
            </li>
        </ul>
    </div>
</div>
<script>
    (function () {
        var isPwa = (window.matchMedia && (
            window.matchMedia('(display-mode: standalone)').matches ||
            window.matchMedia('(display-mode: fullscreen)').matches ||
            window.matchMedia('(display-mode: minimal-ui)').matches
        )) || window.navigator.standalone === true || window.location.search.indexOf('pwa=1') !== -1;
        if (isPwa) {
            document.querySelectorAll('.sms-hide-in-pwa').forEach(function (el) {
                el.style.display = 'none';
            });
        }
    })();
</script>
<!-- /main navbar -->
