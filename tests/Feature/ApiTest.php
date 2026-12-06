<?php

use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;

beforeEach(function () {
    $this->seed();
});

function apiToken(string $email): string
{
    return User::where('email', $email)->firstOrFail()->createToken('test')->plainTextToken;
}

test('the public catalogue and categories are reachable without a token', function () {
    $this->getJson('/api/courses')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data', 'pagination' => ['total', 'per_page', 'current_page', 'last_page']]);

    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('a student can log in and read their own profile', function () {
    $token = apiToken('yasmin@elearning.test');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.user.email', 'yasmin@elearning.test')
        ->assertJsonStructure(['data' => ['stats' => ['enrolled_courses', 'certificates']]]);
});

test('bad credentials are rejected with the error envelope', function () {
    $this->postJson('/api/login', ['email' => 'yasmin@elearning.test', 'password' => 'wrong-password'])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

test('protected endpoints refuse requests without a token', function () {
    $this->getJson('/api/user')
        ->assertStatus(401)
        ->assertJsonPath('success', false);
});

test('a new student can register, enrol, complete lessons and read progress', function () {
    $token = $this->postJson('/api/register', [
        'name'                  => 'طالب جديد',
        'email'                 => 'new.student@elearning.test',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ])->assertCreated()->json('data.token');

    $course = Course::where('is_published', true)->firstOrFail();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/courses/{$course->id}/enroll")
        ->assertCreated()
        ->assertJsonPath('success', true);

    $lessonId = $course->sections()->first()->lessons()->first()->id;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/lessons/{$lessonId}/complete")
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/student/progress')
        ->assertOk()
        ->assertJsonPath('data.enrolled_courses', 1)
        ->assertJsonPath('data.courses.0.progress', fn ($progress) => $progress > 0);
});

test('the final test issues a certificate that can be downloaded and verified', function () {
    $token = apiToken('sara@elearning.test');
    $course = Course::where('is_published', true)->firstOrFail();
    $quiz = Quiz::where('course_id', $course->id)->firstOrFail();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/courses/{$course->id}/enroll")
        ->assertCreated();

    $attemptId = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/quizzes/{$quiz->id}/start")
        ->assertCreated()
        ->json('data.id');

    $answers = [];
    foreach ($quiz->questions as $question) {
        $answers[$question->id] = $question->answers->firstWhere('is_correct', true)->id;
    }

    $result = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/quiz-attempts/{$attemptId}/submit", ['answers' => $answers])
        ->assertOk()
        ->assertJsonPath('data.passed', true);

    $reference = $result->json('data.certificate.reference');
    expect($reference)->toStartWith('ELN-');

    $certificateId = $result->json('data.certificate.id');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->get("/api/certificates/{$certificateId}/download")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->getJson("/api/certificates/verify/{$reference}")
        ->assertOk()
        ->assertJsonPath('data.valid', true);
});

test('an instructor can create a course with a section and a lesson', function () {
    $token = apiToken('ahmed@elearning.test');
    $categoryId = \App\Models\Category::first()->id;

    $courseId = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/instructor/courses', [
            'title'             => 'كورس تجريبي من الـ API',
            'short_description' => 'وصف قصير للكورس التجريبي',
            'description'       => 'وصف كامل للكورس التجريبي',
            'category_id'       => $categoryId,
            'level'             => 'beginner',
            'price'             => 0,
        ])
        ->assertCreated()
        ->json('data.id');

    $sectionId = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/instructor/courses/{$courseId}/sections", ['title' => 'القسم الأول'])
        ->assertCreated()
        ->json('data.id');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/instructor/sections/{$sectionId}/lessons", [
            'title'   => 'الدرس الأول',
            'type'    => 'article',
            'content' => 'محتوى الدرس',
        ])
        ->assertCreated()
        ->assertJsonPath('data.title', 'الدرس الأول');
});

test('admin endpoints list users', function () {
    $adminToken = apiToken('admin@elearning.test');

    $this->withHeader('Authorization', "Bearer {$adminToken}")
        ->getJson('/api/admin/users?role=student')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('pagination.per_page', 15);
});

test('a student is refused on admin endpoints', function () {
    $studentToken = apiToken('sara@elearning.test');

    $this->withHeader('Authorization', "Bearer {$studentToken}")
        ->getJson('/api/admin/users')
        ->assertStatus(403)
        ->assertJsonPath('success', false);
});
