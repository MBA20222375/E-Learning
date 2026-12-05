@extends('layouts.app')

@section('title', 'Test result')

@section('content')
<div class="container py-4">

    @php
        $score    = (float) $attempt->score;
        $passed   = (bool) $attempt->is_passed;
        $passMark = $attempt->quiz->pass_mark ?? 70;
        $minutes  = $attempt->started_at && $attempt->finished_at
            ? $attempt->started_at->diffInMinutes($attempt->finished_at)
            : null;
    @endphp

    <div class="card shadow-sm mb-4">
        <div class="card-body text-center py-5">
            <span class="badge {{ $passed ? 'bg-success' : 'bg-danger' }} fs-6 mb-3">
                {{ $passed ? 'PASSED' : 'FAILED' }}
            </span>

            <div class="display-5 fw-bold {{ $passed ? 'text-success' : 'text-danger' }}">
                {{ rtrim(rtrim(number_format($score, 2), '0'), '.') }}%
            </div>
            <p class="text-muted mb-1">
                You scored {{ $attempt->correct_answers }} out of {{ $attempt->total_questions }} questions.
            </p>
            <p class="text-muted small mb-3">
                Passing score was {{ $passMark }}%
                @if($minutes !== null) &middot; Completed in {{ $minutes }} min @endif
            </p>

            @if($passed)
                <h5 class="text-success mb-3">Congratulations, you passed the final test.</h5>
            @else
                <p class="mb-3">Don't give up. Review the lessons and try again.</p>
            @endif

            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="{{ route('courses.show', $course->id) }}" class="btn btn-outline-secondary">
                    Review course material
                </a>
                @if($attemptsLeft > 0)
                    <a href="{{ route('final-test.show', $course->id) }}" class="btn btn-outline-primary">
                        Retake test ({{ $attemptsLeft }} left)
                    </a>
                @endif
                @if($certificate)
                    <a href="{{ route('certificates.download', $certificate->id) }}" class="btn btn-success">
                        <i class="bi bi-download me-1"></i> Download certificate (PDF)
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if($certificate)
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h6 class="mb-3">Certificate</h6>
                <div class="row g-3 small">
                    <div class="col-md-4">
                        <span class="text-muted d-block">Reference</span>
                        <strong>{{ $certificate->reference }}</strong>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block">Issued</span>
                        <strong>{{ $certificate->issued_at?->format('Y-m-d') }}</strong>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block">Verify</span>
                        <a href="{{ route('certificates.verify', $certificate->reference) }}" target="_blank">
                            {{ route('certificates.verify', $certificate->reference) }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="mb-3">Answer review</h6>

            @forelse($review as $index => $row)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between">
                        <strong class="mb-2" dir="auto">
                            {{ $index + 1 }}. {{ $row['question'] }}
                        </strong>
                        @if($row['is_correct'])
                            <span class="text-success"><i class="bi bi-check-circle-fill"></i></span>
                        @else
                            <span class="text-danger"><i class="bi bi-x-circle-fill"></i></span>
                        @endif
                    </div>
                    <div class="small">
                        <div>
                            Your answer:
                            <span dir="auto" class="{{ $row['is_correct'] ? 'text-success' : 'text-danger' }}">
                                {{ $row['given'] ?? 'Not answered' }}
                            </span>
                        </div>
                        @if(!$row['is_correct'])
                            <div>
                                Correct answer:
                                <span class="text-success" dir="auto">{{ $row['correct'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">No answers recorded for this attempt.</p>
            @endforelse
        </div>
    </div>

</div>
@endsection
