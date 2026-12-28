<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AiTutorChatService;
use App\Services\CourseKnowledgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocalAiTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private int $own;
    private int $other;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.local_ai.chat_url' => 'http://chat.test',
            'services.local_ai.knowledge_url' => 'http://knowledge.test',
            'services.gemini.api_key' => 'test',
        ]);

        $this->student = User::factory()->createOne(['role' => 'student']);
        $teacher = User::factory()->createOne(['role' => 'teacher']);
        DB::statement('PRAGMA foreign_keys = OFF');
        [$this->own, $this->other] = array_map(function (string $title) use ($teacher) {
            $course = DB::table('courses')->insertGetId([
                'title' => $title, 'code' => $title, 'teacher_id' => $teacher->id, 'major_id' => 1,
                'status' => 'published', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $module = DB::table('modules')->insertGetId(['course_id' => $course, 'title' => 'M', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('lessons')->insert([
                'course_id' => $course, 'module_id' => $module, 'title' => "Lesson {$title}",
                'content' => "<p>About {$title}</p><script>x()</script>", 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $course;
        }, ['own', 'other']);
        DB::table('enrollments')->insert(['student_id' => $this->student->id, 'course_id' => $this->own, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function chunkOf(int $course): int
    {
        return DB::table('ai_knowledge_chunks as c')->join('ai_knowledge_documents as d', 'd.id', '=', 'c.document_id')->where('d.course_id', $course)->value('c.id');
    }

    public function test_the_sync_sends_only_what_changed(): void
    {
        Http::fake(['knowledge.test/*' => Http::response(['passages' => 1])]);

        $this->artisan('ai:knowledge-sync')->assertSuccessful();
        Http::assertSentCount(2);
        $this->assertSame('About own', DB::table('ai_knowledge_chunks')->where('id', $this->chunkOf($this->own))->value('content'));

        $this->artisan('ai:knowledge-sync')->assertSuccessful();
        Http::assertSentCount(2);

        DB::table('lessons')->where('course_id', $this->other)->delete();
        $this->artisan('ai:knowledge-sync')->assertSuccessful();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/remove'));
        $this->assertSame(1, DB::table('ai_knowledge_documents')->count());
    }

    public function test_answers_use_only_the_students_own_courses(): void
    {
        Http::fake(['knowledge.test/index' => Http::response([])]);
        $this->artisan('ai:knowledge-sync');
        $own = $this->chunkOf($this->own);

        // Even a knowledge service that answers with a foreign passage must not leak it.
        Http::fake([
            'knowledge.test/search' => Http::response(['results' => [['id' => $own, 'score' => 0.9], ['id' => $this->chunkOf($this->other), 'score' => 0.8]]]),
            'chat.test/*' => Http::response(['model' => 'spi', 'choices' => [['message' => ['content' => 'Hello']]], 'usage' => ['total_tokens' => 12]]),
        ]);
        $this->actingAs($this->student);
        $reply = app(AiTutorChatService::class)->generateReply([], 'What is it?', null, app(CourseKnowledgeService::class)->search($this->student, 'What is it?'));

        $this->assertSame(['local', 'spi', 'Hello'], [$reply['provider'], $reply['model'], $reply['body']]);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'search') && $r['course_ids'] === [$this->own]);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'chat.test')
            && str_contains($r['messages'][0]['content'], 'About own') && ! str_contains($r['messages'][0]['content'], 'About other'));
        $this->assertSame([$own], DB::table('ai_retrieval_logs')->pluck('chunk_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_the_next_provider_answers_when_the_local_one_is_down(): void
    {
        Http::fake([
            '*.test/*' => Http::response('', 500),
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'From Gemini']]]]]]),
        ]);

        $this->assertSame('gemini', app(AiTutorChatService::class)->generateReply([], 'Hi there')['provider']);
        $this->assertEquals(0, DB::table('ai_inference_logs')->value('succeeded'));
    }

    public function test_only_approved_examples_are_exported(): void
    {
        $conversation = DB::table('ai_conversations')->insertGetId(['user_id' => $this->student->id, 'title' => 'T', 'created_at' => now(), 'updated_at' => now()]);
        foreach (['one', 'two'] as $text) {
            DB::table('ai_messages')->insert(['conversation_id' => $conversation, 'role' => 'user', 'body' => "Ask {$text} dara@example.com"]);
            $answer = DB::table('ai_messages')->insertGetId(['conversation_id' => $conversation, 'role' => 'assistant', 'body' => "Answer {$text}"]);
            DB::table('ai_feedback')->insert(['message_id' => $answer, 'user_id' => $this->student->id, 'rating' => 'up']);
        }

        $this->artisan('ai:training collect')->assertSuccessful();
        $this->artisan('ai:training approve '.DB::table('ai_training_examples')->min('id'))->assertSuccessful();
        $file = tempnam(sys_get_temp_dir(), 'ai');
        $this->artisan('ai:training', ['action' => 'export', 'target' => $file])->assertSuccessful();
        $lines = file($file);
        unlink($file);

        $this->assertCount(1, $lines);
        $this->assertSame('Ask one [redacted-email]', json_decode($lines[0], true)['messages'][0]['content']);
    }
}
