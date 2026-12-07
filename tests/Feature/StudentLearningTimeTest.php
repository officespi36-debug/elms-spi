<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Module;
use App\Models\StudyDaily;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentLearningTimeTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $otherStudent;
    private User $teacher;
    private Major $major;
    private Subject $subject;

    protected function beforeRefreshingDatabase(): void
    {
        Schema::disableForeignKeyConstraints();
    }

    protected function afterRefreshingDatabase(): void
    {
        Schema::enableForeignKeyConstraints();
    }

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['study_daily', 'lesson_progress', 'enrollments', 'lessons', 'modules', 'courses', 'subjects', 'majors', 'departments', 'faculties', 'users'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }

        $faculty = Faculty::create([
            'name'    => 'Science & Technology',
            'name_kh' => 'វិទ្យាសាស្ត្រ និងបច្ចេកវិទ្យា',
            'code'    => 'FST',
        ]);

        $department = Department::create([
            'faculty_id' => $faculty->id,
            'name'       => 'Computing',
            'name_kh'    => 'កុំព្យូទ័រ',
            'code'       => 'COMP',
        ]);

        $this->major = Major::create([
            'department_id' => $department->id,
            'name'          => 'Information Technology',
            'name_kh'       => 'បច្ចេកវិទ្យាព័ត៌មាន',
            'code'          => 'IT',
        ]);

        $this->subject = Subject::create([
            'major_id' => $this->major->id,
            'name'     => 'Web Development',
            'name_kh'  => 'ការអភិវឌ្ឍន៍គេហទំព័រ',
            'code'     => 'WEB101',
        ]);

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'name' => 'Dr. Mengly Chea',
        ]);

        $this->student = User::factory()->create([
            'role'     => 'student',
            'major_id' => $this->major->id,
        ]);

        $this->otherStudent = User::factory()->create([
            'role'     => 'student',
            'major_id' => $this->major->id,
        ]);
    }

    private function createCourseWithLessons(string $title, string $code, int $lessonCount): array
    {
        $course = Course::create([
            'title'       => $title,
            'title_kh'    => $title,
            'code'        => $code,
            'description' => 'Course description',
            'status'      => 'published',
            'teacher_id'  => $this->teacher->id,
            'major_id'    => $this->major->id,
            'subject_id'  => $this->subject->id,
        ]);

        $lessons = [];
        if ($lessonCount > 0) {
            $module = Module::create([
                'course_id' => $course->id,
                'title'     => 'Module 1',
                'kh_title'  => 'ជំពូក ១',
                'order'     => 1,
            ]);

            for ($i = 1; $i <= $lessonCount; $i++) {
                $lessons[] = Lesson::create([
                    'course_id'        => $course->id,
                    'module_id'        => $module->id,
                    'title'            => "Lesson {$i}",
                    'kh_title'         => "មេរៀនទី {$i}",
                    'type'             => 'video',
                    'duration_seconds' => 1800,
                    'order'            => $i,
                ]);
            }
        }

        return [$course, $lessons];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/student/progress/learning-time');
        $response->assertRedirect('/login');
    }

    public function test_student_with_no_enrollment_sees_zero_real_metrics(): void
    {
        $response = $this->actingAs($this->student)
            ->get('/student/progress/learning-time?granularity=daily&range=7d');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/ProgressTracking/LearningTime')
                ->where('analytics.summary.today_seconds', 0)
                ->where('analytics.summary.this_week_seconds', 0)
                ->where('analytics.summary.total_seconds', 0)
                ->where('analytics.learning_streak.current_streak', 0)
                ->has('analytics.course_progress', 0)
                ->has('analytics.recent_activities', 0)
            );
    }

    public function test_student_with_enrollment_and_no_activity_shows_not_started(): void
    {
        [$course] = $this->createCourseWithLessons('Database Systems', 'DB101', 3);

        Enrollment::create([
            'student_id' => $this->student->id,
            'course_id'  => $course->id,
            'status'     => 'active',
        ]);

        $response = $this->actingAs($this->student)
            ->get('/student/progress/learning-time?granularity=daily&range=7d');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.summary.total_seconds', 0)
                ->has('analytics.course_progress', 1)
                ->where('analytics.course_progress.0.course_id', $course->id)
                ->where('analytics.course_progress.0.completed_lessons', 0)
                ->where('analytics.course_progress.0.total_lessons', 3)
                ->where('analytics.course_progress.0.progress_percent', 0)
                ->where('analytics.course_progress.0.status', 'not_started')
            );
    }

    public function test_opened_lesson_is_not_marked_complete_and_real_watch_time_is_computed(): void
    {
        [$course, $lessons] = $this->createCourseWithLessons('Laravel Mastery', 'LAR201', 2);

        Enrollment::create([
            'student_id' => $this->student->id,
            'course_id'  => $course->id,
            'status'     => 'active',
        ]);

        // Opened & watched 600s (33%) — NOT completed
        LessonProgress::create([
            'user_id'         => $this->student->id,
            'lesson_id'       => $lessons[0]->id,
            'seconds_watched' => 600,
            'percent'         => 33,
            'completed_at'    => null,
        ]);

        $response = $this->actingAs($this->student)
            ->get('/student/progress/learning-time?granularity=daily&range=7d');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.summary.today_seconds', 600)
                ->where('analytics.summary.total_seconds', 600)
                ->where('analytics.learning_streak.current_streak', 1)
                ->where('analytics.course_progress.0.completed_lessons', 0)
                ->where('analytics.course_progress.0.total_lessons', 2)
                ->where('analytics.course_progress.0.progress_percent', 0)
                ->where('analytics.course_progress.0.status', 'in_progress')
                ->where('analytics.course_progress.0.learning_seconds', 600)
                ->has('analytics.recent_activities', 1)
            );
    }

    public function test_multiple_courses_including_completed_and_zero_lesson_course(): void
    {
        [$completedCourse, $compLessons] = $this->createCourseWithLessons('HTML Basics', 'HTML101', 2);
        [$emptyCourse] = $this->createCourseWithLessons('Upcoming Seminar', 'SEM001', 0);

        Enrollment::create([
            'student_id' => $this->student->id,
            'course_id'  => $completedCourse->id,
            'status'     => 'completed',
        ]);
        Enrollment::create([
            'student_id' => $this->student->id,
            'course_id'  => $emptyCourse->id,
            'status'     => 'active',
        ]);

        foreach ($compLessons as $lsn) {
            LessonProgress::create([
                'user_id'         => $this->student->id,
                'lesson_id'       => $lsn->id,
                'seconds_watched' => 1800,
                'percent'         => 100,
                'completed_at'    => now(),
            ]);
        }

        $response = $this->actingAs($this->student)
            ->get('/student/progress/learning-time?granularity=daily&range=7d');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.summary.total_seconds', 3600)
                ->has('analytics.course_progress', 2)
                ->where('analytics.course_progress.0.course_id', $completedCourse->id)
                ->where('analytics.course_progress.0.completed_lessons', 2)
                ->where('analytics.course_progress.0.total_lessons', 2)
                ->where('analytics.course_progress.0.progress_percent', 100)
                ->where('analytics.course_progress.0.status', 'completed')
                ->where('analytics.course_progress.1.course_id', $emptyCourse->id)
                ->where('analytics.course_progress.1.completed_lessons', 0)
                ->where('analytics.course_progress.1.total_lessons', 0)
                ->where('analytics.course_progress.1.progress_percent', 0)
                ->where('analytics.course_progress.1.status', 'not_started')
            );
    }

    public function test_course_and_date_range_filters_actually_change_results(): void
    {
        [$courseA, $lessonsA] = $this->createCourseWithLessons('Course A', 'CRSA', 1);
        [$courseB, $lessonsB] = $this->createCourseWithLessons('Course B', 'CRSB', 1);

        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $courseA->id, 'status' => 'active']);
        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $courseB->id, 'status' => 'active']);

        // Course A: watched 900s today (within 7d)
        LessonProgress::create([
            'user_id'         => $this->student->id,
            'lesson_id'       => $lessonsA[0]->id,
            'seconds_watched' => 900,
            'percent'         => 50,
        ]);

        // Course B: watched 1500s 15 days ago (outside 7d, inside 30d)
        $oldLp = LessonProgress::create([
            'user_id'         => $this->student->id,
            'lesson_id'       => $lessonsB[0]->id,
            'seconds_watched' => 1500,
            'percent'         => 80,
        ]);
        DB::table('lesson_progress')
            ->where('id', $oldLp->id)
            ->update([
                'created_at' => Carbon::now()->subDays(15),
                'updated_at' => Carbon::now()->subDays(15),
            ]);

        // 7d all courses -> only Course A (900s)
        $this->actingAs($this->student)
            ->get('/student/progress/learning-time?range=7d&granularity=daily')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.summary.total_seconds', 900)
                ->has('analytics.trend_chart.points', 7)
            );

        // 30d all courses -> Course A + Course B (2400s)
        $this->actingAs($this->student)
            ->get('/student/progress/learning-time?range=30d&granularity=daily')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.summary.total_seconds', 2400)
                ->has('analytics.trend_chart.points', 30)
            );

        // 30d filtered to Course B only -> 1500s & only Course B in table
        $this->actingAs($this->student)
            ->get("/student/progress/learning-time?range=30d&granularity=daily&course_id={$courseB->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.summary.total_seconds', 1500)
                ->where('filters.course_id', $courseB->id)
                ->has('analytics.course_progress', 1)
                ->where('analytics.course_progress.0.course_id', $courseB->id)
            );
    }

    public function test_student_cannot_view_another_students_course_or_data(): void
    {
        [$otherCourse, $otherLessons] = $this->createCourseWithLessons('Private Course', 'PRIV1', 1);

        Enrollment::create([
            'student_id' => $this->otherStudent->id,
            'course_id'  => $otherCourse->id,
            'status'     => 'active',
        ]);

        LessonProgress::create([
            'user_id'         => $this->otherStudent->id,
            'lesson_id'       => $otherLessons[0]->id,
            'seconds_watched' => 3600,
            'percent'         => 100,
            'completed_at'    => now(),
        ]);

        if (Schema::hasTable('study_daily')) {
            StudyDaily::create([
                'user_id'    => $this->otherStudent->id,
                'study_date' => now()->toDateString(),
                'kind'       => 'lesson',
                'seconds'    => 3600,
            ]);
        }

        // 1. Authenticated student's own page must NOT include otherStudent's 3600s
        $this->actingAs($this->student)
            ->get('/student/progress/learning-time?range=7d')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.summary.total_seconds', 0)
                ->has('analytics.course_progress', 0)
            );

        // 2. Attempting to filter by otherStudent's course_id must return 403 Forbidden
        $this->actingAs($this->student)
            ->get("/student/progress/learning-time?range=7d&course_id={$otherCourse->id}")
            ->assertForbidden();
    }
}
