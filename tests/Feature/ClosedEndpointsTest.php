<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClosedEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public static function clerkRequests(): array
    {
        return [
            ['GET', '/auth/clerk'],
            ['POST', '/auth/clerk'],
            ['GET', '/auth/clerk/callback'],
            ['GET', '/api/auth/clerk'],
            ['POST', '/api/auth/clerk'],
        ];
    }

    #[DataProvider('clerkRequests')]
    public function test_clerk_endpoints_are_closed(string $method, string $path): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->call($method, $path, ['email' => $admin->email])->assertNotFound();
        $this->assertGuest();
    }

    public function test_migrations_cannot_be_started_from_the_web(): void
    {
        $this->get('/api/system/migrate')->assertNotFound();
    }
}
