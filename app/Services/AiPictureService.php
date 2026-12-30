<?php

namespace App\Services;

use App\Models\AiMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Drawings of the AI Assistant. A scene is painted by FLUX.2; a figure that must be exact (a graph, geometry, a
 * flowchart) is drawn by the language model as SVG. The student's words become a full description first.
 */
class AiPictureService
{
    public const MODEL = '@cf/black-forest-labs/flux-2-klein-4b';

    /** Paints when the free allowance of Workers AI is used up; about 0.02 USD a picture. */
    public const PAID_MODEL = 'gpt-image-2.6-flare';

    /** A picture costs about as much as three answers. */
    public const A_DAY = 3;

    /** What the language model is told when it draws a figure itself. */
    public const DIAGRAM = "\n\nDraw what the student asks for as one SVG figure. Think of the whole layout before writing. Reply with one short sentence, then one ```svg block, then at most three short sentences about it. "
        .'Rules for the SVG: viewBox="0 0 800 560" without width or height; first a <title>, then a full background rect filled #ffffff; compute every coordinate and keep everything at least 24 units inside the edges; clear lines 2 to 3 units wide in dark blue-grey #1f2a44, two or three calm accent colours, no shadows and no decoration; arrowheads with a <marker>. '
        .'Text at least 17 units high, font-family="Noto Sans Khmer, Khmer UI, sans-serif", dark, never over a line, a shape edge or another text; labels short, in the language of the answer. '
        .'A graph has both axes with arrows, ticks with numbers, and a path of at least 40 computed points. A flowchart has equal boxes on a grid, text centred with text-anchor="middle". Geometry is to scale with its lengths and angles written beside it. No script, no foreignObject, no images. Close every tag.';

    /** What Google's free AI is told when no painter is left today: it cannot paint, but it draws the scene in shapes. */
    private const SKETCH = "\n\nDraw what the student asks for as one flat, friendly SVG illustration, as in a good children's textbook. Think first of the whole scene: the main subject large in the middle, two or three things that belong to it, a calm background. Reply with one short sentence, then one ```svg block, then for a science subject 3 to 5 short bullets about its main parts. "
        .'Rules for the SVG: viewBox="0 0 800 560" without width or height; first a <title>, then a background that fills everything; 40 to 90 shapes, well-formed <path> curves with rounded ends, true proportions, parts joined with no gaps; a palette of five or six colours that go together, a lighter and a darker tone of each for light and shade, soft <linearGradient> where it helps; the farthest things first, the nearest last. No text in the picture unless the student asks for it. No script, no foreignObject, no images, no filters. Close every tag.';

    public function __construct(private AiTutorChatService $chat) {}

    /** Whether the words ask for a drawing, or for a change to the one just made. */
    public static function asked(string $words, ?string $lastAnswer, bool $lastWasPicture): bool
    {
        if (preg_match('/របៀបគូរ|how (?:to|do i|can i) (?:draw|sketch|paint)/iu', $words)) {
            return false;
        }
        if (preg_match('/គូរ|គូស(?:រូប|ឲ្យ|ឱ្យ|អោយ|គំនូស)|(?:បង្កើត|ធ្វើ)រូប(?:ភាព|គំនូរ)|\b(?:draw|sketch|illustrate)\b|\b(?:create|make|generate|paint)\s+(?:me\s+)?(?:an?\s+|the\s+)?(?:\w+\s+){0,2}(?:picture|image|drawing|illustration|diagram|graph)\b/iu', $words)) {
            return true;
        }

        return ($lastWasPicture || str_contains((string) $lastAnswer, '```svg')) && mb_strlen($words) < 120
            && preg_match('/^(?:សូម|ជួយ|please|now)?\s*(?:ប្តូរ|ប្ដូរ|កែ|បន្ថែម|ថែម|លុប|ដកចេញ|ដាក់|ធ្វើឲ្យ|ធ្វើឱ្យ|change|add|remove|make it|make the|use )/iu', $words) === 1;
    }

    public static function usedToday(User $user): int
    {
        return AiTutorChatService::aiAnswers()->where('created_at', '>=', AiTutorChatService::dayStart())->whereIn('model', [self::MODEL, self::PAID_MODEL])
            ->whereHas('conversation', fn ($q) => $q->withTrashed()->where('user_id', $user->id))->count();
    }

    /**
     * Turns the request into a description for the painter, or says that it is a figure, or that it cannot be drawn.
     *
     * @return array{kind: 'picture'|'diagram'|'no', prompt: string, caption: string}|null null when the AI cannot be reached
     */
    public function plan(string $request, string $before, string $lang): ?array
    {
        $words = $lang === 'en' ? 'English' : 'natural Khmer';
        $system = 'You prepare drawings for the students of an institute in Cambodia. Reply with one JSON object only: {"kind": "...", "prompt": "...", "caption": "..."}. '
            .'kind is "diagram" only when the figure must be exact or is made of boxes and lines: the graph of a function, geometry with measures, a chart of given numbers, a flowchart, a circuit, a network, a timeline, an organisation chart. '
            .'kind is "no" for sexual or nude content, cruelty, hate, how to make weapons or drugs, or a picture of a real person (a politician, a king, a celebrity, somebody the student names). '
            .'Everything else (animals, places, people in general, nature, plants, cells, organs, the water cycle, machines, farms, posters, logos) is "picture". '
            .'prompt, for a picture: 50 to 90 English words that a painter can follow: the subject with its true features, what is in front and behind, the light, the colours, and a style that fits (for school subjects a clean, richly detailed textbook illustration). Keep Cambodian places, clothes and plants true. End with "no text, no letters, no labels". For the other kinds leave prompt empty. '
            ."caption: in {$words}. For a picture one sentence that says what it shows, and for a science subject then 3 to 6 Markdown bullets naming its main parts and what each does. For \"no\" one kind sentence saying that this cannot be drawn and what could be drawn instead.";
        $user = ($before === '' ? '' : "Drawn just before: {$before}\n\n")."Request: {$request}";
        $said = $this->chat->quickText($system, $user, 700, 20) ?? $this->chat->quickText($system, $user, 700, 20);
        if ($said === null) {
            return null;
        }
        $plan = preg_match('/\{[\s\S]*\}/', $said, $m) ? json_decode($m[0], true, 8, JSON_INVALID_UTF8_SUBSTITUTE) : null;
        $kind = is_array($plan) ? ($plan['kind'] ?? '') : '';
        $prompt = trim((string) (is_array($plan) ? ($plan['prompt'] ?? '') : ''));
        $caption = trim((string) (is_array($plan) && is_string($plan['caption'] ?? null) ? $plan['caption'] : ''));
        if ($kind === 'no' || ($kind === 'picture' && $prompt !== '')) {
            return ['kind' => $kind, 'prompt' => mb_substr($prompt, 0, 1200), 'caption' => $caption];
        }

        return ['kind' => 'diagram', 'prompt' => '', 'caption' => ''];
    }

    /** @return array{0: string, 1: string}|null the bytes of the picture (JPEG) and the model that made it */
    public function paint(string $prompt): ?array
    {
        if ($bytes = $this->paintFree($prompt)) {
            return [$bytes, self::MODEL];
        }

        return ($bytes = $this->paintPaid($prompt)) ? [$bytes, self::PAID_MODEL] : null;
    }

    private function paintPaid(string $prompt): ?string
    {
        if (($key = $this->chat->openAiKey()) === '') {
            return null;
        }
        try {
            $response = Http::withToken($key)->connectTimeout(5)->timeout(90)->retry(2, 300, fn (\Throwable $e) => str_contains($e->getMessage(), 'Failed to connect'), throw: false)
                ->post($this->chat->openAiUrl('/images/generations'), ['model' => self::PAID_MODEL, 'prompt' => $prompt, 'size' => '1536x1024', 'quality' => 'low', 'output_format' => 'jpeg', 'n' => 1]);
            $bytes = $response->successful() ? base64_decode((string) $response->json('data.0.b64_json'), true) : false;
            if ($bytes && @getimagesizefromstring($bytes)) {
                return $bytes;
            }
            $this->chat->noteOpenAi($response);
        } catch (\Throwable $e) {
            Log::warning('The OpenAI picture could not be made: '.$e->getMessage());
        }

        return null;
    }

    private function paintFree(string $prompt): ?string
    {
        [$account, $token] = $this->chat->workersAiKeys();
        if ($account === '' || $token === '' || AiTutorChatService::allowanceSpent()) {
            return null;
        }
        for ($try = 0; $try < 3; $try++) {
            try {
                $response = Http::withToken($token)->connectTimeout(5)->timeout(40)->asMultipart()
                    ->post("https://api.cloudflare.com/client/v4/accounts/{$account}/ai/run/".self::MODEL, [
                        ['name' => 'prompt', 'contents' => $prompt], ['name' => 'width', 'contents' => '1024'], ['name' => 'height', 'contents' => '768'],
                    ]);
                $bytes = $response->successful() ? base64_decode((string) $response->json('result.image'), true) : false;
                if ($bytes && @getimagesizefromstring($bytes)) {
                    return $bytes;
                }
                AiTutorChatService::noteSpent($response);
                Log::warning('The picture model returned HTTP '.$response->status());

                return null;
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::warning('The picture model could not be reached: '.$e->getMessage());
                if (str_contains($e->getMessage(), 'Operation timed out')) {
                    return null; // it was painting: another 40 seconds is too long to wait
                }
            }
        }

        return null;
    }

    /**
     * The scene drawn in shapes by Google's free AI, for when the painter has nothing left; null when it cannot either.
     *
     * @param list<array{role: string, body: string}> $history
     */
    public function sketch(string $request, string $scene, array $history, string $lang): ?array
    {
        $words = $lang === 'en' ? 'English' : 'natural Khmer';
        $result = $this->chat->geminiDrawing('You are a master SVG illustrator for the students of an institute in Cambodia. Write all words in '.$words.'.'.self::SKETCH."\nThe scene: {$scene}", array_slice($history, -2), $request);
        if ($result === null) {
            return null;
        }
        // The page shows a drawing only from its own block.
        if (! preg_match('/```svg\s*<svg/', $result['body'])) {
            $result['body'] = preg_replace('/(?:```\w*\s*)?(<svg[\s\S]*<\/svg>)(?:\s*```)?/', "\n\n```svg\n$1\n```\n\n", $result['body'], 1);
        }
        $result['body'] = rtrim($result['body'])."\n\n".($lang === 'en'
            ? '*A simple drawing: the AI that paints full pictures has used up its allowance for today.*'
            : '*នេះជាគំនូរសាមញ្ញ ព្រោះ AI ដែលគូររូបភាពលម្អិតអស់ចំនួនសម្រាប់ថ្ងៃនេះហើយ។*');

        return $result;
    }

    public static function slot(int $message): string
    {
        return "ai-picture:{$message}";
    }

    public static function isPicture(AiMessage $message): bool
    {
        return $message->role === 'assistant' && in_array($message->model, [self::MODEL, self::PAID_MODEL], true);
    }

    public static function keep(int $message, string $bytes): void
    {
        $file = tempnam(sys_get_temp_dir(), 'pic');
        try {
            file_put_contents($file, $bytes);
            $mime = getimagesize($file)['mime'] ?? 'image/jpeg';
            StoredFiles::put(self::slot($message), new UploadedFile($file, 'picture.jpg', $mime, null, true), $mime);
        } finally {
            @unlink($file);
        }
    }
}
