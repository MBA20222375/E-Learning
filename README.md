# E-Learning | منصة كورسات عربية

An Arabic-first e-learning platform: instructors build courses from sections and lessons, students enrol and learn at their own pace, take a timed final test, and download a verifiable PDF certificate when they pass.

![Course catalog](docs/screenshots/catalog.png)

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Admin | admin@elearning.test | password |
| Instructor | ahmed@elearning.test | password |
| Student | yasmin@elearning.test | password |

The seed data is demo content (Arabic courses, lessons, quizzes, enrolments and one issued certificate) and can be re-created at any time with `php artisan migrate:fresh --seed`.

## Tech stack

- PHP 8.3+, **Laravel 13**
- **MySQL** (SQLite supported for local work) with Eloquent ORM and migrations
- **Blade** templates + Bootstrap 5 (NiceAdmin layout), vanilla JS for the quiz stepper and timer
- **mPDF** for the bilingual (Arabic/English) certificate PDF
- Role-based access control through a `role` middleware: admin, instructor, student

## Features

- **Courses** - catalog with search, category and level filters, sorting and pagination; course detail page with curriculum, requirements and instructor card.
- **Sections and lessons** - ordered sections, video/article/PDF lessons, free-preview flag, durations; instructors create, edit, reorder and delete their own content.
- **Enrolment** - free enrolment, one enrolment per student per course, guarded against enrolling in your own course.
- **Progress tracking** - per-lesson completion, percentage recalculated on every completion, "continue where you left off" from My Courses.
- **Final test** - one question at a time with a question navigator, optional countdown timer with auto-submit, 70% pass mark, limited attempts, previous attempts table.
- **Results** - score, pass/fail, time taken, attempts left, and a per-question answer review showing the correct answer.
- **Certificates** - issued automatically on a pass with a unique reference (e.g. `ELN-DEBD-DGVU`), downloadable as a bilingual PDF, plus a public verification page at `/verify/{reference}` that needs no login.
- **Roles** - admin manages users, courses, categories and enrolments; instructors manage only their own courses and students; students see the learning experience.
- **Student dashboard** - enrolled courses, completed courses and certificates earned.

| Student dashboard | My courses (All / In progress / Completed) |
|---|---|
| ![](docs/screenshots/student-dashboard.png) | ![](docs/screenshots/my-courses.png) |

| Lesson player | Final test |
|---|---|
| ![](docs/screenshots/lesson.png) | ![](docs/screenshots/final-test.png) |

| Test result with answer review | Certificates |
|---|---|
| ![](docs/screenshots/test-result.png) | ![](docs/screenshots/certificates.png) |

## How to run locally

```bash
composer install
cp .env.example .env
php artisan key:generate

# SQLite for local work
touch database/database.sqlite
# in .env: DB_CONNECTION=sqlite and DB_DATABASE=/absolute/path/to/database/database.sqlite

php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Open http://127.0.0.1:8000 and sign in with one of the demo accounts above.

For MySQL, set `DB_CONNECTION=mysql` with `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env` before running the migrations.

## Certificate flow

1. Student completes every lesson in a course.
2. The final test opens with the course quiz (pass mark and attempt limit come from the `quizzes` table).
3. On a pass, a certificate row is created with a unique reference and the enrolment is marked completed.
4. `GET /certificates/{id}/download` renders the PDF through mPDF; `GET /verify/{reference}` is the public check.

## Project structure

```
app/Http/Controllers   Course, section, lesson, enrolment, quiz and certificate controllers
app/Models             Course, Section, Lesson, Quiz, Question, Answer, QuizAttempt, Certificate
database/migrations    Schema, including quiz pass mark / attempts and certificate references
database/seeders       DemoContentSeeder: Arabic demo courses, quizzes, progress and a certificate
resources/views        Blade templates (courses, certificates, admin, instructor, student)
routes/web.php         Web routes with role middleware
```

## Tests

```bash
php artisan test
```
