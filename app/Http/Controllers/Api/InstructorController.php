<?php

namespace App\Http\Controllers\Api;

use App\Models\Answer;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Review;
use App\Models\Section;
use Illuminate\Http\Request;

class InstructorController extends ApiController
{
    /**
     * Courses the signed in instructor owns (admins see every course).
     */
    public function courses(Request $request)
    {
        $query = Course::with(['category:id,name'])->withCount('enrollments');

        if ($request->user()->role !== 'admin') {
            $query->where('instructor_id', $request->user()->id);
        }

        return $this->paginated($query->latest('id')->paginate((int) $request->query('per_page', 15)));
    }

    public function storeCourse(Request $request)
    {
        $data = $this->validateCourse($request);

        $data['instructor_id'] = $request->user()->id;

        $course = Course::create($data);

        return $this->ok($course, 'Course created.', 201);
    }

    public function updateCourse(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);

        $data = $this->validateCourse($request, $course);

        $course->update($data);

        return $this->ok($course->fresh(), 'Course updated.');
    }

    public function destroyCourse(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);

        $course->delete();

        return $this->ok(null, 'Course deleted.');
    }

    public function storeSection(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);

        $data = $request->validate([
            'title'       => 'required|string|max:200',
            'description' => 'nullable|string',
            'order'       => 'nullable|integer|min:0',
        ]);

        $data['course_id'] = $course->id;
        $data['order'] = $data['order'] ?? ((int) $course->sections()->max('order') + 1);

        $section = Section::create($data);

        return $this->ok($section, 'Section created.', 201);
    }

    public function updateSection(Request $request, Section $section)
    {
        $this->authorizeCourse($request, $section->course);

        $section->update($request->validate([
            'title'       => 'sometimes|string|max:200',
            'description' => 'nullable|string',
            'order'       => 'sometimes|integer|min:0',
        ]));

        return $this->ok($section->fresh(), 'Section updated.');
    }

    public function destroySection(Request $request, Section $section)
    {
        $this->authorizeCourse($request, $section->course);

        $section->delete();

        return $this->ok(null, 'Section deleted.');
    }

    public function storeLesson(Request $request, Section $section)
    {
        $this->authorizeCourse($request, $section->course);

        $data = $request->validate([
            'title'           => 'required|string|max:200',
            'type'            => 'nullable|string|in:video,article,pdf',
            'content'         => 'nullable|string',
            'video_path'      => 'nullable|string|max:255',
            'pdf_path'        => 'nullable|string|max:255',
            'duration'        => 'nullable|string|max:50',
            'order'           => 'nullable|integer|min:0',
            'is_free_preview' => 'nullable|boolean',
        ]);

        $data['section_id'] = $section->id;
        $data['order'] = $data['order'] ?? ((int) $section->lessons()->max('order') + 1);

        $lesson = Lesson::create($data);

        return $this->ok($lesson, 'Lesson created.', 201);
    }

    public function updateLesson(Request $request, Lesson $lesson)
    {
        $this->authorizeCourse($request, $lesson->section->course);

        $lesson->update($request->validate([
            'title'           => 'sometimes|string|max:200',
            'type'            => 'sometimes|string|in:video,article,pdf',
            'content'         => 'nullable|string',
            'video_path'      => 'nullable|string|max:255',
            'pdf_path'        => 'nullable|string|max:255',
            'duration'        => 'nullable|string|max:50',
            'order'           => 'sometimes|integer|min:0',
            'is_free_preview' => 'nullable|boolean',
        ]));

        return $this->ok($lesson->fresh(), 'Lesson updated.');
    }

    public function destroyLesson(Request $request, Lesson $lesson)
    {
        $this->authorizeCourse($request, $lesson->section->course);

        $lesson->delete();

        return $this->ok(null, 'Lesson deleted.');
    }

    public function storeQuiz(Request $request, Course $course)
    {
        $this->authorizeCourse($request, $course);

        $data = $request->validate([
            'title'        => 'required|string|max:200',
            'description'  => 'nullable|string',
            'pass_mark'    => 'nullable|integer|min:0|max:100',
            'max_attempts' => 'nullable|integer|min:1',
            'time_limit'   => 'nullable|integer|min:1',
        ]);

        $data['course_id'] = $course->id;

        $quiz = Quiz::create($data);

        return $this->ok($quiz, 'Quiz created.', 201);
    }

    public function updateQuiz(Request $request, Quiz $quiz)
    {
        $this->authorizeCourse($request, $quiz->course);

        $quiz->update($request->validate([
            'title'        => 'sometimes|string|max:200',
            'description'  => 'nullable|string',
            'pass_mark'    => 'sometimes|integer|min:0|max:100',
            'max_attempts' => 'sometimes|integer|min:1',
            'time_limit'   => 'nullable|integer|min:1',
        ]));

        return $this->ok($quiz->fresh(), 'Quiz updated.');
    }

    public function destroyQuiz(Request $request, Quiz $quiz)
    {
        $this->authorizeCourse($request, $quiz->course);

        $quiz->delete();

        return $this->ok(null, 'Quiz deleted.');
    }

    public function storeQuestion(Request $request, Quiz $quiz)
    {
        $this->authorizeCourse($request, $quiz->course);

        $data = $request->validate([
            'title'            => 'required|string|max:500',
            'answers'          => 'required|array|min:2',
            'answers.*.title'  => 'required|string|max:500',
            'answers.*.is_correct' => 'required|boolean',
        ]);

        $question = $quiz->questions()->create(['title' => $data['title']]);

        foreach ($data['answers'] as $answer) {
            $question->answers()->create([
                'title'      => $answer['title'],
                'is_correct' => (bool) $answer['is_correct'],
            ]);
        }

        return $this->ok($question->load('answers'), 'Question created.', 201);
    }

    public function updateQuestion(Request $request, Question $question)
    {
        $this->authorizeCourse($request, $question->quiz->course);

        $question->update($request->validate([
            'title' => 'sometimes|string|max:500',
        ]));

        $data = $request->validate([
            'answers'              => 'sometimes|array|min:2',
            'answers.*.id'         => 'nullable|integer',
            'answers.*.title'      => 'required_with:answers|string|max:500',
            'answers.*.is_correct' => 'required_with:answers|boolean',
        ]);

        if (!empty($data['answers'])) {
            foreach ($data['answers'] as $answer) {
                if (!empty($answer['id'])) {
                    Answer::where('id', $answer['id'])
                        ->where('question_id', $question->id)
                        ->update(['title' => $answer['title'], 'is_correct' => (bool) $answer['is_correct']]);
                } else {
                    $question->answers()->create([
                        'title'      => $answer['title'],
                        'is_correct' => (bool) $answer['is_correct'],
                    ]);
                }
            }
        }

        return $this->ok($question->fresh()->load('answers'), 'Question updated.');
    }

    public function destroyQuestion(Request $request, Question $question)
    {
        $this->authorizeCourse($request, $question->quiz->course);

        $question->delete();

        return $this->ok(null, 'Question deleted.');
    }

    /**
     * GET /api/instructor/quizzes/{quiz}/submissions
     */
    public function submissions(Request $request, Quiz $quiz)
    {
        $this->authorizeCourse($request, $quiz->course);

        $attempts = $quiz->attempts()
            ->with('student:id,name,email')
            ->latest('id')
            ->paginate((int) $request->query('per_page', 15));

        return $this->paginated($attempts);
    }

    /**
     * POST /api/reviews/{review}/reply
     */
    public function replyToReview(Request $request, Review $review)
    {
        $this->authorizeCourse($request, $review->course);

        $data = $request->validate([
            'reply' => 'required|string|max:2000',
        ]);

        $review->update(['reply' => $data['reply'], 'replied_at' => now()]);

        return $this->ok($review->fresh(), 'Reply saved.');
    }

    private function authorizeCourse(Request $request, ?Course $course): void
    {
        abort_unless($course, 404);
        abort_unless(
            $request->user()->role === 'admin' || $course->instructor_id === $request->user()->id,
            403,
            'You do not own this course.'
        );
    }

    private function validateCourse(Request $request, ?Course $course = null): array
    {
        $data = $request->validate([
            'title'             => 'required|string|max:200|unique:courses,title' . ($course ? ',' . $course->id : ''),
            'short_description' => 'required|string|max:200',
            'description'       => 'required|string',
            'category_id'       => 'required|exists:categories,id',
            'level'             => 'required|string|in:beginner,intermediate,advanced',
            'language'          => 'nullable|string|max:50',
            'price'             => 'nullable|numeric|min:0',
            'image'             => 'nullable|string|max:255',
            'is_published'      => 'nullable|boolean',
            'what_you_learn'    => 'nullable|array',
            'requirements'      => 'nullable|string',
            'who_is_this_for'   => 'nullable|string',
            'duration_hours'    => 'nullable|integer|min:0',
            'duration_minutes'  => 'nullable|integer|min:0|max:59',
        ]);

        if (isset($data['what_you_learn']) && is_array($data['what_you_learn'])) {
            $data['what_you_learn'] = json_encode($data['what_you_learn'], JSON_UNESCAPED_UNICODE);
        }

        return $data;
    }
}
