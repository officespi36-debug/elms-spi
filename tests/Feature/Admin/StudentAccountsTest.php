<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_code_is_given_once_and_the_year_keeps_its_id(): void
    {
        $admin = User::factory()->createOne(['role' => 'admin', 'status' => 'active', 'is_active' => true]);
        $year = AcademicYear::create(['name' => 'Year A', 'code' => 'YA', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'active']);
        $form = ['name' => 'One', 'email' => 'one@example.com', 'role' => 'student', 'password' => 'secret123', 'academic_year' => 'Year A'];

        $this->actingAs($admin)->post('/admin/users', $form)->assertSessionHasNoErrors();
        $one = User::firstWhere('email', 'one@example.com');
        $this->assertNotEmpty($one->student_code);
        $this->assertSame($year->id, (int) $one->academic_year_id);

        $this->post('/admin/users', ['email' => 'two@example.com', 'student_code' => $one->student_code] + $form)->assertSessionHasErrors('student_code');
        $this->put("/admin/users/{$one->id}", ['name' => 'Renamed', 'student_code' => $one->student_code] + $form)->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $one->refresh()->name);
    }
}
