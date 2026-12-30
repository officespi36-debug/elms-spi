<?php

namespace Tests\Feature\Student;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AiPictureService;
use App\Services\AiResearchService;
use App\Services\AiTutorChatService;
use App\Services\AiWorkspace;
use App\Support\AiMath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Drawing, deep research and exercises from a photo in the AI Assistant. */
class AiToolsTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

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
        Cache::flush();
        config()->set('services.gemini.api_key', '');
        config()->set('services.openai.api_key', '');
        config()->set('services.ai_drawing', true);
        config()->set('services.cloudflare.account_id', 'a');
        config()->set('services.cloudflare.ai_token', 'b');
        $this->user = $this->person('tools@spilms.test');
        $this->talk = AiConversation::create(['user_id' => $this->user->id, 'title' => 'x', 'mode' => 'general']);
        $this->actingAs($this->user);
    }

    private function person(string $email): User
    {
        return User::create(['name' => 'S', 'email' => $email, 'password' => Hash::make('Password123!'), 'role' => 'student', 'status' => 'active', 'is_active' => true, 'email_verified_at' => now()]);
    }

    private function ask(array $data)
    {
        return $this->postJson("/student/ai/conversations/{$this->talk->id}/messages", $data + ['lang' => 'en']);
    }

    private function says(string $text)
    {
        return Http::response(['result' => ['response' => $text]]);
    }

    /** @param array<string, mixed> $plan */
    private function painter(array $plan, string $answer = 'x'): void
    {
        Http::fake(fn ($request) => match (true) {
            str_contains($request->url(), 'flux') => Http::response(['result' => ['image' => self::PNG]]),
            str_contains($request->body(), 'You prepare drawings') => $this->says('Here it is: '.json_encode($plan)),
            default => $this->says($answer),
        });
    }

    public function test_formulas_are_found_and_money_and_code_are_left(): void
    {
        $mark = fn (string $text) => AiMath::replace($text, fn ($tex, $display) => $display ? "<<{$tex}>>" : "<{$tex}>");
        $this->assertSame('<v = 5> and <<\frac{1}{2}>> and <x> and <<a>>', $mark('$v = 5$ and $$\frac{1}{2}$$ and \(x\) and \[a\]'));
        $this->assertSame('ion <\ce{Ag^+}> (<\ce{SO4^{2-}}>), <\ce{Zn}>, `\ce{Zn}`', $mark('ion \ce{Ag^+} (\ce{SO4^{2-}}), $\ce{Zn}$, `\ce{Zn}`'));
        $this->assertSame('It costs $5 or $10, `$a = 1$`', $mark('It costs $5 or $10, `$a = 1$`'));
        $this->assertSame('<[AD] // [BM]>, <(AB) ⊥ (CD)>, <∠ABC>, <A, B, C>, <A\'B\'>', $mark('$[AD] // [BM]$, $(AB) ⊥ (CD)$, $∠ABC$, $A, B, C$, $A\'B\'$'));
        $this->assertSame('$US and AU$ or $five to ten$', $mark('$US and AU$ or $five to ten$'));
        $this->assertSame("```php\n\$a = \$b\$c;\n```", $mark("```php\n\$a = \$b\$c;\n```"));

        $html = app(AiTutorChatService::class)->renderSafeHtml("\$d_1 = 3\$\n\$d_2 < 4\$\n\n\$\$x_1 * y_1 * z\$\$ <script>alert(1)</script>");
        $this->assertStringContainsString("<span class=\"math\">d_1 = 3</span><br>\n<span class=\"math\">d_2 &lt; 4</span>", $html);
        $this->assertStringContainsString('<span class="math" data-display>x_1 * y_1 * z</span>', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_a_drawing_is_kept_and_only_its_owner_or_a_shared_link_shows_it(): void
    {
        $this->painter(['kind' => 'picture', 'prompt' => 'A temple at sunset', 'caption' => 'A temple.']);
        $answer = $this->ask(['message' => 'A temple at sunset', 'tool' => 'draw'])->assertOk()->json('assistant_message');
        $this->assertSame('A temple.', $answer['body']);
        $this->assertSame(AiPictureService::MODEL, AiMessage::findOrFail($answer['id'])->model);
        $this->assertSame(1, DB::table('stored_files')->where('slot', "ai-picture:{$answer['id']}")->count());

        $shown = $this->get($answer['picture'])->assertOk();
        $this->assertSame('image/png', $shown->headers->get('Content-Type'));
        $this->assertSame(base64_decode(self::PNG), $shown->getContent());
        $this->assertContains($this->actingAs($this->person('other@spilms.test'))->get($answer['picture'])->status(), [302, 403, 404]);
    }

    public function test_words_that_ask_for_a_drawing_draw_without_the_button(): void
    {
        $this->painter(['kind' => 'picture', 'prompt' => 'A cat', 'caption' => 'A cat.']);
        $this->ask(['message' => 'Draw a cat'])->assertOk()->assertJsonPath('assistant_message.body', 'A cat.');
        $this->assertFalse(AiPictureService::asked('How to draw a graph?', null, false));
        $this->assertTrue(AiPictureService::asked('គូររូបឆ្មា', null, false));
        $this->assertTrue(AiPictureService::asked('make it blue', null, true));
        $this->assertFalse(AiPictureService::asked('make it blue', null, false));
    }

    public function test_an_exact_figure_is_drawn_as_svg_and_a_refusal_paints_nothing(): void
    {
        $figure = "The graph.\n\n```svg\n<svg viewBox=\"0 0 800 560\"><path d=\"M0 0L9 9\"/></svg>\n```";
        $this->painter(['kind' => 'diagram', 'prompt' => '', 'caption' => ''], $figure);
        $this->ask(['message' => 'The graph of y = x', 'tool' => 'draw'])->assertOk()->assertJsonPath('assistant_message.body', $figure)->assertJsonPath('assistant_message.picture', null);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'flux'));
    }

    public function test_a_picture_that_may_not_be_drawn_is_refused(): void
    {
        $this->painter(['kind' => 'no', 'prompt' => '', 'caption' => 'This cannot be drawn.']);
        $this->ask(['message' => 'A famous person', 'tool' => 'draw'])->assertOk()->assertJsonPath('assistant_message.body', 'This cannot be drawn.')->assertJsonPath('assistant_message.picture', null);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'flux'));
    }

    public function test_drawings_and_reports_have_a_daily_limit_and_other_questions_go_on(): void
    {
        $this->painter(['kind' => 'picture', 'prompt' => 'x', 'caption' => 'x'], 'An answer.');
        foreach ([[AiPictureService::MODEL, AiPictureService::A_DAY], ['m'.AiResearchService::MARK, AiResearchService::A_DAY]] as [$model, $times]) {
            for ($i = 0; $i < $times; $i++) {
                AiMessage::create(['conversation_id' => $this->talk->id, 'role' => 'assistant', 'body' => 'x', 'provider' => 'workers_ai', 'model' => $model]);
            }
        }
        foreach (['draw', 'research'] as $tool) {
            $this->ask(['message' => 'One more', 'tool' => $tool])->assertStatus(429)->assertJsonPath('error_code', 'tool_quota');
        }
        $this->ask(['message' => 'What is a loop?'])->assertOk();
    }

    public function test_research_reads_open_sources_and_names_them(): void
    {
        $long = str_repeat('Rice yield in Cambodia falls with drought and heat stress. ', 5);
        Http::fake(fn ($request) => match (true) {
            str_contains($request->url(), 'wikipedia') => Http::response(['query' => ['pages' => [['title' => 'Rice', 'extract' => $long, 'fullurl' => 'https://en.wikipedia.org/wiki/Rice', 'index' => 1]]]]),
            str_contains($request->url(), 'openalex') => Http::response(['results' => [['title' => 'Drought and rice', 'publication_year' => 2020, 'doi' => 'https://doi.org/10.1/x', 'abstract_inverted_index' => array_map(fn ($p) => [$p], array_flip(explode(' ', 'rice yield drought cambodia '.implode(' ', array_map(fn ($i) => "word{$i}", range(1, 40)))))), 'authorships' => [['author' => ['display_name' => 'A. Writer']]]]]]),
            str_contains($request->url(), 'ebi.ac.uk') => Http::response([], 500),
            str_contains($request->body(), 'You plan the search') => $this->says("1. rice yield Cambodia\n2. rice drought"),
            default => $this->says("# Rice\n\nYields fall [1][2]. Invented [9]."),
        });
        $answer = $this->ask(['message' => 'Does drought harm rice in Cambodia?', 'tool' => 'research'])->assertOk()->json('assistant_message');
        $this->assertStringContainsString('Yields fall', $answer['body']);
        $this->assertStringNotContainsString('[9]', $answer['body']);
        $this->assertSame(['https://en.wikipedia.org/wiki/Rice', 'https://doi.org/10.1/x'], array_column($answer['sources'], 'href'));
        $this->assertSame(1, AiResearchService::usedToday($this->user));
        Http::assertNotSent(fn ($request) => ! str_contains($request->url(), 'cloudflare') && str_contains(urldecode($request->url()).$request->body(), 'tools@spilms.test'));
    }

    public function test_research_without_sources_writes_nothing(): void
    {
        Http::fake(fn ($request) => str_contains($request->url(), 'cloudflare') ? $this->says('rice') : Http::response([], 500));
        $this->ask(['message' => 'Rice?', 'tool' => 'research'])->assertStatus(503)->assertJsonPath('error_code', 'no_sources');
        $this->assertSame(0, AiMessage::count());
    }

    public function test_a_photo_is_read_first_and_solved_with_its_text(): void
    {
        $photo = 'data:image/png;base64,'.self::PNG;
        Http::fake(fn ($request) => $this->says(str_contains($request->body(), 'Copy all printed') ? 'Price 4400 riel' : 'The answer is $4400$.'));
        $this->ask(['message' => 'Solve this', 'image' => $photo, 'image_parts' => [$photo, $photo]])->assertOk()->assertJsonPath('assistant_message.body', 'The answer is $4400$.');
        Http::assertSent(fn ($request) => str_contains($request->body(), 'gemma') || str_contains($request->url(), 'gemma') && str_contains($request->body(), 'Price 4400 riel'));
    }

    public function test_a_figure_is_read_once_and_only_for_its_owner(): void
    {
        config()->set('services.gemini.api_key', 'g');
        $said = "1=C\n2 = ?\n3: B\n9=A\nMARKS=NO";
        Http::fake(function () use (&$said) { return $said === null ? Http::response('busy', 503) : $this->gpt($said); });
        $message = $this->talk->messages()->create(['role' => 'assistant', 'body' => "### ក៖ \$MA=MD\$ \$\\Delta ABC\$\n\n```figure\n136 517 370 997\n```\n\n### b \$XY\$\n\n```figure\n1 2 30 40\n```"]);
        $url = "/student/ai/messages/{$message->id}/figure";
        $photo = 'data:image/png;base64,'.self::PNG;
        $ask = ['box' => '136 517 370 997', 'picture' => $photo, 'sheet' => $photo, 'corners' => 3];
        $shape = 'A 100 200 B 800 745 C 400 120|AB BC AC';

        $this->postJson($url, $ask)->assertOk()->assertExactJson(['letters' => ['C', '?', 'B'], 'plain' => true]);
        Http::assertSent(fn ($r) => str_contains($r->body(), 'the letters A, B, C, D, M.'));
        $this->postJson($url, ['box' => $ask['box'], 'shape' => $shape])->assertOk();
        $this->assertStringContainsString("```figure\n136 517 370 997\n{$shape}\n```", $message->fresh()->body);
        $this->assertStringNotContainsString('136', \App\Support\PageFigures::without($message->fresh()->body));
        $this->assertSame($shape, \App\Support\PageFigures::of($message->fresh()->body)[0]['shape']);
        $sent = Http::recorded()->count();
        $this->postJson($url, $ask)->assertOk()->assertJsonPath('shape', $shape);
        $this->assertSame($sent, Http::recorded()->count());

        // A figure with more than lines, no answer from the AI, a place that is not in the answer, and anything that is no shape.
        $other = ['box' => '1 2 30 40'] + $ask;
        $said = "1=X\n2=Y\n3=Z\nMARKS=YES";
        $this->postJson($url, $other + ['careful' => true])->assertOk()->assertExactJson(['letters' => ['X', 'Y', 'Z'], 'plain' => false]);
        $said = null;
        $this->postJson($url, $other)->assertOk()->assertJsonPath('letters', null);
        $this->postJson($url, ['box' => '9 9 99 99'] + $ask)->assertNotFound();
        $this->postJson($url, ['box' => '1 2 30 40', 'shape' => "A 1 2\n```\n<b>"])->assertStatus(422);
        $this->postJson($url, ['sheet' => 'https://example.com/a.png'] + $other)->assertStatus(422);

        $this->flushSession();
        $this->actingAs($this->person('other@spilms.test'))->postJson($url, $ask)->assertNotFound();
    }

    public function test_the_figures_of_a_page_stand_under_their_exercises(): void
    {
        config()->set('services.gemini.api_key', 'g');
        Cache::put('workers_ai_spent', true, 60);
        $boxes = "B 168 573 338 941\nZ 1 1 500 500\nC 10 10 12 12";
        Http::fake(function ($r) use (&$boxes) {
            return match (true) {
                str_contains($r->body(), 'List every exercise') => $this->gpt("1 ||| គណនា \$1+1\$\n2 · ក ||| MAB\n2 · ខ ||| ABC"),
                str_contains($r->body(), 'Find every figure') => $boxes === null ? Http::response('busy', 503) : $this->gpt($boxes),
                default => $this->gpt("### a\n> **ចម្លើយ៖** \$2\$\n\n### b\n> **ចម្លើយ៖** \$3\$\n\n### c\n> **ចម្លើយ៖** \$4\$"),
            };
        });
        $photo = 'data:image/png;base64,'.self::PNG;
        $answer = $this->ask(['message' => 'Solve this', 'image' => $photo, 'image_thumb' => $photo])->assertOk()->json('assistant_message');
        $this->assertStringContainsString("### 2 · ក៖ MAB\n\n```figure\n136 517 370 997\n```\n", $answer['body']);
        $this->assertSame(1, substr_count($answer['body'], '```figure'));
        $this->assertStringContainsString('language-figure', $answer['html']);
        $this->assertSame(base64_decode(self::PNG), $this->get($answer['photo'])->assertOk()->getContent());
        // The exercises with the figure are solved with the picture beside them.
        Http::assertSent(fn ($r) => str_contains($r->body(), 'Solve all 3') && str_contains($r->body(), 'image_url'));

        // The larger picture is the one its figures are cut out of; the AI gets the usual one.
        $large = 'data:image/png;base64,'.base64_encode(base64_decode(self::PNG).'large');
        $sharp = $this->ask(['message' => 'Solve this', 'image' => $photo, 'image_page' => $large])->assertOk()->json('assistant_message');
        $this->assertSame(base64_decode(self::PNG).'large', $this->get($sharp['photo'])->assertOk()->getContent());
        Http::assertNotSent(fn ($r) => str_contains(str_replace('\\/', '/', $r->body()), $large));

        // Asked again with only the small picture: the figure and its photo stay.
        $user = AiMessage::where('role', 'user')->firstOrFail();
        $again = $this->ask(['message' => 'Solve this again', 'edit_id' => $user->id])->assertOk()->json('assistant_message');
        $this->assertStringContainsString("### b\n\n```figure\n136 517 370 997\n```", $again['body']);
        $this->get($again['photo'])->assertOk();

        // The AI does not read the boxes later, others do not get the photo, and a shared chat holds none of it.
        $this->ask(['message' => 'Why is that so?'])->assertOk();
        Http::assertNotSent(fn ($r) => str_contains($r->body(), 'figure\\n136'));
        $token = basename($this->postJson("/student/ai/conversations/{$this->talk->id}/share")->assertOk()->json('url'));
        $this->get("/shared/ai/{$token}")->assertOk()->assertDontSee('language-figure')->assertDontSee('136 517');
        $this->get("/shared/ai/{$token}/picture/{$again['id']}")->assertNotFound();
        $this->flushSession();
        $this->actingAs($this->person('other@spilms.test'))->get($again['photo'])->assertNotFound();
        $this->flushSession();

        // No figures: nothing is kept.
        $this->actingAs($this->user);
        $boxes = 'NONE';
        $this->ask(['message' => 'Solve this', 'image' => $photo])->assertOk()->assertJsonPath('assistant_message.photo', null);
        // They cannot be looked for, and no exercise needs one: the answer comes all the same.
        $boxes = null;
        $this->ask(['message' => 'Solve this', 'image' => $photo])->assertOk()->assertJsonPath('assistant_message.photo', null);
    }

    public function test_drawing_is_locked_until_it_is_switched_on(): void
    {
        config()->set('services.ai_drawing', false);
        $this->painter([], 'An answer.');
        foreach ([['message' => 'A cat', 'tool' => 'draw'], ['message' => 'គូររូបឆ្មាមួយ']] as $asked) {
            $this->ask($asked)->assertStatus(422)->assertJsonPath('error_code', 'coming_soon');
        }
        Http::assertNothingSent();
        $this->assertSame(0, AiMessage::count());
        $this->ask(['message' => 'What is a loop?'])->assertOk();
    }

    public function test_the_statements_of_a_page_are_read_with_care(): void
    {
        $this->assertSame([['no' => 'ក', 'text' => 'រក $x$ ។ ចម្លើយខ្លី', 'figure' => false], ['no' => '', 'text' => 'y', 'figure' => true]], AiWorkspace::exercises("ក) ||| ក) រក \$x\$ ฯ\nចម្លើយខ្លី\n- ||| y ||| FIGURE"));
        $this->assertSame([], AiWorkspace::exercises('NONE'));
        $this->assertSame('រកតម្លៃធំបំផុតនៃ $P$', AiWorkspace::withLimit('រកតម្លៃតូចបំផុតនៃ $P$', true));
        $this->assertSame('រកតម្លៃតូចបំផុតនៃ $P$', AiWorkspace::withLimit('រកតម្លៃធំបំផុតនៃ $P$', false));
        $this->assertSame('រកតម្លៃអតិបរមា', AiWorkspace::withLimit('រកតម្លៃអតិបរមា', true));
        $this->assertStringContainsString('(តម្លៃធំបំផុត)', AiWorkspace::withLimit('រកតម្លៃំបផុតនៃ $P$', true));
        $this->assertFalse(AiWorkspace::asksLimit('រកតម្លៃធំបំផុត និងតូចបំផុត'));
        $this->assertSame('រក $a$, $b$, $c_1$ និង $5', app(AiTutorChatService::class)->sanitizeAssistantText('រក $a, b, c_1$ និង $5', true));

        config()->set('services.gemini.api_key', 'g');
        Http::fake(fn ($r) => $this->gpt(str_contains($r->body(), 'List every exercise') ? "1 ||| រកតម្លៃតូចបំផុតនៃ \$P\$\n2 ||| គណនា \$1+1\$" : 'A. GREATEST'));
        $this->assertSame('រកតម្លៃធំបំផុតនៃ $P$', app(AiTutorChatService::class)->listExercises('x', ['data:image/png;base64,'.self::PNG], null)[0]['text']);
        Http::assertSent(fn ($r) => str_contains($r->body(), 'letter by letter. Which') && ! str_contains($r->body(), json_encode('តូចបំផុតនៃ')) && ! str_contains($r->body(), 'តូចបំផុតនៃ'));
    }

    public function test_every_exercise_of_a_page_is_solved_under_its_own_statement(): void
    {
        config()->set('services.gemini.api_key', 'g');
        \Illuminate\Support\Facades\Cache::put('workers_ai_spent', true, 60);
        $list = "លំហាត់ទី១ · ១ ||| ១. គណនា \$1+1\$\nលំហាត់ទី១ · ២ ||| គណនា \$2+2\$\nលំហាត់ទី២ ||| គណនា \$3+3\$\nលំហាត់ទី៣ ||| គណនា \$4+4\$\nលំហាត់ទី៤ ||| មើលរូប ||| FIGURE";
        $turn = 0;
        Http::fake(function ($r) use ($list, &$turn) {
            if (str_contains($r->body(), 'List every exercise')) {
                return $this->gpt($list);
            }
            if (str_contains($r->body(), 'Find every figure')) {
                return $this->gpt('NONE');
            }
            // The first turn forgets its third exercise: it comes back in the next.
            $many = $turn++ === 0 ? 2 : preg_match_all('/^### /m', (string) collect(is_array($c = last($r['messages'])['content']) ? $c : [['text' => $c]])->pluck('text')->filter()->first());

            return $this->gpt("Hello.\n\n".implode("\n\n", array_map(fn ($i) => "### x\n**ជំហានទី ១៖** បូក\n> **ចម្លើយ៖** \${$turn}{$i}\$", range(1, $many))));
        });
        $body = $this->ask(['message' => 'ដោះស្រាយលំហាត់', 'lang' => 'km', 'image' => 'data:image/png;base64,'.self::PNG])->assertOk()->json('assistant_message.body');
        preg_match_all('/^### (.+)$/m', $body, $heads);
        $this->assertSame(['លំហាត់ទី១ · ១៖ គណនា $1+1$', 'លំហាត់ទី១ · ២៖ គណនា $2+2$', 'លំហាត់ទី២៖ គណនា $3+3$', 'លំហាត់ទី៣៖ គណនា $4+4$', 'លំហាត់ទី៤៖ មើលរូប'], $heads[1]);
        $this->assertSame(5, substr_count($body, 'ចម្លើយ៖'));
        $this->assertStringNotContainsString('មិនទាន់ដោះស្រាយ', $body);
        $this->assertSame(4, Http::recorded()->count());
        $this->assertSame(3, Http::recorded(fn ($r) => str_contains($r->body(), 'image_url'))->count()); // the list, the search for figures, and the turn with a figure
        $this->assertStringContainsString("មើលរូប\n\n```figure\n0 0 1000 1000\n```", $body); // none was found, but this exercise needs one
        $this->assertSame(1, AiMessage::where('role', 'assistant')->count());
    }

    public function test_exercises_are_worked_out_step_by_step_with_reasons(): void
    {
        $written = <<<'TEXT'
### ក. $2x = 4$
**ជំហានទី ១៖** ចែកនឹង $2$
*ព្រោះ $2$ គុណ $x$។*
$$x = 2$$
**ជំហានទី ២៖** ចប់
> **ចម្លើយ៖** $x = 2$
**ផ្ទៀងផ្ទាត់៖** $2(2) = 4$
TEXT;
        Http::fake(fn () => $this->says($written));
        // The model sometimes leaves out the sign that makes the answer a box.
        $plain = app(AiTutorChatService::class)->renderSafeHtml(str_replace('> **', '**', $written));
        $this->assertStringContainsString('<blockquote>', $plain);
        $this->assertStringContainsString('<span class="math">-(-5)</span>', app(AiTutorChatService::class)->renderSafeHtml('So $-(-5)$ is $5$.'));
        $this->assertStringNotContainsString('class="math"', app(AiTutorChatService::class)->renderSafeHtml('It costs $5 or $10.'));
        $html = $this->ask(['message' => 'ដោះស្រាយ 2x = 4', 'lang' => 'km'])->assertOk()->assertJsonPath('user_message.body', 'ដោះស្រាយ 2x = 4')->json('assistant_message.html');
        // The check stands under the answer's box, and each step is a paragraph.
        $this->assertMatchesRegularExpression('#</blockquote>\s*<p><strong>ផ្ទៀងផ្ទាត់#u', $html);
        $this->assertSame(2, substr_count($html, '<p><strong>ជំហានទី'));
        Http::assertSent(fn ($request) => str_contains(json_encode($request->data(), JSON_UNESCAPED_UNICODE), 'patient teacher at the board'));

        foreach (['ដោះស្រាយ 2x+5=6x-3', '2x + 5 = 17', 'គណនា 15% នៃ 200'] as $yes) {
            $this->assertTrue(\App\Services\AiWorkspace::isExercise($yes), $yes);
        }
        foreach (['Write code to calculate 5 + 5', 'ឆ្នាំ 1953 មានអ្វីកើតឡើង?', 'តើសមីការជាអ្វី?', 'Hi'] as $no) {
            $this->assertFalse(\App\Services\AiWorkspace::isExercise($no), $no);
        }
    }

    public function test_equations_are_worked_out_again_and_a_wrong_one_is_solved_once_more(): void
    {
        $solved = fn (string $x) => "### ក. \$2x + 5 = 6x - 3\$\n**ជំហានទី ១៖** ប្តូរ\n*ព្រោះ \$5 + 3 = 8\$*\n\$\$8 = 4x\$\$\n> **ចម្លើយ៖** \$x = {$x}\$";
        $second = $solved('2');
        Http::fake(function ($r) use ($solved, &$second) {
            return (str_contains($r->url(), 'googleapis') ? $this->gpt(...) : $this->says(...))(str_contains($r->body(), 'An earlier solution') ? $second : $solved('3')."\n\n### ខ. \$x + 1 = 5\$\n> **ចម្លើយ៖** \$x = 4\$");
        });
        $body = $this->ask(['message' => 'ដោះស្រាយ 2x + 5 = 6x - 3', 'lang' => 'km'])->assertOk()->json('assistant_message.body');
        $this->assertStringContainsString('**ចម្លើយ៖** $x = 2$', $body);
        $this->assertStringNotContainsString('$x = 3$', $body);
        $this->assertStringContainsString('ខាងឆ្វេង $2(2) + 5 = 9$ ខាងស្តាំ $6(2) - 3 = 9$', $body);
        $this->assertSame(2, substr_count($body, 'ផ្ទៀងផ្ទាត់'));

        // The same when Google answers in the place of Workers AI.
        config()->set('services.gemini.api_key', 'g');
        Cache::put('workers_ai_spent', true, 60);
        $this->assertStringContainsString('**ចម្លើយ៖** $x = 2$', app(AiTutorChatService::class)->checkExercises($solved('3'), 'km'));
        config()->set('services.gemini.api_key', '');
        Cache::flush();

        // Khmer figures and a bare equation in the heading are read as well.
        $khmer = app(AiTutorChatService::class)->sanitizeAssistantText("### ៣(x - ២)/៤ = x/២ + ១\n\$\$x = ១០\$\$\n> **ចម្លើយ៖** \$x = ១០\$", true);
        $this->assertStringContainsString('ខាងឆ្វេង $3(10 - 2)/4 = 6$ ខាងស្តាំ $10/2 + 1 = 6$', app(AiTutorChatService::class)->checkExercises($khmer, 'km'));

        // Wrong again: the student is told, and the other exercise stays.
        $second = $solved('7');
        $body = $this->ask(['message' => 'ដោះស្រាយ 2x + 5 = 6x - 3', 'lang' => 'km'])->assertOk()->json('assistant_message.body');
        $this->assertStringContainsString('សូមកុំយកចម្លើយនេះទៅប្រើ', $body);
        $this->assertStringContainsString('$4 + 1 = 5$', $body);
    }

    public function test_every_way_of_an_exercise_is_worked_out_and_checked_with_one_answer(): void
    {
        $svc = app(AiTutorChatService::class);
        $steps = fn (string $middle) => "**ជំហានទី ១៖** ដក\n*ព្រោះ \$3\$*\n\$\${$middle}\$\$\n**ជំហានទី ២៖** ចែក\n\$\$x = 2\$\$\n";
        $answer = "> **ចម្លើយ៖** \$x = 2\$\n**ផ្ទៀងផ្ទាត់៖** ត្រូវ\n";
        $text = $svc->sanitizeAssistantText("### \$2x + 3 = 7\$\n**របៀបទី ១៖** ដកមុន\n".$steps('2x = 4').$answer."**របៀបទី ២៖** ចែកមុន\n*ស្រួលពេល*\n".$steps('2x = 4').$answer, true);
        $body = $svc->checkExercises($text, 'km');
        $this->assertSame(1, substr_count($body, 'ចម្លើយ៖'));
        $this->assertSame(1, substr_count($body, 'ផ្ទៀងផ្ទាត់'));
        $said = $svc->checkExercises('សមីការដឺក្រេទី១។ វាមានតែមួយរបៀបគត់ក្នុងការដោះស្រាយ។'."\n\n".$text, 'km');
        $this->assertStringStartsWith("សមីការដឺក្រេទី១។\n\n###", $said);
        $this->assertSame(1, substr_count($body, '\cancel{+ 3}'));
        $this->assertStringContainsString('**របៀបទី ១៖** ប្តូរផ្លាស់តួ', $body); // worked out by the code, whatever the AI wrote
        $this->assertStringContainsString("2x = 7 \\mk{- 3}", $body);
        $this->assertGreaterThan(strpos($body, 'របៀបទី ២'), strpos($body, 'ចម្លើយ៖'));
        $this->assertSame(2, substr_count($svc->renderSafeHtml($body), '<p><strong>របៀបទី'));

        // Names written inside the bold label, and lettered parts that each have their own working.
        $loose = $svc->sanitizeAssistantText("### ១០. ចម្ងាយ\n**គេឲ្យ៖** \$v = 7\$\n**ក. រក \$d\$**\n**របៀបទី ១៖ រូបមន្ត**\n**ជំហានទី ១៖ គុណ \$7\$**\n\$\$d = 7\$\$\n**ខ. ពាក្យ**\nអត្ថបទ", true);
        $this->assertStringContainsString("### ក. រក \$d\$\n", $loose);
        $this->assertStringContainsString("**របៀបទី ១៖** រូបមន្ត\n\n**ជំហានទី ១៖** គុណ \$7\$\n", $loose);
        $this->assertStringContainsString('**ខ. ពាក្យ**', $loose);

        // A way that is only named comes after the answer in some replies, and a wrong line in any way is found.
        $body = $svc->checkExercises("### \$2x + 3 = 7\$\n\n**របៀបទី ១៖** ដកមុន\n\n".$steps('2x = 4').$answer."\n**របៀបទី ២៖** ចែកមុន", 'km');
        $this->assertGreaterThan(strpos($body, 'របៀបទី ២'), strpos($body, 'ចម្លើយ៖'));
        $this->assertCount(1, \App\Support\ExerciseCheck::run("### \$2x + 3 = 7\$\n**របៀបទី ១៖** ក\n".$steps('2x = 4')."**របៀបទី ២៖** ខ\n".$steps('2x = 5').$answer)['wrong']);
    }

    public function test_arithmetic_is_read_as_in_a_school_book(): void
    {
        foreach (['5(2+2)-15' => 5.0, '\frac{14}{6}' => 14 / 6, '-2^2' => -4.0, '0,05(-5)+0.4' => 0.15, '15\%' => 0.15, '3-(-5)' => 8.0, '10 / 2 / 5' => 1.0, '\sqrt{9} \times 2' => 6.0, '\left(1+2\right)^{2}' => 9.0] as $tex => $value) {
            $this->assertEqualsWithDelta($value, \App\Support\ExerciseCheck::value($tex), 1e-9, $tex);
        }
        foreach (['2\frac{1}{2}', '1,000', '\sin 3', '5 / 0', 'y + 1', '2^', '(1'] as $tex) {
            $this->assertNull(\App\Support\ExerciseCheck::value($tex), $tex);
        }
        // A right result does not hide a wrong line, even with words in it.
        $this->assertCount(1, \App\Support\ExerciseCheck::run("### \$2x + 5 = 6x - 3\$\n\$\$-4x + 5 = -3 + 5 \\text{ (ឬ } 2x - 6x = -3 - 5)\$\$\n> **ចម្លើយ៖** \$x = 2\$")['wrong']);
        $this->assertStringContainsString('ប៉ុន្តែមានបន្ទាត់មួយ', \App\Support\ExerciseCheck::warn("### \$x + 1 = 3\$\n\$\$x = 3\$\$\n> **ចម្លើយ៖** \$x = 2\$", 'km'));
        // The teacher's marks change nothing: a coloured or struck term counts, and a brace must say what its part becomes.
        $marked = fn (string $brace) => "### \$5(n + 2) - 15 = 4 - (2n - 5)\$\n\$\$\\underbrace{5(n + 2)}_{{$brace}} - 15 = 4 \\underbrace{- (2n - 5)}_{-2n + 5}\$\$\n\$\$5n \\mk{+ 2n} - 5 = 9 \\cancel{- 2n} \\cancel{+ 2n}\$\$\n\$\$\\frac{\\cancel{7}n}{\\cancel{7}} = \\frac{14}{\\mk{7}}\$\$\n> **ចម្លើយ៖** \$n = 2\$";
        $this->assertSame([1, 0], [\App\Support\ExerciseCheck::run($marked('5n + 10'))['right'], count(\App\Support\ExerciseCheck::run($marked('5n + 10'))['wrong'])]);
        $this->assertCount(1, \App\Support\ExerciseCheck::run($marked('5n + 2'))['wrong']);
        $this->assertCount(1, \App\Support\ExerciseCheck::run(str_replace('9 \cancel{- 2n}', '9', $marked('5n + 10')))['wrong']);
        // Each line of an equation is shown with what was done to it.
        $board = \App\Support\ExerciseCheck::run("### \$5(n + 2) - 15 = 4 - (2n - 5)\$\n**ជំហានទី ១៖** ក\n\$\$5n + 10 - 15 = 4 - 2n + 5\$\$\n**ជំហានទី ២៖** ខ\n\$\$5n - 5 = 9 - 2n\$\$\n**ជំហានទី ៣៖** គ\n\$\$7n = 14\$\$\n**ជំហានទី ៤៖** ឃ\n\$\$n = 2\$\$\n> **ចម្លើយ៖** \$n = 2\$")['text'];
        foreach (['\underbrace{5(n + 2)}_{5n + 10} - 15 = 4 \underbrace{- (2n - 5)}_{-2n + 5}', '5n \mk{+ 10} \mk{- 15} = \mk{4} - 2n \mk{+ 5}', '5n \;\cancel{- 5}\;\cancel{+ 5} \mk{+ 2n} = 9 \;\cancel{- 2n}\;\cancel{+ 2n} \mk{+ 5}', '\frac{\cancel{7}n}{\cancel{7}} = \frac{14}{\mk{7}}'] as $line) {
            $this->assertStringContainsString($line, $board);
        }
        $twice = app(AiTutorChatService::class)->sanitizeAssistantText("### \$x + 1 = 3\$\n> **ចម្លើយ៖** \$x = 2\$\nផ្ទៀងផ្ទាត់៖ \$2 + 1 = 3\$", true);
        $this->assertSame(1, substr_count(\App\Support\ExerciseCheck::run($twice)['text'], 'ផ្ទៀងផ្ទាត់'));
        $other = "### \$x^2 - 4 = 0\$\n**ជំហានទី ១៖** ក\n\$\$x^2 = 4\$\$\n> **ចម្លើយ៖** \$x = 2\$";
        $this->assertSame($other, \App\Support\Blackboard::draw($other, 'x'));
        // What cannot be read for certain is left as it was, never called wrong.
        foreach (["### \$x + y = 3\$\n> **ចម្លើយ៖** \$x = 1\$", "### \$x^2 = 2\$\n> **ចម្លើយ៖** \$x = 1.414\$", "### \$x^2 = -1\$\n> **ចម្លើយ៖** គ្មានឫស", 'Hello'] as $text) {
            $this->assertSame([$text, []], array_values(array_intersect_key(\App\Support\ExerciseCheck::run($text), ['text' => 1, 'wrong' => 1])));
        }
    }

    public function test_a_used_up_allowance_is_told_and_the_ai_is_not_called_again(): void
    {
        Http::fake(['*' => Http::response(['errors' => [['code' => 4006, 'message' => 'daily free allocation']]], 429)]);
        $this->ask(['message' => 'What is a loop?'])->assertStatus(503)->assertJsonPath('error_code', 'school_quota');
        $calls = count(Http::recorded());
        $this->ask(['message' => 'A cat', 'tool' => 'draw'])->assertStatus(503)->assertJsonPath('error_code', 'school_quota');
        $this->assertCount($calls, Http::recorded());
        $this->assertTrue(AiTutorChatService::allowanceSpent());
    }

    public function test_what_is_questions_are_quoted_from_wikipedia_when_no_ai_is_left(): void
    {
        $page = fn (string $title, string $text, array $more = []) => ['title' => $title, 'extract' => $text, 'fullurl' => 'https://km.wikipedia.org/wiki/'.$title] + $more;
        Http::fake(fn ($r) => match (true) {
            str_contains($r->url(), 'cloudflare') => Http::response(['errors' => [['code' => 4006, 'message' => 'daily free allocation']]], 429),
            str_contains($r->url(), 'km.wikipedia') => Http::response(['query' => ['pages' => [str_contains(urldecode($r->url()), 'CPU') ? $page('CPU', str_repeat('CPU គឺជាផ្នែករឹង [2]។ ', 9)) : ['title' => 'x', 'missing' => true]]]]),
            default => Http::response(['query' => ['pages' => [$page('Bank', str_repeat('Bank may refer to many things. ', 4), ['pageprops' => ['disambiguation' => '']])]]]),
        });
        $answer = $this->ask(['message' => 'តើ CPU ជាអ្វី?', 'lang' => 'km'])->assertOk()->json('assistant_message');
        $this->assertStringContainsString('Wikipedia', $answer['body']);
        $this->assertStringContainsString('ផ្នែករឹង (2)', $answer['body']);
        $this->assertSame(['CPU', true], [$answer['sources'][0]['km'], $answer['sources'][0]['web']]);
        $this->assertSame(0, app(AiTutorChatService::class)->getQuotaStatus($this->user)['used']);

        // Several meanings, another kind of question, or the student's own things: said plainly instead.
        foreach (['What is a bank?', 'Write a poem about rain'] as $question) {
            $this->ask(['message' => $question])->assertStatus(503)->assertJsonPath('error_code', 'school_quota');
        }
        $this->assertNull(\App\Services\AiResearchService::subject('តើលេខសម្ងាត់របស់ខ្ញុំជាអ្វី?'));
        $this->assertSame('CPU', \App\Services\AiResearchService::subject('អ្វីជា CPU?'));
    }

    public function test_google_answers_when_the_free_allowance_is_used_up(): void
    {
        config()->set('services.gemini.api_key', 'g');
        config()->set('services.gemini.model', 'gemini-1.5-flash');
        $google = fn (string $model) => $model === 'gemini-1.5-flash' ? Http::response(['error' => 'gone'], 404) : $this->gpt("From {$model}.");
        Http::fake(function ($r) use (&$google) {
            return str_contains($r->url(), 'cloudflare') ? Http::response(['errors' => [['code' => 4006, 'message' => 'daily free allocation']]], 429) : $google($r['model']);
        });
        $answer = $this->ask(['message' => 'What is a loop?'])->assertOk()->json('assistant_message');
        $this->assertSame(['From gemini-3.1-flash-lite.', 'gemini'], [$answer['body'], $answer['provider']]);

        // A picture goes there too, and a model that is gone is not asked again.
        $photo = 'data:image/png;base64,'.self::PNG;
        $this->ask(['message' => 'Solve this', 'image' => $photo])->assertOk()->assertJsonPath('assistant_message.provider', 'gemini');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'googleapis') && str_contains($r->body(), 'image_url'));
        $this->assertCount(1, Http::recorded(fn ($r) => ($r['model'] ?? '') === 'gemini-1.5-flash'));

        // Pictures cannot be painted there: the scene is drawn in shapes, and the student is told why it is simpler.
        $said = ['{"kind":"picture","prompt":"A cat","caption":"A cat"}', "A cat.\n\n```xml\n<svg viewBox=\"0 0 800 560\"><circle r=\"9\"/></svg>\n```"];
        $google = function (string $model) use (&$said) {
            return $this->gpt(array_shift($said));
        };
        $drawn = $this->ask(['message' => 'A cat', 'tool' => 'draw'])->assertOk()->json('assistant_message');
        $this->assertSame('gemini', $drawn['provider']);
        $this->assertStringContainsString("```svg\n<svg", $drawn['body']);
        $this->assertSame('gemini-3.5-flash', AiMessage::findOrFail($drawn['id'])->model);
        $this->assertStringContainsString('A simple drawing', $drawn['body']);

        // Words without a drawing are not passed off as one.
        $said = ['{"kind":"picture","prompt":"A cat","caption":"A cat"}', 'I cannot draw.', 'Nor can I.'];
        $this->ask(['message' => 'A cat', 'tool' => 'draw'])->assertStatus(429)->assertJsonPath('error_code', 'tool_quota');

        // Its day is over as well: the student hears when the AI is back, and nobody waits for it again.
        $google = fn (string $model) => Http::response([['error' => ['code' => 429, 'details' => [['quotaId' => 'GenerateRequestsPerDayPerProjectPerModel-FreeTier']]]]], 429);
        $this->ask(['message' => 'Write a poem about rain'])->assertStatus(503)->assertJsonPath('error_code', 'school_quota');
        $calls = count(Http::recorded());
        $this->ask(['message' => 'Write a poem about wind'])->assertStatus(503);
        $this->assertCount($calls, Http::recorded());
    }

    public function test_every_model_of_the_menu_answers_and_is_kept_in_the_database(): void
    {
        config()->set('services.gemini.api_key', 'g');
        config()->set('services.gemini.model', null);
        $left = true;
        Http::fake(function ($r) use (&$left) {
            if (! str_contains($r->url(), 'cloudflare')) {
                return $this->gpt('Google.');
            }

            return $left ? $this->says('Workers.') : Http::response(['errors' => [['code' => 4006, 'message' => 'daily free allocation']]], 429);
        });
        $this->get('/student/ai-tutor/chat')->assertInertia(fn ($page) => $page->where('ai', ['google' => true, 'spent' => false, 'draws' => true]));
        $row = fn (array $answer) => AiMessage::findOrFail($answer['assistant_message']['id'])->only(['provider', 'model', 'role']);
        foreach (['auto' => 'standard'] + array_combine(array_keys(AiWorkspace::MODELS), array_keys(AiWorkspace::MODELS)) as $choice => $model) {
            $answer = $this->ask(['message' => 'Write a poem', 'model' => $choice, 'lang' => 'en'])->assertOk()->assertJsonPath('spent', false)->json();
            $this->assertSame(['provider' => 'workers_ai', 'model' => AiWorkspace::MODELS[$model], 'role' => 'assistant'], $row($answer), $choice);
        }
        $google = ['provider' => 'gemini', 'model' => 'gemini-3.1-flash-lite', 'role' => 'assistant'];
        $this->assertSame($google, $row($this->ask(['message' => 'Write a poem', 'model' => 'gemini'])->assertOk()->json()));

        // Used up: Google answers for every choice, and the page is told.
        $left = false;
        foreach (['auto', 'khmer', 'code', 'plus', 'gemini'] as $choice) {
            $this->assertSame($google, $row($this->ask(['message' => 'Write a poem', 'model' => $choice])->assertOk()->assertJsonPath('spent', true)->json()), $choice);
        }
        $this->assertSame(11, app(AiTutorChatService::class)->getQuotaStatus($this->user)['used']);
        $this->ask(['message' => 'Write a poem', 'model' => 'other'])->assertStatus(422);
    }

    /** Workers AI has nothing left; OpenAI answers. */
    private function paidOnly(callable $openAi): void
    {
        config()->set('services.openai.api_key', 'k');
        config()->set('services.openai.model', AiTutorChatService::OPENAI_MODEL);
        Http::fake(fn ($request) => str_contains($request->url(), 'cloudflare')
            ? Http::response(['errors' => [['code' => 4006, 'message' => 'daily free allocation']]], 429)
            : $openAi($request));
    }

    private function gpt(string $text)
    {
        return Http::response(['choices' => [['message' => ['content' => $text]]], 'usage' => ['total_tokens' => 9]]);
    }

    public function test_openai_answers_when_the_free_allowance_is_used_up(): void
    {
        $this->paidOnly(fn () => $this->gpt('A loop repeats.'));
        $answer = $this->ask(['message' => 'What is a loop?'])->assertOk()->json('assistant_message');
        $this->assertSame(['A loop repeats.', 'openai', 'gpt-6-luna'], [$answer['body'], $answer['provider'], AiMessage::findOrFail($answer['id'])->model]);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'openai') && $r['reasoning_effort'] === 'none' && isset($r['max_completion_tokens']) && ! isset($r['max_tokens']));

        // A photographed exercise goes there with the picture, and with a little thinking.
        $photo = 'data:image/png;base64,'.self::PNG;
        $this->ask(['message' => 'Solve', 'image' => $photo, 'image_parts' => [$photo, $photo]])->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'openai') && str_contains($r->body(), 'image_url') && $r['reasoning_effort'] === 'low' && ! isset($r['temperature']));
    }

    public function test_openai_streams_and_paints_when_the_free_allowance_is_used_up(): void
    {
        $this->paidOnly(fn ($r) => match (true) {
            str_contains($r->url(), 'images') => Http::response(['data' => [['b64_json' => self::PNG]]]),
            str_contains($r->body(), 'You prepare drawings') => $this->gpt('{"kind":"picture","prompt":"A cat","caption":"A cat."}'),
            default => Http::response("data: {\"choices\":[{\"delta\":{\"content\":\"Hel\"}}]}\n\ndata: {\"choices\":[{\"delta\":{\"content\":\"lo\"}}]}\n\ndata: {\"choices\":[],\"usage\":{\"total_tokens\":7}}\n\ndata: [DONE]\n\n"),
        });
        $stream = $this->ask(['message' => 'Say hello', 'stream' => true])->assertOk()->streamedContent();
        $this->assertStringContainsString('"body":"Hello"', $stream);
        $this->assertSame(7, (int) AiMessage::max('tokens'));

        $answer = $this->ask(['message' => 'A cat', 'tool' => 'draw'])->assertOk()->json('assistant_message');
        $this->assertSame(AiPictureService::PAID_MODEL, AiMessage::findOrFail($answer['id'])->model);
        $this->get($answer['picture'])->assertOk();
        $this->assertSame(1, AiPictureService::usedToday($this->user));
    }

    public function test_openai_without_credit_is_told_and_not_asked_again(): void
    {
        $this->paidOnly(fn () => Http::response(['error' => ['type' => 'insufficient_quota', 'code' => 'credit_balance_exhausted']], 429));
        $this->ask(['message' => 'What is a loop?'])->assertStatus(503)->assertJsonPath('error_code', 'school_quota');
        $calls = count(Http::recorded());
        $this->ask(['message' => 'And a list?'])->assertStatus(503);
        $this->assertCount($calls, Http::recorded());
        $this->assertSame('credit', Cache::get('openai_refused'));
    }

    public function test_the_free_ai_answers_first_while_it_lasts(): void
    {
        config()->set('services.openai.api_key', 'k');
        Http::fake(fn () => $this->says('Free.'));
        $this->ask(['message' => 'What is a loop?'])->assertOk()->assertJsonPath('assistant_message.body', 'Free.');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'openai'));
    }

    public function test_the_end_of_the_free_allowance_is_kept_for_questions(): void
    {
        $chat = app(AiTutorChatService::class);
        $used = fn (int $tokens) => AiMessage::create(['conversation_id' => $this->talk->id, 'role' => 'assistant', 'body' => 'x', 'provider' => 'workers_ai', 'model' => '@cf/google/gemma-4-26b-a4b-it', 'tokens' => $tokens]);
        $this->assertSame(0.0, $chat->allowanceShare());
        $used(400000); // 5,600 neurons
        Cache::flush();
        $this->assertEqualsWithDelta(0.616, $chat->allowanceShare(), 0.001);
        $used(200000);
        Cache::flush();
        $this->painter(['kind' => 'picture', 'prompt' => 'x', 'caption' => 'x'], 'An answer.');
        foreach (['draw', 'research'] as $tool) {
            $this->ask(['message' => 'A cat', 'tool' => $tool])->assertStatus(429)->assertJsonPath('error_code', 'tool_quota');
        }
        $this->postJson('/student/ai/finish', ['text' => 'What is a'])->assertJsonPath('rest', '');
        Http::assertNothingSent();
        $this->ask(['message' => 'What is a loop?'])->assertOk()->assertJsonPath('assistant_message.body', 'An answer.');
        config()->set('services.openai.api_key', 'k');
        $this->assertSame(0.0, $chat->allowanceShare());
    }

    public function test_a_question_with_a_picture_can_be_edited_and_keeps_its_picture(): void
    {
        $this->painter(['kind' => 'picture', 'prompt' => 'x', 'caption' => 'x'], 'The car stops 30 minutes.');
        $photo = 'data:image/png;base64,'.self::PNG;
        $first = $this->ask(['message' => 'Solve this', 'image' => $photo, 'image_thumb' => $photo])->assertOk();
        $done = $this->ask(['message' => 'Solve only part 2', 'edit_id' => $first->json('user_message.id')])->assertOk();
        $this->assertSame($photo, $done->json('user_message.image'));
        $this->assertSame('Solve only part 2', $done->json('conversation.title'));
        Http::assertSent(fn ($r) => str_contains($r->body(), 'This earlier answer was made from the same picture') && str_contains($r->body(), 'The car stops 30 minutes.') && str_contains($r->body(), 'image_url'));
    }

    public function test_a_chat_is_pinned_and_renamed_by_its_owner_only(): void
    {
        $this->painter(['kind' => 'picture', 'prompt' => 'x', 'caption' => 'x'], 'An answer.');
        $first = $this->ask(['message' => 'What is a loop?'])->assertOk();
        $user = $this->talk->user_id;
        $newer = \App\Models\AiConversation::create(['user_id' => $user, 'title' => 'Newer', 'last_message_at' => now()->addMinute()]);
        AiMessage::create(['conversation_id' => $newer->id, 'role' => 'user', 'body' => 'x']);
        $url = "/student/ai/conversations/{$this->talk->id}";
        $this->patchJson($url, ['pinned' => true])->assertOk()->assertJsonPath('conversation.pinned', true);
        $this->patchJson($url, ['title' => "  My \n loops "])->assertOk()->assertJsonPath('conversation.title', 'My loops')->assertJsonPath('conversation.pinned', true);
        $this->getJson('/student/ai/conversations')->assertOk()->assertJsonPath('conversations.0.id', $this->talk->id);
        // The name a student gave stays when the first question is edited.
        $this->ask(['message' => 'What is a list?', 'edit_id' => $first->json('user_message.id')])->assertOk()->assertJsonPath('conversation.title', 'My loops');
        $this->patchJson($url, ['pinned' => false])->assertOk()->assertJsonPath('conversation.pinned', false);
        $this->getJson('/student/ai/conversations')->assertJsonPath('conversations.0.id', $newer->id);
        $this->patchJson($url, ['title' => ''])->assertUnprocessable();
        $this->patchJson($url, ['title' => str_repeat('a', 81)])->assertUnprocessable();
        $this->flushSession();
        $this->actingAs(\App\Models\User::factory()->create(['role' => 'student']))->patchJson($url, ['pinned' => true])->assertForbidden();
        $this->assertNull($this->talk->refresh()->pinned_at);
    }

    public function test_the_pin_column_is_added_when_the_migration_did_not_run(): void
    {
        \Illuminate\Support\Facades\Schema::table('ai_conversations', fn ($table) => $table->dropColumn('pinned_at'));
        Cache::flush();
        (new \ReflectionProperty(AiTutorChatService::class, 'schemaVerified'))->setValue(null, false);
        $this->get('/student/ai-tutor/chat')->assertOk();
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('ai_conversations', 'pinned_at'));
        $this->patchJson("/student/ai/conversations/{$this->talk->id}", ['pinned' => true])->assertOk()->assertJsonPath('conversation.pinned', true);
    }

    public function test_chats_about_a_picture_are_named_after_their_answer(): void
    {
        $ask = AiWorkspace::PICTURE_ASKS[0];
        $this->assertSame('ក. 5(n + 2) - 15 = 4 - (2n - 5)', AiWorkspace::pictureTitle($ask, "នេះជាសមីការ។\n\n### ក. \$5(n + 2) - 15 = 4 - (2n - 5)\$\n\nx"));
        $this->assertSame('នេះជារូបឆ្មា។', AiWorkspace::pictureTitle($ask, 'នេះជារូបឆ្មា។ វាអង្គុយ។'));
        $this->assertSame($ask, AiWorkspace::pictureTitle($ask, '### $\frac{1}{2}$'));
        $this->assertSame('My own', AiWorkspace::pictureTitle('My own', '### Other'));
        AiConversation::whereKey($this->talk->id)->update(['title' => $ask]);
        AiMessage::create(['conversation_id' => $this->talk->id, 'role' => 'assistant', 'body' => "### ល្បឿនមធ្យម\n\nx"]);
        AiMessage::create(['conversation_id' => $this->talk->id, 'role' => 'assistant', 'body' => "### Later\n\nx"]);
        $this->getJson('/student/ai/conversations')->assertJsonPath('conversations.0.title', 'ល្បឿនមធ្យម');
        $this->painter(['kind' => 'picture', 'prompt' => 'x', 'caption' => 'x'], "### Cells\n\nText.");
        $photo = 'data:image/png;base64,'.self::PNG;
        $talk = $this->postJson('/student/ai/conversations', ['mode' => 'general'])->json('conversation.id');
        $this->postJson("/student/ai/conversations/{$talk}/messages", ['message' => AiWorkspace::PICTURE_ASKS[1], 'image' => $photo, 'image_thumb' => $photo])->assertOk()->assertJsonPath('conversation.title', 'Cells');
    }
}
