@extends('layouts.app')

@section('title', 'My Courses')

@section('content')
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="bi bi-journal-bookmark text-primary me-2"></i>My Courses</h4>
        <a href="{{ route('certificates.index') }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-award me-1"></i> My certificates
        </a>
    </div>

    <ul class="nav nav-tabs mb-4">
        @php $tab = request('tab', 'all'); @endphp
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'all' ? 'active' : '' }}"
               href="{{ route('my-courses') }}">All ({{ $counts['all'] }})</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'progress' ? 'active' : '' }}"
               href="{{ route('my-courses', ['tab' => 'progress']) }}">In progress ({{ $counts['progress'] }})</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'completed' ? 'active' : '' }}"
               href="{{ route('my-courses', ['tab' => 'completed']) }}">Completed ({{ $counts['completed'] }})</a>
        </li>
    </ul>

    @if($enrollments->isEmpty())
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <p class="text-muted mb-3">You haven't enrolled in any courses yet.</p>
                <a href="{{ route('courses.index') }}" class="btn btn-primary">Browse courses</a>
            </div>
        </div>
    @else
        <div class="row">
            @foreach($enrollments as $enrollment)
                @php
                    $course  = $enrollment->course;
                    $lessons = $course?->sections?->flatMap->lessons ?? collect();
                    $nextLesson = $lessons->first(fn ($lesson) => !$lesson->isCompletedBy(auth()->id()));
                    $completedLessons = $lessons->filter(fn ($lesson) => $lesson->isCompletedBy(auth()->id()))->count();
                    $certificate = $certificates->get($course?->id);
                @endphp
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-1">{{ $course?->title }}</h5>
                            <p class="text-muted small mb-3">
                                {{ $course?->instructor?->name }} &middot;
                                {{ $completedLessons }} of {{ $lessons->count() }} lessons completed
                            </p>

                            <div class="d-flex justify-content-between small mb-1">
                                <span>Progress</span>
                                <span class="fw-semibold">{{ $enrollment->progress }}%</span>
                            </div>
                            <div class="progress mb-3" style="height:8px">
                                <div class="progress-bar {{ $enrollment->progress >= 100 ? 'bg-success' : 'bg-primary' }}"
                                     style="width: {{ $enrollment->progress }}%"></div>
                            </div>

                            <div class="d-flex gap-2 flex-wrap">
                                @if($nextLesson)
                                    <a href="{{ route('learn', [$course->id, $nextLesson->id]) }}"
                                       class="btn btn-primary btn-sm">
                                        <i class="bi bi-play-fill me-1"></i>
                                        {{ $enrollment->progress > 0 ? 'Continue learning' : 'Start course' }}
                                    </a>
                                @else
                                    <a href="{{ route('final-test.show', $course->id) }}"
                                       class="btn btn-success btn-sm">
                                        <i class="bi bi-patch-question me-1"></i> Final test
                                    </a>
                                @endif

                                @if($certificate)
                                    <a href="{{ route('certificates.download', $certificate->id) }}"
                                       class="btn btn-outline-success btn-sm">
                                        <i class="bi bi-download me-1"></i> Certificate
                                    </a>
                                @endif

                                <a href="{{ route('courses.show', $course->id) }}"
                                   class="btn btn-outline-secondary btn-sm">Course page</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
