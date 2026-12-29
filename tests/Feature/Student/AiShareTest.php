<?php

namespace Tests\Feature\Student;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AiSuggestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AiShareTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        Schema::disableForeignKeyConstraints();
    }

    protected function afterRefreshingDatabase(): void
    {
        Schema::enableForeignKeyConstraints();
    }

    private function student(string $email = 'share@spilms.test'): User
    {
        return User::create(['name' => 'Private Name', 'email' => $email, 'password' => Hash::make('Password123!'), 'role' => 'student', 'status' => 'active', 'is_active' => true, 'email_verified_at' => now()]);
    }

    private function say(AiConversation $talk, string $question, string $answer, array $more = []): AiMessage
    {
        AiMessage::create(['conversation_id' => $talk->id, 'role' => 'user', 'body' => $question, 'image' => $more['image'] ?? null]);

        return AiMessage::create(['conversation_id' => $talk->id, 'role' => 'assistant', 'body' => $answer, 'provider' => $more['provider'] ?? 'workers_ai', 'model' => $more['model'] ?? 'm', 'sources' => $more['sources'] ?? null]);
    }

    public function test_a_shared_chat_is_public_without_anything_private_until_it_is_stopped(): void
    {
        $user = $this->student();
        $talk = AiConversation::create(['user_id' => $user->id, 'title' => 'x', 'mode' => 'code', 'document_name' => 'secret.docx']);
        $this->say($talk, 'What is a loop?', "It repeats [1]. `a[1]`\n\n<script>x()</script>", ['image' => 'data:image/png;base64,AAAA', 'sources' => [['no' => 1, 'href' => '/student/my-courses/1/lessons/9']]]);
        $this->say($talk, 'My quiz scores', 'You scored 42%', ['provider' => 'elms', 'model' => 'records']);

        $this->actingAs($this->student('other@spilms.test'))->postJson("/student/ai/conversations/{$talk->id}/share")->assertForbidden();
        $this->flushSession();
        $url = $this->actingAs($user)->postJson("/student/ai/conversations/{$talk->id}/share")->assertOk()->json('url');
        $this->say($talk, 'Written later', 'Not shared yet');

        auth()->logout();
        $page = $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta property="og:title" content="What is a loop? · E-LMS AI">', false)
            ->assertInertia(fn (AssertableInertia $p) => $p->component('Shared/AiChat')->has('messages', 2)->where('messages.0.had_image', true)->where('messages.1.sources', null));
        $html = $page->inertiaPage()['props']['messages'][1]['html'];
        $this->assertStringContainsString('<code>a[1]</code>', $html);
        $this->assertStringContainsString('It repeats.', $html);
        foreach (['Private Name', 'share@spilms.test', '42%', 'My quiz scores', 'secret.docx', 'AAAA', 'Written later', 'lessons/9'] as $private) {
            $page->assertDontSee($private);
        }

        $this->actingAs($user)->deleteJson("/student/ai/conversations/{$talk->id}/share")->assertOk();
        $this->get($url)->assertNotFound();
        $again = $this->actingAs($user)->postJson("/student/ai/conversations/{$talk->id}/share")->json('url');
        $this->assertNotSame($url, $again);
        $talk->delete();
        $this->get($again)->assertNotFound();
    }

    public function test_a_chat_of_only_personal_records_cannot_be_shared(): void
    {
        $user = $this->student();
        $talk = AiConversation::create(['user_id' => $user->id, 'title' => 'x']);
        $this->say($talk, 'My quiz scores', 'You scored 42%', ['provider' => 'elms', 'model' => 'records']);
        $this->actingAs($user)->postJson("/student/ai/conversations/{$talk->id}/share")->assertStatus(422);
        $this->assertNull($talk->fresh()->share_token);
    }

    public function test_the_question_box_gets_offers_that_use_no_question_and_send_no_records(): void
    {
        config()->set('services.cloudflare.account_id', 'a');
        config()->set('services.cloudflare.ai_token', 'b');
        Http::fake(['*' => Http::response(['result' => ['response' => "1. Show an example\n- \"Test it\"\n3. ពន្យល់ម្តងទៀត\n4. More"]])]);
        $user = $this->student();
        $talk = AiConversation::create(['user_id' => $user->id, 'title' => 'x']);
        $this->say($talk, 'Loop?', 'It repeats.');
        $before = AiMessage::count();
        $this->actingAs($user);
        foreach ([1, 2] as $_) {
            $this->postJson("/student/ai/conversations/{$talk->id}/next", ['lang' => 'en'])->assertOk()->assertJson(['questions' => ['Show an example', 'Test it', 'ពន្យល់ម្តងទៀត']]);
        }
        Http::assertSentCount(1);
        $this->say($talk, 'My quiz scores', '42%', ['provider' => 'elms', 'model' => 'records']);
        $this->postJson("/student/ai/conversations/{$talk->id}/next")->assertOk()->assertJson(['questions' => []]);
        Http::assertSentCount(1);
        $this->assertSame($before + 2, AiMessage::count());

        $this->postJson('/student/ai/finish', ['text' => 'Show an '])->assertOk()->assertJson(['rest' => '']);
        $this->flushSession();
        $this->actingAs($this->student('o@spilms.test'))->postJson("/student/ai/conversations/{$talk->id}/next")->assertForbidden();
    }

    public function test_only_the_words_after_the_typed_ones_are_offered(): void
    {
        $this->assertSame('a loop work?', AiSuggestionService::rest('How does ', '"How does a loop work?"'));
        $this->assertSame(' does a loop work?', AiSuggestionService::rest('how', "How does a loop work?\nIt repeats."));
        $this->assertSame('', AiSuggestionService::rest('How does', 'A loop repeats code.'));
        $this->assertSame('អំពី loop', AiSuggestionService::rest('សូមពន្យល់', 'សូមពន្យល់អំពី loop'));
    }
}
