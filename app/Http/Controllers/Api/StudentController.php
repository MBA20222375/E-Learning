<?php

namespace App\Http\Controllers\Api;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonUser;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;

class StudentController extends ApiController
{
    /**
     * POST /api/courses/{course}/enroll
     */
    public function enroll(Request $request, Course $course)
    {
        abort_unless($course->is_published, 404);

        $enrollment = Enrollment::firstOrCreate(
            ['student_id' => $request->user()->id, 'course_id' => $course->id],
            ['enrolled_at' => now(), 'progress' => 0, 'status' => 'active']
        );

        return $this->ok($enrollment, $enrollment->wasRecentlyCreated ? 'Enrolled.' : 'Already enrolled.',
            $enrollment->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * GET /api/student/courses
     */
    public function myCourses(Request $request)
    {
        $enrollments = Enrollment::with(['course.instructor:id,name', 'course.category:id,name'])
            ->where('student_id', $request->user()->id)
            ->latest('id')
            ->paginate((int) $request->query('per_page', 15));

        return $this->paginated($enrollments);
    }

    /**
     * GET /api/student/courses/{course} — learning content with completion state.
     */
    public function learningCourse(Request $request, Course $course)
    {
        $enrollment = $this->enrollmentFor($request, $course);

        $course->load(['sections' => fn ($q) => $q->orderBy('order'), 'sections.lessons' => fn ($q) => $q->orderBy('order')]);

        $completed = LessonUser::where('user_id', $request->user()->id)
            ->where('is_completed', true)
            ->pluck('lesson_id')
            ->all();

        $sections = $course->sections->map(fn ($section) => [
            'id'      => $section->id,
            'title'   => $section->title,
            'order'   => $section->order,
            'lessons' => $section->lessons->map(fn ($lesson) => [
                'id'           => $lesson->id,
                'title'        => $lesson->title,
                'type'         => $lesson->type,
                'content'      => $lesson->content,
                'video_path'   => $lesson->video_path,
                'pdf_path'     => $lesson->pdf_path,
                'duration'     => $lesson->duration,
                'order'        => $lesson->order,
                'is_completed' => in_array($lesson->id, $completed, true),
            ])->values(),
        ])->values();

        $quiz = Quiz::where('course_id', $course->id)->first();

        return $this->ok([
            'course'     => $course->only(['id', 'title', 'short_description']),
            'enrollment' => $enrollment,
            'sections'   => $sections,
            'quiz'       => $quiz ? $quiz->only(['id', 'title', 'pass_mark', 'max_attempts', 'time_limit']) : null,
        ]);
    }

    /**
     * POST /api/lessons/{lesson}/complete
     */
    public function completeLesson(Request $request, Lesson $lesson)
    {
        $course = $lesson->section->course;
        $enrollment = $this->enrollmentFor($request, $course);

        LessonUser::updateOrCreate(
            ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id],
            ['is_completed' => true]
        );

        $course->load('sections.lessons');
        $allLessons = $course->sections->flatMap->lessons->values();

        $completedCount = LessonUser::where('user_id', $request->user()->id)
            ->whereIn('lesson_id', $allLessons->pluck('id'))
            ->where('is_completed', true)
            ->count();

        $progress = $allLessons->count() > 0
            ? (int) round(($completedCount / $allLessons->count()) * 100)
            : 0;

        $enrollment->update([
            'progress' => $progress,
            'status'   => $progress >= 100 ? 'completed' : 'active',
            'completion_date' => $progress >= 100 ? ($enrollment->completion_date ?? now()) : null,
        ]);

        return $this->ok([
            'lesson_id'          => $lesson->id,
            'completed_lessons'  => $completedCount,
            'total_lessons'      => $allLessons->count(),
            'progress'           => $progress,
        ], 'Lesson marked as complete.');
    }

    /**
     * GET /api/student/progress
     */
    public function progress(Request $request)
    {
        $enrollments = Enrollment::with('course:id,title')->where('student_id', $request->user()->id)->get();

        return $this->ok([
            'enrolled_courses'  => $enrollments->count(),
            'completed_courses' => $enrollments->where('status', 'completed')->count(),
            'certificates'      => Certificate::where('student_id', $request->user()->id)->count(),
            'courses'           => $enrollments->map(fn ($enrollment) => [
                'course_id'   => $enrollment->course_id,
                'course'      => optional($enrollment->course)->title,
                'progress'    => (int) $enrollment->progress,
                'status'      => $enrollment->status,
                'enrolled_at' => $enrollment->enrolled_at,
            ])->values(),
        ]);
    }

    /**
     * GET /api/quizzes/{quiz} — questions with answers, correctness hidden.
     */
    public function quiz(Request $request, Quiz $quiz)
    {
        $this->enrollmentFor($request, $quiz->course);

        $usedAttempts = $quiz->attempts()
            ->where('student_id', $request->user()->id)
            ->where('status', 'completed')
            ->count();

        return $this->ok([
            'quiz' => $quiz->only(['id', 'title', 'description', 'pass_mark', 'max_attempts', 'time_limit']),
            'attempts_used' => $usedAttempts,
            'attempts_left' => max(0, $quiz->max_attempts - $usedAttempts),
            'questions' => $quiz->questions()->with('answers:id,question_id,title')->get()->map(fn ($question) => [
                'id'      => $question->id,
                'title'   => $question->title,
                'answers' => $question->answers->map(fn ($answer) => [
                    'id'    => $answer->id,
                    'title' => $answer->title,
                ])->values(),
            ])->values(),
        ]);
    }

    /**
     * POST /api/quizzes/{quiz}/start
     */
    public function startQuiz(Request $request, Quiz $quiz)
    {
        $this->enrollmentFor($request, $quiz->course);

        $used = $quiz->attempts()
            ->where('student_id', $request->user()->id)
            ->where('status', 'completed')
            ->count();

        if ($used >= $quiz->max_attempts) {
            return $this->fail('You have used all attempts for this test.', [], 422);
        }

        $attempt = QuizAttempt::create([
            'student_id'      => $request->user()->id,
            'quiz_id'         => $quiz->id,
            'score'           => 0,
            'total_questions' => $quiz->questions()->count(),
            'correct_answers' => 0,
            'is_passed'       => false,
            'status'          => 'in_progress',
            'started_at'      => now(),
        ]);

        return $this->ok($attempt, 'Attempt started.', 201);
    }

    /**
     * POST /api/quiz-attempts/{attempt}/submit
     */
    public function submitQuiz(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->student_id === $request->user()->id, 403);

        if ($attempt->status === 'completed') {
            return $this->fail('This attempt was already submitted.', [], 422);
        }

        $data = $request->validate([
            'answers'   => 'required|array',
            'answers.*' => 'nullable|integer',
        ]);

        $quiz = $attempt->quiz()->with('questions.answers')->firstOrFail();
        $total = $quiz->questions->count();
        $correct = 0;

        foreach ($quiz->questions as $question) {
            $answerId = $data['answers'][$question->id] ?? null;
            $answer = $answerId ? $question->answers->firstWhere('id', (int) $answerId) : null;

            if (!$answer) {
                continue;
            }

            $isCorrect = (bool) $answer->is_correct;

            if ($isCorrect) {
                $correct++;
            }

            StudentAnswer::create([
                'attempt_id'  => $attempt->id,
                'question_id' => $question->id,
                'answer_id'   => $answer->id,
                'is_correct'  => $isCorrect,
            ]);
        }

        $score = $total > 0 ? round(($correct / $total) * 100, 2) : 0;
        $passed = $score >= $quiz->pass_mark;

        $attempt->update([
            'score'           => $score,
            'correct_answers' => $correct,
            'total_questions' => $total,
            'is_passed'       => $passed,
            'status'          => 'completed',
            'finished_at'     => now(),
        ]);

        $certificate = null;

        if ($passed) {
            $certificate = Certificate::firstOrCreate(
                ['student_id' => $request->user()->id, 'course_id' => $quiz->course_id],
                [
                    'reference'   => Certificate::newReference(),
                    'final_score' => (int) round($score),
                    'issued_at'   => now(),
                ]
            );

            Enrollment::where('student_id', $request->user()->id)
                ->where('course_id', $quiz->course_id)
                ->update([
                    'progress'        => 100,
                    'status'          => 'completed',
                    'completion_date' => now(),
                ]);
        }

        return $this->ok([
            'attempt'     => $attempt->fresh(),
            'passed'      => $passed,
            'certificate' => $certificate,
        ], $passed ? 'You passed the final test.' : 'You did not reach the passing score this time.');
    }

    /**
     * GET /api/quiz-attempts/{attempt}/results
     */
    public function quizResults(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->student_id === $request->user()->id || $request->user()->role === 'admin', 403);

        $attempt->load(['quiz.questions.answers', 'studentAnswers']);

        $given = $attempt->studentAnswers->keyBy('question_id');

        $review = $attempt->quiz->questions->map(function ($question) use ($given) {
            $studentAnswer = $given->get($question->id);
            $correct = $question->answers->firstWhere('is_correct', true);

            return [
                'question_id' => $question->id,
                'question'    => $question->title,
                'given'       => optional(optional($studentAnswer)->answer)->title,
                'correct'     => optional($correct)->title,
                'is_correct'  => (bool) optional($studentAnswer)->is_correct,
            ];
        })->values();

        return $this->ok([
            'attempt' => $attempt->only(['id', 'quiz_id', 'score', 'correct_answers', 'total_questions', 'is_passed', 'started_at', 'finished_at']),
            'review'  => $review,
        ]);
    }

    /**
     * GET /api/certificates
     */
    public function certificates(Request $request)
    {
        $certificates = Certificate::with('course:id,title')
            ->where('student_id', $request->user()->id)
            ->latest('issued_at')
            ->get();

        return $this->ok($certificates);
    }

    /**
     * GET /api/certificates/{certificate}
     */
    public function certificate(Request $request, Certificate $certificate)
    {
        $this->authorizeCertificate($request, $certificate);

        $certificate->load(['course:id,title', 'student:id,name']);

        return $this->ok([
            'certificate' => $certificate,
            'download_url' => url("/api/certificates/{$certificate->id}/download"),
            'verify_url'   => url("/api/certificates/verify/{$certificate->reference}"),
        ]);
    }

    /**
     * GET /api/certificates/{certificate}/download — the same PDF the web panel renders.
     */
    public function downloadCertificate(Request $request, Certificate $certificate)
    {
        $this->authorizeCertificate($request, $certificate);

        $certificate->load(['student', 'course.instructor']);

        $tempDir = storage_path('app/mpdf');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4-L',
            'margin_left'   => 0,
            'margin_right'  => 0,
            'margin_top'    => 0,
            'margin_bottom' => 0,
            'tempDir'       => $tempDir,
        ]);

        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont   = true;
        $mpdf->SetDirectionality('rtl');

        $html = view('certificates.pdf', [
            'certificate' => $certificate,
            'verifyUrl'   => url("/api/certificates/verify/{$certificate->reference}"),
        ])->render();

        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="certificate-' . $certificate->reference . '.pdf"',
        ]);
    }

    /**
     * GET /api/certificates/verify/{reference} — public check, no token needed.
     */
    public function verify(string $reference)
    {
        $certificate = Certificate::with(['student:id,name', 'course:id,title'])
            ->where('reference', $reference)
            ->first();

        if (!$certificate) {
            return $this->fail('No certificate matches that reference.', [], 404);
        }

        return $this->ok([
            'valid'          => true,
            'reference'      => $certificate->reference,
            'student'        => optional($certificate->student)->name,
            'course'         => optional($certificate->course)->title,
            'final_score'    => $certificate->final_score,
            'issued_at'      => $certificate->issued_at,
        ], 'Certificate is valid.');
    }

    private function enrollmentFor(Request $request, Course $course): Enrollment
    {
        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $request->user()->id)
            ->first();

        abort_unless($enrollment, 403, 'You are not enrolled in this course.');

        return $enrollment;
    }

    private function authorizeCertificate(Request $request, Certificate $certificate): void
    {
        abort_unless(
            $certificate->student_id === $request->user()->id || $request->user()->role === 'admin',
            403
        );
    }
}
