<?php

namespace Tests\Feature;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RemoveDemoMarksTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_invented_marks_go_and_they_can_come_back(): void
    {
        $teacher = User::factory()->createOne(['role' => 'teacher']);
        $faculty = Faculty::create(['code' => 'F-1', 'name' => 'IT', 'is_active' => true]);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'D-1', 'name' => 'CS', 'is_active' => true]);
        $major = Major::create(['department_id' => $department->id, 'code' => 'M-1', 'name' => 'SE', 'is_active' => true]);
        $course = Course::create(['major_id' => $major->id, 'teacher_id' => $teacher->id, 'title' => 'English', 'code' => 'C-1', 'credit' => 3, 'status' => 'published', 'is_approved' => true]);
        $task = Quiz::create(['course_id' => $course->id, 'title' => 'លំហាត់ Loop និង Array', 'type' => 'assignment', 'passing_score' => 50, 'status' => 'published']);
        $mark = function (string $notes, string $feedback, float $score) use ($task) {
            $row = new AssignmentSubmission;
            $row->forceFill(['user_id' => User::factory()->createOne(['role' => 'student'])->id, 'quiz_id' => $task->id, 'title' => 'Work', 'notes' => $notes,
                'feedback' => $feedback, 'status' => 'graded', 'score' => $score, 'submitted_at' => now()])->save();

            return $row->id;
        };
        $seeded = ['ចម្លើយបន្ថែមសម្រាប់កិច្ចការនេះ។', 'ការរៀបចំបានល្អ។ សូមបន្ថែមការពន្យល់ និងឧទាហរណ៍បន្ថែមលើចំណុចសំខាន់ៗ។'];
        $invented = $mark($seeded[0], $seeded[1], 88);
        $real = $mark('My own answer', 'Well done', 88);
        $regraded = $mark($seeded[0], $seeded[1], 70);

        $this->artisan('assignments:remove-demo', ['--apply' => true, '--marks-only' => true])->assertSuccessful();
        $this->assertSame([$real, $regraded], DB::table('assignment_submissions')->orderBy('id')->pluck('id')->all());
        $this->assertSame('published', $task->refresh()->status);

        $this->artisan('assignments:remove-demo', ['--rollback' => true])->assertSuccessful();
        $this->assertSame([$invented, $real, $regraded], DB::table('assignment_submissions')->orderBy('id')->pluck('id')->all());
    }
}
