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
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentCurrentCoursesTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $otherStudent;
    private User $teacher;
    private Major $itMajor;
    private Subject $webSubject;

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

        DB::table('lesson_progress')->delete();
        DB::table('enrollments')->delete();
        DB::table('lessons')->delete();
        DB::table('modules')->delete();
        DB::table('courses')->delete();
        DB::table('subjects')->delete();
        DB::table('majors')->delete();
        DB::table('departments')->delete();
        DB::table('faculties')->delete();
        DB::table('users')->delete();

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

        $this->itMajor = Major::create([
            'department_id' => $department->id,
            'name'          => 'Information Technology',
            'name_kh'       => 'បច្ចេកវិទ្យាព័ត៌មាន',
            'code'          => 'IT',
        ]);

        $this->webSubject = Subject::create([
            'major_id' => $this->itMajor->id,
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
            'major_id' => $this->itMajor->id,
        ]);

        $this->otherStudent = User::factory()->create([
            'role'     => 'student',
            'major_id' => $this->itMajor->id,
        ]);
    }

    public function test_student_with_no_enrollments_sees_empty_state_and_zero_counts(): void
    {
        $response = $this->actingAs($this->student)->get('/student/my-courses/enrolled');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Student/MyCourses/EnrolledCourses')
            ->where('counts.all', 0)
            ->where('counts.in_progress', 0)
            ->where('counts.completed', 0)
            ->has('enrollments', 0)
        );
    }

    public function test_student_sees_only_their_enrolled_courses_with_real_progress_and_subject(): void
    {
        $myCourse = Course::create([
            'title'      => 'Laravel Mastery',
            'title_kh'   => 'ជំនាញ Laravel',
            'code'       => 'LAR101',
            'major_id'   => $this->itMajor->id,
            'subject_id' => $this->webSubject->id,
            'teacher_id' => $this->teacher->id,
            'status'     => 'published',
        ]);
        $mod = Module::create(['course_id' => $myCourse->id, 'title' => 'Module 1', 'order' => 1]);
        $l1 = Lesson::create(['course_id' => $myCourse->id, 'module_id' => $mod->id, 'title' => 'Intro', 'order' => 1, 'duration_seconds' => 300]);
        $l2 = Lesson::create(['course_id' => $myCourse->id, 'module_id' => $mod->id, 'title' => 'Routing', 'order' => 2, 'duration_seconds' => 600]);

        $otherCourse = Course::create([
            'title'      => 'Other Student Course',
            'code'       => 'OTH101',
            'major_id'   => $this->itMajor->id,
            'teacher_id' => $this->teacher->id,
            'status'     => 'published',
        ]);

        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $myCourse->id, 'status' => 'active']);
        Enrollment::create(['student_id' => $this->otherStudent->id, 'course_id' => $otherCourse->id, 'status' => 'active']);

        LessonProgress::create([
            'user_id'      => $this->student->id,
            'lesson_id'    => $l1->id,
            'percent'      => 100,
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($this->student)->get('/student/my-courses/enrolled');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Student/MyCourses/EnrolledCourses')
            ->where('counts.all', 1)
            ->where('counts.in_progress', 1)
            ->has('enrollments', 1)
            ->where('enrollments.0.title', 'Laravel Mastery')
            ->where('enrollments.0.subject', 'Web Development')
            ->where('enrollments.0.completedLessons', 1)
            ->where('enrollments.0.totalLessons', 2)
            ->where('enrollments.0.status', 'in_progress')
        );
    }

    public function test_continue_learning_resumes_correct_lesson_and_blocks_unauthorized_student(): void
    {
        $course = Course::create([
            'title'      => 'Vue 3 Architecture',
            'code'       => 'VUE301',
            'major_id'   => $this->itMajor->id,
            'teacher_id' => $this->teacher->id,
            'status'     => 'published',
        ]);
        $mod = Module::create(['course_id' => $course->id, 'title' => 'Module 1', 'order' => 1]);
        $l1 = Lesson::create(['course_id' => $course->id, 'module_id' => $mod->id, 'title' => 'Setup', 'order' => 1]);
        $l2 = Lesson::create(['course_id' => $course->id, 'module_id' => $mod->id, 'title' => 'Composition API', 'order' => 2]);

        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $course->id, 'status' => 'active']);

        // No progress yet -> first accessible lesson ($l1)
        $this->actingAs($this->student)
            ->get("/student/my-courses/{$course->id}/continue")
            ->assertRedirect("/student/my-courses/{$course->id}/lessons/{$l1->id}");

        // Complete l1 -> next incomplete lesson ($l2)
        LessonProgress::create([
            'user_id'      => $this->student->id,
            'lesson_id'    => $l1->id,
            'percent'      => 100,
            'completed_at' => now(),
        ]);
        \Illuminate\Support\Facades\Cache::forget("course_{$course->id}_user_{$this->student->id}_curriculum_v6");

        $this->actingAs($this->student)
            ->get("/student/my-courses/{$course->id}/continue")
            ->assertRedirect("/student/my-courses/{$course->id}/lessons/{$l2->id}");

        // Unauthorized student cannot access another student's course
        $this->actingAs($this->otherStudent)
            ->get("/student/my-courses/{$course->id}/continue")
            ->assertRedirect("/student/courses/{$course->id}/overview?notice=enrol-first");

        $this->actingAs($this->otherStudent)
            ->get("/student/my-courses/{$course->id}/lessons/{$l1->id}")
            ->assertRedirect("/student/courses/{$course->id}/overview?notice=enrol-first");
    }

    public function test_course_without_lessons_handles_safely(): void
    {
        $emptyCourse = Course::create([
            'title'      => 'Upcoming Course',
            'code'       => 'UPC101',
            'major_id'   => $this->itMajor->id,
            'teacher_id' => $this->teacher->id,
            'status'     => 'published',
        ]);
        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $emptyCourse->id, 'status' => 'active']);

        $response = $this->actingAs($this->student)->get('/student/my-courses/enrolled');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('enrollments.0.totalLessons', 0)
            ->where('enrollments.0.progress', 0)
            ->where('enrollments.0.status', 'coming_soon')
        );

        $this->actingAs($this->student)
            ->get("/student/my-courses/{$emptyCourse->id}/continue")
            ->assertRedirect("/student/courses/{$emptyCourse->id}/overview?notice=enrol-first");
    }
}
