<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoursePathTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $student;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->create(['role' => 'student']);
        $this->course = Course::create(['title' => 'Path course', 'code' => 'PATH1', 'status' => 'published',
            'major_id' => Major::create(['name' => 'Path major'])->id, 'teacher_id' => User::factory()->create(['role' => 'teacher'])->id]);
        $module = Module::create(['course_id' => $this->course->id, 'title' => 'Module']);
        foreach ([1, 2] as $n) {
            Lesson::create(['course_id' => $this->course->id, 'module_id' => $module->id, 'title' => "Lesson $n", 'order' => $n]);
        }
        $this->quiz = Quiz::create(['course_id' => $this->course->id, 'title' => 'Real quiz', 'type' => 'quiz', 'status' => 'published', 'passing_score' => 60]);
        Question::create(['quiz_id' => $this->quiz->id, 'question' => 'One?', 'type' => 'essay', 'points' => 1]);
        // None of these may be asked for.
        Quiz::create(['course_id' => $this->course->id, 'title' => 'Empty quiz', 'type' => 'quiz', 'status' => 'published']);
        Quiz::create(['course_id' => $this->course->id, 'title' => 'Hidden quiz', 'type' => 'quiz', 'status' => 'draft']);
    }

    private function path(): array
    {
        return $this->actingAs($this->student)->getJson("/student/courses/{$this->course->id}/path")->assertOk()->json();
    }

    public function test_a_newcomer_sees_the_whole_way_before_enrolling(): void
    {
        $path = $this->path();
        $this->assertFalse($path['enrolled']);
        $this->assertSame([['lessons', 0, 2], ['quizzes', 0, 1]], array_map(fn ($need) => [$need['key'], $need['have'], $need['of']], $path['needs']));
        $this->assertSame(['Real quiz'], array_column($path['work'], 'title'));
        $this->assertSame(50, $path['pass_mark']);
    }

    public function test_the_steps_follow_the_student_to_the_end(): void
    {
        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $this->course->id, 'status' => 'active', 'enrolled_at' => now()->subDays(3)]);
        $lessons = Lesson::where('course_id', $this->course->id)->pluck('id');
        LessonProgress::create(['user_id' => $this->student->id, 'lesson_id' => $lessons[0], 'completed_at' => now()]);
        $path = $this->path();
        $this->assertSame([true, 'learning', 1, null], [$path['enrolled'], $path['state'], $path['needs'][0]['have'], $path['finished_at']]);

        LessonProgress::create(['user_id' => $this->student->id, 'lesson_id' => $lessons[1], 'completed_at' => now()]);
        $path = $this->path();
        $this->assertTrue($path['needs'][0]['done']);
        $this->assertSame('learning', $path['state'], 'The quiz is still open.');
        $this->assertNotNull($path['finished_at']);

        QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $this->quiz->id, 'score' => 80, 'passed' => true, 'answers' => [], 'attempt_number' => 1, 'started_at' => now(), 'submitted_at' => now()]);
        $path = $this->path();
        $this->assertSame(['ready', true], [$path['state'], $path['work'][0]['passed']]);
    }

    public function test_results_count_only_work_the_student_can_open(): void
    {
        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $this->course->id, 'status' => 'active', 'enrolled_at' => now()]);
        Quiz::create(['course_id' => $this->course->id, 'title' => 'Task', 'type' => 'assignment', 'status' => 'published']);
        $counts = function () {
            $row = app(\App\Services\CourseResultService::class)->forStudent($this->student->fresh())[0];

            return [$row['quizzes']['total'], $row['assignments']['total']];
        };
        $this->assertSame([1, 1], $counts(), 'The empty and the hidden quiz are not counted.');

        $this->student->update(['major_id' => Major::create(['name' => 'Another major'])->id]);
        $this->assertSame([1, 0], $counts(), 'Assignments belong to the major of the course.');
    }

    public function test_a_hidden_course_shows_nothing_to_others(): void
    {
        $this->course->update(['status' => 'draft']);
        $this->actingAs($this->student)->getJson("/student/courses/{$this->course->id}/path")->assertNotFound();
    }
}
