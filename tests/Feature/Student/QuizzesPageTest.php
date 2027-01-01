<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizSitting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizzesPageTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Quiz $quiz;

    private Question $choice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->createOne(['role' => 'teacher']);
        $faculty = Faculty::create(['code' => 'F-1', 'name' => 'IT', 'is_active' => true]);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'D-1', 'name' => 'Computer Science', 'is_active' => true]);
        $major = Major::create(['department_id' => $department->id, 'code' => 'M-1', 'name' => 'Software Eng', 'is_active' => true]);
        $this->student = User::factory()->createOne(['role' => 'student', 'major_id' => $major->id]);
        $course = Course::create(['major_id' => $major->id, 'teacher_id' => $this->teacher->id, 'title' => 'C', 'code' => 'CRS-1', 'credit' => 3, 'status' => 'published', 'is_approved' => true]);
        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $course->id, 'status' => 'active']);
        $this->quiz = Quiz::create(['course_id' => $course->id, 'title' => 'Basics', 'type' => 'practice', 'passing_score' => 50, 'time_limit_minutes' => 10, 'max_attempts' => 1, 'status' => 'published']);
        $this->choice = Question::create(['quiz_id' => $this->quiz->id, 'type' => 'mcq', 'question' => 'Pick', 'options' => ['A', 'B'], 'correct_answer' => ['A'], 'points' => 1]);
    }

    private function start(): string
    {
        return $this->actingAs($this->student)->postJson("/student/quiz/{$this->quiz->id}/start")->assertOk()->assertJsonMissing(['correct_answer' => ['A']])->json('sitting.id');
    }

    public function test_a_try_is_marked_saved_once_and_counted(): void
    {
        $uuid = $this->start();
        $body = ['sitting' => $uuid, 'answers' => [$this->choice->id => 'A']];
        $this->postJson("/student/quiz/{$this->quiz->id}/submit", $body)->assertOk()->assertJson(['score' => 100, 'passed' => true]);
        $this->postJson("/student/quiz/{$this->quiz->id}/submit", $body)->assertOk();
        $this->assertSame(1, QuizAttempt::count());
        $this->postJson("/student/quiz/{$this->quiz->id}/start")->assertConflict();
    }

    public function test_time_that_ran_out_hands_in_the_kept_answers(): void
    {
        $uuid = $this->start();
        $this->putJson("/student/quiz/{$this->quiz->id}/answers", ['sitting' => $uuid, 'answers' => [$this->choice->id => 'B']])->assertOk();
        $this->travel(11)->minutes();
        $this->postJson("/student/quiz/{$this->quiz->id}/submit", ['sitting' => $uuid, 'answers' => [$this->choice->id => 'A']])->assertOk()->assertJson(['score' => 0]);
        $this->assertNull(QuizSitting::sole()->started_at);
    }

    public function test_written_answers_wait_for_the_teacher(): void
    {
        $essay = Question::create(['quiz_id' => $this->quiz->id, 'type' => 'essay', 'question' => 'Explain', 'points' => 3]);
        $uuid = $this->start();
        $this->postJson("/student/quiz/{$this->quiz->id}/submit", ['sitting' => $uuid, 'answers' => [$this->choice->id => 'A', $essay->id => 'Because']])->assertOk()->assertJson(['waiting' => true, 'score' => null]);
        $attempt = QuizAttempt::sole();
        $this->patchJson("/teacher/quiz-attempts/{$attempt->id}", ['points' => [$essay->id => 3]])->assertRedirect(route("student.dashboard"));
        $this->actingAs($this->teacher)->patchJson("/teacher/quiz-attempts/{$attempt->id}", ['points' => [$essay->id => 4]])->assertUnprocessable();
        $this->patchJson("/teacher/quiz-attempts/{$attempt->id}", ['points' => [$essay->id => 1], 'feedback' => 'More'])->assertOk();
        $this->assertSame('50.00', $attempt->fresh()->score);
        $this->assertTrue($attempt->fresh()->passed);
    }

    public function test_drafts_and_other_courses_stay_closed(): void
    {
        $this->quiz->update(['status' => 'draft']);
        $this->actingAs($this->student)->get("/student/quiz/{$this->quiz->id}")->assertRedirect();
        $this->quiz->update(['status' => 'published']);
        Enrollment::query()->delete();
        $this->get("/student/quiz/{$this->quiz->id}")->assertRedirect('/student/quizzes/practice?notice=quiz-enrol');
        $this->assertSame(0, QuizSitting::count());
    }

    public function test_an_exam_stays_closed_until_its_opening_time(): void
    {
        $this->quiz->update(['opens_at' => now()->addHour()]);
        $this->actingAs($this->student)->postJson("/student/quiz/{$this->quiz->id}/start")->assertConflict()->assertJson(['state' => 'soon']);
        $this->get('/student/quizzes/practice')->assertInertia(fn ($page) => $page->where('quizzes.0.state', 'soon'));
        $this->travel(61)->minutes();
        $this->start();
    }

    public function test_kept_results_reach_students_only_when_published(): void
    {
        $this->quiz->update(['hold_results' => true]);
        $uuid = $this->start();
        $this->postJson("/student/quiz/{$this->quiz->id}/submit", ['sitting' => $uuid, 'answers' => [$this->choice->id => 'A']])->assertOk()->assertJson(['waiting' => true, 'score' => null, 'right' => null]);
        $this->assertNull(QuizAttempt::sole()->score);
        $this->post("/teacher/quizzes/{$this->quiz->id}/publish-results")->assertRedirect(route("student.dashboard"));
        $this->actingAs($this->teacher)->getJson('/teacher/quiz-attempts')->assertOk()->assertJson(['waiting' => 0, 'rows' => [['score' => 100, 'held' => true, 'passed' => true]]]);
        $this->post("/teacher/quizzes/{$this->quiz->id}/publish-results")->assertRedirect();
        $this->assertSame('100.00', QuizAttempt::sole()->score);
        $this->assertTrue(QuizAttempt::sole()->passed);
    }

    public function test_the_admin_page_shows_only_real_quizzes(): void
    {
        $admin = User::factory()->createOne(['role' => 'admin']);
        $this->actingAs($this->teacher)->get('/admin/quizzes')->assertRedirect(route('teacher.dashboard'));
        $this->actingAs($admin)->get('/admin/quizzes')->assertOk()->assertInertia(fn ($page) => $page->component('Admin/Quizzes/Index')
            ->has('quizzes', 1)->where('quizzes.0.title', 'Basics')->where('quizzes.0.teacher', $this->teacher->name));
        $this->patch("/admin/quizzes/manage/quizzes/{$this->quiz->id}/status", ['status' => 'draft'])->assertRedirect();
        $this->assertSame('draft', $this->quiz->fresh()->status);
    }

    public function test_the_teacher_page_invents_no_quizzes(): void
    {
        $this->quiz->delete();
        $this->actingAs($this->teacher)->get('/teacher/assessment?tab=quizzes')->assertOk()->assertInertia(fn ($page) => $page->has('quizzes', 0));
        $this->assertSame(0, Quiz::count());
    }
}
