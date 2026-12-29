@extends('layouts.landing')

@section('title', 'Campus Life & Events Gallery - ' . ($settings['system_name'] ?? 'Manmohan Memorial Polytechnic'))
@section('meta_description', 'Explore vibrant campus events, technical workshops, sports meets, and cultural functions at Manmohan Memorial Polytechnic.')

@section('extra_css')
<style>
    .search-bar-wrap {
        max-width: 600px;
        margin: 0 auto 3rem auto;
        position: relative;
    }
    .search-bar-input {
        width: 100%;
        padding: 0.85rem 1.25rem 0.85rem 2.85rem;
        border-radius: var(--radius-full);
        border: 1px solid var(--border-subtle);
        box-shadow: var(--shadow-sm);
        font-size: 1rem;
        outline: none;
        transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
    }
    .search-bar-input:focus {
        border-color: #4A7FA7;
        box-shadow: 0 0 0 3px rgba(74, 127, 167, 0.25);
    }
    .modal-gallery-grid {
        display: flex;
        gap: 0.5rem;
        overflow-x: auto;
        padding-bottom: 0.5rem;
        margin-bottom: 0.85rem;
    }
    .modal-gallery-thumb {
        width: 72px;
        height: 52px;
        object-fit: cover;
        border-radius: 6px;
        cursor: pointer;
        opacity: 0.65;
        border: 2px solid transparent;
        transition: opacity 90ms ease-out, border-color 90ms ease-out;
        flex-shrink: 0;
    }
    .modal-gallery-thumb:hover, .modal-gallery-thumb.active {
        opacity: 1;
        border-color: var(--accent-blue);
    }
</style>
@endsection

@section('content')
    <!-- Page Header Hero Banner with Campus Event Background Image (Exact School-Demo) -->
    <section class="hero-section">
        <div class="hero-video-bg" style="background-image: url('{{ asset('landing_assets/images/events/science_fair.jpg') }}'); background-size: cover; background-position: center; opacity: 0.65;"></div>
        <div class="hero-overlay" style="background: linear-gradient(180deg, rgba(11, 30, 56, 0.85) 0%, rgba(11, 30, 56, 0.7) 50%, rgba(11, 30, 56, 0.9) 100%);"></div>
        <div class="container">
            <div class="hero-content">
                <div class="hero-badge-pill">
                    Campus co-curricular &amp; event gallery
                </div>
                <h1 class="hero-h1" style="font-size: 2.85rem;">
                    Campus Life & Events Gallery
                </h1>
                <p class="hero-body-text prose-constrained" style="font-size: 1.15rem; margin-bottom: 0;">
                    A vibrant showcase of student talent, technical workshops, athletic championships, and campus life at {{ $settings['system_name'] ?? 'Manmohan Memorial Polytechnic' }}.
                </p>
            </div>
        </div>
    </section>

    <!-- Events Grid Section (Exact School-Demo) -->
    <main class="section">
        <div class="container">

            <!-- Live Keyword Search Bar -->
            <div class="search-bar-wrap">
                <input type="text" id="eventSearchInput" class="search-bar-input" placeholder="Search event by name, keyword, or category (e.g. Science Fair, Sports)…">
                <span style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); pointer-events: none; display: inline-flex;"><x-icon name="search" size="18" /></span>
            </div>

            <!-- Events Grid -->
            <h2 class="sr-only">Recent Campus Events</h2>
            <div class="events-grid">
                @foreach($events as $ev)
                    @php
                        $fallbackImg = 'landing_assets/images/events/annual_function.jpg';
                        $rawImgs = json_decode($ev->image_paths ?? '', true);
                        $imgs = is_array($rawImgs) ? array_values(array_filter($rawImgs)) : (!empty($ev->image_paths) ? [$ev->image_paths] : []);
                        $formattedImgs = [];
                        foreach ($imgs as $im) {
                            $relPath = strpos($im, 'assets/') === 0 ? ('landing_assets/' . substr($im, 7)) : ltrim($im, '/');
                            if (file_exists(public_path($relPath))) {
                                $formattedImgs[] = asset($relPath);
                            }
                        }
                        if (empty($formattedImgs)) {
                            $formattedImgs[] = asset($fallbackImg);
                        }
                        $imgCount = count($formattedImgs);
                        $firstImgUrl = $formattedImgs[0];
                        $categoryLabel = ucwords(str_replace('_', ' ', strtolower($ev->category ?: 'Campus Event')));
                        $eventData = [
                            'id' => $ev->id,
                            'title' => $ev->title,
                            'category' => $categoryLabel,
                            'event_date_bs' => $ev->event_date_bs,
                            'description' => $ev->description,
                            'image_paths' => json_encode($formattedImgs)
                        ];
                    @endphp
                    <div class="event-card event-card-item" data-category="{{ $ev->category }}" onclick='showEventDetails(@json($eventData))'>
                        <div class="event-img-wrap">
                            <span class="category-pill">{{ $categoryLabel }}</span>
                            @if($imgCount > 1)
                                <span class="multi-photo-badge"><x-icon name="camera" size="13" /> {{ $imgCount }} Photos</span>
                            @endif
                            <img src="{{ $firstImgUrl }}" alt="{{ $ev->title }}" loading="lazy" decoding="async" width="480" height="280" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div class="event-body">
                            <div class="event-date"><x-icon name="calendar" size="14" /> {{ $ev->event_date_bs }} B.S.</div>
                            <h3>{{ $ev->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($ev->description, 110, '...') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="eventsEmptyState" class="sms-empty-state" style="display: none; margin-top: 1.5rem;">
                <h3>No matching events found</h3>
                <p>Try a different keyword, or clear your search filter to browse all campus happenings and notices.</p>
                <button type="button" class="btn btn-outline btn-sm" onclick="const inp=document.getElementById('eventSearchInput'); if(inp){inp.value=''; inp.dispatchEvent(new Event('input')); inp.focus();}">Clear search</button>
            </div>

            @if(method_exists($events, 'links') && $events->hasPages())
                <div style="margin-top: 2.5rem; display: flex; justify-content: center;">
                    {{ $events->links() }}
                </div>
            @endif

            @php
                $sitalBase = public_path('landing_assets/sital00');
                $campusVideos = [];
                $campusPhotos = [];
                if (is_dir($sitalBase)) {
                    foreach (['banners', 'site-settings'] as $vDir) {
                        foreach (glob($sitalBase . DIRECTORY_SEPARATOR . $vDir . DIRECTORY_SEPARATOR . '*.mp4') ?: [] as $vf) {
                            $campusVideos[] = 'landing_assets/sital00/' . $vDir . '/' . basename($vf);
                        }
                    }
                    foreach (['departments', 'site-settings', 'notices', 'executives', 'staff'] as $pDir) {
                        foreach (glob($sitalBase . DIRECTORY_SEPARATOR . $pDir . DIRECTORY_SEPARATOR . '*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [] as $pf) {
                            $campusPhotos[] = [
                                'src' => 'landing_assets/sital00/' . $pDir . '/' . basename($pf),
                                'group' => ucfirst(str_replace('-', ' ', $pDir)),
                            ];
                        }
                    }
                }
            @endphp

            @if(!empty($campusVideos) || !empty($campusPhotos))
                <div style="margin-top: 4rem; padding-top: 3rem; border-top: 1px solid var(--border-subtle);">
                    <div class="section-header" style="margin-bottom: 2rem;">
                        <h2 class="section-h2">Campus Videos &amp; Photo Gallery</h2>
                        <p class="section-desc prose-constrained" style="text-wrap: pretty;">Official campus videos, department showcases, leadership portraits, and notice/event photographs.</p>
                    </div>

                    @if(!empty($campusVideos))
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
                            @foreach($campusVideos as $idx => $vid)
                                <div style="background: var(--surface-white); border: 1px solid var(--border-subtle); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-sm);">
                                    <video controls preload="metadata" style="width: 100%; max-height: 320px; background: #0b1e38; display: block;">
                                        <source src="{{ asset($vid) }}" type="video/mp4">
                                    </video>
                                    <div style="padding: 0.9rem 1.1rem; font-size: 0.9rem; font-weight: 700; color: var(--primary-navy);">
                                        Campus Video {{ $idx + 1 }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if(!empty($campusPhotos))
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 1rem;">
                            @foreach($campusPhotos as $pIdx => $photo)
                                <div onclick="openModal('Campus Photo — {{ $photo['group'] }}', '<img src=\'{{ asset($photo['src']) }}\' alt=\'MMP Campus Photo\' style=\'width:100%;max-height:70vh;object-fit:contain;border-radius:8px;\'>')" style="cursor: pointer; background: var(--surface-white); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); overflow: hidden; box-shadow: var(--shadow-sm);">
                                    <img src="{{ asset($photo['src']) }}" alt="MMP {{ $photo['group'] }} Photo {{ $pIdx + 1 }}" loading="lazy" decoding="async" width="320" height="240" style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block;">
                                    <div style="padding: 0.45rem 0.65rem; font-size: 0.75rem; font-weight: 600; color: var(--text-muted);">{{ $photo['group'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

        </div>
    </main>
@endsection

@push('scripts')
<script>
    function showEventDetails(ev) {
        let images = [];
        try {
            images = typeof ev.image_paths === 'string' ? JSON.parse(ev.image_paths) : ev.image_paths;
        } catch (e) {
            images = [ev.image_paths];
        }

        let mainImgSrc = images[0] || '{{ asset("landing_assets/images/events/science_fair.jpg") }}';
        
        let thumbsHtml = '';
        if (images.length > 1) {
            thumbsHtml = '<div class="modal-gallery-grid">';
            images.forEach((img, idx) => {
                thumbsHtml += `
                    <img src="${img}" class="modal-gallery-thumb ${idx === 0 ? 'active' : ''}" onclick="switchModalImage('${img}', this)" alt="Thumbnail ${idx + 1}">
                `;
            });
            thumbsHtml += '</div>';
        }

        const content = `
            <img id="mainModalImage" src="${mainImgSrc}" alt="${ev.title}" style="width: 100%; height: 280px; object-fit: cover; border-radius: 10px; margin-bottom: 0.85rem; box-shadow: var(--shadow-md);">
            ${thumbsHtml}
            <div style="display: flex; gap: 0.75rem; align-items: center; margin-top: 1rem; margin-bottom: 0.75rem;">
                <span class="category-pill" style="position: static; font-size: 0.75rem;">${ev.category}</span>
                <span style="font-size: 0.85rem; font-weight: 700; color: #1A3D63;">Date: ${ev.event_date_bs} B.S.</span>
            </div>
            <p style="font-size: 0.95rem; color: var(--text-body); line-height: 1.65; margin-bottom: 1.5rem;">${ev.description}</p>
            <button onclick="closeModal()" class="btn btn-outline" style="width: 100%;">Close Gallery</button>
        `;
        openModal(ev.title, content);
    }

    function switchModalImage(src, thumbEl) {
        const mainImg = document.getElementById('mainModalImage');
        if (mainImg) {
            mainImg.src = src;
        }
        document.querySelectorAll('.modal-gallery-thumb').forEach(t => t.classList.remove('active'));
        if (thumbEl) {
            thumbEl.classList.add('active');
        }
    }

    (function () {
        const searchInput = document.getElementById('eventSearchInput');
        const emptyState = document.getElementById('eventsEmptyState');
        if (!searchInput) return;

        const runFilter = function () {
            const q = searchInput.value.trim().toLowerCase();
            const cards = document.querySelectorAll('.event-card-item');
            let visible = 0;
            cards.forEach(function (card) {
                const hay = (card.textContent + ' ' + (card.getAttribute('data-category') || '')).toLowerCase();
                const show = !q || hay.indexOf(q) !== -1;
                card.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (emptyState) {
                emptyState.style.display = (cards.length > 0 && visible === 0) ? 'block' : 'none';
            }
        };

        const debounced = typeof window.smsDebounce === 'function'
            ? window.smsDebounce(runFilter, 300)
            : runFilter;

        searchInput.addEventListener('input', debounced);
    })();
</script>
@endpush
