<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtherProgramCoursesTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_courses_nobody_chose_are_left_and_they_can_be_joined_again(): void
    {
        $department = Department::create(['faculty_id' => Faculty::create(['name' => 'F'])->id, 'name' => 'D']);
        $major = fn (string $name, string $code) => Major::create(['department_id' => $department->id, 'name' => $name, 'name_kh' => $name, 'code' => $code, 'is_active' => true]);
        [$it, $it2, $farm] = [$major('Information Technology', 'IT'), $major('Information Technology', 'MJR-IT-9'), $major('Agriculture', 'AG')];
        $teacher = User::factory()->createOne(['role' => 'teacher']);
        $student = User::factory()->createOne(['role' => 'student', 'major_id' => $it->id]);
        $undecided = User::factory()->createOne(['role' => 'student', 'major_id' => null]);
        $course = function (Major $of, string $code) use ($teacher) {
            $course = Course::create(['major_id' => $of->id, 'teacher_id' => $teacher->id, 'title' => $code, 'code' => $code, 'status' => 'published']);
            Lesson::create(['course_id' => $course->id, 'module_id' => $course->modules()->create(['title' => 'M', 'order' => 1])->id, 'title' => 'L', 'order' => 1]);

            return $course;
        };
        $enrol = fn (User $who, Course $in, array $with = []) => Enrollment::create(['student_id' => $who->id, 'course_id' => $in->id, 'status' => 'active', 'source' => 'system'] + $with);

        $own = $enrol($student, $course($it, 'own'));
        $sameProgram = $enrol($student, $course($it2, 'same'));
        $unasked = $enrol($student, $other = $course($farm, 'other'));
        $chosen = $enrol($student, $course($farm, 'chosen'), ['enrolled_by' => $student->id]);
        $chosen->update(['source' => 'self']);
        $studied = $enrol($student, $done = $course($farm, 'studied'));
        LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $done->lessons()->value('id'), 'percent' => 100, 'status' => 'completed', 'completed_at' => now()]);
        $open = $enrol($undecided, $other);

        $this->assertSame(1, app(EnrollmentService::class)->leaveOtherPrograms());
        $this->assertSame('cancelled', $unasked->refresh()->status);
        foreach ([$own, $sameProgram, $chosen, $studied, $open] as $kept) {
            $this->assertSame('active', $kept->refresh()->status);
        }

        app(EnrollmentService::class)->enroll($student, $other, 'self', $student);
        $this->assertSame('active', $unasked->refresh()->status);
        $this->assertSame(0, app(EnrollmentService::class)->leaveOtherPrograms(), 'chosen by the student now');

        // Choosing a program: courses joined before but never worked in are left too, whatever a teacher gave stays.
        $given = $enrol($student, $course($farm, 'given'), ['enrolled_by' => $teacher->id]);
        $given->update(['source' => 'teacher']);
        $this->assertSame(2, app(EnrollmentService::class)->leaveOtherPrograms(ownChoice: true));
        foreach ([$chosen, $unasked] as $left) {
            $this->assertSame('cancelled', $left->refresh()->status);
        }
        foreach ([$own, $sameProgram, $studied, $given, $open] as $kept) {
            $this->assertSame('active', $kept->refresh()->status);
        }

        // The first page the student opens: old enrolments of any kind go unless there is real work or a payment.
        $old = ['enrolled_at' => '2027-01-01 00:00:00'];
        $given->update($old);
        $studied->update($old);
        $seeded = $enrol($student, $course($farm, 'seeded'), $old + ['enrolled_by' => $teacher->id]);
        $seeded->update(['status' => 'completed', 'source' => 'admin']);
        $paid = $enrol($student, $course($farm, 'paid'), $old);
        $paid->update(['source' => 'payment']);
        $bought = $enrol($student, $shop = $course($farm, 'bought'), $old);
        \Illuminate\Support\Facades\DB::table('payments')->insert(['student_id' => $student->id, 'course_id' => $shop->id, 'teacher_id' => $teacher->id, 'amount' => 5, 'status' => 'paid']);
        $meant = $enrol($student, $course($farm, 'meant'), ['enrolled_at' => '2027-01-02 14:30:00']);
        $this->actingAs($student)->get('/student/my-courses/enrolled')->assertOk();
        foreach ([$given, $seeded] as $left) {
            $this->assertSame('cancelled', $left->refresh()->status);
        }
        foreach ([$own, $sameProgram, $studied, $paid, $bought, $meant, $open] as $kept) {
            $this->assertSame('active', $kept->refresh()->status);
        }
    }
}
