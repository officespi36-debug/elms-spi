<?php

namespace Tests\Feature;

use App\Models\AuthLog;
use App\Models\LabProject;
use App\Models\User;
use App\Support\LabTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabToolsTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::factory()->createOne(['role' => $role, 'name' => "Test {$role}", 'email' => "{$role}@spi.test"]);
    }

    public function test_there_are_fifty_tools_and_each_address_opens(): void
    {
        $this->assertCount(50, LabTools::all());
        $this->actingAs($this->person('student'))->get('/student/practice-lab')->assertInertia(fn ($page) => $page->has('labs', 50));
        foreach (LabTools::all() as $tool) {
            $this->get($tool['href'])->assertOk();
        }
        $this->get('/student/practice-lab/tools/LAB-05')->assertRedirect('/student/practice-lab/it?tool=sql');
        $this->get('/student/practice-lab/tools/NOPE')->assertNotFound();
    }

    public function test_work_of_a_tool_is_saved_and_kept_out_of_the_it_lab(): void
    {
        $this->actingAs($this->person('student'));
        $work = ['title' => 'Field', 'language' => 'worksheet', 'tool' => 'AG-L03', 'content' => '{"state":{},"report":""}', 'in_portfolio' => true];
        $this->postJson('/student/practice-lab/projects', $work)->assertCreated();
        $this->postJson('/student/practice-lab/projects', ['tool' => null] + $work)->assertJsonValidationErrors('tool');
        $this->postJson('/student/practice-lab/projects', ['tool' => 'NOPE'] + $work)->assertJsonValidationErrors('tool');

        $this->get('/student/practice-lab/tools/AG-L03')->assertInertia(fn ($page) => $page->has('projects', 1));
        $this->get('/student/practice-lab/tools/AG-L02')->assertInertia(fn ($page) => $page->has('projects', 0));
        $this->get('/student/practice-lab/it?tool=python')->assertInertia(fn ($page) => $page->has('projects', 0));
        $this->get('/student/portfolio')->assertInertia(fn ($page) => $page->where('other.labs.0.tool.en', LabTools::find('AG-L03')['en']));
    }

    public function test_an_administrator_closes_and_opens_tools(): void
    {
        $student = $this->person('student');
        $admin = $this->person('admin');
        $this->actingAs($admin)->post('/admin/labs', ['codes' => ['AG-L03', 'LAB-05'], 'open' => false])->assertRedirect();
        $this->assertSame(1, AuthLog::where('device', 'Virtual Labs')->count());

        $this->actingAs($student)->get('/student/practice-lab/tools/AG-L03')->assertNotFound();
        $this->get('/student/practice-lab')->assertInertia(fn ($page) => $page->has('labs', 48));
        $this->get('/student/practice-lab/it?tool=python')->assertInertia(fn ($page) => $page->where('languages', ['python', 'c', 'php', 'javascript', 'mermaid']));

        $this->actingAs($admin)->post('/admin/labs', ['codes' => ['AG-L03'], 'open' => true]);
        $this->actingAs($student)->get('/student/practice-lab/tools/AG-L03')->assertOk();
        $this->post('/admin/labs', ['codes' => ['AG-L01'], 'open' => false])->assertRedirect();
        $this->assertCount(49, LabTools::open());
        $this->assertSame(0, LabProject::count());
    }
}
