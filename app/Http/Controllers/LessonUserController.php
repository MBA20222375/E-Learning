<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonUser;
use App\Models\Quiz;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class LessonUserController extends Controller
{
    public function learn(Course $course, Lesson $lesson)
    {
        $userId = Auth::id();

        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $userId)
            ->firstOrFail();

        $course->load(['sections.lessons']);
        $sections = $course->sections;

        $allLessons = $sections->flatMap->lessons->values();

        $completedLessons = LessonUser::where('user_id', $userId)
            ->where('is_completed', true)
            ->pluck('lesson_id')
            ->toArray();

        $isCompleted = in_array($lesson->id, $completedLessons);

        $currentIndex = $allLessons->search(fn ($item) => $item->id === $lesson->id);
        $prevLesson   = $currentIndex !== false && $currentIndex > 0
            ? $allLessons[$currentIndex - 1]
            : null;
        $nextLesson   = $currentIndex !== false
            ? ($allLessons[$currentIndex + 1] ?? null)
            : null;

        $isLastLesson = $nextLesson === null;

        $quiz = Quiz::where('course_id', $course->id)->with('questions')->first();

        return view('courses.learn', compact(
            'course', 'lesson', 'sections',
            'completedLessons', 'prevLesson', 'nextLesson',
            'enrollment', 'isCompleted', 'isLastLesson', 'quiz'
        ));
    }

    public function complete(Lesson $lesson)
    {
        $userId = Auth::id();

        $enrolled = Enrollment::where('course_id', $lesson->section->course_id)
            ->where('student_id', $userId)
            ->exists();

        abort_unless($enrolled, 403);

        LessonUser::updateOrCreate(
            ['user_id' => $userId, 'lesson_id' => $lesson->id],
            ['is_completed' => true]
        );

        $section = $lesson->section;
        $course  = $section->course;

        $course->load('sections.lessons');

        $allLessons    = $course->sections->flatMap->lessons->values();
        $totalLessons  = $allLessons->count();

        $completedCount = LessonUser::where('user_id', $userId)
            ->whereIn('lesson_id', $allLessons->pluck('id'))
            ->where('is_completed', true)
            ->count();

        $progress = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;

        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $userId)
            ->first();

        $enrollment?->update([
            'progress' => $progress,
            'status'   => $progress >= 100 ? 'completed' : 'active',
        ]);

        $currentIndex = $allLessons->search(fn ($item) => $item->id === $lesson->id);
        $nextLesson   = $currentIndex !== false ? ($allLessons[$currentIndex + 1] ?? null) : null;

        if ($nextLesson) {
            return redirect()
                ->route('learn', [$course->id, $nextLesson->id])
                ->with('success', 'تم إنهاء الدرس، ودي الحاجة اللي بعده.');
        }

        // Last lesson done: send the student to the final test when the course has one.
        $quiz = Quiz::where('course_id', $course->id)->first();

        if ($quiz) {
            return redirect()
                ->route('final-test.show', $course->id)
                ->with('success', 'خلصت كل الدروس. جاي الاختبار النهائي والشهادة.');
        }

        return redirect()
            ->route('my-courses')
            ->with('success', 'مبروك! خلصت الكورس.');
    }
}
