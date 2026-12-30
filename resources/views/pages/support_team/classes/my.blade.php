@extends('layouts.master')
@section('page_title', __('My Assigned Classes'))
@section('content')

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 pb-3 border-bottom">
    <div>
        <h2 class="font-weight-semibold text-dark mb-1" style="font-size: 1.35rem;">{{ __('My Assigned Classes') }}</h2>
        <p class="text-muted small mb-0">{{ __('CTEVT diploma semesters and batches currently assigned to you.') }}</p>
    </div>
    <div class="d-flex align-items-center mt-3 mt-md-0" style="gap: 0.5rem;">
        <a href="{{ route('dashboard') }}" class="btn btn-light border">{{ __('Back to Dashboard') }}</a>
        <a href="{{ route('attendance.index') }}" class="btn btn-primary">{{ __('Take Class Attendance') }}</a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <h3 class="h6 font-weight-semibold mb-0 text-dark">{{ __('Assigned Classes & Batches') }} ({{ $sections->count() }})</h3>
        <a href="{{ route('tt.index') }}" class="btn btn-outline-primary btn-sm">{{ __('Class Timetable') }}</a>
    </div>
    <div class="card-body p-0">
        @if($sections->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('Semester / Class') }}</th>
                            <th>{{ __('Section / Batch') }}</th>
                            <th>{{ __('Program') }}</th>
                            <th>{{ __('Faculty / School') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sections as $sec)
                            <tr>
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td class="font-weight-semibold text-dark">{{ optional($sec->my_class)->name ?? 'N/A' }}</td>
                                <td class="text-muted">{{ $sec->name }}</td>
                                <td class="text-muted">{{ optional(optional($sec->my_class)->program)->name ?? 'N/A' }}</td>
                                <td class="text-muted">{{ optional(optional($sec->my_class)->class_type)->name ?? 'N/A' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-4">
                <x-empty-state icon="icon-windows2" :title="__('No classes assigned yet')" :message="__('Assigned CTEVT semesters and batches will appear here once allocated by the administration.')" />
            </div>
        @endif
    </div>
</div>

@endsection
