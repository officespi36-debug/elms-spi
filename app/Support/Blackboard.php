<?php

namespace App\Support;

/**
 * Marks the working of an equation as a teacher does at the board. Each new line is compared with the one before it by
 * arithmetic, and the line before is shown again with what was done to it: a bracket with what it becomes, terms that
 * are added together in one colour, what is put on both sides, and what is struck out. An AI marks some lines and
 * forgets others; this marks every line of a first-degree equation and leaves anything else as it was written.
 */
class Blackboard
{
    /** @param string $part one exercise, whose heading holds an equation in the unknown $x */
    public static function draw(string $part, string $x): string
    {
        if (! preg_match('/^#{1,4} [^\n]*?\$([^$\n]+)\$/u', $part, $head) || self::line($head[1], $x) === null) {
            return $part;
        }
        $before = $head[1];
        $steps = preg_split('/^(?=\*\*(?:ជំហានទី|Step \d))/mu', $part) ?: [$part];
        foreach ($steps as $i => $step) {
            if ($i === 0) {
                continue;
            }
            preg_match_all('/\$\$([\s\S]+?)\$\$/', $step, $found);
            $lines = array_map(fn (string $line) => trim(ExerciseCheck::unmarked($line)), $found[1]);
            if (! $lines || array_filter($lines, fn (string $line) => self::line($line, $x) === null)) {
                // A line in words or of another kind: from here on nothing is certain.
                if ($lines) {
                    return implode('', $steps);
                }

                continue;
            }
            $shown = [];
            foreach ($lines as $line) {
                if (self::bare($line) === self::bare($before)) {
                    continue; // the old line written once more
                }
                $drawn = self::compare($before, $line, $x);
                if ($drawn !== null) {
                    [$old, $new, $same] = $drawn;
                    if ($shown && $same) {
                        array_pop($shown); // it stands there already, and only gets its marks
                    }
                    $shown[] = $old;
                    $shown[] = $new;
                } else {
                    $shown[] = $line;
                }
                $before = $line;
            }
            if ($shown) {
                $first = true;
                $steps[$i] = preg_replace_callback('/\s*\$\$[\s\S]+?\$\$/', function () use (&$first, $shown) {
                    $all = $first ? "\n".implode("\n", array_map(fn (string $line) => "\$\$\n{$line}\n\$\$", $shown)) : '';
                    $first = false;

                    return $all;
                }, $step) ?? $step;
            }
        }

        return implode('', $steps);
    }

    /** @return array{string, string, bool}|null the old line with its marks, the new line, and whether only each side was worked out */
    private static function compare(string $old, string $new, string $x): ?array
    {
        [$from, $to] = [self::line($old, $x), self::line($new, $x)];
        if (self::same($from[0]['is'], $to[0]['is']) && self::same($from[1]['is'], $to[1]['is'])) {
            return self::worked($from, $to, $x);
        }
        foreach ([$to, array_reverse($to)] as $side) {
            $left = [$side[0]['is'][0] - $from[0]['is'][0], $side[0]['is'][1] - $from[0]['is'][1]];
            $right = [$side[1]['is'][0] - $from[1]['is'][0], $side[1]['is'][1] - $from[1]['is'][1]];
            if (self::same($left, $right)) {
                return [self::added($from[0], $left, $x).' = '.self::added($from[1], $left, $x), $new, false];
            }
            $by = self::ratio($from, $side);
            if ($by !== null) {
                return [self::scaled($from, $side, $by, $x), $new, false];
            }
        }

        return null;
    }

    /** Each side worked out by itself: brackets get a brace, terms of one kind get one colour, also in the new line. */
    private static function worked(array $from, array $to, string $x): ?array
    {
        [$old, $new, $marked] = [[], [], false];
        foreach ($from as $i => $side) {
            $brackets = array_filter($side['terms'], fn (array $term) => str_contains($term['tex'], '('));
            $many = [];
            foreach ([0, 1] as $kind) {
                $terms = array_filter($side['terms'], fn (array $term) => self::kind($term) === $kind);
                $many[$kind] = ! $brackets && count($terms) > 1 && count(array_filter($to[$i]['terms'], fn (array $term) => self::kind($term) === $kind)) < count($terms);
            }
            $paint = fn (array $term) => ($many[self::kind($term) ?? 2] ?? false) ? '\\'.['mk', 'mb'][self::kind($term)].'{'.$term['tex'].'}' : $term['tex'];
            $there = self::bare(implode('', array_column($to[$i]['terms'], 'tex')));
            $becomes = function (array $is) use ($there, $x) {
                $text = self::write($is, $x);
                $turned = self::write([$is[0], 0.0], $x).($is[1] < 0 ? ' - ' : ' + ').ltrim(self::write([0.0, $is[1]], $x), '-');

                // The number first, when the new line has it so.
                return abs($is[0]) > 1e-9 && abs($is[1]) > 1e-9 && ! str_contains($there, self::bare($text)) && str_contains($there, self::bare($turned)) ? $turned : $text;
            };
            $old[] = implode(' ', array_map(fn (array $term) => str_contains($term['tex'], '(') ? '\underbrace{'.$term['tex'].'}_{'.$becomes($term['is']).'}' : $paint($term), $side['terms']));
            $new[] = implode(' ', array_map($paint, $to[$i]['terms']));
            $marked = $marked || $brackets || $many[0] || $many[1];
        }

        return $marked ? [implode(' = ', $old), implode(' = ', $new), true] : null;
    }

    /** One side with the same amount put on it; a term that this makes nothing of is struck out with it. */
    private static function added(array $side, array $what, string $x): string
    {
        $terms = array_column($side['terms'], 'tex');
        foreach ([1, 0] as $kind) {
            if (abs($what[$kind]) < 1e-9) {
                continue;
            }
            $put = self::write($kind === 1 ? [0.0, $what[1]] : [$what[0], 0.0], $x);
            $put = $put[0] === '-' ? '- '.substr($put, 1) : '+ '.$put;
            foreach ($side['terms'] as $i => $term) {
                if (self::kind($term) === $kind && abs($term['is'][$kind] + $what[$kind]) < 1e-9) {
                    $terms[$i] = '\;\cancel{'.$term['tex'].'}\;\cancel{'.$put.'}'; // side by side: they make nothing

                    continue 2;
                }
            }
            $terms[] = '\mk{'.$put.'}';
        }

        return implode(' ', $terms);
    }

    /** Both sides divided or multiplied by the same number. */
    private static function scaled(array $from, array $to, float $by, string $x): string
    {
        $alone = null;
        foreach ($from as $i => $side) {
            // 7n = 14 becomes n = 2: divided by the number before the unknown.
            if (count($side['terms']) === 1 && abs($side['is'][0]) < 1e-9 && abs($to[$i]['is'][1] - 1) < 1e-9) {
                $alone = $i;
            }
        }
        $sides = array_map(fn (array $side) => implode(' ', array_column($side['terms'], 'tex')), $from);
        if ($alone !== null && ! str_contains($sides[$alone], '\frac') || abs($by) < 1) {
            $number = ExerciseCheck::number(1 / $by);

            return implode(' = ', array_map(fn (string $side, int $i) => $i === $alone && str_starts_with($side, $number)
                ? '\frac{\cancel{'.$number.'}'.substr($side, strlen($number)).'}{\cancel{'.$number.'}}'
                : '\frac{'.$side.'}{\mk{'.$number.'}}', $sides, [0, 1]));
        }
        $number = ExerciseCheck::number($by);
        $number = $by < 0 ? "({$number})" : $number;

        return implode(' = ', array_map(fn (string $side, array $of) => '\mk{'.$number.' \times} '.(count($of['terms']) > 1 || $side[0] === '-' ? '\left('.$side.'\right)' : $side), $sides, $from));
    }

    /** The number both sides were multiplied by, or null. */
    private static function ratio(array $from, array $to): ?float
    {
        $by = null;
        foreach ([0, 1] as $i) {
            foreach ([0, 1] as $kind) {
                [$a, $b] = [$from[$i]['is'][$kind], $to[$i]['is'][$kind]];
                if (abs($a) < 1e-9 && abs($b) < 1e-9) {
                    continue;
                }
                if (abs($a) < 1e-9 || abs($b) < 1e-9 || ($by !== null && abs($b / $a - $by) > 1e-9)) {
                    return null;
                }
                $by = $b / $a;
            }
        }

        return $by;
    }

    /**
     * A line as its two sides: the terms of each, and what each comes to as [number, times the unknown].
     *
     * @return list<array{terms: list<array{tex: string, is: array{float, float}}>, is: array{float, float}}>|null
     */
    private static function line(string $tex, string $x): ?array
    {
        $sides = explode('=', $tex);
        if (count($sides) !== 2) {
            return null;
        }
        foreach ($sides as $i => $side) {
            $is = self::linear($side, $x);
            $terms = $is === null ? [] : array_map(fn (string $term) => ['tex' => $term, 'is' => self::linear($term, $x)], self::terms($side));
            if (! $terms || in_array(null, array_column($terms, 'is'), true) || count(array_filter(array_column($terms, 'is'))) !== count($terms)) {
                return null;
            }
            $sides[$i] = ['terms' => $terms, 'is' => $is];
        }

        return $sides;
    }

    /** @return list<string> the terms of a side, each with its sign */
    private static function terms(string $side): array
    {
        [$terms, $term, $depth] = [[], '', 0];
        foreach (mb_str_split(trim(strtr($side, ['−' => '-']))) as $sign) {
            $depth += in_array($sign, ['(', '{', '['], true) ? 1 : (in_array($sign, [')', '}', ']'], true) ? -1 : 0);
            // After "\times" or "/" a sign belongs to the number behind it.
            if ($depth === 0 && in_array($sign, ['+', '-'], true) && trim($term, " +-") !== '' && ! preg_match('/(?:\\\\(?:times|cdot|div|left)|[*\/×÷·^])\s*$/u', $term)) {
                $terms[] = trim($term);
                $term = '';
            }
            $term .= $sign;
        }
        $terms[] = trim($term);

        return array_values(array_filter($terms, fn (string $term) => $term !== ''));
    }

    /** @return array{float, float}|null a formula as [number, times the unknown], when it is of the first degree */
    private static function linear(string $tex, string $x): ?array
    {
        $at = array_map(fn (float $value) => ExerciseCheck::value($tex, [$x => $value]), [0.0, 1.0, 3.0]);
        if (in_array(null, $at, true) || abs($at[2] - 3 * $at[1] + 2 * $at[0]) > 1e-7 * max(1, abs($at[2]))) {
            return null;
        }

        return [$at[0], $at[1] - $at[0]];
    }

    /** 0 for a number, 1 for a multiple of the unknown, null for both together. */
    private static function kind(array $term): ?int
    {
        return abs($term['is'][1]) < 1e-9 ? 0 : (abs($term['is'][0]) < 1e-9 ? 1 : null);
    }

    /** [10, 5] as 5n + 10. */
    private static function write(array $is, string $x): string
    {
        $times = abs($is[1]) < 1e-9 ? '' : ExerciseCheck::number($is[1]);
        $text = $times === '' ? '' : (['1' => '', '-1' => '-'][$times] ?? $times).$x;
        $number = abs($is[0]) < 1e-9 && $text !== '' ? '' : ExerciseCheck::number($is[0]);

        return $text === '' || $number === '' ? $text.$number : $text.' '.($number[0] === '-' ? '- '.substr($number, 1) : '+ '.$number);
    }

    private static function same(array $a, array $b): bool
    {
        return abs($a[0] - $b[0]) < 1e-9 && abs($a[1] - $b[1]) < 1e-9;
    }

    private static function bare(string $tex): string
    {
        return preg_replace('/\s+|\\\\left|\\\\right/', '', $tex) ?? $tex;
    }
}
