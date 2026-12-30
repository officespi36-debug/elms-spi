<?php

namespace App\Support;

/**
 * The figures of a photographed page, shown again under the exercises they belong to. An answer holds only where a
 * figure stands in the photo (a "figure" block with its box); the page cuts it out, so it is exactly the printed one.
 */
class PageFigures
{
    public const ASK = 'Find every figure on this page: a drawing of geometry, a graph, a diagram, a map, a chart or a photo that belongs to an exercise. Text, formulas and tables of plain text are no figures. '
        .'For each figure give the letter of the exercise it belongs to (the first one, when several use it) and its box with all of its lines and the letters at its corners, on a scale from 0 to 1000 over the whole picture. '
        .'Reply with one line for each figure, only: LETTER ymin xmin ymax xmax. No figure: reply NONE.';

    private const BLOCK = '/\n*^```figure\n([\d ]+)(?:\n([A-Z\d |-]+))?\n```\n*/m';

    /** @return list<array{exercise: int, box: list<int>}> with a little room around each figure */
    public static function read(string $reply, int $exercises): array
    {
        preg_match_all('/^\W*([A-Z])\b\D*(\d{1,4})\D+(\d{1,4})\D+(\d{1,4})\D+(\d{1,4})\D*$/m', $reply, $lines, PREG_SET_ORDER);
        $found = [];
        foreach ($lines as [, $letter, $top, $left, $bottom, $right]) {
            $exercise = ord($letter) - 65;
            if ($exercise >= $exercises || $bottom > 1000 || $right > 1000 || $bottom - $top < 15 || $right - $left < 15) {
                continue;
            }
            // The letters at the corners often stand just outside the box: a little of the text beside it does less harm than a cut letter.
            [$high, $wide] = [15 + intdiv($bottom - $top, 10), 20 + intdiv($right - $left, 10)];
            $found[] = ['exercise' => $exercise, 'box' => [max(0, $top - $high), max(0, $left - $wide), min(1000, $bottom + $high), min(1000, $right + $wide)]];
        }

        return array_slice($found, 0, 20);
    }

    /**
     * Puts each figure under the heading of its exercise, or on top when the answer has no headings.
     *
     * @param list<array{exercise: int, box: list<int>}> $figures
     * @param list<string> $headings the heading lines of the exercises, in order
     */
    public static function place(string $answer, array $figures, array $headings): string
    {
        $lines = explode("\n", $answer);
        $all = array_keys(preg_grep('/^#{1,4} /', $lines) ?: []);
        $under = [];
        foreach ($figures as $figure) {
            $at = array_search($headings[$figure['exercise']] ?? null, $lines, true);
            $under[$at === false ? ($all[$figure['exercise']] ?? $all[0] ?? -1) : $at][] = "```figure\n".implode(' ', $figure['box']).(isset($figure['shape']) ? "\n".$figure['shape'] : '')."\n```\n";
        }
        $made = isset($under[-1]) ? implode("\n", $under[-1])."\n" : '';
        foreach ($lines as $i => $line) {
            $made .= $line."\n".(isset($under[$i]) ? "\n".implode("\n", $under[$i])."\n" : '');
        }

        return rtrim($made);
    }

    public static function in(?string $answer): bool
    {
        return $answer !== null && preg_match(self::BLOCK, $answer) === 1;
    }

    /** The answer as the AI should read it later: the boxes say nothing to it. */
    public static function without(string $answer): string
    {
        return trim(preg_replace(self::BLOCK, "\n\n", $answer) ?? $answer);
    }

    /** @return list<array{exercise: int, box: list<int>, shape?: string}> the figures of an earlier answer, each with the number of its heading */
    public static function of(string $answer): array
    {
        $found = [];
        foreach (preg_split('/^(?=#{1,4} )/m', $answer, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            $heading ??= -1;
            $heading += str_starts_with($part, '#') ? 1 : 0;
            preg_match_all(self::BLOCK, $part, $blocks);
            foreach ($blocks[1] as $i => $box) {
                $found[] = ['exercise' => max(0, $heading), 'box' => array_map('intval', explode(' ', trim($box)))] + ($blocks[2][$i] === '' ? [] : ['shape' => $blocks[2][$i]]);
            }
        }

        return $found;
    }

    /** The letters the exercise of this figure speaks of: they help to read a small print. */
    public static function letters(string $answer, string $box): string
    {
        $of = '';
        foreach (preg_split('/^(?=#{1,4} )/m', $answer) ?: [] as $part) {
            $of = str_contains($part, "```figure\n{$box}\n") ? $part : $of;
        }
        preg_match_all('/(?<![A-Za-z\\\\])[A-Z]{1,4}(?![a-z])/', self::without($of), $words);
        $letters = array_unique(str_split(implode('', $words[0]) ?: ' '));
        sort($letters);

        return trim(implode(', ', $letters));
    }

    /** "A 120 230 B 380 240 C 370 660|AB BC AC": corners (y, x) and lines, or "-" for a figure that is more than those. */
    public static function isShape(string $shape): bool
    {
        return $shape === '-' || (strlen($shape) < 400 && preg_match('/^[A-Z]\d? \d{1,4} \d{1,4}(?: [A-Z]\d? \d{1,4} \d{1,4}){2,11}\|[A-Z]\d?[A-Z]\d?(?: [A-Z]\d?[A-Z]\d?){2,39}$/D', $shape) === 1);
    }

    /** What is known of the figure in this box: false when the answer has no such figure, null when it was not read yet. */
    public static function known(string $answer, string $box): string|false|null
    {
        foreach (self::of($answer) as $figure) {
            if (implode(' ', $figure['box']) === $box) {
                return $figure['shape'] ?? null;
            }
        }

        return false;
    }

    public static function withShape(string $answer, string $box, string $shape): string
    {
        return str_replace("```figure\n{$box}\n```", "```figure\n{$box}\n{$shape}\n```", $answer);
    }

    /** The bytes of a data URL. */
    public static function bytes(string $picture): string
    {
        return (string) base64_decode(substr($picture, strpos($picture, ',') + 1), true);
    }
}
