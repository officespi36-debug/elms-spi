<?php

namespace Tests\Feature\Student;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiWorkspaceTest extends TestCase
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

    protected function setUp(): void
    {
        parent::setUp();
        // A test that wants Workers AI sets it; the others must not reach Cloudflare from this machine's .env.
        config()->set('services.cloudflare.account_id', '');
        config()->set('services.cloudflare.ai_token', '');
    }

    private function student(string $email = 'ws@spilms.test'): User
    {
        return User::create(['name' => 'Student', 'email' => $email, 'password' => Hash::make('Password123!'), 'role' => 'student', 'status' => 'active', 'is_active' => true, 'email_verified_at' => now()]);
    }

    /** The system prompt of every call to the model. */
    private function fakeModel(array &$prompts, string $answer = 'Here it is.'): void
    {
        config()->set('services.gemini.api_key', 'fake');
        Http::fake(function (HttpClientRequest $request) use (&$prompts, $answer) {
            $prompts[] = (string) data_get($request->data(), 'systemInstruction.parts.0.text', '');

            return Http::response(['candidates' => [['content' => ['parts' => [['text' => $answer]]]]]], 200);
        });
    }

    public function test_a_workspace_is_kept_with_the_chat_and_tells_the_model_its_job(): void
    {
        $prompts = [];
        $this->fakeModel($prompts, "```python\nprint(1)\n```");
        $user = $this->student();

        $talk = $this->actingAs($user)->postJson('/student/ai/conversations', ['mode' => 'code'])->assertCreated()->json('conversation');
        $this->assertSame('code', $talk['mode']);

        $sent = $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => 'print one in python', 'lang' => 'en'])->assertOk();
        $this->assertNull($sent->json('assistant_message.sources'), 'Coding answers name no lesson sources');
        $this->assertStringContainsString('Coding assistant', $prompts[0]);
        $this->assertStringContainsString('E-LMS AI', $prompts[0]);
        $this->assertStringNotContainsString('Passages from the student', $prompts[0]);

        $this->actingAs($user)->getJson("/student/ai/conversations/{$talk['id']}")->assertOk()->assertJsonPath('conversation.mode', 'code');
        $this->actingAs($user)->postJson('/student/ai/conversations', ['mode' => 'hack'])->assertStatus(422);
    }

    public function test_a_document_is_read_by_the_model_in_later_questions_too(): void
    {
        $prompts = [];
        $this->fakeModel($prompts, 'The report is about rice.');
        $user = $this->student();
        $talk = $this->actingAs($user)->postJson('/student/ai/conversations', ['mode' => 'document'])->json('conversation');

        $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => 'Summarise it', 'document' => 'Rice yields rose 12% in Battambang in 2025.', 'document_name' => 'report.pdf'])
            ->assertOk()->assertJsonPath('conversation.document_name', 'report.pdf');
        $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => 'Which province?'])->assertOk();

        $this->assertCount(2, $prompts);
        foreach ($prompts as $prompt) {
            $this->assertStringContainsString('Rice yields rose 12% in Battambang', $prompt);
            $this->assertStringContainsString('"report.pdf"', $prompt);
        }
        $this->assertArrayNotHasKey('document', AiConversation::find($talk['id'])->toArray(), 'The text is not sent back with the chat');
    }

    public function test_answers_can_be_saved_listed_and_unsaved_by_their_owner_only(): void
    {
        $prompts = [];
        $this->fakeModel($prompts);
        $user = $this->student();
        $talk = $this->actingAs($user)->postJson('/student/ai/conversations', [])->json('conversation');
        $answer = $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => 'What is photosynthesis?'])->json('assistant_message');
        $question = AiMessage::where('role', 'user')->first();

        $this->actingAs($user)->postJson("/student/ai/messages/{$answer['id']}/save", ['saved' => true])->assertOk()->assertJsonPath('count', 1);
        $this->actingAs($user)->getJson('/student/ai/saved')->assertOk()->assertJsonCount(1, 'answers')->assertJsonPath('answers.0.saved', true)->assertJsonPath('answers.0.conversation.id', $talk['id']);
        $this->actingAs($user)->get('/student/ai-tutor/chat')->assertInertia(fn ($page) => $page->where('saved', 1));

        $this->actingAs($user)->postJson("/student/ai/messages/{$question->id}/save", ['saved' => true])->assertStatus(422);
        $this->flushSession();
        $this->actingAs($this->student('other@spilms.test'))->postJson("/student/ai/messages/{$answer['id']}/save", ['saved' => false])->assertForbidden();
        $this->flushSession();

        $this->actingAs($user)->postJson("/student/ai/messages/{$answer['id']}/save", ['saved' => false])->assertOk()->assertJsonPath('count', 0);
        $this->actingAs($user)->getJson('/student/ai/saved')->assertJsonCount(0, 'answers');
    }

    public function test_word_excel_and_text_files_are_read_as_text(): void
    {
        $user = $this->student();

        $zip = new \ZipArchive;
        $docx = tempnam(sys_get_temp_dir(), 'docx');
        $zip->open($docx, \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document><w:body><w:p><w:r><w:t>Soil needs organic matter</w:t></w:r></w:p><w:p><w:r><w:t>to hold water &amp; air.</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        $read = $this->actingAs($user)->post('/student/ai/read-file', ['file' => new UploadedFile($docx, 'soil.docx', null, null, true)], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame("Soil needs organic matter\nto hold water & air.", $read->json('text'));
        $this->assertSame('soil.docx', $read->json('name'));

        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $book->getActiveSheet()->setTitle('Marks')->fromArray([['Name', 'Score'], ['Dara', 88]]);
        $xlsx = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($xlsx);
        $this->actingAs($user)->post('/student/ai/read-file', ['file' => new UploadedFile($xlsx, 'marks.xlsx', null, null, true)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('text', "## Marks\nName | Score\nDara | 88");

        $this->actingAs($user)->post('/student/ai/read-file', ['file' => UploadedFile::fake()->createWithContent('notes.txt', str_repeat('Loops repeat work. ', 3))], ['Accept' => 'application/json'])->assertOk();
        $this->actingAs($user)->post('/student/ai/read-file', ['file' => UploadedFile::fake()->createWithContent('run.exe', 'MZ binary content here')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->actingAs($user)->post('/student/ai/read-file', ['file' => UploadedFile::fake()->createWithContent('empty.txt', 'hi')], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_a_picture_goes_to_the_model_and_a_small_copy_stays_with_the_question(): void
    {
        config()->set('services.cloudflare.account_id', 'acc');
        config()->set('services.cloudflare.ai_token', 'tok');
        config()->set('services.cloudflare.ai_gateway', '');
        $sent = [];
        Http::fake(function (HttpClientRequest $request) use (&$sent) {
            $sent[] = $request->data();

            return Http::response(['result' => ['choices' => [['message' => ['content' => 'A red square and the sum 2+3.']]]]], 200);
        });
        $user = $this->student();
        $talk = $this->actingAs($user)->postJson('/student/ai/conversations', [])->json('conversation');
        $png = 'data:image/png;base64,'.base64_encode('fake-png-bytes');

        $reply = $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => 'What is in this picture?', 'image' => $png, 'image_thumb' => $png])->assertOk();
        $this->assertSame($png, $reply->json('user_message.image'));
        $this->assertStringContainsString('red square', $reply->json('assistant_message.body'));
        $last = end($sent[0]['messages']);
        $this->assertSame('image_url', $last['content'][1]['type']);
        $this->assertSame($png, $last['content'][1]['image_url']['url']);
        $this->assertStringContainsString('gemma-4', $reply->json('assistant_message.model'));

        $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => 'And this?', 'image' => 'data:text/html;base64,PHNjcmlwdD4='])->assertStatus(422);
    }

    public function test_latex_in_answers_becomes_plain_characters_but_money_and_code_stay(): void
    {
        $plain = fn (string $t) => \App\Services\AiTutorChatService::plainMath($t);
        $this->assertSame('Solve 2x + 5 = 17 so x = 6.', $plain('Solve $2x + 5 = 17$ so $x = 6$.'));
        $this->assertSame('It costs $5 and $10 today.', $plain('It costs $5 and $10 today.'));
        $this->assertSame('Area: A = π r²', $plain('Area: $$A = \pi r^2$$'));
        $this->assertSame('The numbers are -2 and 3; find x.', $plain('The numbers are $-2$ and $3$; find $x$.'));
        $this->assertSame('(12)/(3) × 2', $plain('$\frac{12}{3} \times 2$'));
        $this->assertSame("```php\necho \$a + \$b;\n```", $plain("```php\necho \$a + \$b;\n```"));
    }

    public function test_the_chosen_model_answers_first_and_auto_picks_by_workspace_and_language(): void
    {
        $engine = fn (?string $c, string $m, string $l) => \App\Services\AiWorkspace::engine($c, $m, $l);
        $this->assertStringContainsString('sea-lion', $engine('auto', 'general', 'km'));
        $this->assertStringContainsString('coder', $engine('auto', 'code', 'en'));
        $this->assertStringContainsString('gemma-4', $engine('auto', 'math', 'km'));
        $this->assertStringContainsString('llama-4', $engine('plus', 'general', 'km'));
        $this->assertStringContainsString('gemma-4', $engine('nonsense', 'research', 'en'));

        config()->set('services.cloudflare.account_id', 'acc');
        config()->set('services.cloudflare.ai_token', 'tok');
        config()->set('services.cloudflare.ai_gateway', '');
        $asked = [];
        Http::fake(function (HttpClientRequest $request) use (&$asked) {
            $asked[] = $request->url();

            return Http::response(['result' => ['choices' => [['message' => ['content' => 'សួស្តី answer']]]]], 200);
        });
        $user = $this->student();
        $talk = $this->actingAs($user)->postJson('/student/ai/conversations', [])->json('conversation');
        $reply = $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => 'តើរស្មីសំយោគជាអ្វី?', 'lang' => 'km', 'model' => 'plus'])->assertOk();
        $this->assertStringContainsString('llama-4-scout', $asked[0], 'Llama 4 may answer Khmer: only Llama 3 is kept away from it');
        $this->assertStringContainsString('llama-4', $reply->json('assistant_message.model'));
        $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => 'Hello there', 'model' => 'gpt-9'])->assertStatus(422);

        // The coding model writes the code; explaining in Khmer goes to the model that writes it well.
        foreach (['សរសេរ function បូកលេខ' => 'coder', 'ពន្យល់ថា closure ជាអ្វី' => 'gemma-4'] as $question => $model) {
            $asked = [];
            $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => $question, 'lang' => 'km', 'model' => 'code'])->assertOk();
            $this->assertStringContainsString($model, $asked[0]);
        }
    }

    public function test_code_in_an_answer_is_kept_whole_and_shown_only_as_text(): void
    {
        $service = app(\App\Services\AiTutorChatService::class);
        $code    = "```html\n<button onclick=\"go()\">Go</button>\n<script>go = () => alert(1)</script>\n```";
        $body    = $service->sanitizeAssistantText("Hi <script>alert(2)</script>\n\n{$code}\n\nUse `<script>` <img src=x onerror=alert(3)>");

        $this->assertStringContainsString($code, $body);
        $this->assertStringContainsString('`<script>`', $body);
        $this->assertStringNotContainsString('alert(2)', $body);
        $this->assertStringNotContainsString('onerror', $body);

        $html = $service->renderSafeHtml($body);
        $this->assertStringContainsString('&lt;script&gt;go = () =&gt; alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<button', $html);
        $this->assertStringNotContainsString('<script', $service->renderSafeHtml("```\nx\n```\n<script>alert(4)</script>\n~~~\n<script>alert(5)</script>"));
    }

    public function test_the_daily_limit_counts_only_the_ai_and_an_administrator_changes_it(): void
    {
        config()->set('services.cloudflare.account_id', 'acc');
        config()->set('services.cloudflare.ai_token', 'tok');
        Http::fake(['*' => Http::response(['result' => ['choices' => [['message' => ['content' => 'An answer']]]]], 200)]);
        $user = $this->student();
        $chat = app(\App\Services\AiTutorChatService::class);
        $this->assertSame(100, $chat->getQuotaStatus($user)['limit']);

        $admin = User::factory()->createOne(['role' => 'admin', 'password' => $user->password]); // the same password, so changing users keeps the session
        $this->actingAs($user)->post('/admin/ai-usage', ['limit' => 500])->assertRedirect();
        $this->assertSame(100, $chat->getQuotaStatus($user)['limit']);
        $this->actingAs($admin)->post('/admin/ai-usage', ['limit' => 5])->assertSessionHasErrors('limit');
        $this->actingAs($admin)->post('/admin/ai-usage', ['limit' => 10])->assertSessionHasNoErrors();

        $talk = $this->actingAs($user)->postJson('/student/ai/conversations', [])->json('conversation');
        $ask  = fn (string $q) => $this->actingAs($user)->postJson("/student/ai/conversations/{$talk['id']}/messages", ['message' => $q, 'lang' => 'en']);
        $this->assertSame(1, $ask('Explain a loop in programming')->assertOk()->json('quota.used'));
        $own = $ask('What deadlines do I have?')->assertOk();
        $this->assertSame(['elms', 1, 10], [$own->json('assistant_message.provider'), $own->json('quota.used'), $own->json('quota.limit')]);

        foreach (range(1, 9) as $i) {
            \App\Models\AiMessage::create(['conversation_id' => $talk['id'], 'role' => 'assistant', 'body' => 'a', 'provider' => 'workers_ai']);
        }
        \App\Models\AiMessage::create(['conversation_id' => $talk['id'], 'role' => 'assistant', 'body' => 'old', 'provider' => 'workers_ai'])->forceFill(['created_at' => now()->subDays(2)])->save();
        $ask('Explain an array')->assertStatus(429)->assertJsonPath('error_code', 'quota_exceeded');
        $ask('What deadlines do I have?')->assertOk()->assertJsonPath('quota.remaining', 0);

        $this->actingAs($admin)->get('/admin/ai-usage')->assertOk()->assertInertia(fn ($page) => $page->component('Admin/AiUsage/Index')
            ->where('limit', 10)->where('students', 1)->where('reached', 1)->has('days', 7)->where('days.6.answers', 10)->where('days.4.answers', 1));
    }
}
