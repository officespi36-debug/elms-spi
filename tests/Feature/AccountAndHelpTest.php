<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\HelpFaq;
use App\Models\IdCard;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Module;
use App\Models\Notification;
use App\Models\ProfileChangeRequest;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AccountService;
use App\Services\DiscussionDesk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** My Profile (STU-006), Settings (STU-007), Help & Support (STU-013) and Offline Learning (STU-019). */
class AccountAndHelpTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    private User $other;

    private Major $major;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->admin = $this->person('admin', 'admin');
        $this->student = $this->person('student', 's');
        $this->other = $this->person('student', 'o');
        $faculty = Faculty::create(['code' => 'FAC-T', 'name' => 'Test', 'is_active' => true]);
        $department = Department::create(['code' => 'DEP-T', 'faculty_id' => $faculty->id, 'name' => 'Test', 'is_active' => true]);
        $this->major = Major::create(['code' => 'MAJ-T', 'department_id' => $department->id, 'name' => 'Networks', 'is_active' => true]);
    }

    private function person(string $role, string $key): User
    {
        return User::factory()->createOne(['role' => $role, 'name' => "Test {$key}", 'email' => "{$key}@spi.test", 'student_code' => "ID-{$key}", 'password' => Hash::make('old-pass-1')]);
    }

    /** Another person means another session. */
    private function as(User $user): static
    {
        $this->flushSession();

        return $this->actingAs($user);
    }

    /** @return array{Course, Lesson, Lesson} the second lesson is open only when the first is finished */
    private function lessons(bool $allowed = true): array
    {
        $course = Course::create(['title' => 'A', 'code' => 'A', 'major_id' => $this->major->id, 'teacher_id' => $this->person('teacher', 't')->id, 'status' => 'published']);
        Enrollment::create(['student_id' => $this->student->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now()->subDay()]);
        $module = Module::create(['course_id' => $course->id, 'title' => 'M', 'order' => 1]);
        $make = fn (int $n) => Lesson::create(['course_id' => $course->id, 'module_id' => $module->id, 'title' => "L{$n}", 'order' => $n, 'type' => 'notes', 'content' => 'Text of the lesson', 'downloadable' => $allowed]);

        return [$course, $make(1), $make(2)];
    }

    public function test_a_student_edits_only_allowed_information(): void
    {
        $this->as($this->student)->get('/student/profile')->assertInertia(fn (Page $p) => $p->component('Student/Profile/Index')->where('student.code', 'ID-s')->where('tab', 'personal'));
        $this->post('/student/profile', ['name_kh' => 'សុខ ដារ៉ា', 'phone' => '012 345 678', 'telegram' => '@dara_sok', 'gender' => 'male', 'dob' => '2004-05-06', 'bio' => 'Hi',
            'name' => 'Hacker', 'student_code' => 'X1', 'role' => 'admin'])->assertSessionHasNoErrors();
        $me = $this->student->fresh();
        $this->assertSame(['សុខ ដារ៉ា', '012 345 678', 'dara_sok', 'Test s', 'ID-s', 'student'], [$me->name_kh, $me->phone, $me->telegram_username, $me->name, $me->student_code, $me->role]);
        $this->post('/student/profile', ['name_kh' => 'Dara', 'phone' => 'abc', 'telegram' => 'x', 'dob' => now()->format('Y-m-d')])->assertSessionHasErrors(['name_kh', 'phone', 'telegram', 'dob']);
        $this->get('/student/profile?tab=security')->assertRedirect('/student/settings');
    }

    public function test_opening_a_page_never_changes_who_somebody_is(): void
    {
        $this->student->update(['name' => 'Chhaney Sok', 'email' => 'chhaney@example.com', 'student_code' => null]);
        $this->as($this->student)->get('/student/profile')->assertOk();
        $me = $this->student->fresh();
        $this->assertSame(['Chhaney Sok', 'chhaney@example.com', null], [$me->name, $me->email, $me->student_code]);
    }

    public function test_the_office_decides_about_corrections(): void
    {
        $ask = fn (string $field, string $value) => $this->as($this->student)->post('/student/profile/requests', ['field' => $field, 'new_value' => $value, 'reason' => 'It is wrong']);
        $ask('class_name', 'IT-3A')->assertSessionHasNoErrors();
        $ask('class_name', 'IT-3B')->assertSessionHasErrors('new_value');
        $ask('student_code', 'ID-o')->assertSessionHasErrors('new_value');
        $ask('role', 'admin')->assertSessionHasErrors('field');
        $ask('major', (string) $this->major->id)->assertSessionHasNoErrors();
        [$class, $major] = ProfileChangeRequest::orderBy('id')->get()->all();

        $this->post("/admin/user-management/requests/{$class->id}", ['approve' => true]);
        $this->assertNull($this->student->fresh()->class_name);
        $this->as($this->admin)->get('/admin/user-management/requests')->assertInertia(fn (Page $p) => $p->component('Admin/UserManagementModule/ProfileRequests')->has('rows', 2)->where('admin_inbox.counts.corrections', 2));
        $this->post("/admin/user-management/requests/{$major->id}", ['approve' => false])->assertSessionHasErrors('answer');
        $this->post("/admin/user-management/requests/{$major->id}", ['approve' => false, 'answer' => 'Bring a letter'])->assertSessionHasNoErrors();
        $this->post("/admin/user-management/requests/{$class->id}", ['approve' => true])->assertSessionHasNoErrors();
        $me = $this->student->fresh();
        $this->assertSame(['IT-3A', null], [$me->class_name, $me->major_id]);
        $this->assertSame(2, Notification::where('target', 'user:'.$me->id)->count());
        $this->post("/admin/user-management/requests/{$class->id}", ['approve' => false, 'answer' => 'no'])->assertStatus(409);

        $ask('name', 'Test New')->assertSessionHasNoErrors();
        $open = ProfileChangeRequest::where('status', 'pending')->firstOrFail();
        $this->as($this->other)->delete("/student/profile/requests/{$open->id}")->assertNotFound();
        $this->as($this->student)->delete("/student/profile/requests/{$open->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, ProfileChangeRequest::where('status', 'pending')->count());
    }

    public function test_a_lost_card_stays_closed_until_the_office_gives_a_new_one(): void
    {
        \App\Services\IdCardService::of($this->student);
        $card = fn () => IdCard::where('user_id', $this->student->id)->firstOrFail();
        $old = $card()->token;
        $state = fn (string $code) => $this->get("/verify/id/{$code}")->assertOk()->viewData('page')['props']['state'];
        $this->assertSame('valid', $state($old));
        foreach ([$this->student->email, 'ID-s', (string) $this->student->id] as $guess) {
            $this->assertSame('unknown', $state($guess));
        }
        $this->as($this->student)->post('/student/profile/card/code');
        $this->assertSame(['unknown', 'valid'], [$state($old), $state($card()->token)]);
        $this->post('/student/profile/card/lost');
        $this->post('/student/profile/card/lost');
        $lost = $card();
        $this->assertSame('lost', $state($lost->token));
        $this->assertNull($this->get("/verify/id/{$lost->token}")->viewData('page')['props']['student']);
        $asked = ProfileChangeRequest::where('field_name', 'id_card')->get();
        $this->assertCount(1, $asked);
        $this->delete("/student/profile/requests/{$asked[0]->id}")->assertStatus(409);
        $this->as($this->admin)->post("/admin/user-management/requests/{$asked[0]->id}", ['approve' => true])->assertSessionHasNoErrors();
        $this->assertSame(['valid', 'unknown'], [$state($card()->token), $state($lost->token)]);
    }

    public function test_settings_are_saved_and_applied(): void
    {
        $this->as($this->student)->get('/student/settings')->assertInertia(fn (Page $p) => $p->component('Student/Settings/Index')->where('notices.talk', true));
        $this->patchJson('/student/preferences', ['notices' => ['talk' => false]])->assertOk();
        $this->assertSame(['talk' => false, 'work' => true], collect(AccountService::notices($this->student->fresh()))->only(['talk', 'work'])->sortKeys()->all());
        $this->assertSame(['discussion'], AccountService::silenced($this->student->fresh()));

        $row = fn (string $id, int $user) => ['id' => $id, 'user_id' => $user, 'ip_address' => '10.0.0.9', 'user_agent' => 'Chrome Windows', 'payload' => '', 'last_activity' => time()];
        DB::table('sessions')->insert([$row('aaa', $this->student->id), $row('bbb', $this->student->id), $row('ccc', $this->other->id)]);
        $this->delete('/student/settings/devices', ['device' => sha1('ccc')]);
        $this->delete('/student/settings/devices', ['device' => sha1('aaa')])->assertSessionHasNoErrors();
        $this->assertSame(['bbb', 'ccc'], DB::table('sessions')->whereIn('id', ['aaa', 'bbb', 'ccc'])->orderBy('id')->pluck('id')->all());

        $change = fn (string $old, string $new, string $again) => $this->post('/student/settings/password', ['current_password' => $old, 'password' => $new, 'password_confirmation' => $again]);
        $change('wrong', 'new-pass-22', 'new-pass-22')->assertSessionHasErrors('current_password');
        $change('old-pass-1', 'short1', 'short1')->assertSessionHasErrors('password');
        $change('old-pass-1', 'new-pass-22', 'new-pass-23')->assertSessionHasErrors('password');
        $change('old-pass-1', 'new-pass-22', 'new-pass-22')->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-pass-22', $this->student->fresh()->password));
        $this->assertSame(['ccc'], DB::table('sessions')->whereIn('id', ['bbb', 'ccc'])->pluck('id')->all());
    }

    public function test_a_help_request_goes_from_the_student_to_the_office_and_back(): void
    {
        $this->as($this->student)->post('/student/discussions/tickets', ['subject' => '', 'category' => 'x', 'message' => 'short'])->assertSessionHasErrors(['subject', 'category', 'message']);
        $ask = ['subject' => 'Cannot open a lesson', 'category' => 'Bug', 'message' => 'The page stays white since today.'];
        $this->post('/student/discussions/tickets', $ask + ['picture' => UploadedFile::fake()->createWithContent('a.png', '<script>')])->assertSessionHasErrors('picture');
        $this->post('/student/discussions/tickets', $ask + ['picture' => UploadedFile::fake()->image('a.png', 40, 40)])->assertSessionHasNoErrors();
        $ticket = SupportTicket::firstOrFail();
        $mine = fn () => app(DiscussionDesk::class)->ticket($ticket->fresh());
        $this->assertSame(['open', false], [$mine()['state'], $mine()['seen']]);

        $this->get("/ticket-files/{$ticket->id}")->assertOk();
        $this->as($this->other)->get("/ticket-files/{$ticket->id}")->assertNotFound();
        $this->post("/student/discussions/tickets/{$ticket->id}/reply", ['message' => 'hello'])->assertNotFound();
        $this->get('/student/discussions/tickets')->assertInertia(fn (Page $p) => $p->component('Student/Help/Index')->has('tickets', 0)->has('faqs.0.answer.km'));

        $this->as($this->admin)->get("/ticket-files/{$ticket->id}")->assertOk();
        $this->get("/admin/discussions/tickets?open={$ticket->id}")->assertOk();
        $this->assertTrue($mine()['seen']);
        $this->patch("/admin/discussions/tickets/{$ticket->id}", ['message' => 'Please reload the page.'])->assertSessionHasNoErrors();
        $this->assertSame('answered', $mine()['state']);
        $this->assertSame(1, Notification::where('target', 'user:'.$this->student->id)->count());
        $this->as($this->student)->post("/student/discussions/tickets/{$ticket->id}/reply", ['message' => 'Still white'])->assertSessionHasNoErrors();
        $this->assertSame('open', $mine()['state']);
        $this->post("/student/discussions/tickets/{$ticket->id}/reply", ['done' => true])->assertSessionHasNoErrors();
        $this->assertSame('done', $mine()['state']);
        $this->assertNotNull($mine()['solved_at']);
    }

    public function test_the_office_keeps_the_common_questions(): void
    {
        $row = ['category' => 'General', 'question_km' => 'សួរ', 'answer_km' => 'ឆ្លើយ', 'published' => true];
        $this->as($this->student)->post('/admin/discussions/tickets/faqs', $row);
        $this->assertSame(0, HelpFaq::where('question_km', 'សួរ')->count());
        $this->as($this->admin)->post('/admin/discussions/tickets/faqs', $row)->assertSessionHasNoErrors();
        $faq = HelpFaq::where('question_km', 'សួរ')->firstOrFail();
        $shown = fn () => collect($this->as($this->student)->get('/student/discussions/tickets')->viewData('page')['props']['faqs'])->contains('id', $faq->id);
        $this->assertTrue($shown());
        $this->as($this->admin)->put("/admin/discussions/tickets/faqs/{$faq->id}", ['published' => false] + $row)->assertSessionHasNoErrors();
        $this->assertFalse($shown());
        $this->as($this->admin)->delete("/admin/discussions/tickets/faqs/{$faq->id}");
        $this->assertNull($faq->fresh());
    }

    public function test_lessons_are_saved_and_progress_is_sent_later(): void
    {
        [, $first, $second] = $this->lessons();
        $this->as($this->student)->getJson('/api/v1/offline/courses')->assertOk()->assertJsonPath('user', $this->student->id)->assertJsonPath('courses.0.lessons.0.open', true)->assertJsonPath('courses.0.lessons.1.open', false);
        $this->getJson("/api/v1/offline/lessons/{$first->id}")->assertOk()->assertJsonPath('text', 'Text of the lesson');
        $send = fn (Lesson $lesson, array $more = []) => $this->postJson("/api/v1/offline/lessons/{$lesson->id}/progress", $more + ['user' => $this->student->id, 'seconds' => 0, 'done' => true]);
        $send($first, ['user' => $this->other->id])->assertStatus(409);
        $send($second)->assertOk()->assertJsonPath('state', 'refused');
        $send($first)->assertOk()->assertJsonPath('state', 'done');
        $send($first)->assertOk()->assertJsonPath('state', 'done');
        $this->assertSame(1, LessonProgress::where('user_id', $this->student->id)->whereNotNull('completed_at')->count());
        $send($second)->assertOk()->assertJsonPath('state', 'done');

        $this->as($this->other)->getJson("/api/v1/offline/lessons/{$first->id}")->assertForbidden();
        $this->postJson("/api/v1/offline/lessons/{$first->id}/progress", ['user' => $this->other->id, 'seconds' => 0, 'done' => true]);
        $this->assertSame(0, LessonProgress::where('user_id', $this->other->id)->count());
    }

    public function test_a_lesson_is_saved_only_when_the_teacher_allows_it(): void
    {
        [$course, $first] = $this->lessons(false);
        $this->as($this->student)->getJson("/api/v1/offline/lessons/{$first->id}")->assertForbidden();
        $this->as($course->teacher)->put("/teacher/lessons/{$first->id}", ['title' => 'L1', 'content' => 'Text', 'downloadable' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($first->fresh()->downloadable);
        $this->as($this->student)->getJson("/api/v1/offline/lessons/{$first->id}")->assertOk();
    }
}
