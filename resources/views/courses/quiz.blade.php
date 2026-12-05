@extends('layouts.app')

@section('title', 'Final Test')

@section('content')
<div class="container py-4">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('courses.index') }}">Courses</a></li>
            <li class="breadcrumb-item"><a href="{{ route('courses.show', $course->id) }}">{{ $course->title }}</a></li>
            <li class="breadcrumb-item active">Final test</li>
        </ol>
    </nav>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h4 class="mb-1"><i class="bi bi-patch-question text-primary me-2"></i>{{ $quiz->title }}</h4>
                    <p class="text-muted mb-0 small">{{ $quiz->description }}</p>
                </div>
                @if($passed)
                    <span class="badge bg-success fs-6">PASSED</span>
                @endif
            </div>

            <div class="row g-3 mt-3 small">
                <div class="col-6 col-md-3">
                    <div class="text-muted">Questions</div>
                    <div class="fw-semibold">{{ $quiz->questions->count() }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted">Passing score</div>
                    <div class="fw-semibold">{{ $quiz->pass_mark }}%</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted">Attempts</div>
                    <div class="fw-semibold">{{ $attemptsUsed }} of {{ $quiz->max_attempts }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted">Best score</div>
                    <div class="fw-semibold {{ $passed ? 'text-success' : '' }}">
                        {{ $bestAttempt ? rtrim(rtrim(number_format((float) $bestAttempt->score, 2), '0'), '.') . '%' : '—' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($passed)
        <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <i class="bi bi-check-circle-fill me-2"></i>
                You passed this course.
                @if($certificate)
                    Certificate <span class="badge bg-white text-success">{{ $certificate->reference }}</span>
                @endif
            </div>
            @if($certificate)
                <a href="{{ route('certificates.download', $certificate->id) }}" class="btn btn-success btn-sm">
                    <i class="bi bi-download me-1"></i> Download certificate (PDF)
                </a>
            @endif
        </div>
    @endif

    @if($attemptsUsed > 0)
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h6 class="mb-3">Previous attempts</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Score</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($attempts as $index => $pastAttempt)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $pastAttempt->finished_at?->format('Y-m-d H:i') }}</td>
                                    <td>{{ rtrim(rtrim(number_format((float) $pastAttempt->score, 2), '0'), '.') }}%</td>
                                    <td>
                                        <span class="badge {{ $pastAttempt->is_passed ? 'bg-success' : 'bg-danger' }}">
                                            {{ $pastAttempt->is_passed ? 'PASSED' : 'FAILED' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if($attemptsLeft > 0)
        <form id="quiz-form" action="{{ route('final-test.submit', $course->id) }}" method="POST">
            @csrf

            <div class="card shadow-sm mb-3">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="small text-muted">
                            Question <span id="q-current">1</span> of {{ $quiz->questions->count() }}
                        </div>
                        @if($quiz->time_limit)
                            <div class="fw-bold" id="quiz-timer">--:--</div>
                        @endif
                    </div>

                    <div class="progress mb-4" style="height:6px">
                        <div class="progress-bar" id="quiz-progress" style="width:0%"></div>
                    </div>

                    @foreach($quiz->questions as $index => $question)
                        <div class="quiz-step {{ $index === 0 ? '' : 'd-none' }}" data-step="{{ $index }}">
                            <h6 class="mb-3" dir="auto">
                                <span class="badge bg-primary me-2">{{ $index + 1 }}</span>
                                {{ $question->title }}
                            </h6>

                            @foreach($question->answers->shuffle() as $answer)
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio"
                                           name="answers[{{ $question->id }}]"
                                           id="answer-{{ $answer->id }}"
                                           value="{{ $answer->id }}"
                                           data-step="{{ $index }}">
                                    <label class="form-check-label" dir="auto" for="answer-{{ $answer->id }}">
                                        {{ $answer->title }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endforeach

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <button type="button" class="btn btn-outline-secondary" id="quiz-prev">
                            <i class="bi bi-arrow-left me-1"></i> Previous
                        </button>
                        <button type="button" class="btn btn-primary" id="quiz-next">
                            Next <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>

                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="small text-muted mb-2">Jump to question</div>
                    <div class="d-flex flex-wrap gap-2" id="quiz-nav">
                        @foreach($quiz->questions as $index => $question)
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary quiz-nav-btn"
                                    data-step="{{ $index }}">{{ $index + 1 }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center">
                <a href="{{ route('my-courses') }}" class="btn btn-outline-secondary">Back to my courses</a>
                <button type="submit" class="btn btn-success px-4" id="quiz-submit">
                    <i class="bi bi-send-check me-1"></i> Submit test
                </button>
            </div>
        </form>

        <script>
            (function () {
                const steps = Array.from(document.querySelectorAll('.quiz-step'));
                const navButtons = Array.from(document.querySelectorAll('.quiz-nav-btn'));
                const prevBtn = document.getElementById('quiz-prev');
                const nextBtn = document.getElementById('quiz-next');
                const currentLabel = document.getElementById('q-current');
                const progressBar = document.getElementById('quiz-progress');
                const form = document.getElementById('quiz-form');
                const submitBtn = document.getElementById('quiz-submit');
                const total = steps.length;
                let index = 0;

                function answered(stepIndex) {
                    return !!document.querySelector('input[data-step="' + stepIndex + '"]:checked');
                }

                function render() {
                    steps.forEach((step, i) => step.classList.toggle('d-none', i !== index));
                    navButtons.forEach((btn, i) => {
                        btn.classList.remove('btn-primary', 'btn-success', 'btn-outline-secondary');
                        if (i === index) {
                            btn.classList.add('btn-primary');
                        } else if (answered(i)) {
                            btn.classList.add('btn-success');
                        } else {
                            btn.classList.add('btn-outline-secondary');
                        }
                    });
                    currentLabel.textContent = index + 1;
                    progressBar.style.width = ((index + 1) / total * 100) + '%';
                    prevBtn.disabled = index === 0;
                    nextBtn.classList.toggle('d-none', index === total - 1);
                }

                prevBtn.addEventListener('click', () => {
                    if (index > 0) { index--; render(); }
                });

                nextBtn.addEventListener('click', () => {
                    if (index < total - 1) { index++; render(); }
                });

                navButtons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        index = parseInt(btn.dataset.step, 10);
                        render();
                    });
                });

                document.querySelectorAll('input[type="radio"]').forEach((input) => {
                    input.addEventListener('change', render);
                });

                submitBtn.addEventListener('click', (event) => {
                    const unanswered = [];
                    for (let i = 0; i < total; i++) {
                        if (!answered(i)) { unanswered.push(i + 1); }
                    }
                    const message = unanswered.length
                        ? 'You have not answered question(s) ' + unanswered.join(', ') + '. Submit anyway?'
                        : 'Submit your answers?';
                    if (!window.confirm(message)) {
                        event.preventDefault();
                    }
                });

                @if($quiz->time_limit)
                const limitSeconds = {{ (int) $quiz->time_limit }} * 60;
                let remaining = limitSeconds;
                const timerEl = document.getElementById('quiz-timer');

                function tick() {
                    const minutes = Math.floor(remaining / 60);
                    const seconds = remaining % 60;
                    timerEl.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
                    timerEl.classList.toggle('text-danger', remaining <= 60);
                    if (remaining <= 0) {
                        clearInterval(timerHandle);
                        form.submit();
                        return;
                    }
                    remaining--;
                }

                tick();
                const timerHandle = setInterval(tick, 1000);
                @endif

                render();
            })();
        </script>
    @else
        <div class="alert alert-warning mb-0">
            You have used all {{ $quiz->max_attempts }} attempts for this test.
        </div>
    @endif

</div>
@endsection
