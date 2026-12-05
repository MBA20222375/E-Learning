<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonUser;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->copyCourseImages();

        $admin = User::firstOrCreate(
            ['email' => 'admin@elearning.test'],
            [
                'name'     => 'محمود عبد الرحمن',
                'password' => Hash::make('password'),
                'role'     => 'admin',
                'phone'    => '01000000001',
                'bio'      => 'مدير المنصة',
                'status'   => true,
            ]
        );

        $instructors = [
            [
                'name'  => 'أحمد فتحي',
                'email' => 'ahmed@elearning.test',
                'phone' => '01000000002',
                'bio'   => 'مهندس برمجيات بخبرة 7 سنين في PHP و Laravel، بيدرّس تطوير الويب للمبتدئين.',
            ],
            [
                'name'  => 'منة الله سامي',
                'email' => 'menna@elearning.test',
                'phone' => '01000000003',
                'bio'   => 'مصممة واجهات ومحاضرة في التصميم الرقمي، شغالة مع فرق منتجات في مصر والخليج.',
            ],
        ];

        $instructorModels = [];
        foreach ($instructors as $instructor) {
            $instructorModels[] = User::firstOrCreate(
                ['email' => $instructor['email']],
                [
                    'name'     => $instructor['name'],
                    'password' => Hash::make('password'),
                    'role'     => 'instructor',
                    'phone'    => $instructor['phone'],
                    'bio'      => $instructor['bio'],
                    'status'   => true,
                ]
            );
        }

        $studentNames = [
            ['name' => 'ياسمين محمد', 'email' => 'yasmin@elearning.test', 'phone' => '01000000004'],
            ['name' => 'كريم السيد',  'email' => 'karim@elearning.test',  'phone' => '01000000005'],
            ['name' => 'سارة إبراهيم','email' => 'sara@elearning.test',   'phone' => '01000000006'],
        ];

        $students = [];
        foreach ($studentNames as $student) {
            $students[] = User::firstOrCreate(
                ['email' => $student['email']],
                [
                    'name'     => $student['name'],
                    'password' => Hash::make('password'),
                    'role'     => 'student',
                    'phone'    => $student['phone'],
                    'status'   => true,
                ]
            );
        }

        $categories = [];
        foreach ([
            'البرمجة وتطوير الويب',
            'التصميم',
            'التسويق الرقمي',
            'تحليل البيانات',
        ] as $name) {
            $categories[$name] = Category::firstOrCreate(['name' => $name], [
                'description' => 'كورسات ' . $name,
            ]);
        }

        $coursesData = [
            [
                'title'             => 'أساسيات تطوير الويب بـ Laravel',
                'short_description' => 'من الصفر لحد ما تبني تطبيق ويب كامل بـ Laravel و MySQL.',
                'description'       => 'كورس عملي بياخدك خطوة بخطوة من تنصيب Laravel لحد بناء لوحة تحكم كاملة، مع تمارين بعد كل قسم ومشروع نهائي.',
                'category'          => 'البرمجة وتطوير الويب',
                'instructor'        => 0,
                'level'             => 'beginner',
                'price'             => 0,
                'image'             => 'courses/laravel.jpg',
                'duration_hours'    => 8,
                'duration_minutes'  => 30,
                'lessons'           => [
                    ['section' => 'مقدمة الكورس', 'lessons' => [
                        ['title' => 'إيه هو Laravel وليه نتعلمه', 'type' => 'article', 'duration' => 8],
                        ['title' => 'تنصيب Laravel وإعداد المشروع', 'type' => 'article', 'duration' => 12],
                    ]],
                    ['section' => 'التعامل مع قاعدة البيانات', 'lessons' => [
                        ['title' => 'Migration و Seeder', 'type' => 'article', 'duration' => 15],
                        ['title' => 'Eloquent ORM والعلاقات', 'type' => 'article', 'duration' => 18],
                    ]],
                    ['section' => 'بناء التطبيق', 'lessons' => [
                        ['title' => 'Routing و Controllers', 'type' => 'article', 'duration' => 20],
                        ['title' => 'Blade Templates وبناء الواجهة', 'type' => 'article', 'duration' => 22],
                    ]],
                ],
                'quiz' => [
                    'title'    => 'الاختبار النهائي - أساسيات Laravel',
                    'pass'     => 70,
                    'questions' => [
                        [
                            'q' => 'إيه وظيفة الـ Migration في Laravel؟',
                            'answers' => [
                                ['تعريف هيكل جداول قاعدة البيانات', true],
                                ['تجميل واجهة المستخدم', false],
                                ['إرسال الإيميلات', false],
                                ['ضغط ملفات المشروع', false],
                            ],
                        ],
                        [
                            'q' => 'أنهي ملف بيعرّف الـ Routes في Laravel؟',
                            'answers' => [
                                ['routes/web.php', true],
                                ['config/app.php', false],
                                ['app/Models/User.php', false],
                                ['public/index.php', false],
                            ],
                        ],
                        [
                            'q' => 'الـ Eloquent ORM بيشتغل بنظام إيه؟',
                            'answers' => [
                                ['Active Record', true],
                                ['Data Mapper فقط', false],
                                ['SQL خام إجباري', false],
                                ['لا يشتغل مع MySQL', false],
                            ],
                        ],
                        [
                            'q' => 'أمر إنشاء Controller جديد في Laravel؟',
                            'answers' => [
                                ['php artisan make:controller', true],
                                ['php artisan create:controller', false],
                                ['composer make controller', false],
                                ['laravel new controller', false],
                            ],
                        ],
                        [
                            'q' => 'ملفات Blade بتتخزن في أنهي فولدر؟',
                            'answers' => [
                                ['resources/views', true],
                                ['public/views', false],
                                ['app/views', false],
                                ['storage/views', false],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title'             => 'PHP من الصفر للاحتراف',
                'short_description' => 'أساسيات لغة PHP عمليًا: المتغيرات، الدوال، الـ OOP، وربط قواعد البيانات.',
                'description'       => 'كورس تأسيسي في PHP يغطي الأساسيات والبرمجة الكائنية، وبينتهي بمشروع صغير لإدارة المهام.',
                'category'          => 'البرمجة وتطوير الويب',
                'instructor'        => 0,
                'level'             => 'beginner',
                'price'             => 450,
                'image'             => 'courses/php.jpg',
                'duration_hours'    => 6,
                'duration_minutes'  => 0,
                'lessons'           => [
                    ['section' => 'الأساسيات', 'lessons' => [
                        ['title' => 'المتغيرات وأنواع البيانات', 'type' => 'article', 'duration' => 10],
                        ['title' => 'الشروط والحلقات', 'type' => 'article', 'duration' => 14],
                    ]],
                    ['section' => 'البرمجة الكائنية', 'lessons' => [
                        ['title' => 'الكلاسات والكائنات', 'type' => 'article', 'duration' => 16],
                        ['title' => 'الوراثة والواجهات', 'type' => 'article', 'duration' => 18],
                    ]],
                ],
                'quiz' => [
                    'title'    => 'الاختبار النهائي - PHP',
                    'pass'     => 70,
                    'questions' => [
                        [
                            'q' => 'أنهي علامة بتستخدمها لتعريف متغير في PHP؟',
                            'answers' => [
                                ['$', true],
                                ['#', false],
                                ['@', false],
                                ['&', false],
                            ],
                        ],
                        [
                            'q' => 'الكلمة المفتاحية لتعريف كلاس؟',
                            'answers' => [
                                ['class', true],
                                ['struct', false],
                                ['object', false],
                                ['define', false],
                            ],
                        ],
                        [
                            'q' => 'دالة طباعة النص في PHP؟',
                            'answers' => [
                                ['echo', true],
                                ['print_line', false],
                                ['console.log', false],
                                ['write', false],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title'             => 'تصميم واجهات المستخدم UI/UX',
                'short_description' => 'مبادئ التصميم، الألوان، التايبوجرافي، وبناء واجهات عملية في Figma.',
                'description'       => 'كورس تصميم من أول مبادئ التجربة وصولًا لتسليم واجهة كاملة جاهزة للتطوير، مع مشروع تطبيق موبايل.',
                'category'          => 'التصميم',
                'instructor'        => 1,
                'level'             => 'intermediate',
                'price'             => 600,
                'image'             => 'courses/uiux.jpg',
                'duration_hours'    => 5,
                'duration_minutes'  => 45,
                'lessons'           => [
                    ['section' => 'أساسيات التصميم', 'lessons' => [
                        ['title' => 'مبادئ التصميم البصري', 'type' => 'article', 'duration' => 12],
                        ['title' => 'الألوان والتباين', 'type' => 'article', 'duration' => 10],
                    ]],
                    ['section' => 'Figma عملي', 'lessons' => [
                        ['title' => 'بناء شاشة تسجيل الدخول', 'type' => 'article', 'duration' => 20],
                        ['title' => 'الـ Components والـ Prototype', 'type' => 'article', 'duration' => 22],
                    ]],
                ],
                'quiz' => [
                    'title'    => 'الاختبار النهائي - UI/UX',
                    'pass'     => 70,
                    'questions' => [
                        [
                            'q' => 'إيه المقصود بـ Wireframe؟',
                            'answers' => [
                                ['مخطط مبدئي لتوزيع العناصر على الشاشة', true],
                                ['صورة نهائية عالية الجودة', false],
                                ['كود HTML جاهز', false],
                                ['ملف صوتي للتعليق', false],
                            ],
                        ],
                        [
                            'q' => 'ليه بنهتم بنسبة التباين بين النص والخلفية؟',
                            'answers' => [
                                ['لتحسين القراءة وإمكانية الوصول', true],
                                ['لتقليل حجم الملف', false],
                                ['لتسريع التحميل', false],
                                ['لتوفير مساحة التخزين', false],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title'             => 'التسويق الرقمي للمبتدئين',
                'short_description' => 'خطة تسويق كاملة: المحتوى، السوشيال ميديا، والإعلانات المدفوعة.',
                'description'       => 'كورس بيشرح إزاي تبني خطة تسويق رقمي واقعية لمشروع صغير، من تحديد الجمهور لحد قياس النتائج.',
                'category'          => 'التسويق الرقمي',
                'instructor'        => 1,
                'level'             => 'beginner',
                'price'             => 350,
                'image'             => 'courses/marketing.jpg',
                'duration_hours'    => 4,
                'duration_minutes'  => 15,
                'lessons'           => [
                    ['section' => 'قبل ما تبدأ', 'lessons' => [
                        ['title' => 'تحديد الجمهور المستهدف', 'type' => 'article', 'duration' => 9],
                        ['title' => 'دراسة المنافسين', 'type' => 'article', 'duration' => 11],
                    ]],
                    ['section' => 'التنفيذ', 'lessons' => [
                        ['title' => 'بناء خطة محتوى شهرية', 'type' => 'article', 'duration' => 13],
                        ['title' => 'أساسيات الإعلانات المدفوعة', 'type' => 'article', 'duration' => 15],
                    ]],
                ],
                'quiz' => [
                    'title'    => 'الاختبار النهائي - التسويق الرقمي',
                    'pass'     => 70,
                    'questions' => [
                        [
                            'q' => 'أول خطوة في أي خطة تسويق ناجحة؟',
                            'answers' => [
                                ['تحديد الجمهور المستهدف', true],
                                ['تشغيل إعلان فورًا', false],
                                ['تصميم لوجو', false],
                                ['شراء متابعين', false],
                            ],
                        ],
                        [
                            'q' => 'إيه المقصود بـ CTR في الإعلانات؟',
                            'answers' => [
                                ['نسبة النقرات على الإعلان', true],
                                ['تكلفة الطباعة', false],
                                ['عدد المتابعين', false],
                                ['مدة الحملة', false],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title'             => 'تحليل البيانات بـ Excel',
                'short_description' => 'من الجداول البسيطة للـ Pivot Tables والرسوم البيانية وتحليل الأرقام.',
                'description'       => 'كورس عملي في Excel لمحللي البيانات المبتدئين: دوال البحث، الجداول المحورية، وتنظيف البيانات.',
                'category'          => 'تحليل البيانات',
                'instructor'        => 0,
                'level'             => 'beginner',
                'price'             => 0,
                'image'             => 'courses/excel.jpg',
                'duration_hours'    => 3,
                'duration_minutes'  => 30,
                'lessons'           => [
                    ['section' => 'الأساسيات', 'lessons' => [
                        ['title' => 'تنسيق الجداول والدوال الأساسية', 'type' => 'article', 'duration' => 12],
                        ['title' => 'VLOOKUP و INDEX/MATCH', 'type' => 'article', 'duration' => 16],
                    ]],
                    ['section' => 'التحليل', 'lessons' => [
                        ['title' => 'Pivot Tables', 'type' => 'article', 'duration' => 18],
                        ['title' => 'الرسوم البيانية والملخصات', 'type' => 'article', 'duration' => 14],
                    ]],
                ],
                'quiz' => [
                    'title'    => 'الاختبار النهائي - Excel',
                    'pass'     => 70,
                    'questions' => [
                        [
                            'q' => 'دالة البحث عن قيمة في عمود أول ثم إرجاع قيمة من عمود تاني؟',
                            'answers' => [
                                ['VLOOKUP', true],
                                ['SUMIF', false],
                                ['COUNTIF', false],
                                ['CONCAT', false],
                            ],
                        ],
                        [
                            'q' => 'أداة بتلخص بيانات كبيرة في جدول تفاعلي؟',
                            'answers' => [
                                ['Pivot Table', true],
                                ['Filter', false],
                                ['Freeze Panes', false],
                                ['Text to Columns', false],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($coursesData as $data) {
            $course = Course::firstOrCreate(
                ['title' => $data['title']],
                [
                    'short_description' => $data['short_description'],
                    'description'       => $data['description'],
                    'what_you_learn'    => 'تطبيق عملي خطوة بخطوة|مشروع نهائي كامل|متابعة بعد كل قسم',
                    'requirements'      => 'كمبيوتر شخصي وإنترنت',
                    'who_is_this_for'   => 'المبتدئين اللي عايزين يدخلوا المجال',
                    'level'             => $data['level'],
                    'language'          => 'العربية',
                    'price'             => $data['price'],
                    'category_id'       => $categories[$data['category']]->id,
                    'instructor_id'     => $instructorModels[$data['instructor']]->id,
                    'duration_hours'    => $data['duration_hours'],
                    'duration_minutes'  => $data['duration_minutes'],
                    'is_published'      => true,
                    'image'             => $data['image'],
                ]
            );

            foreach ($data['lessons'] as $sectionIndex => $sectionData) {
                $section = Section::firstOrCreate(
                    ['course_id' => $course->id, 'title' => $sectionData['section']],
                    ['order' => $sectionIndex + 1]
                );

                foreach ($sectionData['lessons'] as $lessonIndex => $lessonData) {
                    Lesson::firstOrCreate(
                        ['section_id' => $section->id, 'title' => $lessonData['title']],
                        [
                            'type'     => $lessonData['type'],
                            'content'  => '<p>في الدرس ده بنشرح ' . $lessonData['title']
                                . ' خطوة بخطوة مع مثال عملي، وفي آخر الدرس تمرين صغير تقدر تطبقه بنفسك.</p>'
                                . '<ul><li>شرح المفهوم</li><li>مثال عملي</li><li>تمرين</li></ul>',
                            'duration' => $lessonData['duration'],
                            'order'    => $lessonIndex + 1,
                        ]
                    );
                }
            }

            $quiz = Quiz::firstOrCreate(
                ['course_id' => $course->id, 'title' => $data['quiz']['title']],
                [
                    'description'  => 'اختبار نهائي قصير على أهم النقاط في الكورس.',
                    'pass_mark'    => $data['quiz']['pass'],
                    'max_attempts' => 3,
                ]
            );

            foreach ($data['quiz']['questions'] as $questionData) {
                $question = Question::firstOrCreate(
                    ['quiz_id' => $quiz->id, 'title' => $questionData['q']]
                );

                foreach ($questionData['answers'] as [$answerText, $isCorrect]) {
                    Answer::firstOrCreate(
                        ['question_id' => $question->id, 'title' => $answerText],
                        ['is_correct' => $isCorrect]
                    );
                }
            }
        }

        $this->seedStudentProgress($students);
    }

    /**
     * Believable student progress: one finished course with a certificate,
     * two courses still in progress.
     */
    private function seedStudentProgress(array $students): void
    {
        $courses = Course::with(['sections.lessons', 'instructor'])->orderBy('id')->get();

        if ($courses->count() < 3) {
            return;
        }

        $completedCourse = $courses[0];
        $inProgressCourse = $courses[1];
        $startedCourse = $courses[2];

        $first = $students[0];

        // Finished course: every lesson complete, quiz passed, certificate issued.
        $enrollment = Enrollment::firstOrCreate(
            ['student_id' => $first->id, 'course_id' => $completedCourse->id],
            [
                'enrolled_at'     => now()->subDays(21),
                'progress'        => 100,
                'status'          => 'completed',
                'completion_date' => now()->subDays(6),
            ]
        );

        foreach ($completedCourse->sections->flatMap->lessons as $lesson) {
            LessonUser::firstOrCreate(
                ['user_id' => $first->id, 'lesson_id' => $lesson->id],
                ['is_completed' => true]
            );
        }

        $quiz = Quiz::where('course_id', $completedCourse->id)->first();

        if ($quiz) {
            $attempt = QuizAttempt::firstOrCreate(
                ['student_id' => $first->id, 'quiz_id' => $quiz->id, 'status' => 'completed'],
                [
                    'score'           => 90,
                    'total_questions' => $quiz->questions()->count(),
                    'correct_answers' => max(1, $quiz->questions()->count() - 1),
                    'is_passed'       => true,
                    'started_at'      => now()->subDays(6)->subMinutes(9),
                    'finished_at'     => now()->subDays(6),
                ]
            );

            Certificate::firstOrCreate(
                ['student_id' => $first->id, 'course_id' => $completedCourse->id],
                [
                    'reference'   => Certificate::newReference(),
                    'final_score' => 90,
                    'issued_at'   => now()->subDays(6),
                ]
            );
        }

        // Second course: halfway through.
        Enrollment::firstOrCreate(
            ['student_id' => $first->id, 'course_id' => $inProgressCourse->id],
            [
                'enrolled_at' => now()->subDays(10),
                'progress'    => 50,
                'status'      => 'active',
            ]
        );

        $inProgressLessons = $inProgressCourse->sections->flatMap->lessons;
        $half = (int) ceil($inProgressLessons->count() / 2);

        foreach ($inProgressLessons->take($half) as $lesson) {
            LessonUser::firstOrCreate(
                ['user_id' => $first->id, 'lesson_id' => $lesson->id],
                ['is_completed' => true]
            );
        }

        // Third course: just started by another student.
        $second = $students[1];

        Enrollment::firstOrCreate(
            ['student_id' => $second->id, 'course_id' => $startedCourse->id],
            [
                'enrolled_at' => now()->subDays(3),
                'progress'    => 25,
                'status'      => 'active',
            ]
        );

        $startedLessons = $startedCourse->sections->flatMap->lessons;
        foreach ($startedLessons->take(1) as $lesson) {
            LessonUser::firstOrCreate(
                ['user_id' => $second->id, 'lesson_id' => $lesson->id],
                ['is_completed' => true]
            );
        }

        Enrollment::firstOrCreate(
            ['student_id' => $students[2]->id, 'course_id' => $inProgressCourse->id],
            [
                'enrolled_at' => now()->subDays(2),
                'progress'    => 0,
                'status'      => 'active',
            ]
        );
    }

    /**
     * Course thumbnails are stored on the public disk.
     */
    private function copyCourseImages(): void
    {
        $target = storage_path('app/public/courses');

        if (!File::isDirectory($target)) {
            File::makeDirectory($target, 0775, true, true);
        }

        $sources = [
            'laravel.jpg'   => 'product-1.jpg',
            'php.jpg'       => 'product-2.jpg',
            'uiux.jpg'      => 'product-3.jpg',
            'marketing.jpg' => 'product-4.jpg',
            'excel.jpg'     => 'product-5.jpg',
        ];

        foreach ($sources as $destination => $source) {
            $sourcePath = public_path('assets/img/' . $source);

            if (File::exists($sourcePath) && !File::exists($target . '/' . $destination)) {
                File::copy($sourcePath, $target . '/' . $destination);
            }
        }
    }
}
