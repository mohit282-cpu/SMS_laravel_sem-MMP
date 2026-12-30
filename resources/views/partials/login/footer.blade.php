<footer class="py-3 px-3" style="background: #0A1931; border-top: 1px solid rgba(179, 207, 229, 0.16);">
    <div class="d-flex flex-column flex-md-row align-items-center justify-content-between text-center text-md-left" style="gap: 0.5rem;">
        <span class="font-size-xs" style="color: #B3CFE5;">
            &copy; {{ date('Y') }} <strong class="text-white">{{ Qs::getSystemName() }}</strong> &bull; {{ __('Powered by') }} <a href="https://www.sovryxtech.com.np/" target="_blank" rel="noopener noreferrer" class="text-white font-weight-semibold">Sovryx Tech Pvt. Ltd.</a>
        </span>

        <div class="d-flex align-items-center justify-content-center flex-wrap" style="gap: 1rem;">
            <a href="{{ route('privacy_policy') }}" class="font-size-xs d-inline-flex align-items-center" style="color: #D6E3EE; min-height: 32px;" target="_blank">
                <i class="icon-lifebuoy mr-1"></i> {{ __('Privacy Policy') }}
            </a>
            <a href="{{ route('terms_of_use') }}" class="font-size-xs d-inline-flex align-items-center" style="color: #D6E3EE; min-height: 32px;" target="_blank">
                <i class="icon-file-text2 mr-1"></i> {{ __('Terms of Use') }}
            </a>
        </div>
    </div>
</footer>

{{-- PWA Scripts and Configuration --}}
<script>
    window.PWA_SW_PATH = "{{ route('pwa.sw') }}";
    window.PWA_USER_ID = null;
    window.PWA_ICON_PATH = "{{ Qs::versionedAsset('assets/images/icons/icon-192x192.png') }}";
    window.PWA_APP_NAME = "{{ Qs::getSystemName() }}";
    window.PWA_I18N_UPDATE = "{{ __('A new version of the school portal is ready.') }}";
    window.PWA_I18N_UPDATE_BTN = "{{ __('Update Now') }}";
    window.PWA_I18N_INSTALL_DESC = "{{ __('Install college portal for quick and reliable access') }}";
    window.PWA_I18N_INSTALL_BTN = "{{ __('Install App') }}";
    window.PWA_I18N_ONLINE = "{{ __('Connection Restored') }}";
    window.PWA_I18N_OFFLINE = "{{ __('Offline Mode - Live actions require connection') }}";
</script>
<script src="{{ asset('assets/js/pwa.js') }}"></script>
