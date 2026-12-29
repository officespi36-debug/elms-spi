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
     * The two ways that schools teach for a first-degree equation: a term moved across with its sign changed, which is
     * worked out here and so is right without an AI, and the same amount on both sides, as the AI wrote it.
     */
    public static function ways(string $part, string $x, string $lang): string
    {
        if (! preg_match('/^#{1,4} [^\n]*?\$([^$\n]+)\$/u', $part, $head) || self::line($head[1], $x) === null) {
            return $part;
        }
        $first = self::moved($head[1], $x, $lang !== 'en');
        if ($first === null || ! preg_match('/^\*\*(?:ជំហានទី|Step \d)/mu', $part, $m, PREG_OFFSET_CAPTURE)
            || ! preg_match('/^> ?\*\*(?:ចម្លើយ|Answer)/mu', $part, $end, PREG_OFFSET_CAPTURE) || $end[0][1] < $m[0][1]) {
            return $part;
        }
        // Names and other ways that the AI gave are left out: it counts them differently each time.
        $steps = substr($part, $m[0][1], $end[0][1] - $m[0][1]);
        $steps = preg_split('/^\*\*(?:របៀបទី|Method \d)/mu', $steps)[0];
        [$one, $two] = $lang === 'en' ? ['**Method 1:** Move terms across', '**Method 2:** Do the same on both sides']
            : ['**របៀបទី ១៖** ប្តូរផ្លាស់តួ', '**របៀបទី ២៖** ធ្វើដូចគ្នាលើអង្គទាំងពីរ'];

        return strtok($part, "\n")."\n\n{$one}\n\n{$first}\n\n{$two}\n\n".rtrim($steps, "- \n")."\n\n".substr($part, $end[0][1]);
    }

    /** The equation solved by moving terms across the = sign, one small thing in each step; null when nothing has to move. */
    private static function moved(string $tex, string $x, bool $khmer): ?string
    {
        $sides = self::line($tex, $x);
        // The unknown goes to the side where more of it stands, so that no minus stays before it.
        $home = $sides[0]['is'][1] >= $sides[1]['is'][1] ? 0 : 1;
        $times = $sides[$home]['is'][1] - $sides[1 - $home]['is'][1];
        $number = $sides[1 - $home]['is'][0] - $sides[$home]['is'][0];
        if (abs($times) < 1e-9 || (abs($sides[$home]['is'][0]) < 1e-9 && abs($sides[1 - $home]['is'][1]) < 1e-9)) {
            return null;
        }
        $say = fn (string $km, string $en) => $khmer ? $km : $en;
        $bare = fn (string $term) => preg_replace('/^-\s+/', '-', ltrim($term, '+ '));
        $row = fn (array $terms) => implode(' ', array_map(fn (string $t, int $n) => $n === 0 ? $t : ($t[0] === '-' ? '- '.substr($t, 1) : '+ '.$t), $terms, array_keys($terms))) ?: '0';
        $sum = fn (array $terms) => $row(array_column($terms, 2));
        [$steps, $names, $before] = [[], [], $tex];
        $step = function (string $name, string $what, array $why, array $lines) use (&$steps, &$names, $khmer) {
            $no = (string) (count($steps) + 1);
            $names[] = $name;
            $steps[] = ($khmer ? '**ជំហានទី '.strtr($no, ['1' => '១', '2' => '២', '3' => '៣', '4' => '៤', '5' => '៥']).'៖** ' : "**Step {$no}:** ")
                .$what."\n*".implode("\n", $why)."*\n".implode("\n", array_map(fn (string $line) => "\$\$\n{$line}\n\$\$", $lines));
        };
        $next = function (string $line) use (&$before, $x) {
            $drawn = self::compare($before, $line, $x);
            $before = $line;

            return $drawn ? [$drawn[0], $drawn[1]] : [$line];
        };

        // 1. Every bracket multiplied out: each term is then a number or a multiple of the unknown.
        [$plain, $why] = [[], []];
        foreach ($sides as $i => $side) {
            $plain[$i] = [];
            foreach ($side['terms'] as $term) {
                if (self::kind($term) !== null && ! str_contains($term['tex'], '(')) {
                    $plain[$i][] = [self::kind($term), $term['is'][self::kind($term)], $bare($term['tex'])];

                    continue;
                }
                $whole = $bare($term['tex']);
                $becomes = self::write($term['is'], $x);
                $kinds = [1, 0];
                if (preg_match('/^(-?[\d.]*)\s*\(([^()]+)\)$/', $whole, $m)) {
                    $inner = array_map(fn (string $t) => ['tex' => $bare($t), 'is' => self::linear($t, $x)], self::terms($m[2]));
                    $kinds = array_values(array_unique(array_filter(array_map(self::kind(...), $inner), fn (?int $kind) => $kind !== null)));
                    $becomes = $row(array_map(fn (int $kind) => self::only($kind, $term['is'][$kind], $x), array_filter($kinds, fn (int $kind) => abs($term['is'][$kind]) > 1e-9)));
                    if ($m[1] === '-') {
                        $why[] = $say('សញ្ញាដកមុខវង់ក្រចក ប្តូរសញ្ញាតួខាងក្នុងទាំងអស់៖', 'the minus before the bracket changes every sign inside:')." \${$whole} = {$becomes}\$";
                    } elseif ($m[1] !== '') {
                        $products = array_map(fn (array $t) => '$'.$m[1].' \times '.($t['tex'][0] === '-' ? "({$t['tex']})" : $t['tex']).' = '.self::write([(float) $m[1] * $t['is'][0], (float) $m[1] * $t['is'][1]], $x).'$', $inner);
                        $why[] = $say("យក \${$m[1]}\$ គុណតួនីមួយៗក្នុងវង់ក្រចក៖ ", "multiply each term inside by \${$m[1]}\$: ").implode($say(' និង ', ' and '), $products);
                    }
                } else {
                    $why[] = "\${$whole} = {$becomes}\$";
                }
                foreach ($kinds ?: [0] as $kind) {
                    if (abs($term['is'][$kind]) > 1e-9) {
                        $plain[$i][] = [$kind, $term['is'][$kind], self::only($kind, $term['is'][$kind], $x)];
                    }
                }
            }
        }
        $line = $sum($plain[0]).' = '.$sum($plain[1]);
        if (self::bare($line) !== self::bare($before) && str_contains($before, '(')) {
            $step($say('ពន្លាតវង់ក្រចក', 'open the brackets'), $say('ពន្លាតវង់ក្រចក', 'Open the brackets'), $why ?: [$say('ដោះវង់ក្រចកចេញ តម្លៃនៅដដែល', 'the brackets go, the value stays')], $next($line));
        }

        // 2. Like terms added on each side, before anything is moved.
        $add = function (array $terms, ?array &$why) use ($sum, $x) {
            $all = [];
            foreach (array_values(array_unique(array_column($terms, 0))) as $kind) {
                $of = array_values(array_filter($terms, fn (array $t) => $t[0] === $kind));
                $value = array_sum(array_column($of, 1));
                if (count($of) > 1) {
                    $why[] = '$'.$sum($of).' = '.self::only($kind, $value, $x).'$';
                }
                if (abs($value) > 1e-9) {
                    $all[] = [$kind, $value, count($of) > 1 ? self::only($kind, $value, $x) : $of[0][2]];
                }
            }

            return $all;
        };
        $why = [];
        $plain = [$add($plain[0], $why), $add($plain[1], $why)];
        $line = $sum($plain[0]).' = '.$sum($plain[1]);
        if ($why) {
            $step($say('រួមតួដូច', 'add like terms'), $say('រួមតួដូចនៅអង្គនីមួយៗ', 'Add the like terms on each side'), $why, $next($line));
        }

        // 3. What stands on the wrong side crosses the = sign and changes its sign: one colour before, after and in the reason.
        $stranger = fn (array $t, int $i) => $t[0] === ($i === $home ? 0 : 1);
        $paint = fn (array $terms) => implode(' ', array_map(function (array $t, int $n) {
            $text = $n === 0 ? $t[2] : ($t[2][0] === '-' ? '- '.substr($t[2], 1) : '+ '.$t[2]);

            return ($t[3] ?? false) ? ($t[0] === 1 ? '\mb{' : '\mk{').$text.'}' : $text;
        }, $terms, array_keys($terms))) ?: '0';
        $signed = fn (float $value, int $kind) => ($kind === 1 ? '\mb{' : '\mk{').($value > 0 ? '+' : '').self::only($kind, $value, $x).'}';
        [$old, $new, $why] = [[], [[], []], []];
        foreach ($plain as $i => $terms) {
            $old[$i] = $paint(array_map(fn (array $t) => [...$t, $stranger($t, $i)], $terms));
            $new[$i] = array_merge(array_values(array_filter($terms, fn (array $t) => ! $stranger($t, $i))), $new[$i]);
            foreach (array_filter($terms, fn (array $t) => $stranger($t, $i)) as $t) {
                $new[1 - $i][] = [$t[0], -$t[1], self::only($t[0], -$t[1], $x), true];
                $why[] = '$'.$signed($t[1], $t[0]).'$ '.$say('ឆ្លងទៅ'.($i ? 'ឆ្វេង' : 'ស្តាំ').' ក្លាយជា', 'crosses to the '.($i ? 'left' : 'right').' and becomes').' $'.$signed(-$t[1], $t[0]).'$';
            }
        }
        $to = $home === 0 ? [$say('ឆ្វេង', 'left'), $say('ស្តាំ', 'right')] : [$say('ស្តាំ', 'right'), $say('ឆ្វេង', 'left')];
        $step($say('ប្តូរផ្លាស់តួ', 'move terms'), $say("ប្តូរផ្លាស់តួ៖ \${$x}\$ នៅ{$to[0]} លេខនៅ{$to[1]}", "Move terms: \${$x}\$ on the {$to[0]}, numbers on the {$to[1]}"), $why, [implode(' = ', $old), $paint($new[0]).' = '.$paint($new[1])]);

        // 4. Like terms again, then the factor of the unknown.
        $before = $sum($new[0]).' = '.$sum($new[1]);
        $why = [];
        $ends = [$add($new[0], $why), $add($new[1], $why)];
        if ($why) {
            $drawn = $next($sum($ends[0]).' = '.$sum($ends[1]));
            $step($say('រួមតួដូច', 'add like terms'), $say('រួមតួដូច', 'Add the like terms'), $why, [end($drawn)]);
        }
        $back = abs($times) < 1 ? 1 / $times : 0.0;
        if ($back && abs($back - round($back)) < 1e-9 && preg_match('/\\\\frac|\//', $sum($ends[$home]))) {
            // x/2 = 3: nobody divides by a half.
            [$by, $all, $answer] = [ExerciseCheck::number($back), ExerciseCheck::number($number), ExerciseCheck::number($number * $back)];
            $step($say('គុណ', 'multiply'), $say("គុណនឹង \${$by}\$ ដើម្បីបាន \${$x}\$", "Multiply by \${$by}\$ to get \${$x}\$"),
                [$say("\${$x}\$ ចែកនឹង \${$by}\$ ដូច្នេះ \${$by}\$ ឆ្លងទៅម្ខាង ក្លាយជាគុណ៖", "\${$x}\$ is divided by \${$by}\$, so it multiplies on the other side:")." \${$all} \\times {$by} = {$answer}\$"], ["{$x} = {$all} \\times \\mk{{$by}}", "{$x} = {$answer}"]);
        } elseif (abs($times - 1) > 1e-9) {
            [$by, $all, $answer] = [ExerciseCheck::number($times), ExerciseCheck::number($number), ExerciseCheck::number($number / $times)];
            $shown = str_contains($by.$all, '\frac') || $answer === '\frac{'.$all.'}{'.$by.'}' ? [] : ["{$x} = \\frac{{$all}}{\\mk{{$by}}}"];
            $step($say('ចែក', 'divide'), $say("ចែកនឹង \${$by}\$ ដើម្បីបាន \${$x}\$", "Divide by \${$by}\$ to get \${$x}\$"),
                [$say("\${$by}\$ គុណជាមួយ \${$x}\$ ឆ្លងទៅម្ខាង ក្លាយជាចែក៖", "\${$by}\$ multiplies \${$x}\$, so it divides on the other side:")." \${$all} \\div {$by} = {$answer}\$"], [...$shown, "{$x} = {$answer}"]);
        } elseif ($home === 1) {
            $steps[count($steps) - 1] .= "\n\$\$\n{$x} = ".ExerciseCheck::number($number)."\n\$\$";
        }

        return '*'.$say('លំដាប់៖ ', 'In order: ').implode(' → ', $names)."*\n\n".implode("\n\n", $steps);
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
