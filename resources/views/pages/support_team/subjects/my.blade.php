@extends('layouts.master')
@section('page_title', __('My Assigned Subjects'))
@section('content')

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 pb-3 border-bottom">
    <div>
        <h2 class="font-weight-semibold text-dark mb-1" style="font-size: 1.35rem;">{{ __('My Assigned Subjects') }}</h2>
        <p class="text-muted small mb-0">{{ __('CTEVT diploma subjects currently assigned to you for teaching, attendance, and assessment.') }}</p>
    </div>
    <div class="d-flex align-items-center mt-3 mt-md-0" style="gap: 0.5rem;">
        <a href="{{ route('dashboard') }}" class="btn btn-light border">{{ __('Back to Dashboard') }}</a>
        <a href="{{ route('marks.index') }}" class="btn btn-primary">{{ __('Enter Marks') }}</a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <h3 class="h6 font-weight-semibold mb-0 text-dark">{{ __('Assigned Subjects') }} ({{ $subjects->count() }})</h3>
        <a href="{{ route('study_materials.index') }}" class="btn btn-outline-primary btn-sm">{{ __('Study Materials') }}</a>
    </div>
    <div class="card-body p-0">
        @if($subjects->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('Subject') }}</th>
                            <th>{{ __('Course Code') }}</th>
                            <th>{{ __('Semester / Class') }}</th>
                            <th>{{ __('Department') }}</th>
                            <th>{{ __('Credits') }}</th>
                            <th>{{ __('Type') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($subjects as $sub)
                            <tr>
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td class="font-weight-semibold text-dark">{{ $sub->name }}</td>
                                <td class="text-muted">{{ $sub->course_code ?? $sub->slug ?? 'N/A' }}</td>
                                <td class="text-muted">{{ optional($sub->my_class)->name ?? 'N/A' }}</td>
                                <td class="text-muted">{{ optional($sub->department)->name ?? 'N/A' }}</td>
                                <td class="text-muted">{{ $sub->credit_hour ?? 'N/A' }}</td>
                                <td class="text-muted text-capitalize">{{ $sub->course_type ?? 'core' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-4">
                <x-empty-state icon="icon-books" :title="__('No subjects assigned yet')" :message="__('Assigned CTEVT subjects will appear here once allocated by the administration.')" />
            </div>
        @endif
    </div>
</div>

@endsection
