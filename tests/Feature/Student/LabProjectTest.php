<?php

namespace Tests\Feature\Student;

use App\Models\LabProject;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LabProjectTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/student/practice-lab/projects';

    private function student(): User
    {
        $key = User::count();

        return User::factory()->createOne(['role' => 'student', 'name' => "Test {$key}", 'email' => "student{$key}@spi.test"]);
    }

    private function work(array $change = []): array
    {
        return $change + ['title' => 'Grades', 'language' => 'python', 'content' => 'print(1)', 'in_portfolio' => true];
    }

    public function test_a_student_saves_changes_and_deletes_work(): void
    {
        $student = $this->student();
        $id = $this->actingAs($student)->postJson(self::URL, $this->work())->assertCreated()->json('project.id');

        $this->putJson(self::URL."/{$id}", $this->work(['content' => 'print(2)']))->assertOk();
        $this->getJson(self::URL."/{$id}")->assertOk()->assertJsonPath('project.content', 'print(2)');
        $this->get('/student/practice-lab/it?tool=python')->assertInertia(fn ($page) => $page->has('projects', 1)->missing('projects.0.content'));
        $this->get('/student/portfolio')->assertInertia(fn ($page) => $page->has('other.labs', 1));

        $this->deleteJson(self::URL."/{$id}")->assertOk();
        $this->assertSame(0, LabProject::count());
    }

    public function test_work_stays_out_of_the_portfolio_unless_the_student_adds_it(): void
    {
        $this->actingAs($this->student())->postJson(self::URL, $this->work(['in_portfolio' => false]))->assertCreated();
        $this->get('/student/portfolio')->assertInertia(fn ($page) => $page->has('other.labs', 0));
    }

    public function test_another_students_work_cannot_be_reached(): void
    {
        $id = $this->actingAs($this->student())->postJson(self::URL, $this->work())->json('project.id');

        $this->actingAs($this->student());
        $this->getJson(self::URL."/{$id}")->assertNotFound();
        $this->putJson(self::URL."/{$id}", $this->work(['content' => 'x']))->assertNotFound();
        $this->deleteJson(self::URL."/{$id}")->assertNotFound();
        $this->assertSame('print(1)', LabProject::find($id)->content);
    }

    public function test_the_owner_cannot_be_chosen_and_bad_input_is_refused(): void
    {
        $student = $this->student();
        $other = $this->student();
        $this->actingAs($student)->postJson(self::URL, $this->work(['user_id' => $other->id]))->assertCreated();
        $this->assertSame($student->id, LabProject::first()->user_id);

        $this->postJson(self::URL, $this->work(['language' => 'bash']))->assertJsonValidationErrors('language');
        $this->postJson(self::URL, $this->work(['content' => str_repeat('a', 60001)]))->assertJsonValidationErrors('content');
    }

    public function test_the_admin_can_close_the_lab_and_the_ai(): void
    {
        $student = $this->student();
        Setting::set('role_permissions_Student', ['View Courses', 'Use AI Assistant']);
        cache()->flush();
        $this->actingAs($student)->postJson(self::URL, $this->work())->assertForbidden();
        $this->getJson('/student/ai-tutor/chat')->assertOk();

        Setting::set('role_permissions_Student', ['View Courses', 'Use Practice Lab']);
        cache()->flush();
        $this->postJson(self::URL, $this->work())->assertCreated();
        $this->postJson('/student/practice-lab/ai/code', ['code' => 'x'])->assertForbidden();
        $this->getJson('/student/ai-tutor/chat')->assertForbidden();
    }

    public function test_saved_student_permissions_get_the_new_ones(): void
    {
        $migration = require database_path('migrations/2026_12_25_152000_grant_lab_and_ai_permissions_to_students.php');

        $migration->up();
        $this->assertNull(Setting::rolePermissions('student'), 'Nothing saved means all is open, and must stay so.');

        cache()->flush();
        Setting::set('role_permissions_Student', ['View Courses']);
        Setting::rolePermissions('student');
        $migration->up();
        $this->assertSame(['View Courses', 'Use Practice Lab', 'Use AI Assistant'], Setting::rolePermissions('student'));
    }

    public function test_no_score_is_invented_when_the_ai_is_down(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        config(['services.gemini.api_key' => 'test', 'services.cloudflare.account_id' => '', 'services.cloudflare.ai_token' => '', 'services.openai.api_key' => '']);

        $this->actingAs($this->student());
        foreach ([
            'code' => ['code' => 'int main(){}'],
            'crop' => ['symptoms' => 'yellow leaves'],
            'writing' => ['text' => 'I goes to school'],
            'case' => ['scenario' => 'a', 'response' => 'b'],
            'hospitality' => ['scenario' => 'a', 'response' => 'b'],
        ] as $lab => $input) {
            $this->postJson("/student/practice-lab/ai/{$lab}", $input)->assertStatus(503)->assertJsonPath('success', false);
        }
    }
}
