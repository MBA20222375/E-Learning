<?php

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;

test('the root url redirects guests to the login page', function () {
    $this->get('/')->assertRedirect('/login');
});

test('the course catalog is public', function () {
    $this->get('/courses')->assertStatus(200);
});

test('a student can pass the final test and receive a certificate', function () {
    $this->seed();

    $student = User::where('email', 'karim@elearning.test')->firstOrFail();
    $course = Course::where('title', 'أساسيات تطوير الويب بـ Laravel')->firstOrFail();
    $quiz = Quiz::where('course_id', $course->id)->firstOrFail();

    $this->actingAs($student);

    $this->post("/courses/{$course->id}/enroll");

    $answers = [];
    foreach ($quiz->questions as $question) {
        $answers[$question->id] = $question->answers->firstWhere('is_correct', true)->id;
    }

    $response = $this->post("/courses/{$course->id}/final-test", ['answers' => $answers]);

    $attempt = $student->enrollments()->where('course_id', $course->id)->firstOrFail();
    expect($attempt->progress)->toBe(100);

    $certificate = Certificate::where('student_id', $student->id)
        ->where('course_id', $course->id)
        ->first();

    expect($certificate)->not->toBeNull();
    expect($certificate->reference)->toStartWith('ELN-');
    expect($certificate->final_score)->toBe(100);

    $response->assertRedirect();

    $this->get("/verify/{$certificate->reference}")->assertStatus(200);
});

test('a wrong reference is reported as unknown on the verify page', function () {
    $this->get('/verify/ELN-NOPE-NOPE')
        ->assertStatus(200)
        ->assertSee('No certificate matches this reference');
});
