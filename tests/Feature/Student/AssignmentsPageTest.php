<?php

namespace Tests\Feature\Student;

use App\Models\AssignmentSubmission;
use App\Http\Controllers\Student\DashboardController;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Deadline;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Lesson;
use App\Models\Major;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\User;
use App\Services\StudentNotificationService;
use App\Support\SampleAssignments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AssignmentsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Quiz $assignment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->createOne(['role' => 'teacher']);
        $faculty = Faculty::create(['code' => 'F-1', 'name' => 'IT', 'is_active' => true]);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'D-1', 'name' => 'Computer Science', 'is_active' => true]);
        $major = Major::create(['department_id' => $department->id, 'code' => 'M-1', 'name' => 'Software Eng', 'is_active' => true]);
        $this->student = User::factory()->createOne(['role' => 'student', 'major_id' => $major->id]);
        $course = Course::create(['major_id' => $major->id, 'teacher_id' => $this->teacher->id, 'title' => 'Web', 'code' => 'CRS-1', 'credit' => 3, 'status' => 'published', 'is_approved' => true]);
        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $course->id, 'status' => 'active']);
        $this->assignment = Quiz::create(['course_id' => $course->id, 'title' => 'Capstone', 'type' => 'assignment', 'passing_score' => 50, 'status' => 'published']);
    }

    public function test_the_dashboard_shows_late_work_that_can_still_be_sent(): void
    {
        $deadline = Deadline::create(['teacher_id' => $this->teacher->id, 'course_id' => $this->assignment->course_id, 'linked_type' => 'quiz',
            'linked_id' => $this->assignment->id, 'title' => 'Capstone', 'due_at' => now()->subDay(), 'status' => 'active', 'auto_lock' => false]);
        $overview = fn () => app(DashboardController::class)->resolveDashboardPayload($this->student, true)[0]['overview'];

        $this->assertSame(1, $overview()['overdueAssignments']);
        $this->assertSame("/student/assignments/{$this->assignment->id}", $overview()['overdueTasks'][0]['href']);

        // A draft was never handed in, so it is late as well.
        $draft = AssignmentSubmission::create(['user_id' => $this->student->id, 'quiz_id' => $this->assignment->id, 'status' => 'draft']);
        $this->assertSame([0, 1], [$overview()['pendingAssignments'], $overview()['overdueAssignments']]);
        $draft->delete();

        // Closed by the teacher: counted, but not offered.
        $deadline->update(['auto_lock' => true]);
        $this->assertSame(1, $overview()['overdueAssignments']);
        $this->assertSame([], $overview()['overdueTasks']);

        $deadline->update(['due_at' => now()->addDay()]);
        $this->assertSame([1, 0], [$overview()['pendingAssignments'], $overview()['overdueAssignments']]);
    }

    public function test_the_list_shows_real_assignments_and_invents_none(): void
    {
        $this->actingAs($this->student)->get('/student/assignments')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Student/Assignments/Index')->has('assignments', 1)->where('assignments.0.state', 'todo'));

        $this->assignment->delete();
        $this->get('/student/assignments')->assertInertia(fn ($page) => $page->has('assignments', 0));
        $this->assertSame(0, Quiz::count());
    }

    public function test_a_program_with_several_majors_shares_its_assignments(): void
    {
        $major = fn (string $name, string $code) => Major::create(['department_id' => Department::value('id'), 'code' => $code, 'name' => $name, 'is_active' => true])->id;
        $this->student->update(['major_id' => $major('Information Technology', 'M-2')]);
        $this->actingAs($this->student)->get('/student/assignments')->assertInertia(fn ($page) => $page->has('assignments', 1));
        $this->get("/student/assignments/{$this->assignment->id}")->assertOk();
        $this->assertSame(1, app(DashboardController::class)->resolveDashboardPayload($this->student, true)[0]['overview']['pendingAssignments']);

        $this->student->update(['major_id' => $major('Agriculture', 'M-3')]);
        $this->actingAs($this->student->refresh())->get('/student/assignments')->assertInertia(fn ($page) => $page->has('assignments', 0));
        $this->get("/student/assignments/{$this->assignment->id}")->assertRedirect('/student/assignments?notice=assignment-enrol');
    }

    public function test_work_goes_from_hand_in_to_return_to_grade(): void
    {
        $address = "/student/assignments/{$this->assignment->id}/submit";
        $this->actingAs($this->student)->postJson($address, ['answer' => ' '])->assertUnprocessable();
        $this->postJson($address, ['answer' => 'First', 'file' => UploadedFile::fake()->create('work.pdf', 20)])->assertOk();
        $work = AssignmentSubmission::sole();
        $this->assertSame('submitted', $work->status);

        $grade = "/teacher/submissions/{$work->id}/grade";
        $this->actingAs($this->teacher)->patchJson($grade, ['action' => 'return', 'submitted_at' => $work->submitted_at->toIso8601String()])->assertUnprocessable();
        $this->patchJson($grade, ['action' => 'return', 'feedback' => 'Explain more', 'submitted_at' => $work->submitted_at->toIso8601String()])->assertOk();
        $this->assertSame('returned', $work->refresh()->status);

        $this->actingAs($this->student)->postJson($address, ['answer' => 'Second'])->assertOk();
        $work->refresh();
        $this->actingAs($this->teacher)->patchJson($grade, ['score' => 90, 'feedback' => 'Good', 'submitted_at' => $work->submitted_at->toIso8601String()])->assertOk();

        $this->actingAs($this->student)->postJson($address, ['answer' => 'Third'])->assertUnprocessable();
        $this->assertEquals(90, $work->refresh()->score);
        $this->assertSame('Second', $work->notes);
    }

    public function test_only_the_student_and_the_course_teacher_open_the_file(): void
    {
        $this->actingAs($this->student)->postJson("/student/assignments/{$this->assignment->id}/submit", ['file' => UploadedFile::fake()->create('work.pdf', 20)])->assertOk();
        $file = '/assignment-files/'.AssignmentSubmission::sole()->id;

        $this->get($file)->assertOk();
        $this->actingAs($this->teacher)->get($file)->assertOk();
        $this->actingAs(User::factory()->createOne(['role' => 'teacher']))->get($file)->assertNotFound();
        $this->actingAs(User::factory()->createOne(['role' => 'student']))->get($file)->assertNotFound();
    }

    public function test_sample_assignments_say_what_to_do_and_a_teachers_text_stays(): void
    {
        $courseId = $this->assignment->course_id;
        $deadline = function (string $title, string $text) use ($courseId): Deadline {
            $quiz = Quiz::create(['course_id' => $courseId, 'title' => $title, 'type' => 'assignment', 'passing_score' => 50, 'status' => 'published']);

            return Deadline::create(['teacher_id' => $this->teacher->id, 'course_id' => $courseId, 'linked_type' => 'quiz', 'linked_id' => $quiz->id,
                'title' => $title, 'due_at' => now()->addDay(), 'status' => 'active', 'message_kh' => $text]);
        };
        $empty = SampleAssignments::EMPTY[0];
        $loops = $deadline('លំហាត់ Loop និង Array', $empty);
        $written = $deadline('ភ្ជាប់ API និងការធ្វើ Authentication', 'Read chapter 4');
        $unknown = $deadline('Something else', $empty);
        $run = fn () => (require database_path('migrations/2027_01_03_090000_say_what_to_do_in_the_sample_assignments.php'))->up();

        // The same exercise in a course of another program is left alone.
        $major = Major::findOrFail($this->student->major_id);
        $major->update(['code' => 'MJR-ENG-003', 'name' => 'English Literature']);
        $run();
        $this->assertSame($empty, $loops->fresh()->message_kh);

        $major->update(['code' => 'MJR-IT-001', 'name' => 'Information Technology']);
        $run();
        $this->assertSame(SampleAssignments::instructions('លំហាត់ Loop និង Array'), ['km' => $loops->fresh()->message_kh, 'en' => $loops->fresh()->message_en]);
        $this->assertSame(['Read chapter 4', $empty], [$written->fresh()->message_kh, $unknown->fresh()->message_kh]);
        $this->actingAs($this->student)->get("/student/assignments/{$loops->linked_id}")->assertOk()->assertSee('10 numbers');
    }

    public function test_the_student_sees_who_the_teacher_is(): void
    {
        $this->teacher->update(['name_kh' => 'បណ្ឌិត សុខ', 'avatar' => '/user/5/avatar?v=1']);
        $this->actingAs($this->student)->get('/student/assignments')->assertInertia(fn ($page) => $page
            ->where('assignments.0.teacher_id', $this->teacher->id)->where('assignments.0.teacher_km', 'បណ្ឌិត សុខ')->where('assignments.0.teacher_avatar', '/user/5/avatar?v=1'));
        $this->get("/student/assignments/{$this->assignment->id}")->assertInertia(fn ($page) => $page->where('assignment.teacher_avatar', '/user/5/avatar?v=1'));
    }

    public function test_the_bell_says_what_a_teacher_added_and_who(): void
    {
        Enrollment::query()->update(['enrolled_at' => now()->subWeek()]);
        $course = $this->assignment->course_id;
        $module = Module::create(['course_id' => $course, 'title' => 'One'])->id;
        $lesson = fn (string $title, $at) => tap(Lesson::create(['course_id' => $course, 'module_id' => $module, 'title' => $title]), fn ($l) => $l->forceFill(['created_at' => $at])->saveQuietly());
        $file = fn (?int $in, string $name, string $path = 'https://files.example/a.pdf') => CourseMaterial::create(['course_id' => $course, 'lesson_id' => $in, 'title' => $name, 'type' => 'pdf', 'file_name' => $name, 'file_path' => $path, 'status' => 'ready']);
        $old = $lesson('Old lesson', now()->subMonth());
        $new = $lesson('New lesson', now());
        $file($old->id, 'one.pdf');
        $file($old->id, 'two.pdf');
        $file($new->id, 'with-the-lesson.pdf');
        $file($old->id, 'lost.pdf', '/uploads/lost.pdf');
        $items = collect(StudentNotificationService::all($this->student)['items']);

        $news = $items->where('label_en', 'New file')->values();
        $this->assertSame(['two.pdf and 1 more'], $news->pluck('title_en')->all());
        $this->assertSame("{$this->teacher->name} · Web · Old lesson", $news[0]['desc_en']);
        $this->assertSame("/student/courses/{$course}/lessons/{$old->id}", $news[0]['link']);
        foreach (['New lesson' => 'New lesson', 'New assignment' => 'Capstone'] as $label => $title) {
            $item = $items->firstWhere('label_en', $label);
            $this->assertSame([$title, "{$this->teacher->name} · Web"], [$item['title_en'], $item['desc_en']]);
        }

        // Another student's course is no news.
        $this->assertSame([], collect(StudentNotificationService::all(User::factory()->createOne(['role' => 'student']))['items'])->where('type', 'lesson')->all());
    }
}
