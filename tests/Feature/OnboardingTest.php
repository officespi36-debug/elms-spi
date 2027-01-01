<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\LabRun;
use App\Models\LearningGoal;
use App\Models\Major;
use App\Models\Setting;
use App\Models\TeacherProgram;
use App\Models\User;
use App\Services\AiTutorChatService;
use App\Support\InstitutionSetup;
use App\Support\LabTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private const STUDENT = ['program' => 'AG', 'goal' => 'job', 'level' => 'beginner', 'hours' => '4'];

    /** @var array<string, Major> */
    private array $majors = [];

    protected function setUp(): void
    {
        parent::setUp();
        $department = Department::create(['faculty_id' => Faculty::create(['name' => 'F'])->id, 'name' => 'D']);
        foreach (['IT' => 'Information Technology', 'SW' => 'Social Work', 'TUM' => 'Tourism', 'AG' => 'Agriculture', 'Eng' => 'English'] as $code => $name) {
            $this->majors[$code] = Major::create(['department_id' => $department->id, 'name' => $name, 'name_kh' => $name, 'code' => $code, 'is_active' => true]);
        }
    }

    private function person(string $role, array $with = []): User
    {
        return User::factory()->createOne(['role' => $role, 'name' => "Test {$role}", 'is_active' => true] + $with);
    }

    public function test_a_new_student_answers_four_questions_and_gets_the_labs_of_the_program(): void
    {
        $student = $this->person('student');
        $this->actingAs($student)->get('/student/dashboard')->assertRedirect('/welcome');
        $this->get('/welcome')->assertOk()->assertInertia(fn ($page) => $page->component('Welcome/Questions')->has('steps', 4)->has('steps.0.options', 5)->where('answered', false));
        $this->post('/welcome', self::STUDENT)->assertRedirect('/welcome/ready');

        $this->assertSame($this->majors['AG']->id, $student->refresh()->major_id);
        $this->assertSame(240, (int) LearningGoal::where('user_id', $student->id)->where('kind', 'minutes')->value('target'));
        $this->get('/student/dashboard')->assertOk()->assertInertia(fn ($page) => $page
            ->where('plan.0.kind', 'lab')->where('plan.0.code', 'AG-L01')
            ->where('student_program.key', 'AG')->has('student_program.labs', 6));
        $this->get('/student/practice-lab')->assertInertia(fn ($page) => $page->where('program', 'AG')->where('own', true)->has('labs', 8));
        $this->get('/student/settings')->assertInertia(fn ($page) => $page->where('learning.0.answer.en', 'Agriculture')->where('learning.3.answer.en', '4 hours'));
    }

    public function test_the_ai_orders_the_first_steps_from_what_is_open_in_the_program(): void
    {
        $student = $this->person('student');
        $asked = [];
        $said = json_encode(['steps' => [
            ['key' => 'lab:AG-L04', 'why' => 'next'], ['key' => 'lab:LAB-01', 'why' => 'job'], ['key' => 'lab:AG-L04', 'why' => 'job'],
            ['key' => 'lab:AG-L05', 'why' => 'job'], ['key' => 'lab:AG-L01 | Soil', 'why' => 'easy'], ['key' => 'lab:AG-L02', 'why' => 'harder'],
        ]]);
        $this->mock(AiTutorChatService::class, function ($mock) use (&$asked, $said) {
            $mock->shouldReceive('quickText')->andReturnUsing(function (...$with) use (&$asked, $said) {
                $asked[] = $with[1];

                return "```json\n{$said}\n```";
            });
        });
        $this->actingAs($student)->post('/welcome', self::STUDENT);
        $this->get('/welcome/ready')->assertOk()->assertInertia(fn ($page) => $page->component('Welcome/Ready')->where('ask', true)->has('answers', 4)->missing('steps.0.ai'));
        $this->post('/welcome/plan')->assertRedirect('/welcome/ready');
        // Another program, a repeated key and a hard lab are left out; "next" cannot be said of the first step.
        $this->get('/welcome/ready')->assertInertia(fn ($page) => $page->where('ask', false)->has('steps', 3)
            ->where('steps.0.code', 'AG-L04')->where('steps.0.why.en', 'Used in real jobs')->where('steps.1.why.en', 'Easy to start with')->where('steps.2.code', 'AG-L02'));
        $this->get('/student/dashboard')->assertInertia(fn ($page) => $page->where('plan.0.code', 'AG-L04')->where('plan.0.ai', true));
        $this->get('/student/practice-lab')->assertInertia(fn ($page) => $page->has('planned', 3)->where('planned.AG-L01.en', 'Easy to start with'));
        $this->get('/student/skill-practice')->assertInertia(fn ($page) => $page->where('terminal', null));
        $this->assertStringNotContainsString('AG-L05', $asked[0]);
        $this->assertStringNotContainsString($student->name, $asked[0]);

        // Asked once per set of answers; a step that was done leaves the plan; other answers need another plan.
        $this->post('/welcome/plan');
        $this->assertCount(1, $asked);
        // The same answers given again are arranged again, and the old plan stays until then.
        $this->post('/welcome', self::STUDENT);
        $this->get('/welcome/ready')->assertInertia(fn ($page) => $page->where('ask', true)->where('steps.0.ai', true));
        $this->post('/welcome/plan');
        $this->assertCount(2, $asked);
        LabRun::create(['user_id' => $student->id, 'tool' => 'AG-L04', 'ok' => true, 'summary' => [], 'input' => '{}', 'ms' => 1]);
        $this->get('/welcome/ready')->assertInertia(fn ($page) => $page->where('steps.0.code', 'AG-L01'));
        $this->post('/welcome', ['goal' => 'grades'] + self::STUDENT);
        $this->get('/welcome/ready')->assertInertia(fn ($page) => $page->where('ask', true));
    }

    public function test_without_an_answer_of_the_ai_the_fixed_rules_stay(): void
    {
        $this->mock(AiTutorChatService::class, fn ($mock) => $mock->shouldReceive('quickText')->twice()->andReturn('sorry'));
        $this->actingAs($this->person('student'))->post('/welcome', self::STUDENT);
        $this->post('/welcome/plan')->assertRedirect('/welcome/ready');
        $this->post('/welcome/plan');
        $this->get('/welcome/ready')->assertInertia(fn ($page) => $page->where('ask', false)->where('steps.0.code', 'AG-L01')->missing('steps.0.ai'));
        $this->actingAs($this->person('teacher'))->post('/welcome/plan')->assertForbidden();
    }

    public function test_wrong_answers_are_refused_and_later_asks_again_at_the_next_sign_in(): void
    {
        $student = $this->person('student');
        $this->actingAs($student)->post('/welcome', ['program' => 'LAW', 'level' => ['beginner', 'middle']] + self::STUDENT)->assertSessionHasErrors(['program', 'level']);
        $this->post('/welcome', [])->assertSessionHasErrors(['program', 'goal', 'level', 'hours']);
        $this->assertNull($student->refresh()->major_id);

        $this->post('/welcome/later')->assertRedirect('/dashboard');
        $this->get('/student/dashboard')->assertOk()->assertInertia(fn ($page) => $page->has('plan', 0));
        $this->flushSession();
        $this->actingAs($student)->get('/student/dashboard')->assertRedirect('/welcome');
    }

    public function test_the_browser_cannot_change_the_program_on_the_record(): void
    {
        $student = $this->person('student', ['major_id' => $this->majors['IT']->id]);
        $this->actingAs($student)->get('/welcome')->assertInertia(fn ($page) => $page->has('steps.0.options', 1)->where('answers.program', 'IT'));
        $this->post('/welcome', ['major_id' => $this->majors['AG']->id, 'role' => 'admin'] + self::STUDENT)->assertRedirect();
        $this->assertSame($this->majors['IT']->id, $student->refresh()->major_id);
        $this->assertSame('student', $student->role);
        $this->get('/student/practice-lab')->assertInertia(fn ($page) => $page->where('program', 'IT')->has('labs', 18));
    }

    public function test_labs_of_another_program_are_closed_but_earlier_work_stays_open(): void
    {
        $student = $this->person('student', ['major_id' => $this->majors['IT']->id]);
        $this->actingAs($student)->get('/student/practice-lab/tools/AG-L03')->assertRedirect('/student/practice-lab');
        $this->get('/student/practice-lab/agronomy')->assertRedirect('/student/practice-lab');
        $this->get('/student/practice-lab/sensors')->assertRedirect('/student/practice-lab');
        $this->postJson('/student/practice-lab/runs', ['tool' => 'AG-L03'])->assertForbidden();
        $this->postJson('/student/practice-lab/projects', ['title' => 'X', 'language' => 'worksheet', 'tool' => 'AG-L03', 'content' => '{}'])->assertForbidden();
        $this->get('/student/practice-lab/it?tool=sql')->assertOk();
        $this->get('/student/practice-lab/terminal')->assertOk();

        LabRun::create(['user_id' => $student->id, 'tool' => 'AG-L03', 'ok' => true, 'summary' => [], 'input' => '{}', 'ms' => 1]);
        $this->get('/student/practice-lab/tools/AG-L03')->assertOk();
        $this->get('/student/practice-lab')->assertInertia(fn ($page) => $page->has('labs', 18)->has('runs', 1)->has('others', 32));
    }

    public function test_a_changed_major_changes_the_labs_and_keeps_the_answers(): void
    {
        $student = $this->person('student');
        $this->actingAs($student)->post('/welcome', self::STUDENT);
        $student->refresh()->update(['major_id' => $this->majors['TUM']->id]);
        $this->actingAs($student->refresh())->get('/student/dashboard')->assertOk()->assertInertia(fn ($page) => $page
            ->where('student_program.key', 'TUM')->where('plan.0.code', 'TUM-L01'));
    }

    public function test_a_teacher_answers_three_questions_and_sees_the_labs_of_the_assigned_programs(): void
    {
        $teacher = $this->person('teacher');
        $this->actingAs($teacher)->get('/teacher/dashboard')->assertRedirect('/welcome');
        $this->get('/welcome')->assertInertia(fn ($page) => $page->has('steps', 3));
        $this->post('/welcome', ['program' => ['AG'], 'goal' => ['practice'], 'help' => ['quiz', 'lab']])->assertRedirect('/teacher/dashboard');
        // What the teacher says is not an assignment.
        $this->get('/teacher/practice-labs')->assertInertia(fn ($page) => $page->has('programs', 0)->has('labs', 0));

        $admin = $this->person('admin');
        $this->actingAs($admin)->put("/admin/programs/teachers/{$teacher->id}", ['programs' => ['AG', 'TUM']])->assertSessionHasNoErrors();
        $this->assertSame(2, TeacherProgram::where('user_id', $teacher->id)->count());
        $this->actingAs($teacher)->get('/teacher/practice-labs')->assertOk()->assertInertia(fn ($page) => $page->has('programs', 2)->has('labs', 16));
        $this->get('/teacher/dashboard')->assertInertia(fn ($page) => $page->where('plan.0.kind', 'quiz')->where('plan.1.kind', 'lab'));
        $this->put("/admin/programs/teachers/{$teacher->id}", ['programs' => ['IT']])->assertRedirect();
        $this->assertSame(2, TeacherProgram::where('user_id', $teacher->id)->count());
    }

    public function test_an_administrator_sets_up_the_school(): void
    {
        $admin = $this->person('admin');
        $this->actingAs($admin)->get('/admin/dashboard')->assertRedirect('/welcome');
        $this->post('/welcome', ['program' => [], 'feature' => [], 'goal' => ['courses']])->assertSessionHasErrors('program');
        $this->post('/welcome', ['program' => ['IT', 'AG'], 'feature' => ['labs'], 'goal' => ['courses']])->assertRedirect('/admin/dashboard');
        $this->assertSame(['IT', 'AG'], InstitutionSetup::get()['programs']);
        $this->assertCount(26, LabTools::open());
        $this->get('/admin/dashboard')->assertOk()->assertInertia(fn ($page) => $page->where('plan.0.kind', 'courses'));
        // Another administrator is not asked for what is already decided.
        $this->actingAs($this->person('admin'))->get('/admin/dashboard')->assertOk();

        $student = $this->person('student');
        $this->actingAs($student)->get('/welcome')->assertInertia(fn ($page) => $page->has('steps.0.options', 2));
        $this->post('/welcome', ['program' => 'TUM'] + self::STUDENT)->assertSessionHasErrors('program');
        $this->get('/student/ai-tutor/chat')->assertForbidden();
        $this->get('/student/practice-lab')->assertOk();

        $this->actingAs($admin)->post('/admin/programs', ['programs' => ['IT'], 'features' => ['ai_learning']])->assertSessionHasNoErrors();
        $this->actingAs($student)->get('/student/practice-lab')->assertForbidden();
        $this->get('/student/settings')->assertInertia(fn ($page) => $page->where('student_permissions', fn ($list) => ! collect($list)->contains('Use Practice Lab') && collect($list)->contains('Use AI Assistant')));
        $this->actingAs($admin)->post('/admin/programs', ['programs' => [], 'features' => []])->assertSessionHasErrors('programs');
    }

    public function test_closing_a_program_keeps_the_labs_that_were_closed_by_themselves(): void
    {
        $admin = $this->person('admin');
        $this->actingAs($admin)->post('/admin/labs', ['codes' => ['AG-L01'], 'open' => false]);
        $this->post('/admin/programs', ['programs' => ['IT'], 'features' => InstitutionSetup::FEATURES]);
        $this->post('/admin/labs', ['codes' => ['LAB-01'], 'open' => false]);
        $this->assertEqualsCanonicalizing(['AG-L01', 'LAB-01'], Setting::get(LabTools::CLOSED));
        $this->post('/admin/programs', ['programs' => ['IT', 'AG'], 'features' => InstitutionSetup::FEATURES]);
        $this->assertCount(24, LabTools::open());
    }

    public function test_an_administrator_changes_the_words_and_hides_answers(): void
    {
        $this->actingAs($this->person('admin'))->put('/admin/programs/questions/student/hours', ['km' => 'ប៉ុន្មានម៉ោង?', 'en' => 'How long?', 'hidden' => ['10']])->assertSessionHasNoErrors();
        $this->put('/admin/programs/questions/student/hours', ['km' => 'x', 'en' => 'x', 'hidden' => ['2', '4', '7']])->assertSessionHasErrors('hidden');
        $this->put('/admin/programs/questions/student/nope', ['km' => 'x', 'en' => 'x', 'hidden' => []])->assertNotFound();
        $this->get('/admin/programs')->assertOk()->assertInertia(fn ($page) => $page->has('programs', 5)->where('questions.student.3.en', 'How long?'));
        $this->actingAs($this->person('student'))->get('/welcome')->assertInertia(fn ($page) => $page->where('steps.3.en', 'How long?')->has('steps.3.options', 3));
        $this->post('/welcome', ['hours' => '10'] + self::STUDENT)->assertSessionHasErrors('hours');
        $this->get('/admin/programs')->assertRedirect();
    }

    public function test_a_school_without_an_open_program_does_not_trap_the_student(): void
    {
        Major::query()->update(['is_active' => false]);
        $student = $this->person('student');
        $this->actingAs($student)->post('/welcome', ['program' => null] + self::STUDENT)->assertRedirect('/welcome/ready');
        $this->get('/welcome/ready')->assertRedirect('/dashboard');
        $this->get('/student/dashboard')->assertOk();
    }
}
