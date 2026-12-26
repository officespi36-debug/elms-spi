<?php

namespace Tests\Feature\Student;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->createOne(['role' => 'teacher']);
        $faculty = Faculty::create(['code' => 'F-1', 'name' => 'IT', 'is_active' => true]);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'D-1', 'name' => 'Computer Science', 'is_active' => true]);
        $major = Major::create(['department_id' => $department->id, 'code' => 'M-1', 'name' => 'Software Eng', 'is_active' => true]);
        $this->student = User::factory()->createOne(['role' => 'student', 'major_id' => $major->id]);
        $this->course = Course::create(['major_id' => $major->id, 'teacher_id' => $this->teacher->id, 'title' => 'C', 'code' => 'CRS-1', 'credit' => 3, 'status' => 'published', 'is_approved' => true]);
        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $this->course->id, 'status' => 'active']);
        $quiz = Quiz::create(['course_id' => $this->course->id, 'title' => 'Basics', 'type' => 'practice', 'passing_score' => 50, 'status' => 'published']);
        foreach ([50, 80, null] as $i => $score) {
            QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $quiz->id, 'answers' => [], 'score' => $score, 'passed' => (bool) $score, 'attempt_number' => $i + 1, 'started_at' => now(), 'submitted_at' => now()]);
        }
        foreach (['graded' => 60, 'returned' => 10] as $status => $score) {
            $work = Quiz::create(['course_id' => $this->course->id, 'title' => $status, 'type' => 'assignment', 'passing_score' => 50, 'status' => 'published']);
            AssignmentSubmission::create(['user_id' => $this->student->id, 'quiz_id' => $work->id, 'course_id' => $this->course->id, 'title' => $status, 'score' => $score, 'status' => $status, 'submitted_at' => now()]);
        }
    }

    public function test_the_student_the_teacher_and_the_sheet_agree(): void
    {
        $this->actingAs($this->student)->get('/student/quizzes/scores')->assertInertia(fn ($page) => $page
            ->where('courses.0.average', 70)->where('analytics.summary.average', 70));
        $this->get('/student/results/report')->assertInertia(fn ($page) => $page->component('Reports/ResultSheet')->where('courses.0.average', 70)->has('courses.0.items', 3));
        $this->actingAs($this->teacher)->get('/teacher/reports')->assertInertia(fn ($page) => $page->has('rows', 1)->where('rows.0.average', 70));
    }

    public function test_reports_belong_to_the_teacher_of_the_course(): void
    {
        $other = User::factory()->createOne(['role' => 'teacher']);
        $this->actingAs($other)->get('/teacher/reports')->assertInertia(fn ($page) => $page->has('rows', 0));
        $this->get("/teacher/reports?course={$this->course->id}")->assertNotFound();
        $this->getJson("/teacher/reports/students/{$this->student->id}")->assertForbidden();
    }
}
