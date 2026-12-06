<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\InstructorController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API (week 5)
|--------------------------------------------------------------------------
| Token authentication through Sanctum: POST /api/login or /api/register,
| then send "Authorization: Bearer {token}" on every protected request.
| Answers use the same envelope everywhere:
|   { success, data, message }  /  { success, message, errors }
*/

// Public
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::get('categories', [CatalogController::class, 'categories']);
Route::get('courses', [CatalogController::class, 'index']);
Route::get('courses/{course}', [CatalogController::class, 'show']);
Route::get('courses/{course}/content', [CatalogController::class, 'content']);
Route::get('courses/{course}/reviews', [CatalogController::class, 'reviews']);
Route::get('certificates/verify/{reference}', [StudentController::class, 'verify']);

// Any signed in user
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'me']);
    Route::put('user/profile', [AuthController::class, 'updateProfile']);
    Route::put('user/password', [AuthController::class, 'updatePassword']);

    // Student
    Route::post('courses/{course}/enroll', [StudentController::class, 'enroll']);
    Route::get('student/courses', [StudentController::class, 'myCourses']);
    Route::get('student/courses/{course}', [StudentController::class, 'learningCourse']);
    Route::post('lessons/{lesson}/complete', [StudentController::class, 'completeLesson']);
    Route::get('student/progress', [StudentController::class, 'progress']);

    Route::get('quizzes/{quiz}', [StudentController::class, 'quiz']);
    Route::post('quizzes/{quiz}/start', [StudentController::class, 'startQuiz']);
    Route::post('quiz-attempts/{attempt}/submit', [StudentController::class, 'submitQuiz']);
    Route::get('quiz-attempts/{attempt}/results', [StudentController::class, 'quizResults']);

    Route::get('certificates', [StudentController::class, 'certificates']);
    Route::get('certificates/{certificate}', [StudentController::class, 'certificate']);
    Route::get('certificates/{certificate}/download', [StudentController::class, 'downloadCertificate']);

    Route::post('courses/{course}/reviews', [CatalogController::class, 'storeReview']);
    Route::delete('reviews/{review}', [AdminController::class, 'destroyReview']);

    // Instructor (and admin)
    Route::middleware('api.role:instructor,admin')->group(function () {
        Route::get('instructor/courses', [InstructorController::class, 'courses']);
        Route::post('instructor/courses', [InstructorController::class, 'storeCourse']);
        Route::put('instructor/courses/{course}', [InstructorController::class, 'updateCourse']);
        Route::delete('instructor/courses/{course}', [InstructorController::class, 'destroyCourse']);

        Route::post('instructor/courses/{course}/sections', [InstructorController::class, 'storeSection']);
        Route::put('instructor/sections/{section}', [InstructorController::class, 'updateSection']);
        Route::delete('instructor/sections/{section}', [InstructorController::class, 'destroySection']);
        Route::post('instructor/sections/{section}/lessons', [InstructorController::class, 'storeLesson']);
        Route::put('instructor/lessons/{lesson}', [InstructorController::class, 'updateLesson']);
        Route::delete('instructor/lessons/{lesson}', [InstructorController::class, 'destroyLesson']);

        Route::post('instructor/courses/{course}/quizzes', [InstructorController::class, 'storeQuiz']);
        Route::put('instructor/quizzes/{quiz}', [InstructorController::class, 'updateQuiz']);
        Route::delete('instructor/quizzes/{quiz}', [InstructorController::class, 'destroyQuiz']);
        Route::post('quizzes/{quiz}/questions', [InstructorController::class, 'storeQuestion']);
        Route::put('questions/{question}', [InstructorController::class, 'updateQuestion']);
        Route::delete('questions/{question}', [InstructorController::class, 'destroyQuestion']);
        Route::get('instructor/quizzes/{quiz}/submissions', [InstructorController::class, 'submissions']);
        Route::post('reviews/{review}/reply', [InstructorController::class, 'replyToReview']);
    });

    // Admin
    Route::middleware('api.role:admin')->group(function () {
        Route::get('admin/users', [AdminController::class, 'users']);
        Route::post('admin/users', [AdminController::class, 'storeUser']);
        Route::get('admin/users/{user}', [AdminController::class, 'showUser']);
        Route::put('admin/users/{user}', [AdminController::class, 'updateUser']);
        Route::delete('admin/users/{user}', [AdminController::class, 'destroyUser']);

        Route::post('admin/categories', [AdminController::class, 'storeCategory']);
        Route::put('admin/categories/{category}', [AdminController::class, 'updateCategory']);
        Route::delete('admin/categories/{category}', [AdminController::class, 'destroyCategory']);
    });
});
