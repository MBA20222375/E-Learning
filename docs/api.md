# E-Learning REST API (week 5)

The Blade panel and the API run on the same database and the same models. The API
authenticates with **Laravel Sanctum** tokens: log in once, then send
`Authorization: Bearer {token}` with every protected request.

Base URL when running locally: `http://127.0.0.1:8000/api`

## Response format

Every endpoint answers with the same envelope.

Success:

```json
{
  "success": true,
  "data": { },
  "message": "Operation successful"
}
```

Error:

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": { "email": ["The email has already been taken."] }
}
```

Paginated lists add a `pagination` object:

```json
{
  "success": true,
  "data": [ ],
  "pagination": { "total": 5, "per_page": 15, "current_page": 1, "last_page": 1 },
  "message": "Operation successful"
}
```

Status codes: `200` ok, `201` created, `401` missing or invalid token, `403`
wrong role or not enrolled, `404` unknown resource, `422` validation or business
rule failure.

## Authentication

| Method | Endpoint | Auth | Body |
| --- | --- | --- | --- |
| POST | `/api/register` | public | `name`, `email`, `password`, `password_confirmation` |
| POST | `/api/login` | public | `email`, `password`, optional `device_name` |
| POST | `/api/logout` | token | – (revokes the current token) |
| GET | `/api/user` | token | – (profile plus stats) |
| PUT | `/api/user/profile` | token | `name`, `email`, `phone`, `bio`, `image` (jpg/png, max 2 MB) |
| PUT | `/api/user/password` | token | `current_password`, `password`, `password_confirmation` |

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"yasmin@elearning.test","password":"password"}'

# {"success":true,"data":{"user":{...},"token":"1|..."},"message":"Logged in successfully."}

curl http://127.0.0.1:8000/api/user -H 'Authorization: Bearer 1|...'
```

`/api/register` creates a **student** account. Login is throttled to 5 attempts
per minute per IP; register to 10.

## Catalogue (public)

| Method | Endpoint | Notes |
| --- | --- | --- |
| GET | `/api/categories` | every category with its course count |
| GET | `/api/courses` | filters: `search`, `category`, `level`, `min_price`, `max_price`, `sort` (`newest`, `price_asc`, `price_desc`, `rating`), `per_page` |
| GET | `/api/courses/{id}` | course with instructor, category, curriculum and reviews |
| GET | `/api/courses/{id}/content` | curriculum outline only |
| GET | `/api/courses/{id}/reviews` | paginated reviews |
| GET | `/api/certificates/verify/{reference}` | public certificate check |

## Student

| Method | Endpoint | Notes |
| --- | --- | --- |
| POST | `/api/courses/{id}/enroll` | idempotent; 201 on the first call |
| GET | `/api/student/courses` | my enrolments with progress |
| GET | `/api/student/courses/{id}` | lessons with completion state, plus the final test summary |
| POST | `/api/lessons/{id}/complete` | marks the lesson done and recalculates progress |
| GET | `/api/student/progress` | per-course progress and totals |
| GET | `/api/quizzes/{id}` | questions and answers, correctness hidden, attempts left |
| POST | `/api/quizzes/{id}/start` | opens an attempt |
| POST | `/api/quiz-attempts/{id}/submit` | body `{"answers":{"<question_id>":"<answer_id>"}}`; scores it, and on a pass issues the certificate |
| GET | `/api/quiz-attempts/{id}/results` | score plus per-question review |
| GET | `/api/certificates` | my certificates |
| GET | `/api/certificates/{id}` | one certificate with download and verify URLs |
| GET | `/api/certificates/{id}/download` | the PDF (mPDF) |
| POST | `/api/courses/{id}/reviews` | `rating` 1–5, `comment`; one review per course |
| DELETE | `/api/reviews/{id}` | my own review, or any review as admin |

The final test uses the same rules as the web panel: `pass_mark` (70 in the demo
data), `max_attempts`, optional `time_limit`, and a pass issues a certificate
with a unique `ELN-XXXX-XXXX` reference.

## Instructor (role `instructor` or `admin`)

| Method | Endpoint |
| --- | --- |
| GET | `/api/instructor/courses` |
| POST | `/api/instructor/courses` |
| PUT | `/api/instructor/courses/{id}` |
| DELETE | `/api/instructor/courses/{id}` |
| POST | `/api/instructor/courses/{id}/sections` |
| PUT | `/api/instructor/sections/{id}` |
| DELETE | `/api/instructor/sections/{id}` |
| POST | `/api/instructor/sections/{id}/lessons` |
| PUT | `/api/instructor/lessons/{id}` |
| DELETE | `/api/instructor/lessons/{id}` |
| POST | `/api/instructor/courses/{id}/quizzes` |
| PUT | `/api/instructor/quizzes/{id}` |
| DELETE | `/api/instructor/quizzes/{id}` |
| POST | `/api/quizzes/{id}/questions` |
| PUT | `/api/questions/{id}` |
| DELETE | `/api/questions/{id}` |
| GET | `/api/instructor/quizzes/{id}/submissions` |
| POST | `/api/reviews/{id}/reply` |

Course body: `title`, `short_description` (max 200), `description`,
`category_id`, `level` (`beginner|intermediate|advanced`), optional `language`,
`price`, `is_published`, `what_you_learn` (array), `requirements`,
`who_is_this_for`, `duration_hours`, `duration_minutes`.

Question body: `title` plus `answers` as an array of
`{"title": "...", "is_correct": true|false}`.

Ownership is enforced: an instructor can only touch their own courses, sections,
lessons, quizzes and questions.

## Admin (role `admin`)

| Method | Endpoint | Notes |
| --- | --- | --- |
| GET | `/api/admin/users` | filters `search`, `role`, `status`, `per_page` (default 15) |
| POST | `/api/admin/users` | `name`, `email`, `password`, `password_confirmation`, `role`, `status` |
| GET | `/api/admin/users/{id}` | user with courses and enrolments |
| PUT | `/api/admin/users/{id}` | cannot remove your own admin role |
| DELETE | `/api/admin/users/{id}` | cannot delete your own account |
| POST | `/api/admin/categories` | `name`, `description` |
| PUT | `/api/admin/categories/{id}` | |
| DELETE | `/api/admin/categories/{id}` | refused while the category still has courses |

## Example: enrol, take the final test, download the certificate

```bash
BASE=http://127.0.0.1:8000/api
TOKEN=$(curl -s -X POST $BASE/login -H 'Content-Type: application/json' \
  -d '{"email":"yasmin@elearning.test","password":"password"}' | jq -r .data.token)

curl -s -X POST $BASE/courses/2/enroll -H "Authorization: Bearer $TOKEN"
curl -s $BASE/student/courses/2 -H "Authorization: Bearer $TOKEN"

ATTEMPT=$(curl -s -X POST $BASE/quizzes/2/start -H "Authorization: Bearer $TOKEN" | jq -r .data.id)
curl -s -X POST $BASE/quiz-attempts/$ATTEMPT/submit -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' -d '{"answers":{"6":13,"7":16,"8":19}}'

curl -s $BASE/certificates -H "Authorization: Bearer $TOKEN"
curl -s -o certificate.pdf $BASE/certificates/1/download -H "Authorization: Bearer $TOKEN"
```

## Tests

`php artisan test` covers the API end to end: registration, login, the catalogue,
enrolment and lesson completion, the final test issuing a certificate, the PDF
download, public verification, instructor course creation and the role guards.
