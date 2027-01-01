<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserBulkActionTest extends TestCase
{
    use RefreshDatabase;

    private const ADDRESS = '/admin/user-management/bulk-action';

    public function test_several_accounts_are_suspended_opened_and_deleted_at_once_but_never_ones_own(): void
    {
        $admin = User::factory()->createOne(['role' => 'admin', 'status' => 'active', 'is_active' => true]);
        $two = User::factory()->count(2)->create(['role' => 'student', 'status' => 'active', 'is_active' => true]);
        $ids = $two->pluck('id')->all();

        $this->actingAs($admin)->post(self::ADDRESS, ['ids' => [...$ids, $admin->id], 'action' => 'suspend'])->assertSessionHas('success');
        $this->assertSame(['suspended', 'suspended'], User::whereIn('id', $ids)->pluck('status')->all());
        $this->assertSame('active', $admin->refresh()->status);

        $this->post(self::ADDRESS, ['ids' => $ids, 'action' => 'activate'])->assertSessionHas('success');
        $this->assertSame(['active', 'active'], User::whereIn('id', $ids)->pluck('status')->all());

        $this->post(self::ADDRESS, ['ids' => $ids, 'action' => 'delete'])->assertSessionHas('success');
        $this->assertSame(0, User::whereIn('id', $ids)->count());

        $this->post(self::ADDRESS, ['ids' => [$admin->id], 'action' => 'delete'])->assertSessionHas('error');
        $this->delete("/admin/users/{$admin->id}")->assertSessionHas('error');
        $this->assertNotNull($admin->fresh());
    }

    public function test_others_may_not_do_it(): void
    {
        $student = User::factory()->createOne(['role' => 'student', 'status' => 'active', 'is_active' => true]);
        $other = User::factory()->createOne(['role' => 'student', 'status' => 'active', 'is_active' => true]);
        $this->actingAs($student)->post(self::ADDRESS, ['ids' => [$other->id], 'action' => 'delete']);
        $this->assertNotNull($other->fresh());
    }
}
