<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class EnrollmentController extends Controller
{
    public function enroll(Course $course): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Please login to enroll.');
        }

        if (Auth::user()->role === 'instructor' && $course->instructor_id === Auth::id()) {
            return back()->with('error', 'You cannot enroll in your own course.');
        }

        $already = Enrollment::where('course_id', $course->id)
                             ->where('student_id', Auth::id())
                             ->exists();

        if ($already) {
            return back()->with('info', 'You are already enrolled in this course.');
        }

        Enrollment::create([
            'course_id'   => $course->id,
            'student_id'  => Auth::id(),
            'enrolled_at' => now(),
            'progress'    => 0,
            'status'      => 'active',
        ]);

        return redirect()->route('courses.show', $course->id)
                         ->with('success', "Successfully enrolled in {$course->title}!");
    }

    public function myCourses(Request $request)
    {
        $userId = Auth::id();

        $all = Enrollment::with(['course.instructor', 'course.sections.lessons'])
            ->where('student_id', $userId)
            ->latest()
            ->get();

        $counts = [
            'all'       => $all->count(),
            'progress'  => $all->filter(fn ($enrollment) => $enrollment->progress < 100)->count(),
            'completed' => $all->filter(fn ($enrollment) => $enrollment->progress >= 100)->count(),
        ];

        $tab = $request->get('tab', 'all');

        $enrollments = match ($tab) {
            'progress'  => $all->filter(fn ($enrollment) => $enrollment->progress < 100)->values(),
            'completed' => $all->filter(fn ($enrollment) => $enrollment->progress >= 100)->values(),
            default     => $all,
        };

        $certificates = Certificate::where('student_id', $userId)->get()->keyBy('course_id');

        return view('courses.my-courses', compact('enrollments', 'counts', 'certificates'));
    }
}
