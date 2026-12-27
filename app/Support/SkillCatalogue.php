<?php

namespace App\Support;

use App\Models\Major;

/**
 * The exercises of Skill Practice, one file per program in resources/skill-practice.
 * Texts are [Khmer, English], or one string that is the same in both. A question is one of:
 *
 *   ['choice', prompt, [right answer, other answers...], hints, why]
 *   ['text', prompt, accepted answers, hints, why]
 *   ['match', prompt, [[left, right], ...], hints, why]
 *   ['order', prompt, steps in the right order, hints, why]
 *   ['sql', prompt, tables, solution, whether the order of rows counts, hints, why]
 *   ['program', prompt, language, first code, [[input, output], ...], solution, hints, why]
 */
final class SkillCatalogue
{
    /** Each program: the major codes it stands for, and words that name it in other majors. */
    public const PROGRAMS = [
        'it' => ['codes' => ['IT'], 'words' => '/information|computer|software|\bIT\b/i', 'name' => 'Information Technology', 'name_kh' => 'ព័ត៌មានវិទ្យា'],
        'sw' => ['codes' => ['SW'], 'words' => '/social/i', 'name' => 'Social Work', 'name_kh' => 'ការងារសង្គម'],
        'ag' => ['codes' => ['AG'], 'words' => '/agri|agro/i', 'name' => 'Agriculture', 'name_kh' => 'កសិកម្ម'],
        'eng' => ['codes' => ['Eng'], 'words' => '/english/i', 'name' => 'English', 'name_kh' => 'ភាសាអង់គ្លេស'],
        'tum' => ['codes' => ['TUM'], 'words' => '/touris|hospitality/i', 'name' => 'Tourism', 'name_kh' => 'ទេសចរណ៍'],
    ];

    private const XP = ['easy' => 30, 'medium' => 50, 'hard' => 80];

    /** The program a major belongs to. A school may have several majors for one program. */
    public static function programOf(?Major $major): ?string
    {
        if (! $major) {
            return null;
        }
        foreach (self::PROGRAMS as $key => $program) {
            if (in_array($major->code, $program['codes'], true)) {
                return $key;
            }
        }
        foreach (self::PROGRAMS as $key => $program) {
            if (preg_match($program['words'], (string) $major->name)) {
                return $key;
            }
        }

        return null;
    }

    /** Changes when a catalogue file changes. */
    public static function version(): string
    {
        return hash('crc32b', implode('|', array_map(
            fn (string $file) => basename($file) . filemtime($file) . filesize($file),
            [...self::files(), __FILE__],
        )));
    }

    /** @return list<array{exercise: array<string, mixed>, items: list<array<string, mixed>>}> */
    public static function exercises(): array
    {
        $all = [];
        foreach (self::files() as $file) {
            $program = basename($file, '.php');
            foreach (require $file as $row) {
                $items = [];
                foreach ($row['items'] as $index => $item) {
                    $items[] = self::item($item, $row['slug'] . ($index + 1)) + ['item_order' => $index + 1];
                }
                $exercise = [
                    'program' => $program,
                    'slug' => $row['slug'],
                    'title' => $row['title'][0],
                    'title_en' => $row['title'][1],
                    'description' => $row['about'][0],
                    'description_en' => $row['about'][1],
                    'exercise_type' => $row['type'],
                    'difficulty' => $row['level'],
                    'estimated_minutes' => $row['minutes'],
                    'xp_reward' => self::XP[$row['level']],
                    'passing_percent' => 60,
                ];
                $exercise['content_hash'] = hash('xxh128', json_encode([$exercise, $items]));
                $all[] = compact('exercise', 'items');
            }
        }

        return $all;
    }

    private static function files(): array
    {
        return array_map(fn (string $program) => resource_path("skill-practice/{$program}.php"), array_keys(self::PROGRAMS));
    }

    private static function item(array $item, string $seed): array
    {
        [$kind, $prompt] = $item;
        $hints = array_map(self::text(...), $item[count($item) - 2]);
        $why = self::text($item[count($item) - 1]);

        [$payload, $answer] = match ($kind) {
            'choice' => self::choice($item[2], $seed),
            'text' => [[], ['accepted' => $item[2]]],
            'match' => self::pairs($item[2], $seed),
            'order' => self::steps($item[2], $seed),
            'sql' => [['tables' => $item[2]], ['sql' => $item[3], 'ordered' => $item[4]]],
            'program' => [
                // Only the first result is shown; for the others the student sees which test failed.
                ['language' => $item[2], 'starter' => $item[3], 'inputs' => array_column($item[4], 0), 'example' => $item[4][0][1]],
                ['outputs' => array_column($item[4], 1), 'code' => $item[5]],
            ],
        };
        $prompt = self::text($prompt);

        return [
            'prompt' => $prompt['km'],
            'prompt_en' => $prompt['en'],
            'payload_json' => ['kind' => $kind] + $payload,
            'answer_json' => $answer,
            'hint_text' => $hints[0]['km'] ?? null,
            'hints_json' => $hints,
            'explanation_text' => $why['km'],
            'explanation_en' => $why['en'],
            'points' => in_array($kind, ['sql', 'program'], true) ? 20 : 10,
        ];
    }

    private static function choice(array $options, string $seed): array
    {
        [$shown, $ids] = self::mix($options, $seed);

        return [['options' => $shown], ['value' => $ids[0]]];
    }

    private static function pairs(array $pairs, string $seed): array
    {
        [$right, $ids] = self::mix(array_column($pairs, 1), $seed);
        $left = [];
        $answer = [];
        foreach ($pairs as $index => $pair) {
            $left[] = ['id' => 'q' . ($index + 1)] + self::text($pair[0]);
            $answer['q' . ($index + 1)] = $ids[$index];
        }

        return [['left' => $left, 'right' => $right], ['pairs' => $answer]];
    }

    private static function steps(array $steps, string $seed): array
    {
        [$shown, $ids] = self::mix($steps, $seed);

        return [['steps' => $shown], ['order' => $ids]];
    }

    /**
     * The same mixed order every time, never the order written in the file.
     *
     * @return array{list<array>, list<string>} what is shown, and the id of each text in the written order
     */
    private static function mix(array $texts, string $seed): array
    {
        $keys = array_keys($texts);
        usort($keys, fn (int $a, int $b) => hash('crc32b', $seed . $a) <=> hash('crc32b', $seed . $b));
        if ($keys === array_keys($texts)) {
            $keys = array_reverse($keys);
        }
        $shown = [];
        $ids = [];
        foreach ($keys as $place => $key) {
            $ids[$key] = chr(97 + $place);
            $shown[] = ['id' => $ids[$key]] + self::text($texts[$key]);
        }
        ksort($ids);

        return [$shown, $ids];
    }

    private static function text(string|array $text): array
    {
        return is_array($text) ? ['km' => $text[0], 'en' => $text[1]] : ['km' => $text, 'en' => $text];
    }
}
