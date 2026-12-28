<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Announcement;
use App\Models\Certificate;
use App\Models\CertificateNomination;
use App\Models\ChatMessage;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Module;
use App\Models\Notification;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\ReportedContent;
use App\Models\User;
use App\Models\StudentQuestion;
use App\Services\DiscussionDesk;
use App\Services\StudentNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Certificates and badges (STU-018), notifications (STU-010) and messages (STU-011). */
class AwardsAndMessagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $student;

    private Course $course;

    private Lesson $lesson;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->admin = $this->person('admin', 'admin');
        $this->teacher = $this->person('teacher', 't');
        $this->student = $this->person('student', 's');
        $this->course = $this->course($this->teacher, 'course-a');
        $this->enroll($this->student, $this->course);
        $module = Module::create(['course_id' => $this->course->id, 'title' => 'M', 'order' => 1]);
        $this->lesson = Lesson::create(['course_id' => $this->course->id, 'module_id' => $module->id, 'title' => 'L', 'order' => 1, 'duration_seconds' => 60]);
        $this->quiz = Quiz::create(['course_id' => $this->course->id, 'title' => 'Final', 'type' => 'post_test', 'status' => 'published', 'pass_percentage' => 60]);
        Question::create(['quiz_id' => $this->quiz->id, 'type' => 'mcq', 'question' => 'Pick', 'options' => ['A', 'B'], 'correct_answer' => ['A'], 'points' => 1]);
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

    private function enroll(User $student, Course $course): void
    {
        Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now()->subDay()]);
    }

    private function finish(): void
    {
        LessonProgress::create(['user_id' => $this->student->id, 'lesson_id' => $this->lesson->id, 'watched_seconds' => 60, 'completed_at' => now()]);
        QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $this->quiz->id, 'score' => 100, 'passed' => true, 'answers' => [], 'attempt_number' => 1, 'submitted_at' => now(), 'started_at' => now()]);
    }

    private function nominate()
    {
        return $this->actingAs($this->teacher)->post("/teacher/certificates/{$this->course->id}", ['students' => [$this->student->id], 'note' => 'Good work']);
    }

    /** What the page asks for after it has opened. */
    private function later(string $prop): array
    {
        return $this->actingAs($this->student)->get('/student/certificates/my-certificates', [
            'X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Component' => 'Student/Certificates/Index', 'X-Inertia-Partial-Data' => $prop,
        ])->assertOk()->json("props.{$prop}");
    }

    private function state(): string
    {
        return $this->later('courses')[0]['state'];
    }

    public function test_a_certificate_follows_requirements_nomination_and_approval(): void
    {
        $this->assertSame('learning', $this->state());
        $this->nominate()->assertSessionHasErrors('students');

        $this->finish();
        $this->assertSame('ready', $this->state());
        $this->assertSame(0, Certificate::count());

        $this->nominate()->assertSessionHasNoErrors();
        $this->assertSame('nominated', $this->state());
        $this->nominate()->assertSessionHasErrors('students');
        $id = CertificateNomination::value('id');

        $this->actingAs($this->admin)->get('/admin/certificates')->assertInertia(fn ($page) => $page->component('Admin/CertificateModule/Index')->has('nominations', 1)->where('admin_inbox.counts.certificates', 1));
        $this->post("/admin/certificates/nominations/{$id}", ['decision' => 'reject'])->assertSessionHasErrors('answer');
        $this->post("/admin/certificates/nominations/{$id}", ['decision' => 'reject', 'answer' => 'Check the name'])->assertSessionHasNoErrors();
        $this->assertSame('returned', $this->state());

        $this->nominate()->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/certificates/nominations/{$id}", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('issued', $this->state());
        $certificate = Certificate::sole();
        $this->assertSame('A', $certificate->grade);
        $this->actingAs($this->admin)->post("/admin/certificates/nominations/{$id}", ['decision' => 'approve'])->assertSessionHasErrors('decision');
        $this->assertSame(1, Certificate::count());

        $this->actingAs($this->student)->get("/certificate/download/{$certificate->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame(1, $certificate->fresh()->downloads_count);
        $this->assertTrue(Notification::where('target', "user:{$this->student->id}")->where('message', 'like', "%open={$certificate->id}%")->exists());
    }

    public function test_revoking_shows_in_verification_and_can_be_undone(): void
    {
        $this->finish();
        $this->nominate();
        $this->actingAs($this->admin)->post('/admin/certificates/nominations/'.CertificateNomination::value('id'), ['decision' => 'approve']);
        $certificate = Certificate::sole();
        $check = fn () => $this->actingAs($this->student)->postJson('/student/certificates/check', ['code' => url("/verify/{$certificate->certificate_number}?source=qr")])->assertOk()->json('status');

        $this->assertSame('valid', $check());
        $this->actingAs($this->admin)->post("/admin/certificates/revoke/{$certificate->id}", ['reason' => 'Wrong name'])->assertSessionHasNoErrors();
        $this->assertSame('revoked', $check());
        $this->get("/certificate/download/{$certificate->id}")->assertForbidden();
        $this->actingAs($this->admin)->post("/admin/certificates/restore/{$certificate->id}")->assertSessionHasNoErrors();
        $this->assertSame('valid', $check());
        $this->assertSame(['issued', 'revoked', 'restored'], array_column($certificate->fresh()->audit_trail, 'action'));

        auth()->logout();
        $this->get("/verify/{$certificate->certificate_number}")->assertInertia(fn ($page) => $page->component('Certificate/Verify')->where('result.status', 'valid')->where('result.student_name', 'Test s'));
        $this->get('/verify/ELMS-0000-000000')->assertInertia(fn ($page) => $page->where('result.status', 'not_found')->missing('result.student_name'));
    }

    public function test_only_the_right_people_nominate_decide_and_download(): void
    {
        $this->finish();
        $stranger = $this->person('teacher', 'stranger');
        $this->actingAs($stranger)->postJson("/teacher/certificates/{$this->course->id}", ['students' => [$this->student->id]])->assertForbidden();
        $this->nominate();
        $id = CertificateNomination::value('id');
        $this->actingAs($stranger)->deleteJson("/teacher/certificates/{$this->course->id}/{$this->student->id}")->assertForbidden();
        $this->actingAs($this->teacher)->post("/admin/certificates/nominations/{$id}", ['decision' => 'approve']);
        $this->actingAs($this->student)->post("/admin/certificates/nominations/{$id}", ['decision' => 'approve']);
        $this->assertSame(0, Certificate::count());

        $this->actingAs($this->admin)->post("/admin/certificates/nominations/{$id}", ['decision' => 'approve']);
        $this->actingAs($this->person('student', 'other'))->get('/certificate/download/'.Certificate::value('id'))->assertForbidden();
    }

    public function test_badges_come_from_real_work_and_are_given_once(): void
    {
        $earned = function () {
            $badges = $this->later('badges');
            $this->assertCount(13, $badges);

            return collect($badges)->whereNotNull('earned_at')->pluck('key')->all();
        };
        $this->assertSame([], $earned());
        $this->finish();
        $this->assertEqualsCanonicalizing(['first-lesson', 'perfect-quiz'], $earned());
        $before = Notification::count();
        $earned();
        $this->assertSame($before, Notification::count());
    }

    public function test_notifications_are_listed_read_and_lead_to_their_feature(): void
    {
        $announcement = Announcement::create(['title_kh' => 'ឈប់សម្រាក', 'title_en' => 'Holiday', 'body_kh' => 'ឈប់', 'body_en' => str_repeat('Long text. ', 30), 'audience_type' => 'all_students', 'status' => 'published', 'sent_at' => now()]);
        $this->travel(1)->minutes();
        $this->finish();
        $this->nominate();
        Cache::flush();

        $items = StudentNotificationService::all($this->student)['items'];
        $news = collect($items)->firstWhere('key', "announcement:{$announcement->id}");
        $this->assertNotNull($news);
        $this->assertGreaterThan(200, strlen($news['body_en']));
        $award = collect($items)->firstWhere('type', 'certificate');
        $this->assertSame('/student/certificates/my-certificates?tab=eligibility', $award['link']);

        // The bell carries no long texts.
        $this->assertArrayNotHasKey('body_en', collect(StudentNotificationService::getForUser($this->student)['items'])->firstWhere('key', $news['key']));

        $this->actingAs($this->student)->postJson('/student/api/notifications/read', ['key' => $news['key']])->assertOk();
        Cache::flush();
        $this->get('/student/notifications?tab=unread')->assertInertia(fn ($page) => $page->component('Student/Notifications/Index')->where('tab', 'unread')
            ->where('items', fn ($rows) => collect($rows)->firstWhere('key', $news['key'])['read'] === true && collect($rows)->firstWhere('type', 'certificate')['read'] === false));
        $this->postJson('/student/api/notifications/read-all')->assertOk();
        Cache::flush();
        $this->assertSame(0, StudentNotificationService::all($this->student)['unread_count']);
        $this->get('/student/notifications/feedback')->assertRedirect('/student/notifications?tab=assignments');
    }

    public function test_a_student_and_a_teacher_write_to_each_other(): void
    {
        $talk = $this->actingAs($this->student)->postJson('/student/messages/open', ['kind' => 'direct', 'id' => $this->teacher->id])->assertOk()->json('talk.id');
        $this->postJson("/student/messages/{$talk}", ['body' => '  '])->assertStatus(422);
        $first = $this->postJson("/student/messages/{$talk}", ['body' => 'Hello teacher'])->assertOk()->json('message.id');

        // The teacher opens the same conversation, sees one unread message and answers.
        $this->actingAs($this->teacher)->get('/teacher/messages')->assertInertia(fn ($page) => $page->component('Teacher/Messages/Index')->where('desk.talks.0.id', $talk)->where('desk.talks.0.unread', 1)->where('teacher_inbox.unread_messages', 1));
        $this->assertSame($talk, $this->postJson('/teacher/messages/open', ['kind' => 'direct', 'id' => $this->student->id])->json('talk.id'));
        $this->getJson("/teacher/messages/{$talk}")->assertOk()->assertJsonPath('messages.0.text', 'Hello teacher');
        $this->assertSame(0, $this->getJson('/teacher/messages/desk')->json('talks.0.unread'));
        $this->postJson("/teacher/messages/{$talk}", ['body' => 'Good morning'])->assertOk();

        Cache::flush();
        $bell = collect(StudentNotificationService::getForUser($this->student)['items'])->firstWhere('type', 'message');
        $this->assertSame("/student/messages?c={$talk}", $bell['link']);
        $this->actingAs($this->student)->getJson("/student/messages/{$talk}?after={$first}")->assertJsonCount(1, 'messages')->assertJsonPath('seen', $first + 1);
        $this->getJson('/student/messages/history?q=morning')->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.text', 'Good morning');

        // Only one's own message can be removed.
        $this->deleteJson('/student/messages/items/'.($first + 1))->assertNotFound();
        $this->deleteJson("/student/messages/items/{$first}")->assertOk();
        $this->getJson("/student/messages/{$talk}")->assertJsonPath('messages.0.text', null);
    }

    public function test_only_members_read_and_write(): void
    {
        $class = $this->actingAs($this->student)->postJson('/student/messages/open', ['kind' => 'class', 'id' => $this->course->id])->assertOk()->json('talk.id');
        $direct = $this->postJson('/student/messages/open', ['kind' => 'direct', 'id' => $this->teacher->id])->json('talk.id');
        $this->postJson("/student/messages/{$class}", ['body' => 'Hi class'])->assertOk();
        $this->postJson("/student/messages/{$direct}", ['body' => 'Private'])->assertOk();

        $outsider = $this->person('student', 'outsider');
        $stranger = $this->person('teacher', 'stranger');
        foreach ([$class, $direct] as $talk) {
            $this->actingAs($outsider)->getJson("/student/messages/{$talk}")->assertForbidden();
            $this->postJson("/student/messages/{$talk}", ['body' => 'x'])->assertForbidden();
            $this->actingAs($stranger)->getJson("/teacher/messages/{$talk}")->assertForbidden();
        }
        $this->actingAs($outsider)->postJson('/student/messages/open', ['kind' => 'direct', 'id' => $this->teacher->id])->assertForbidden();
        $this->postJson('/student/messages/open', ['kind' => 'class', 'id' => $this->course->id])->assertForbidden();
        $this->getJson('/student/messages/history?q=Private')->assertJsonCount(0, 'rows');

        // Who left the course still reads the private messages, but no longer writes or sees the class.
        Enrollment::where('student_id', $this->student->id)->update(['status' => 'cancelled']);
        $this->actingAs($this->student)->getJson("/student/messages/{$direct}")->assertOk();
        $this->postJson("/student/messages/{$direct}", ['body' => 'x'])->assertForbidden();
        $this->getJson("/student/messages/{$class}")->assertForbidden();
    }

    public function test_a_reported_message_is_removed_by_the_school(): void
    {
        $talk = $this->actingAs($this->teacher)->postJson('/teacher/messages/open', ['kind' => 'class', 'id' => $this->course->id])->json('talk.id');
        $id = $this->postJson("/teacher/messages/{$talk}", ['body' => 'Buy now'])->json('message.id');
        $this->postJson("/teacher/messages/items/{$id}/report", ['reason' => 'spam'])->assertStatus(422);
        $this->actingAs($this->student)->postJson("/student/messages/items/{$id}/report", ['reason' => 'nonsense'])->assertStatus(422);
        $this->postJson("/student/messages/items/{$id}/report", ['reason' => 'spam'])->assertOk();
        $this->postJson("/student/messages/items/{$id}/report", ['reason' => 'spam'])->assertStatus(422);

        $report = ReportedContent::sole();
        $this->actingAs($this->admin)->get('/admin/discussions/reports')->assertInertia(fn ($page) => $page->has('reports', 1)->where('reports.0.state', 'waiting'));
        $this->post("/admin/discussions/reports/{$report->id}", ['decision' => 'hide', 'answer' => 'Thank you'])->assertSessionHasNoErrors();
        $this->assertNotNull(ChatMessage::find($id)->removed_at);
        $this->actingAs($this->student)->getJson("/student/messages/{$talk}")->assertJsonPath('messages.0.text', null);
        $this->getJson('/student/messages/history')->assertJsonPath('reports.0.state', 'removed')->assertJsonPath('reports.0.answer', 'Thank you')->assertJsonCount(0, 'rows');
    }

    public function test_titles_of_a_notification_follow_the_language(): void
    {
        $this->finish();
        $this->nominate();
        Cache::flush();
        $row = collect(StudentNotificationService::all($this->student)['items'])->firstWhere('type', 'certificate');
        $this->assertSame('គ្រូបានស្នើវិញ្ញាបនបត្រឲ្យអ្នក', $row['title_km']);
        $this->assertSame('Your teacher nominated you for a certificate', $row['title_en']);
        $this->assertSame('course-a', $row['desc_en']);
    }

    public function test_the_school_sees_only_real_topics_and_questions(): void
    {
        $this->actingAs($this->admin)->get('/admin/discussions/board')->assertInertia(fn ($page) => $page->component('Admin/DiscussionModule/Discussions')->has('topics', 0)->missing('topStats'));
        $this->get('/admin/discussions/questions')->assertInertia(fn ($page) => $page->has('questions', 0));

        $desk = app(DiscussionDesk::class);
        $topic = $desk->openTopic($this->student, $this->course, 'Loops', 'How do they end?');
        $desk->reply($topic, $this->teacher, 'With a condition');
        StudentQuestion::create(['student_id' => $this->student->id, 'course_id' => $this->course->id, 'question_code' => 'Q-1', 'question_text' => "Why?\nMore", 'course_name' => 'course-a', 'chapter_name' => '', 'student_year' => '', 'student_name' => 'Test s', 'status' => 'pending']);
        $this->get('/admin/discussions/board')->assertInertia(fn ($page) => $page->has('topics', 1)->where('topics.0.body', 'How do they end?')->has('topics.0.replies', 1));
        $this->get('/admin/discussions/questions')->assertInertia(fn ($page) => $page->where('questions.0.state', 'waiting')->where('questions.0.teacher.en', 'Test t'));

        $this->patch("/admin/discussions/topics/{$topic->id}", ['pinned' => true, 'locked' => true])->assertSessionHasNoErrors();
        $this->assertTrue($topic->fresh()->is_pinned && $topic->fresh()->is_locked);
        $this->actingAs($this->student)->deleteJson("/admin/discussions/topics/{$topic->id}");
        $this->assertNotNull($topic->fresh());
        $this->actingAs($this->admin)->delete("/admin/discussions/topics/{$topic->id}")->assertRedirect('/admin/discussions/board');
        $this->assertNull($topic->fresh());
    }
}
