<?php

namespace App\Services;

/** Asks the AI for quiz questions and keeps only the ones a quiz can use. The teacher checks them before they are saved. */
class QuizQuestionWriter
{
    private const MODEL = '@cf/google/gemma-4-26b-a4b-it'; // writes Khmer well

    public function __construct(private CloudflareAIService $ai) {}

    /** @return list<array{type: string, question: string, options: list<string>, answers: list<string>, points: int}> */
    public function write(string $topic, string $type, int $count, string $language): array
    {
        $shape = [
            'mcq' => '{"question": "...", "options": ["...", "...", "...", "..."], "answer": "the right option, copied exactly"}',
            'true_false' => '{"question": "a statement that is true or false", "answer": "true or false"}',
            'fill_blank' => '{"question": "a question with a short exact answer", "answer": "the answer, one to three words"}',
        ][$type];
        $words = $language === 'km' ? 'Write in clear, natural Khmer. Keep code and technical names in English.' : 'Write in clear English.';

        $result = $this->ai->runModel(self::MODEL, [
            'messages' => [
                ['role' => 'system', 'content' => 'You write exam questions for a university teacher. Reply with a JSON array only.'],
                ['role' => 'user', 'content' => "Write {$count} questions about the topic between the lines. {$words} Each question has exactly one right answer. Do not number the options.\nReply with a JSON array of {$count} objects like: {$shape}\n---\n{$topic}\n---"],
            ],
            'temperature' => 0.4,
            'max_tokens' => 3000,
            'chat_template_kwargs' => ['enable_thinking' => false],
        ], 40);

        $text = (string) ($result['result']['choices'][0]['message']['content'] ?? (is_string($result['result']['response'] ?? null) ? $result['result']['response'] : ''));
        $rows = preg_match('/\[.*\]/s', $text, $found) ? json_decode($found[0], true) : null;

        return collect(is_array($rows) ? $rows : [])->map(fn ($row) => is_array($row) ? $this->usable($row, $type) : null)->filter()->take($count)->values()->all();
    }

    private function usable(array $row, string $type): ?array
    {
        $question = is_string($row['question'] ?? null) ? trim($row['question']) : '';
        $answer = is_bool($row['answer'] ?? null) ? ($row['answer'] ? 'true' : 'false') : (is_scalar($row['answer'] ?? null) ? trim((string) $row['answer']) : '');
        $options = $type === 'mcq' ? collect($row['options'] ?? [])->filter(fn ($o) => is_scalar($o))->map(fn ($o) => trim((string) $o))->filter(fn ($o) => $o !== '')->unique()->values()->all() : [];
        if ($type === 'true_false') {
            $answer = strtolower($answer);
        }
        $fits = match ($type) {
            'mcq' => count($options) >= 2 && in_array($answer, $options, true),
            'true_false' => in_array($answer, ['true', 'false'], true),
            default => $answer !== '',
        };

        return $question !== '' && $fits ? ['type' => $type, 'question' => $question, 'options' => $options, 'answers' => [$answer], 'points' => 1] : null;
    }
}
