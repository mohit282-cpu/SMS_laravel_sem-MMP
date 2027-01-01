@extends('layouts.landing')

@section('title', 'Assessment Result — ' . ($settings['system_name'] ?? 'Manmohan Memorial Polytechnic'))
@section('meta_description', 'Look up your officially published semester assessment result using your Student Name and Roll Number.')

@section('content')
<style>
    .ar-lookup-section {
        padding: 48px 16px 64px;
        background: #f8fafc;
        min-height: 70vh;
    }
    .ar-lookup-container {
        max-width: 820px;
        margin: 0 auto;
    }
    .ar-lookup-header {
        text-align: center;
        margin-bottom: 28px;
    }
    .ar-lookup-title {
        font-size: 2rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 8px;
        line-height: 1.2;
    }
    .ar-lookup-subtitle {
        font-size: 1rem;
        color: #475569;
        margin: 0 auto;
        max-width: 560px;
    }
    .ar-search-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px 28px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
        margin-bottom: 28px;
    }
    .ar-search-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        align-items: end;
    }
    .ar-search-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
    }
    .ar-search-hint {
        font-size: 0.84rem;
        color: #64748b;
        margin: 0;
    }
    .ar-field label {
        display: block;
        font-size: 0.85rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 6px;
    }
    .ar-field input {
        width: 100%;
        padding: 11px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.96rem;
        color: #0f172a;
        background: #f8fafc;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        box-sizing: border-box;
    }
    .ar-field input:focus {
        outline: none;
        border-color: #c81e1e;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(200, 30, 30, 0.12);
    }
    .ar-submit-btn {
        padding: 11px 24px;
        border: none;
        border-radius: 10px;
        background: #0f172a;
        color: #ffffff;
        font-size: 0.96rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s ease, transform 0.1s ease;
        height: 44px;
    }
    .ar-submit-btn:hover {
        background: #c81e1e;
    }
    .ar-submit-btn:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }
    .ar-alert {
        padding: 14px 18px;
        border-radius: 12px;
        font-size: 0.94rem;
        margin-bottom: 20px;
        border: 1px solid transparent;
    }
    .ar-alert-warning {
        background: #fffbeb;
        border-color: #fcd34d;
        color: #92400e;
    }
    .ar-alert-danger {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }
    .ar-alert-info {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1e40af;
    }
    .ar-result-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
        max-width: 780px;
        margin-left: auto;
        margin-right: auto;
    }
    .ar-switcher {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .ar-tab-btn {
        padding: 7px 14px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
    }
    .ar-tab-btn.active {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
    }
    .ar-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 9px;
        font-size: 0.86rem;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        cursor: pointer;
    }
    .ar-action-btn-primary {
        background: #c81e1e;
        color: #ffffff;
        border-color: #c81e1e;
    }
    .ar-action-btn-primary:hover {
        background: #991b1b;
        color: #ffffff;
    }
    @media (max-width: 700px) {
        .ar-search-grid {
            grid-template-columns: 1fr;
        }
        .ar-submit-btn {
            width: 100%;
        }
        .ar-lookup-title {
            font-size: 1.55rem;
        }
        .ar-search-card {
            padding: 18px 16px;
        }
    }
    @media print {
        .no-print,
        header,
        footer,
        .mobile-bottom-dock,
        .ar-lookup-header,
        .ar-search-card,
        .ar-result-toolbar {
            display: none !important;
        }
        .ar-lookup-section {
            padding: 0;
            background: #ffffff;
        }
    }
</style>

<section class="ar-lookup-section">
    <div class="ar-lookup-container">
        <div class="ar-lookup-header no-print">
            <h1 class="ar-lookup-title">Assessment Result</h1>
            <p class="ar-lookup-subtitle">
                Enter your Student ID / Symbol Number and DOB (BS) to view and download your published result.
            </p>
        </div>

        @if(!$isVisible && $isSuperAdmin)
            <div class="ar-alert ar-alert-warning no-print">
                <strong>Super Admin Preview Notice:</strong> Public Assessment Result lookup is currently <strong>hidden</strong> from students and guests. You can manage visibility in
                <a href="{{ route('landing_settings.entrance_results', ['tab' => 'display']) }}" style="color:#92400e;font-weight:700;text-decoration:underline;">Assessment Result Settings</a>.
            </div>
        @endif

        @if(!$isVisible && !$isSuperAdmin)
            <div class="ar-search-card text-center">
                <h2 style="font-size:1.25rem;font-weight:700;color:#0f172a;margin:0 0 8px;">Assessment Results Currently Closed</h2>
                <p style="color:#475569;margin:0;">
                    Assessment results are currently under administrative review or have not been published yet. Please check back later or contact the examination section.
                </p>
            </div>
        @else
            <div class="ar-search-card no-print">
                <form action="{{ route('admissions.results.search') }}" method="POST" id="assessmentLookupForm">
                    @csrf
                    <div class="ar-search-grid">
                        <div class="ar-field">
                            <label for="student_id">Student ID / Symbol Number</label>
                            <input type="text" id="student_id" name="student_id" value="{{ old('student_id', $searchStudentId ?? '') }}" placeholder="Enter your Student ID" required maxlength="80" autocomplete="off">
                        </div>
                        <div class="ar-field">
                            <label for="dob">DOB (BS)</label>
                            <input type="text" id="dob" name="dob" value="{{ old('dob', $searchDob ?? '') }}" placeholder="YYYY-MM-DD" required maxlength="40" autocomplete="off">
                        </div>
                    </div>
                    <div class="ar-search-actions">
                        <p class="ar-search-hint">Both <code>YYYY-MM-DD</code> and <code>YYYY/MM/DD</code> formats are accepted.</p>
                        <button type="submit" class="ar-submit-btn" id="lookupSubmitBtn">View Result</button>
                    </div>
                </form>
            </div>

            <div id="lookupFeedback" class="no-print">
                @if(session('error_msg'))
                    <div class="ar-alert ar-alert-danger">{{ session('error_msg') }}</div>
                @elseif(!empty($errorMsg))
                    <div class="ar-alert ar-alert-danger">{{ $errorMsg }}</div>
                @endif
            </div>

            <div id="lookupResultWrap">
                @if(isset($results) && $results->count() > 0)
                    <div class="ar-result-toolbar no-print">
                        <div class="ar-switcher">
                            @if($results->count() > 1)
                                @foreach($results as $idx => $res)
                                    <button type="button" class="ar-tab-btn {{ $idx === 0 ? 'active' : '' }}" data-sheet-target="sheet-panel-{{ $idx }}">
                                        {{ $res->assessment ? $res->assessment->title : 'Assessment #' . ($idx + 1) }}
                                    </button>
                                @endforeach
                            @endif
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="button" class="ar-action-btn" onclick="window.print()">Print</button>
                            <a href="{{ route('admissions.results.pdf', $results->first()->public_token) }}" id="activePdfBtn" class="ar-action-btn ar-action-btn-primary">Download PDF</a>
                        </div>
                    </div>

                    @foreach($results as $idx => $res)
                        <div class="ar-sheet-panel" id="sheet-panel-{{ $idx }}" data-pdf-url="{{ route('admissions.results.pdf', $res->public_token) }}" style="{{ $idx === 0 ? '' : 'display:none;' }}">
                            @include('partials.assessment_result_sheet', [
                                'result' => $res,
                                'display' => $display,
                                'settings' => $settings,
                            ])
                        </div>
                    @endforeach
                @endif
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    function bindSwitchers() {
        document.querySelectorAll('.ar-tab-btn[data-sheet-target]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetId = this.getAttribute('data-sheet-target');
                document.querySelectorAll('.ar-tab-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                document.querySelectorAll('.ar-sheet-panel').forEach(function (panel) {
                    panel.style.display = panel.id === targetId ? '' : 'none';
                    if (panel.id === targetId) {
                        const pdfBtn = document.getElementById('activePdfBtn');
                        if (pdfBtn && panel.dataset.pdfUrl) {
                            pdfBtn.setAttribute('href', panel.dataset.pdfUrl);
                        }
                    }
                });
            });
        });
    }
    bindSwitchers();
})();
</script>
@endpush
