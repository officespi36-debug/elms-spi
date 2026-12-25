<?php

namespace Tests\Feature\Admin;

use App\Models\RoleChange;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->createOne(['role' => $role, 'name' => "Test $role", 'email' => "$role@spi.test"]);
    }

    public function test_the_history_shows_who_changed_what_and_why(): void
    {
        $admin = $this->user('admin');
        $student = ['View Dashboard', 'View Courses', 'Take Quiz', 'Download Content', 'View Own Analytics', 'Use Practice Lab'];
        Setting::set('role_permissions_Student', json_encode([...$student, 'Use AI Assistant']));

        $this->actingAs($admin)->post('/admin/auth-logs/permissions', [
            'matrix' => ['Student' => [...$student, 'Issue Certificate', 'Not A Permission']],
            'reason' => 'Exam week',
        ])->assertSessionHasNoErrors();

        $this->get('/admin/auth/roles')->assertInertia(fn ($page) => $page
            ->has('history', 1)
            ->where('history.0.actor', $admin->name)
            ->where('history.0.role', 'Student')
            ->where('history.0.added', ['Issue Certificate'])
            ->where('history.0.removed', ['Use AI Assistant'])
            ->where('history.0.reason', 'Exam week'));
    }

    public function test_saving_without_a_change_adds_nothing_to_the_history(): void
    {
        Setting::set('role_permissions_Student', json_encode(['View Courses']));
        $this->actingAs($this->user('admin'))->post('/admin/auth-logs/permissions', ['matrix' => ['Student' => ['View Courses']]]);

        $this->assertSame(0, RoleChange::count());
    }

    public function test_the_history_stays_when_the_login_logs_are_cleared(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/auth-logs/roles/create', [
            'name' => 'Registrar', 'code' => 'ROLE_REGISTRAR', 'status' => 'Active', 'permissions' => ['Manage Enrollment'],
        ])->assertSessionHasNoErrors();
        $this->post('/admin/auth-logs/clear-logs');
        $this->post('/admin/auth-logs/roles/delete', ['name' => 'Registrar']);

        $this->assertSame(['created', 'deleted'], RoleChange::orderBy('id')->pluck('action')->all());
        $this->assertSame(['Manage Enrollment'], RoleChange::orderByDesc('id')->first()->removed);
    }

    public function test_the_ai_and_migration_addresses_need_a_signed_in_user(): void
    {
        foreach (['chat', 'recommendation', 'generate-quiz', 'summarize', 'code-review', 'agri-diagnosis', 'english-review', 'social-work-case'] as $address) {
            $this->postJson("/api/ai/{$address}", [])->assertUnauthorized();
        }
        $this->getJson('/api/ai/verify')->assertUnauthorized();
        $this->getJson('/api/system/migrate')->assertUnauthorized();
    }

    public function test_the_ai_addresses_follow_the_permissions_of_the_role(): void
    {
        $student = $this->user('student');
        Setting::set('role_permissions_Student', json_encode(['View Courses']));
        $this->actingAs($student)->postJson('/api/ai/chat', [])->assertForbidden();

        Setting::set('role_permissions_Student', json_encode(['Use AI Assistant']));
        $this->postJson('/api/ai/chat', [])->assertUnprocessable(); // let in; the message is missing
        $this->postJson('/api/ai/generate-quiz', [])->assertRedirect(); // for teachers
        $this->getJson('/api/ai/verify')->assertRedirect();
        $this->getJson('/api/system/migrate')->assertRedirect();

        Setting::set('role_permissions_Teacher', json_encode(['View Courses']));
        $this->actingAs($this->user('teacher'))->postJson('/api/ai/generate-quiz', [])->assertForbidden();
    }
}
