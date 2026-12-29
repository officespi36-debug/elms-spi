<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\AiMessage;
use Illuminate\Support\Facades\Cache;

/**
 * Words the AI offers in the question box: what to ask next after an answer, and the rest of a question being typed.
 * Neither counts as a question. No offer is made when the AI is slow or busy.
 */
class AiSuggestionService
{
    /** Requests that may wait for the AI at one time: the server has few workers and pages come first. */
    private const AT_ONCE = 2;

    public function __construct(private AiTutorChatService $chat) {}

    /** @return list<string> */
    public function next(AiConversation $conversation, string $lang): array
    {
        $rows = $conversation->messages()->reorder()->orderByDesc('id')->limit(2)->get();
        $answer = $rows->firstWhere('role', 'assistant');
        $question = $rows->firstWhere('role', 'user');
        // The student's own records never go to a model.
        if (! $answer || ! $question || $answer->provider === ElmsAiService::PROVIDER) {
            return [];
        }
        $key = "ai_next_{$answer->id}_{$lang}";
        if (is_array($kept = Cache::get($key))) {
            return $kept;
        }
        $text = $this->ask(
            'A student is chatting with an AI tutor. Write the 3 questions or requests the student would most usefully send next, each going one step further than the answer (try it, go deeper, fix, test, practise). '
            .'Write them in the student\'s voice, '.($lang === 'en' ? 'in English' : 'in natural Khmer, keeping programming and technical words in English').', at most 12 words each. One per line, no numbers, no quotes, nothing else.',
            'Student: '.mb_substr($question->body, 0, 500)."\n\nAI: ".mb_substr($answer->body, 0, 1800),
            160, 9
        );
        $lines = collect(preg_split('/\R/u', (string) $text))->map(fn ($line) => trim((string) preg_replace('/^[\s\-*•\d០-៩.)]+|["“”«»*`]+/u', '', $line)))
            ->filter(fn ($line) => mb_strlen($line) >= 4 && mb_strlen($line) <= 140)->unique()->take(3)->values()->all();
        if ($lines) {
            Cache::put($key, $lines, 86400);
        }

        return $lines;
    }

    /** What would finish the typed words, to be put right after them. */
    public function finish(string $typed, string $mode, string $lang, ?AiConversation $conversation): string
    {
        $typed = ltrim($this->chat->scrubPii($typed));
        $about = $conversation?->messages()->reorder()->where('role', 'user')->orderByDesc('id')->value('body');
        $text = $this->ask(
            'You are the autocomplete of a question box in a school\'s AI tutor. The student has typed the start of a question. Repeat exactly what they typed, letter for letter, and finish it into one short, natural question or request. '
            .'Use the language they type in. Add at most 12 words. Reply with that one line only: do not answer it, no quotes.'
            .($mode === 'general' ? '' : ' They are in the '.$mode.' workspace.').($about ? ' Their question before this one: '.mb_substr((string) $about, 0, 200) : ''),
            $typed, 90, 6
        );

        return self::rest($typed, (string) $text);
    }

    /** The part after the typed words; nothing when the model changed them. */
    public static function rest(string $typed, string $line): string
    {
        $line = trim((string) preg_split('/\R/u', trim($line, " \t\n\r\"“”«»`"))[0], " \"“”«»`");
        $start = rtrim($typed);
        if ($start === '' || mb_strtolower(mb_substr($line, 0, mb_strlen($start))) !== mb_strtolower($start)) {
            return '';
        }
        $rest = mb_substr($line, mb_strlen($start));
        if ($start !== $typed) {
            $rest = ltrim($rest); // the space is typed already
        }

        return trim($rest) === '' || mb_strlen($rest) > 160 ? '' : $rest;
    }

    private function ask(string $system, string $user, int $tokens, int $seconds): ?string
    {
        // Offers are nice to have: the second half of the free allowance is for answers.
        if ($this->chat->allowanceShare() >= 0.5) {
            return null;
        }
        for ($slot = 0; $slot < self::AT_ONCE; $slot++) {
            $lock = Cache::lock("ai_suggest_slot_{$slot}", $seconds + 5);
            if ($lock->get()) {
                try {
                    return $this->chat->quickText($system, $user, $tokens, $seconds);
                } finally {
                    $lock->release();
                }
            }
        }

        return null;
    }
}
