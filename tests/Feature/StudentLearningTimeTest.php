<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\LearningGoal;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Module;
use App\Models\StudyDaily;
use App\Models\Subject;
use App\Models\User;
use App\Support\LocalTime;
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

    private function watch(User $student, Lesson $lesson, int $seconds, bool $done = false, int $daysAgo = 0): void
    {
        LessonProgress::create([
            'user_id' => $student->id, 'lesson_id' => $lesson->id, 'seconds_watched' => $seconds,
            'percent' => $done ? 100 : 33, 'completed_at' => $done ? now()->subDays($daysAgo) : null,
        ]);
        StudyDaily::create(['user_id' => $student->id, 'study_date' => now(LocalTime::TIMEZONE)->subDays($daysAgo)->toDateString(), 'kind' => 'lesson', 'seconds' => $seconds]);
    }

    private function enrol(User $student, Course $course): void
    {
        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'active']);
    }

    public function test_a_student_without_courses_sees_no_invented_figures(): void
    {
        $this->actingAs($this->student)->get('/student/progress/learning-time')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/ProgressTracking/LearningTime')
                ->has('analytics.courses', 0)->has('analytics.days', 0)->has('analytics.lessons', 0)->has('analytics.results', 0)->has('analytics.goals', 0));
    }

    public function test_an_opened_lesson_counts_as_time_and_not_as_finished(): void
    {
        [$course, $lessons] = $this->createCourseWithLessons('Laravel Mastery', 'LAR201', 2);
        $this->enrol($this->student, $course);
        $this->watch($this->student, $lessons[0], 600);
        $this->watch($this->student, $lessons[1], 1800, true, 3);

        $this->actingAs($this->student)->get('/student/progress/learning-time')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.courses.0.done', 1)->where('analytics.courses.0.total', 2)
                ->has('analytics.lessons', 1)->where('analytics.lessons.0.course_id', $course->id)
                ->where('analytics.days', fn ($days) => collect($days)->sum('seconds') === 2400));
    }

    public function test_another_students_records_are_never_shown(): void
    {
        [$course, $lessons] = $this->createCourseWithLessons('Private Course', 'PRIV1', 1);
        $this->enrol($this->otherStudent, $course);
        $this->watch($this->otherStudent, $lessons[0], 3600, true);
        LearningGoal::create(['user_id' => $this->otherStudent->id, 'kind' => 'lessons', 'target' => 5]);

        $this->actingAs($this->student)->get('/student/progress/learning-time')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('analytics.courses', 0)->has('analytics.days', 0)->has('analytics.lessons', 0)->has('analytics.goals', 0));
    }

    public function test_goals_are_saved_changed_and_removed(): void
    {
        $this->actingAs($this->student);
        $this->putJson('/student/progress/goals/minutes', ['target' => 5])->assertStatus(422);
        $this->putJson('/student/progress/goals/unknown', ['target' => 50])->assertNotFound();
        $this->putJson('/student/progress/goals/minutes', ['target' => 120])->assertOk()->assertJsonPath('goals.minutes', 120);
        $this->putJson('/student/progress/goals/minutes', ['target' => 300])->assertOk()->assertJsonPath('goals.minutes', 300);
        $this->assertSame(1, LearningGoal::where('user_id', $this->student->id)->count());
        $this->deleteJson('/student/progress/goals/minutes')->assertOk();
        $this->assertSame(0, LearningGoal::where('user_id', $this->student->id)->count());
    }
}
