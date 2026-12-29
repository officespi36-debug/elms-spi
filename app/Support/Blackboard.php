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
            if (preg_match('/^\*\*(?:របៀបទី|Method \d)/mu', $steps[$i - 1])) {
                $before = $head[1]; // another way begins again from the equation itself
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

    /**
     * The two ways that schools teach for a first-degree equation: the same amount on both sides, as the AI wrote it,
     * and a term moved across with its sign changed. The second is worked out here, so it is right without an AI.
     */
    public static function ways(string $part, string $x, string $lang): string
    {
        if (! preg_match('/^#{1,4} [^\n]*?\$([^$\n]+)\$/u', $part, $head) || self::line($head[1], $x) === null) {
            return $part;
        }
        $second = self::moved($head[1], $x, $lang !== 'en');
        if ($second === null || ! preg_match('/^\*\*(?:ជំហានទី|Step \d)/mu', $part, $m, PREG_OFFSET_CAPTURE)
            || ! preg_match('/^> ?\*\*(?:ចម្លើយ|Answer)/mu', $part, $end, PREG_OFFSET_CAPTURE) || $end[0][1] < $m[0][1]) {
            return $part;
        }
        // Names and other ways that the AI gave are left out: it counts them differently each time.
        $steps = substr($part, $m[0][1], $end[0][1] - $m[0][1]);
        $steps = preg_split('/^\*\*(?:របៀបទី|Method \d)/mu', $steps)[0];
        [$one, $two] = $lang === 'en' ? ['**Method 1:** Do the same on both sides', '**Method 2:** Move terms and change their signs']
            : ['**របៀបទី ១៖** ធ្វើដូចគ្នាលើអង្គទាំងពីរ', '**របៀបទី ២៖** ផ្លាស់ទីតួ ហើយប្តូរសញ្ញា'];

        return strtok($part, "\n")."\n\n{$one}\n\n".rtrim($steps, "- \n")."\n\n{$two}\n\n{$second}\n\n".substr($part, $end[0][1]);
    }

    /** The equation solved by moving terms across the = sign; null when there is nothing to move. */
    private static function moved(string $tex, string $x, bool $khmer): ?string
    {
        $sides = self::line($tex, $x);
        [$steps, $before] = [[], $tex];
        $step = function (string $what, string $why, array $lines) use (&$steps, $khmer) {
            $no = count($steps) + 1;
            $steps[] = ($khmer ? '**ជំហានទី '.strtr((string) $no, ['1' => '១', '2' => '២', '3' => '៣', '4' => '៤', '5' => '៥']).'៖** ' : "**Step {$no}:** ")
                .$what."\n*".($khmer ? 'ព្រោះ ' : 'Because ').$why."*\n".implode("\n", array_map(fn (string $line) => "\$\$\n{$line}\n\$\$", $lines));
        };

        // Every term either a number or a multiple of the unknown, brackets multiplied out.
        [$plain, $out] = [[], []];
        $bare = fn (string $term) => preg_replace('/^-\s+/', '-', ltrim($term, '+ '));
        foreach ($sides as $i => $side) {
            $plain[$i] = [];
            foreach ($side['terms'] as $term) {
                if (self::kind($term) !== null && ! str_contains($term['tex'], '(')) {
                    $plain[$i][] = [self::kind($term), $term['is'][self::kind($term)], $bare($term['tex'])];

                    continue;
                }
                $out[] = '$'.$bare($term['tex']).' = '.self::write($term['is'], $x).'$';
                foreach (abs($term['is'][1]) < 1e-9 ? [0] : (abs($term['is'][0]) < 1e-9 ? [1] : [1, 0]) as $kind) {
                    $plain[$i][] = [$kind, $term['is'][$kind], self::only($kind, $term['is'][$kind], $x)];
                }
            }
        }
        $moves = array_merge(array_filter($plain[0], fn (array $t) => $t[0] === 0 && abs($t[1]) > 1e-9), array_filter($plain[1], fn (array $t) => $t[0] === 1 && abs($t[1]) > 1e-9));
        $times = $sides[0]['is'][1] - $sides[1]['is'][1];
        $number = $sides[1]['is'][0] - $sides[0]['is'][0];
        if (! $moves || abs($times) < 1e-9) {
            return null;
        }
        $side = fn (array $terms) => $terms ? implode(' ', array_map(fn (array $t, int $n) => $n && $t[0][0] !== '-' ? '+ '.$t[0] : ($n ? '- '.ltrim(substr($t[0], 1)) : $t[0]), $terms, array_keys($terms))) : '0';
        $row = fn (array $terms) => $side(array_map(fn (array $t) => [$t[2]], $terms));
        if ($out) {
            $line = $row($plain[0]).' = '.$row($plain[1]);
            $drawn = self::compare($before, $line, $x);
            $step($khmer ? 'បំបាត់វង់ក្រចក' : 'Remove the brackets', implode($khmer ? ' និង ' : ' and ', $out), $drawn ? [$drawn[0], $drawn[1]] : [$line]);
        }

        // The unknown to the left, the numbers to the right; what crosses the = sign is yellow before and after.
        $mark = fn (array $terms, bool $all) => implode(' ', array_map(function (array $t, int $n) use ($all) {
            $signed = $t[2][0] === '-' ? '- '.ltrim(substr($t[2], 1)) : ($n ? '+ ' : '').$t[2];
            $signed = $n ? $signed : $t[2];

            return $all || ($t[3] ?? false) ? '\mk{'.$signed.'}' : $signed;
        }, $terms, array_keys($terms)));
        $crosses = fn (array $t, int $i) => $t[0] === $i && abs($t[1]) > 1e-9;
        $old = array_map(fn (array $terms, int $i) => $mark(array_map(fn (array $t) => [...$t, $crosses($t, $i)], $terms), false), $plain, [0, 1]);
        $over = fn (array $terms, int $i) => array_values(array_map(fn (array $t) => [$t[0], -$t[1], self::only($t[0], -$t[1], $x), true], array_filter($terms, fn (array $t) => $crosses($t, $i))));
        $stay = fn (array $terms, int $kind) => array_values(array_filter($terms, fn (array $t) => $t[0] === $kind && abs($t[1]) > 1e-9));
        $new = [[...$stay($plain[0], 1), ...$over($plain[1], 1)], [...$stay($plain[1], 0), ...$over($plain[0], 0)]];
        $signed = fn (float $value, int $kind) => ($value > 0 ? '+' : '').self::only($kind, $value, $x);
        $said = array_map(fn (array $t) => '$'.$signed($t[1], $t[0]).'$ '.($khmer ? 'ទៅជា' : 'becomes').' $'.$signed(-$t[1], $t[0]).'$', $moves);
        $step($khmer ? "យក \${$x}\$ ទៅឆ្វេង យកលេខទៅស្តាំ" : "Put \${$x}\$ on the left and the numbers on the right",
            ($khmer ? 'តួដែលឆ្លងសញ្ញា $=$ ត្រូវប្តូរសញ្ញា៖ ' : 'a term that crosses the $=$ sign changes its sign: ').implode($khmer ? ', ' : ', ', $said),
            [implode(' = ', $old), implode(' = ', array_map(fn (array $terms) => $terms ? $mark($terms, false) : '0', $new))]);

        if (count($new[0]) > 1 || count($new[1]) > 1) {
            $sums = [];
            foreach ([1 => $times, 0 => $number] as $kind => $value) {
                $terms = $new[1 - $kind];
                if (count($terms) > 1) {
                    $sums[] = '$'.$row($terms).' = '.self::only($kind, $value, $x).'$';
                }
            }
            $step($khmer ? 'បូកតួដូចគ្នា' : 'Add the like terms', implode($khmer ? ' និង ' : ' and ', $sums), [self::only(1, $times, $x).' = '.ExerciseCheck::number($number)]);
        }
        if (abs($times - 1) > 1e-9) {
            [$by, $all] = [ExerciseCheck::number($times), ExerciseCheck::number($number)];
            $answer = ExerciseCheck::number($number / $times);
            $whole = ! str_contains($by.$all, '\frac');
            $step($khmer ? "ចែកនឹង \${$by}\$" : "Divide by \${$by}\$",
                $khmer ? "លេខគុណ \${$by}\$ ឆ្លងទៅម្ខាង ក្លាយជាចែក" : "the factor \${$by}\$ becomes a divisor on the other side",
                $whole && $answer !== '\frac{'.$all.'}{'.$by.'}' ? ["{$x} = \\frac{{$all}}{\\mk{{$by}}}", "{$x} = {$answer}"] : ["{$x} = {$answer}"]);
        }

        return implode("\n\n", $steps);
    }

    /** One term alone: 5n, -n or 10. */
    private static function only(int $kind, float $value, string $x): string
    {
        return self::write($kind === 1 ? [0.0, $value] : [$value, 0.0], $x);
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
