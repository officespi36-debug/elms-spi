<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentGoal;
use App\Models\StudyDaily;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class StudentDashboardSeeder extends Seeder
{
    public function run(): void
    {
        $mjrIT = Major::where('code', 'MJR-IT-001')->first() ?? Major::first();

        // 1. Target Student Users
        $studentsToSeed = [
            [
                'email'        => 'kosalsensok582@gmail.com',
                'name'         => 'kosal sensok',
                'name_kh'      => 'កុសល សែនសុខ',
                'student_code' => 'SPI-2026-582',
                'phone'        => '096888555',
                'password'     => 'Kosalsensokpk@12pk',
            ],
            [
                'email'        => 'kosalsensok098@gmail.com',
                'name'         => 'kosal sensok',
                'name_kh'      => 'កុសល សែនសុខ',
                'student_code' => 'SPI-2026-098',
                'phone'        => '096888098',
                'password'     => 'Kosalsensokpk@12pk',
            ],
            [
                'email'        => 'ounmengly3@gmail.com',
                'name'         => 'Mengly Khun',
                'name_kh'      => 'ឃុន ម៉េងលី',
                'student_code' => 'SPI-2026-369',
                'phone'        => '012999888',
                'password'     => 'password',
            ],
            [
                'email'        => 'student@elms.com',
                'name'         => 'Chan Dara Student',
                'name_kh'      => 'ចាន់ ដារ៉ា',
                'student_code' => 'SPI-2026-001',
                'phone'        => '011222333',
                'password'     => 'password',
            ],
        ];

        $targetUsers = [];
        foreach ($studentsToSeed as $data) {
            $existing = User::where('email', $data['email'])->first();
            $code = $existing?->student_code;
            if (!$code) {
                $code = User::where('student_code', $data['student_code'])->exists()
                    ? 'SPI-2026-' . rand(600, 999)
                    : $data['student_code'];
            }

            $user = User::updateOrCreate(['email' => $data['email']], [
                'name'           => $data['name'],
                'name_kh'        => $data['name_kh'],
                'password'       => Hash::make($data['password']),
                'role'           => 'student',
                'student_code'   => $code,
                'phone'          => $data['phone'],
                'major_id'       => $mjrIT?->id,
                'academic_year'  => 'Academic Year 2026 – 2027',
                'status'         => 'active',
                'is_active'      => true,
                'login_attempts' => 0,
                'locked_until'   => null,
            ]);
            $targetUsers[$user->id] = $user;
        }

        // Also include any user matching Mengly Khun by name
        $existingMengly = User::where('name', 'like', '%Mengly%')
            ->orWhere('name_kh', 'like', '%ម៉េងលី%')
            ->get();
        foreach ($existingMengly as $em) {
            $targetUsers[$em->id] = $em;
        }

        // 2. Realistic 6-Course Curriculum with Real Database Course Codes
        // 3 In Progress + 2 Completed + 1 Not Started = 6 Total Courses
        $curriculum = [
            // In Progress: Web Development (Course 56)
            [
                'course_code' => 'CRS-IT-WD101',
                'status'      => 'active',
                'complete_n'  => 1, // 1 of 3 lessons completed, 1 in progress
                'enrolled_at' => now()->subDays(25),
            ],
            // In Progress: Plant Science (Course 60)
            [
                'course_code' => 'CRS-AG-PS101',
                'status'      => 'active',
                'complete_n'  => 1, // 1 of 3 lessons completed
                'enrolled_at' => now()->subDays(20),
            ],
            // In Progress: Tourism Basics (Course 58)
            [
                'course_code' => 'CRS-TM-TB101',
                'status'      => 'active',
                'complete_n'  => 2, // 2 of 3 lessons completed
                'enrolled_at' => now()->subDays(15),
            ],
            // Completed: C Programming (Course 57)
            [
                'course_code' => 'CRS-IT-CP101',
                'status'      => 'completed',
                'complete_n'  => 99, // 100% completed
                'cert_code'   => 'VER-CP101-8982',
                'cert_num'    => 'CERT-SPI-CP101-001',
                'grade'       => 'A',
                'score'       => 94,
                'quiz_score'  => 92,
                'enrolled_at' => now()->subDays(60),
            ],
            // Completed: English Grammar (Course 59)
            [
                'course_code' => 'CRS-EL-EG101',
                'status'      => 'completed',
                'complete_n'  => 99, // 100% completed
                'cert_code'   => 'VER-EG101-7712',
                'cert_num'    => 'CERT-SPI-EG101-002',
                'grade'       => 'A',
                'score'       => 90,
                'quiz_score'  => 88,
                'enrolled_at' => now()->subDays(55),
            ],
            // Not Started / Recently Enrolled: Hotel Management (Course 55)
            [
                'course_code' => 'TOUR-301',
                'status'      => 'active',
                'complete_n'  => 0, // 0% progress
                'enrolled_at' => now()->subDays(3),
            ],
        ];

        // 3. Apply the Curriculum to Each Target Student User
        foreach ($targetUsers as $studentUser) {
            foreach ($curriculum as $item) {
                $course = Course::where('code', $item['course_code'])->first();
                if (!$course) {
                    continue;
                }

                // 3.1 Enrollment Record
                Enrollment::updateOrCreate([
                    'student_id' => $studentUser->id,
                    'course_id'  => $course->id,
                ], [
                    'semester'    => 'Semester 1',
                    'status'      => $item['status'],
                    'enrolled_at' => $item['enrolled_at'],
                ]);

                // 3.2 Lessons & LessonProgress
                $lessons = $course->lessons()->orderBy('order')->get();
                $completedCount = 0;
                foreach ($lessons as $idx => $lesson) {
                    if ($item['complete_n'] > 0 && ($idx < $item['complete_n'] || $item['complete_n'] >= 90)) {
                        LessonProgress::updateOrCreate([
                            'user_id'   => $studentUser->id,
                            'lesson_id' => $lesson->id,
                        ], [
                            'percent'         => 100,
                            'watch_percent'   => 100,
                            'status'          => 'completed',
                            'seconds_watched' => $lesson->duration_seconds ?: 3600,
                            'completed_at'    => now()->subDays(10 - $idx),
                        ]);
                        $completedCount++;
                    } elseif ($item['status'] === 'active' && $idx === $item['complete_n']) {
                        // Current in-progress lesson (partially watched)
                        $duration = $lesson->duration_seconds ?: 1800;
                        $watched = (int) round($duration * 0.45);
                        LessonProgress::updateOrCreate([
                            'user_id'   => $studentUser->id,
                            'lesson_id' => $lesson->id,
                        ], [
                            'percent'           => 45,
                            'watch_percent'     => 45,
                            'status'            => 'in_progress',
                            'seconds_watched'   => $watched,
                            'completed_at'      => null,
                            'client_updated_at' => now(),
                        ]);
                    } else {
                        // Uncompleted lesson
                        LessonProgress::where('user_id', $studentUser->id)
                            ->where('lesson_id', $lesson->id)
                            ->delete();
                    }
                }

                // 3.3 Certificates (for Completed Courses)
                if ($item['status'] === 'completed') {
                    Certificate::updateOrCreate([
                        'student_id' => $studentUser->id,
                        'course_id'  => $course->id,
                    ], [
                        'certificate_number'   => $item['cert_num'] . '-' . $studentUser->id,
                        'verification_code'    => $item['cert_code'] . '-' . $studentUser->id,
                        'issued_at'            => now()->subDays(15),
                        'grade'                => $item['grade'],
                        'score'                => $item['score'],
                        'status'               => 'issued',
                        'show_reason_publicly' => true,
                    ]);

                    // 3.4 Quiz Attempt
                    $quiz = $course->quizzes()->first();
                    if ($quiz) {
                        QuizAttempt::updateOrCreate([
                            'user_id' => $studentUser->id,
                            'quiz_id' => $quiz->id,
                        ], [
                            'answers'        => json_encode(['q1' => 'A', 'q2' => 'B', 'q3' => 'C', 'score' => $item['quiz_score']]),
                            'score'          => $item['quiz_score'],
                            'passed'         => true,
                            'attempt_number' => 1,
                            'started_at'     => now()->subDays(16),
                            'submitted_at'   => now()->subDays(16)->addMinutes(25),
                        ]);
                    }
                } else {
                    Certificate::where('student_id', $studentUser->id)
                        ->where('course_id', $course->id)
                        ->delete();
                }
            }

            // 4. Seed Study Daily Time in MySQL
            if (Schema::hasTable('study_daily')) {
                $days = [
                    ['days_ago' => 6, 'kind' => 'lesson',   'seconds' => 5400],  // 1.5h
                    ['days_ago' => 5, 'kind' => 'practice', 'seconds' => 7200],  // 2h
                    ['days_ago' => 4, 'kind' => 'lesson',   'seconds' => 9000],  // 2.5h
                    ['days_ago' => 3, 'kind' => 'quiz',     'seconds' => 3600],  // 1h
                    ['days_ago' => 2, 'kind' => 'lesson',   'seconds' => 10800], // 3h
                    ['days_ago' => 1, 'kind' => 'practice', 'seconds' => 12600], // 3.5h
                    ['days_ago' => 0, 'kind' => 'lesson',   'seconds' => 7200],  // 2h
                ];
                foreach ($days as $d) {
                    $date = Carbon::now('Asia/Phnom_Penh')->subDays($d['days_ago'])->toDateString();
                    StudyDaily::updateOrCreate([
                        'user_id'    => $studentUser->id,
                        'study_date' => $date,
                        'kind'       => $d['kind'],
                    ], [
                        'seconds' => $d['seconds'],
                    ]);
                }
            }

            // 5. Seed Real Student Goals in MySQL
            if (Schema::hasTable('student_goals')) {
                $todayDate = Carbon::now('Asia/Phnom_Penh')->toDateString();
                $goals = [
                    [
                        'title'        => 'Review Unit 2: Core Methodologies in Web Dev',
                        'title_km'     => 'ពិនិត្យឡើងវិញមេរៀនទី២៖ Core Methodologies ក្នុង Web Dev',
                        'is_completed' => true,
                        'target_route' => '/student/my-courses/enrolled',
                    ],
                    [
                        'title'        => 'Complete Quiz: Hotel & Hospitality Practice',
                        'title_km'     => 'ធ្វើតេស្ត Quiz៖ ការអនុវត្តគ្រប់គ្រងបដិសណ្ឋារកិច្ច',
                        'is_completed' => false,
                        'target_route' => '/student/assessment/quizzes',
                    ],
                    [
                        'title'        => 'Submit Assignment: Tourism Marketing Plan',
                        'title_km'     => 'ដាក់កិច្ចការ Assignment៖ ផែនការទីផ្សារទេសចរណ៍',
                        'is_completed' => false,
                        'target_route' => '/student/assessment/assignments',
                    ],
                ];
                foreach ($goals as $g) {
                    StudentGoal::firstOrCreate([
                        'user_id' => $studentUser->id,
                        'title'   => $g['title'],
                    ], [
                        'title_km'     => $g['title_km'],
                        'is_completed' => $g['is_completed'],
                        'target_route' => $g['target_route'],
                        'goal_date'    => $todayDate,
                    ]);
                }
            }
        }
    }
}
