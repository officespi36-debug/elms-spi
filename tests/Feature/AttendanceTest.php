<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = $this->person('teacher', 't');
        $this->student = $this->person('student', 's');
        $this->course = $this->course($this->teacher, 'attendance-a');
        $this->enroll($this->student);
    }

    private function person(string $role, string $key): User
    {
        return User::factory()->createOne(['role' => $role, 'name' => "Test {$key}", 'email' => "{$key}@spi.test"]);
    }

    private function course(User $teacher, string $code): Course
    {
        $faculty = Faculty::firstOrCreate(['code' => 'FAC-T'], ['name' => 'Test', 'is_active' => true]);
        $department = Department::firstOrCreate(['code' => 'DEP-T'], ['faculty_id' => $faculty->id, 'name' => 'Test', 'is_active' => true]);
        $major = Major::firstOrCreate(['code' => 'MAJ-T'], ['department_id' => $department->id, 'name' => 'Test', 'is_active' => true]);

        return Course::create(['title' => $code, 'code' => $code, 'major_id' => $major->id, 'teacher_id' => $teacher->id, 'status' => 'published']);
    }

    private function enroll(User $student): void
    {
        Enrollment::create(['student_id' => $student->id, 'course_id' => $this->course->id, 'status' => 'active', 'enrolled_at' => now()]);
    }

    private function take(string $status, array $change = [])
    {
        return $this->actingAs($this->teacher)->postJson('/teacher/attendance', $change + [
            'course_id' => $this->course->id, 'date' => '2026-01-05', 'period' => 1, 'topic' => 'Loops',
            'records' => [['student_id' => $this->student->id, 'status' => $status, 'note' => null]],
        ]);
    }

    public function test_a_teacher_records_and_corrects_a_class_and_the_student_sees_it(): void
    {
        $this->take('absent')->assertRedirect();
        $this->take('late')->assertRedirect();
        $this->take('excused', ['period' => 2])->assertRedirect();
        $this->assertSame(2, AttendanceSession::count());
        $this->assertSame(['late', 'excused'], AttendanceRecord::orderBy('id')->pluck('status')->all());

        // Late counts as attended and an excused absence is left out.
        $this->actingAs($this->student)->get('/student/attendance')->assertInertia(fn ($page) => $page
            ->has('records', 2)->where('total.rate', 100)->where('total.late', 1)->where('courses.0.excused', 1));
    }

    public function test_only_students_of_the_course_and_known_values_are_accepted(): void
    {
        $other = $this->person('student', 'other');
        $this->take('present', ['records' => [['student_id' => $other->id, 'status' => 'present']]]);
        $this->assertSame(0, AttendanceRecord::count());

        $this->take('sleeping')->assertSessionHasErrors('records.0.status');
        $this->take('present', ['date' => now()->addDays(2)->toDateString()])->assertSessionHasErrors('date');
        $this->take('present', ['period' => 9])->assertSessionHasErrors('period');
    }

    public function test_another_teacher_cannot_read_change_or_delete(): void
    {
        $this->take('present');
        $id = AttendanceSession::value('id');
        $stranger = $this->person('teacher', 'stranger');

        $this->actingAs($stranger)->get("/teacher/attendance?course={$this->course->id}")
            ->assertInertia(fn ($page) => $page->has('sessions', 0)->has('students', 0));
        $this->deleteJson("/teacher/attendance/{$id}")->assertNotFound();
        $this->postJson('/teacher/attendance', ['course_id' => $this->course->id, 'date' => '2026-01-05', 'period' => 1, 'records' => [['student_id' => $this->student->id, 'status' => 'absent']]])->assertForbidden();
        $this->assertSame('present', AttendanceRecord::value('status'));

        $this->actingAs($this->teacher)->deleteJson("/teacher/attendance/{$id}")->assertRedirect();
        $this->assertSame(0, AttendanceRecord::count());
    }

    public function test_a_student_cannot_record_and_sees_only_their_own(): void
    {
        $this->take('absent');
        $this->actingAs($this->student)->post('/teacher/attendance', [])->assertRedirect();
        $this->assertSame(1, AttendanceRecord::count());

        $this->actingAs($this->person('student', 'second'))->get('/student/attendance')->assertInertia(fn ($page) => $page->has('records', 0));
    }

    public function test_the_administrator_sees_courses_and_students_with_low_attendance(): void
    {
        $this->take('absent');
        $this->actingAs($this->person('admin', 'admin'))->get('/admin/attendance')->assertInertia(fn ($page) => $page
            ->where('total.rate', 0)->has('courses', 1)->where('low.0.rate', 0));
    }
}
