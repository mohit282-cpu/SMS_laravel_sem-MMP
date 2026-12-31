@extends('layouts.master')
@section('page_title', __('Preview Assessment Result'))

@section('content')
    <div class="card mb-3 no-print">
        <div class="card-body p-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <a href="{{ route('landing_settings.entrance_results') }}" class="btn btn-light btn-sm font-weight-semibold">
                    <i class="icon-arrow-left8 mr-1"></i> {{ __('Back to Assessment Results') }}
                </a>
                <a href="{{ route('landing_settings.assessment_results.edit', $result->id) }}" class="btn btn-outline-primary btn-sm font-weight-semibold">
                    <i class="icon-pencil mr-1"></i> {{ __('Edit Marks') }}
                </a>
                <form action="{{ route('landing_settings.assessment_results.toggle_publish', $result->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm font-weight-semibold {{ $result->is_published ? 'btn-warning' : 'btn-success' }}">
                        <i class="icon-{{ $result->is_published ? 'eye-blocked' : 'checkmark3' }} mr-1"></i>
                        {{ $result->is_published ? __('Unpublish') : __('Publish Now') }}
                    </button>
                </form>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <span class="badge {{ $result->is_published ? 'badge-success' : 'badge-secondary' }} px-2 py-1">
                    {{ $result->is_published ? __('Published') : __('Draft (Hidden)') }}
                </span>
                @if($result->assessment && !$result->assessment->is_published)
                    <span class="badge badge-warning px-2 py-1">{{ __('Assessment is Draft') }}</span>
                @endif
                <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm font-weight-semibold">
                    <i class="icon-printer mr-1"></i> {{ __('Print') }}
                </button>
                <a href="{{ route('landing_settings.assessment_results.pdf', $result->id) }}" class="btn btn-primary btn-sm font-weight-semibold">
                    <i class="icon-file-pdf mr-1"></i> {{ __('Download PDF') }}
                </a>
            </div>
        </div>
    </div>

    <div class="py-2">
        @include('partials.assessment_result_sheet', [
            'result' => $result,
            'display' => $display,
            'settings' => $settings,
        ])
    </div>
@endsection
