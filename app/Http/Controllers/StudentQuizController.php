<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentAnswer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class StudentQuizController extends Controller
{
    /**
     * Final test page for an enrolled student.
     */
    public function show(Course $course)
    {
        $user = Auth::user();

        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $user->id)
            ->firstOrFail();

        $quiz = Quiz::where('course_id', $course->id)
            ->with(['questions.answers'])
            ->first();

        if (!$quiz || $quiz->questions->isEmpty()) {
            return redirect()->route('courses.show', $course->id)
                ->with('error', 'This course has no final test yet.');
        }

        $attempts = $quiz->attempts()
            ->where('student_id', $user->id)
            ->where('status', 'completed')
            ->orderBy('finished_at')
            ->get();

        $attemptsUsed   = $attempts->count();
        $attemptsLeft   = max(0, $quiz->max_attempts - $attemptsUsed);
        $bestAttempt    = $attempts->sortByDesc('score')->first();
        $passed         = $attempts->contains(fn ($attempt) => (bool) $attempt->is_passed);

        $certificate = Certificate::where('course_id', $course->id)
            ->where('student_id', $user->id)
            ->first();

        // Remember when the student opened the test, so the result page can show the time taken.
        session(["quiz_started_{$quiz->id}" => now()->toDateTimeString()]);

        return view('courses.quiz', compact(
            'course', 'quiz', 'enrollment', 'bestAttempt', 'passed',
            'certificate', 'attempts', 'attemptsUsed', 'attemptsLeft'
        ));
    }

    /**
     * Score a submitted attempt, and issue the certificate on a pass.
     */
    public function submit(Request $request, Course $course): RedirectResponse
    {
        $user = Auth::user();

        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $user->id)
            ->firstOrFail();

        $quiz = Quiz::where('course_id', $course->id)
            ->with(['questions.answers'])
            ->firstOrFail();

        $completed = $quiz->attempts()
            ->where('student_id', $user->id)
            ->where('status', 'completed')
            ->count();

        if ($completed >= $quiz->max_attempts) {
            return redirect()->route('final-test.show', $course->id)
                ->with('error', 'You have used all attempts for this test.');
        }

        $request->validate([
            'answers'   => 'array',
            'answers.*' => 'nullable|integer',
        ]);

        $submitted = $request->input('answers', []);
        $total     = $quiz->questions->count();
        $correct   = 0;

        $startedAt = session("quiz_started_{$quiz->id}");
        $startedAt = $startedAt ? \Illuminate\Support\Carbon::parse($startedAt) : now();

        $attempt = QuizAttempt::create([
            'student_id'      => $user->id,
            'quiz_id'         => $quiz->id,
            'score'           => 0,
            'total_questions' => $total,
            'correct_answers' => 0,
            'is_passed'       => false,
            'status'          => 'in_progress',
            'started_at'      => $startedAt,
        ]);

        foreach ($quiz->questions as $question) {
            $answerId = $submitted[$question->id] ?? null;
            $answer   = $answerId ? $question->answers->firstWhere('id', (int) $answerId) : null;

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

        $score  = $total > 0 ? round(($correct / $total) * 100, 2) : 0;
        $passed = $score >= $quiz->pass_mark;

        $attempt->update([
            'score'           => $score,
            'correct_answers' => $correct,
            'is_passed'       => $passed,
            'status'          => 'completed',
            'finished_at'     => now(),
        ]);

        if ($passed) {
            $certificate = Certificate::firstOrCreate(
                [
                    'student_id' => $user->id,
                    'course_id'  => $course->id,
                ],
                [
                    'reference'   => Certificate::newReference(),
                    'final_score' => (int) round($score),
                    'issued_at'   => now(),
                ]
            );

            if (!$certificate->reference) {
                $certificate->update([
                    'reference'   => Certificate::newReference(),
                    'final_score' => (int) round($score),
                    'issued_at'   => $certificate->issued_at ?? now(),
                ]);
            }

            $enrollment->update([
                'progress'        => 100,
                'status'          => 'completed',
                'completion_date' => $enrollment->completion_date ?? now(),
            ]);
        }

        return redirect()
            ->route('final-test.result', [$course->id, $attempt->id])
            ->with('success', $passed
                ? 'You passed the final test.'
                : 'You did not reach the passing score this time.');
    }

    /**
     * Result page for one attempt, with a per-question review.
     */
    public function result(Course $course, QuizAttempt $attempt)
    {
        $user = Auth::user();

        abort_unless($attempt->student_id === $user->id || $user->role === 'admin', 403);

        $attempt->load(['quiz.questions.answers', 'studentAnswers']);

        $quiz = $attempt->quiz;

        $given = $attempt->studentAnswers->keyBy('question_id');

        $review = $quiz->questions->map(function ($question) use ($given) {
            $studentAnswer = $given->get($question->id);
            $correct       = $question->answers->firstWhere('is_correct', true);

            return [
                'question'   => $question->title,
                'given'      => $studentAnswer?->answer?->title,
                'correct'    => $correct?->title,
                'is_correct' => (bool) ($studentAnswer?->is_correct),
            ];
        });

        $completedAttempts = $quiz->attempts()
            ->where('student_id', $attempt->student_id)
            ->where('status', 'completed')
            ->count();

        $attemptsLeft = max(0, $quiz->max_attempts - $completedAttempts);

        $certificate = Certificate::where('course_id', $course->id)
            ->where('student_id', $attempt->student_id)
            ->first();

        return view('courses.quiz-result', compact(
            'course', 'attempt', 'certificate', 'review', 'attemptsLeft'
        ));
    }
}
