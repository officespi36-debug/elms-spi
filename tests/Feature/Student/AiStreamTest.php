<?php

namespace Tests\Feature\Student;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiStreamTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private AiConversation $talk;

    protected function beforeRefreshingDatabase(): void
    {
        Schema::disableForeignKeyConstraints();
    }

    protected function afterRefreshingDatabase(): void
    {
        Schema::enableForeignKeyConstraints();
    }

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.gemini.api_key', '');
        config()->set('services.openai.api_key', '');
        config()->set('services.cloudflare.account_id', 'a');
        config()->set('services.cloudflare.ai_token', 'b');
        $this->user = User::create(['name' => 'S', 'email' => 'stream@spilms.test', 'password' => Hash::make('Password123!'), 'role' => 'student', 'status' => 'active', 'is_active' => true, 'email_verified_at' => now()]);
        $this->talk = AiConversation::create(['user_id' => $this->user->id, 'title' => 'x', 'mode' => 'code']);
        $this->actingAs($this->user);
    }

    private function pieces(array $words, bool $whole = true): string
    {
        return implode('', array_map(fn ($w) => 'data: '.json_encode(['choices' => [['delta' => ['content' => $w]]], 'response' => $w])."\n\n", $words)).($whole ? "data: {\"response\":\"\",\"usage\":{\"total_tokens\":9}}\n\ndata: [DONE]\n\n" : '');
    }

    /** @return list<array<string, mixed>> */
    private function ask(array $data): array
    {
        $response = $this->postJson("/student/ai/conversations/{$this->talk->id}/messages", $data + ['stream' => true, 'lang' => 'en'])->assertOk();
        $this->assertStringStartsWith('text/event-stream', $response->headers->get('Content-Type'));

        return array_map(fn ($line) => json_decode(substr($line, 6), true), array_values(array_filter(explode("\n\n", $response->streamedContent()))));
    }

    public function test_the_answer_comes_in_pieces_and_a_cut_one_starts_again(): void
    {
        Http::fakeSequence()->push($this->pieces(['Half'], false))->push($this->pieces(['A ', 'សួស្តី', ' loop']));
        $events = $this->ask(['message' => 'What is a loop?']);
        $this->assertSame(['start', 'text', 'again', 'text', 'text', 'text', 'done'], array_column($events, 'type'));
        $this->assertSame('A សួស្តី loop', $events[6]['data']['assistant_message']['body']);
        $this->assertSame(['What is a loop?', 'A សួស្តី loop'], $this->talk->messages()->pluck('body')->all());
        $this->assertSame(9, (int) AiMessage::max('tokens'));
    }

    public function test_an_unreachable_ai_is_told_inside_the_stream_and_nothing_is_kept(): void
    {
        Http::fake(['*' => Http::response('no', 500)]);
        $events = $this->ask(['message' => 'What is a loop?']);
        $this->assertSame(['error', 503], [end($events)['type'], end($events)['status']]);
        $this->assertSame(0, AiMessage::count());
    }

    public function test_an_edited_question_replaces_what_followed_and_still_counts(): void
    {
        Http::fake(['*' => fn () => Http::response($this->pieces(['Answer']))]);
        $first = $this->ask(['message' => 'First one'])[2]['data'];
        $this->ask(['message' => 'Second one']);
        $done = $this->ask(['message' => 'First, better', 'edit_id' => $first['user_message']['id']]);
        $done = end($done)['data'];

        $this->assertSame(['First, better', 'Answer'], $this->talk->messages()->pluck('body')->all());
        $this->assertSame('First, better', $this->talk->fresh()->title);
        $this->assertSame(3, $done['quota']['used']);
        Http::assertSent(fn ($r) => ! str_contains($r->body(), 'First, better') || ! str_contains($r->body(), 'Second one'));

        $this->postJson("/student/ai/conversations/{$this->talk->id}/messages", ['message' => 'Again', 'edit_id' => $first['user_message']['id']])->assertNotFound();
        $answer = $done['assistant_message']['id'];
        $this->postJson("/student/ai/conversations/{$this->talk->id}/messages", ['message' => 'Again', 'edit_id' => $answer])->assertNotFound();
    }

    public function test_only_the_owner_can_stop_an_answer(): void
    {
        $this->postJson("/student/ai/conversations/{$this->talk->id}/stop")->assertOk();
        $someone = User::create(['name' => 'O', 'email' => 'o@spilms.test', 'password' => Hash::make('Password123!'), 'role' => 'student', 'status' => 'active', 'is_active' => true]);
        $other = AiConversation::create(['user_id' => $someone->id, 'title' => 'y']);
        $this->postJson("/student/ai/conversations/{$other->id}/stop")->assertForbidden();
    }
}
