<?php

namespace App\Support;

/**
 * Tells the text that a seeder once wrote into every lesson apart from what a teacher wrote.
 * The rows stay as they are; the lesson page only leaves this text out. One changed word makes it the teacher's.
 */
class LessonText
{
    private const MADE = [
        '/^ស្វែងយល់អំពីខ្លឹមសារសំខាន់ៗនៃមេរៀន .+ ការអនុវត្តជាក់ស្តែង និងគោលការណ៍គ្រឹះក្នុងការសិក្សា(ស្រាវជ្រាវ)?។$/us',
        '/^យល់ដឹងពីគោលគំនិតស្នូល និងមូលដ្ឋានគ្រឹះនៃមេរៀន .+$/us',
        '/^អនុវត្តផ្ទាល់ជាមួយឧទាហរណ៍ និងឯកសារណែនាំជាជំហានៗ$/u',
        '/^ត្រៀមខ្លួនសម្រាប់មេរៀនបន្ទាប់ និងការវាយតម្លៃសមត្ថភាព$/u',
        '/^ស្វែងយល់ពីគោលគំនិតចម្បងនៃមេរៀន .+$/us',
        '/^អនុវត្តការដោះស្រាយលំហាត់ និងកិច្ចការជាក់ស្តែង$/u',
        '/^ពង្រឹងសមត្ថភាពក្នុងការវិភាគ និងការអនុវត្តការងារ$/u',
        '/^## [^\n]+\n\nសូមទស្សនាវីដេអូបង្រៀនខាងលើ[^\n]+\n\n### គោលបំណងសំខាន់\n(- [^\n]+\n?){3}$/u',
        '/^# មេរៀន៖ [^\n]+\n\nសូមស្វាគមន៍មកកាន់មេរៀននេះ![^\n]+\n\n### គោលបំណងសំខាន់\n(- [^\n]+\n?){3}$/u',
    ];

    public static function own(?string $text): ?string
    {
        $text = trim(str_replace("\r\n", "\n", (string) $text));
        foreach (self::MADE as $pattern) {
            if (preg_match($pattern, $text)) {
                return null;
            }
        }

        return $text === '' ? null : $text;
    }

    /** @return list<string> */
    public static function ownList(mixed $lines): array
    {
        return array_values(array_filter(array_map(fn ($line) => is_string($line) ? self::own($line) : null, is_array($lines) ? $lines : [])));
    }
}
