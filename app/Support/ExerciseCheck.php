<?php

namespace App\Support;

/**
 * Works out the AI's exercises again, by arithmetic and without an AI: the answer to an equation is put back into it,
 * and so is every line of the working. What cannot be read for certain is left alone, never called wrong.
 */
class ExerciseCheck
{
    private const CHECK = '/\n+(?:> ?)?(?:\*\*)?(?:ផ្ទៀងផ្ទាត់|Check)\s*(?:[៖:]|\*\*)[\s\S]*$/u';

    /**
     * @return array{text: string, right: int, wrong: array<int, string>, parts: list<string>} the answer with the check written under each equation
     *                                                             that holds, and the exercises whose result does not
     */
    public static function run(string $text, string $lang = 'km'): array
    {
        $parts = preg_split('/^(?=#{1,4} )/m', $text) ?: [$text];
        $right = 0;
        $wrong = [];
        foreach ($parts as $i => $part) {
            $found = self::section($part, $lang);
            if ($found === null) {
                continue;
            }
            if ($found === false) {
                $wrong[$i] = $part;

                continue;
            }
            $right++;
            $part = preg_replace(self::CHECK, '', rtrim($part)) ?? $part;
            $x = self::letters(explode('$', $part)[1])[0];
            $parts[$i] = Blackboard::ways(Blackboard::draw(rtrim($part, "- \n"), $x), $x, $lang)."\n\n".$found."\n\n";
        }

        // The opening line may not say that there is only one way when the exercises below have two.
        if (! str_starts_with($parts[0], '#') && preg_match('/^\*\*(?:របៀបទី ២|Method 2)/mu', implode('', $parts))) {
            $said = preg_split('/(?<=។|៖)|(?<=[.!?:])(?=\s)/u', rtrim($parts[0])) ?: [];
            $kept = trim(implode('', array_filter($said, fn (string $line) => ! preg_match('/(?:មួយ|1|១)\s*(?:របៀប|វិធី)|(?:របៀប|វិធី)\S*(?:មួយ|\s*1\b)|\b(?:only )?one (?:way|method)/u', $line))));
            $parts[0] = $kept === '' ? '' : $kept."\n\n";
        }

        return ['text' => trim(implode('', $parts)), 'right' => $right, 'wrong' => $wrong, 'parts' => $parts];
    }

    /** With more than one way of doing an exercise, its answer and check stand once, after the last way. */
    public static function oneAnswer(string $text): string
    {
        $parts = preg_split('/^(?=#{1,4} )/m', $text) ?: [$text];
        foreach ($parts as $i => $part) {
            $last = preg_match_all('/^\*\*(?:របៀបទី|Method \d)/mu', $part, $ways, PREG_OFFSET_CAPTURE) > 1 ? end($ways[0])[1] : null;
            $line = fn (string $words) => '/^(?:> ?)?\*\*(?:'.$words.')[^\n]*\n?/mu';
            if ($last === null || ! preg_match($line('ចម្លើយ|Answer'), $part, $first, PREG_OFFSET_CAPTURE) || $first[0][1] > $last) {
                continue;
            }
            $end = '';
            foreach (['ចម្លើយ|Answer', 'ផ្ទៀងផ្ទាត់|Check'] as $words) {
                preg_match_all($line($words), $part, $found);
                $end .= $found[0] ? "\n\n".trim(end($found[0])) : '';
                $part = preg_replace($line($words), '', $part) ?? $part;
            }
            $parts[$i] = rtrim($part, "- \n").$end."\n\n";
        }

        return trim(implode('', $parts));
    }

    /** An exercise that does not hold, with a plain warning in the place of its check: a wrong result, or only a wrong line. */
    public static function warn(string $part, string $lang): string
    {
        $result = self::section($part, $lang, false);
        $part = rtrim(preg_replace(self::CHECK, '', rtrim($part)) ?? $part)."\n\n";
        if (is_string($result)) {
            return $part.$result."\n".($lang === 'en'
                ? 'But one line of the steps above is not right: read them with care, or ask again.'
                : 'ប៉ុន្តែមានបន្ទាត់មួយក្នុងជំហានខាងលើមិនត្រឹមត្រូវ៖ សូមអានដោយប្រយ័ត្ន ឬសួរម្តងទៀត។')."\n\n";
        }

        return $part.($lang === 'en'
            ? '**Check:** E-LMS worked this out again and it does not hold. Do not rely on this answer: ask again, or ask your teacher.'
            : '**ផ្ទៀងផ្ទាត់៖** E-LMS បានគណនាឡើងវិញ ហើយឃើញថាមិនត្រូវ។ សូមកុំយកចម្លើយនេះទៅប្រើ សូមសួរម្តងទៀត ឬសួរគ្រូរបស់អ្នក។')."\n\n";
    }

    /** The check line for one exercise, false when the working or the result is wrong, null when it is no plain equation. */
    private static function section(string $part, string $lang, bool $lines = true): string|false|null
    {
        if (! preg_match('/^#{1,4} [^\n]*?\$([^$\n]+)\$[^$\n]*$/mu', $part, $head)) {
            return null;
        }
        $sides = explode('=', $head[1]);
        $letters = self::letters($head[1]);
        if (count($sides) !== 2 || count($letters) !== 1) {
            return null;
        }
        $x = $letters[0];
        if (! preg_match('/^> ?\*\*(?:ចម្លើយ|Answer)[^\n]*/mu', $part, $line)) {
            return null;
        }
        $roots = [];
        preg_match_all('/\$([^$\n]+)\$/', $line[0], $formulas);
        foreach (preg_split('/\\\\text\{[^{}]*\}|\\\\quad|;|,\s+/u', implode(' ; ', $formulas[1])) ?: [] as $formula) {
            if (trim($formula) === '') {
                continue;
            }
            if (! preg_match('/^\s*'.$x.'(?:_\{?\d\}?)?\s*=\s*(.+)$/u', $formula, $m)) {
                return null;
            }
            // "7/3 ≈ 2.33": the exact value stands first.
            $tex = trim((string) preg_split('/=|\\\\approx|≈/u', $m[1])[0]);
            $value = self::value($tex);
            if ($value === null) {
                return null;
            }
            $roots[] = [$tex, $value];
        }
        if (! $roots) {
            return null;
        }

        $checks = [];
        foreach ($roots as [$tex, $value]) {
            $left = self::value($sides[0], [$x => $value]);
            $other = self::value($sides[1], [$x => $value]);
            if ($left === null || $other === null) {
                return null;
            }
            if (! self::same($left, $other)) {
                return self::same($left, $other, 0.02) && str_contains($tex, '.') ? null : false; // a rounded result
            }
            $checks[] = self::line($x, $tex, $sides, $left, $lang);
        }
        // With one answer, every line of the working must hold for it as well.
        if ($lines && count($roots) === 1) {
            preg_match_all('/\$\$([\s\S]+?)\$\$/', $part, $steps);
            foreach ($steps[1] as $i => $step) {
                $steps[1][$i] = self::unmarked($step, $braces);
                foreach ($braces as [$whole, $becomes]) {
                    $steps[1][] = $whole.' = '.$becomes; // what stands under a brace is what the part becomes
                }
            }
            // Words inside a line, such as "or", part it into formulas of their own.
            foreach (preg_split('/\\\\text\{[^{}]*\}|\\\\q?quad/u', implode(' \text{;} ', $steps[1])) ?: [] as $step) {
                if (preg_match('/\\\\approx|≈/u', $step)) {
                    continue;
                }
                $values = array_map(fn (string $side) => self::value($side, [$x => $roots[0][1]]), explode('=', $step));
                if (count($values) < 2 || in_array(null, $values, true)) {
                    continue;
                }
                foreach ($values as $value) {
                    if (! self::same($values[0], $value)) {
                        return self::same($values[0], $value, 0.02) && str_contains($step, '.') ? null : false;
                    }
                }
            }
        }

        return ($lang === 'en' ? '**Check:** ' : '**ផ្ទៀងផ្ទាត់៖** ').implode("\n", $checks);
    }

    /** @param list<string> $sides */
    private static function line(string $x, string $tex, array $sides, float $value, string $lang): string
    {
        $put = fn (string $side) => trim(preg_replace_callback('/\\\\[a-zA-Z]+|(\d\s*)?'.$x.'/u', fn (array $m) => $m[0][0] === '\\' ? $m[0] : trim($m[1] ?? '').(preg_match('/^\d+$/', $tex) && trim($m[1] ?? '') === '' ? $tex : "({$tex})"), $side));
        $show = function (string $side) use ($put, $value) {
            $side = $put($side);
            $number = self::number($value);

            return '$'.$side.(preg_replace('/\s+/', '', $side) === $number ? '' : ' '.(str_contains($number, '.') && ! self::same((float) $number, $value, 1e-12) ? '\approx' : '=').' '.$number).'$';
        };

        return $lang === 'en'
            ? "with \${$x} = {$tex}\$ the left side is {$show($sides[0])} and the right side is {$show($sides[1])}. Both sides are equal, so the answer is right."
            : "ជំនួស \${$x} = {$tex}\$៖ ខាងឆ្វេង {$show($sides[0])} ខាងស្តាំ {$show($sides[1])} ស្មើគ្នា ដូច្នេះត្រឹមត្រូវ។";
    }

    /** A value as a student writes it: 5, -0.25 or \frac{31}{3}. */
    public static function number(float $value): string
    {
        if (abs($value) < 1e-9) {
            return '0';
        }
        $short = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        if (abs((float) $short - $value) < 1e-9) {
            return $short;
        }
        for ($below = 2; $below <= 999; $below++) {
            $above = round($value * $below);
            if (abs($above / $below - $value) < 1e-9) {
                return ($above < 0 ? '-' : '').'\frac{'.abs((int) $above).'}{'.$below.'}';
            }
        }

        return $short;
    }

    private static function same(float $a, float $b, float $most = 1e-7): bool
    {
        return abs($a - $b) <= $most * max(1.0, abs($a), abs($b));
    }

    /**
     * A line without the teacher's marks: coloured and struck terms stay what they are.
     *
     * @param list<array{string, string}>|null $braces each part with a brace, and what is written at the brace
     */
    public static function unmarked(string $tex, ?array &$braces = null): string
    {
        $braces = [];
        $group = '\{((?:[^{}]|\{(?:[^{}]|\{[^{}]*\})*\})*)\}';
        for ($i = 0; $i < 6 && preg_match('/\\\\(?:m[kb]|b?cancel|xcancel|underbrace|overbrace)\b/', $tex); $i++) {
            $tex = preg_replace('/\\\\(?:m[kb]|b?cancel|xcancel)\s*'.$group.'/u', '$1', $tex) ?? $tex;
            $tex = preg_replace_callback('/\\\\(?:under|over)brace\s*'.$group.'(?:\s*[_^]\s*'.$group.')?/u', function (array $m) use (&$braces) {
                if (isset($m[2])) {
                    $braces[] = [$m[1], ltrim($m[2], ' =')];
                }

                return $m[1];
            }, $tex) ?? $tex;
        }

        return $tex;
    }

    /** @return list<string> the unknowns of a formula */
    private static function letters(string $tex): array
    {
        preg_match_all('/[a-zA-Z]/', preg_replace('/\\\\[a-zA-Z]+/', ' ', $tex) ?? '', $m);

        return array_values(array_unique($m[0]));
    }

    /**
     * The number a formula stands for, or null when anything in it is not plain arithmetic.
     *
     * @param array<string, float> $letters
     */
    public static function value(string $tex, array $letters = []): ?float
    {
        $tex = strtr($tex, ['\left' => '', '\right' => '', '\dfrac' => '\frac', '\tfrac' => '\frac', '\times' => '*', '\cdot' => '*', '\div' => '/', '×' => '*', '·' => '*', '÷' => '/', '−' => '-', '\,' => ' ', '\;' => ' ', '\ ' => ' ', '\%' => '%', '²' => '^2', '³' => '^3', '[' => '(', ']' => ')']);
        // 0,05 is a decimal here; 1,000 could be either, so it is not guessed.
        if (preg_match('/\d,\d{3}(?!\d)/', $tex)) {
            return null;
        }
        $tex = preg_replace('/(\d),(\d)/', '$1.$2', $tex) ?? '';
        $count = preg_match_all('/\\\\frac|\\\\sqrt|\d+(?:\.\d+)?|[a-zA-Z]|[-+*\/^(){}%]|\S/u', $tex, $m);
        if (! $count || $count > 300) {
            return null;
        }
        $at = 0;
        $value = self::sum($m[0], $at, $letters);

        return $at === $count && $value !== null && is_finite($value) ? $value : null;
    }

    private static function sum(array $t, int &$at, array $letters): ?float
    {
        $value = self::product($t, $at, $letters);
        while ($value !== null && in_array($t[$at] ?? '', ['+', '-'], true)) {
            $minus = $t[$at++] === '-';
            $next = self::product($t, $at, $letters);
            $value = $next === null ? null : ($minus ? $value - $next : $value + $next);
        }

        return $value;
    }

    private static function product(array $t, int &$at, array $letters): ?float
    {
        $value = self::signed($t, $at, $letters);
        while ($value !== null && isset($t[$at])) {
            $sign = $t[$at];
            if ($sign === '*' || $sign === '/') {
                $at++;
                $next = self::signed($t, $at, $letters);
            } elseif (preg_match('/^(?:[a-zA-Z(]|\\\\frac|\\\\sqrt)$/', $sign)) {
                $next = self::power($t, $at, $letters); // 5n, 2(x + 1)
            } else {
                break;
            }
            $value = $next === null || ($sign === '/' && $next == 0.0) ? null : ($sign === '/' ? $value / $next : $value * $next);
        }

        return $value;
    }

    private static function signed(array $t, int &$at, array $letters): ?float
    {
        if (in_array($t[$at] ?? '', ['-', '+'], true)) {
            $minus = $t[$at++] === '-';
            $value = self::signed($t, $at, $letters);

            return $value === null ? null : ($minus ? -$value : $value);
        }

        return self::power($t, $at, $letters);
    }

    private static function power(array $t, int &$at, array $letters): ?float
    {
        $value = self::one($t, $at, $letters);
        if ($value !== null && ($t[$at] ?? '') === '%') {
            $at++;
            $value /= 100;
        }
        if ($value !== null && ($t[$at] ?? '') === '^') {
            $at++;
            // x^23 is x²·3 in LaTeX: only a group may have more than one figure.
            if (preg_match('/^\d\d|\./', $t[$at] ?? '')) {
                return null;
            }
            $to = self::one($t, $at, $letters);
            $value = $to === null ? null : (float) ($value ** $to);

            return $value === null || is_nan($value) ? null : $value;
        }

        return $value;
    }

    private static function one(array $t, int &$at, array $letters): ?float
    {
        $sign = $t[$at++] ?? '';
        if (is_numeric($sign)) {
            // 2 \frac{1}{2} may be a mixed number or a product.
            return ($t[$at] ?? '') === '\frac' ? null : (float) $sign;
        }
        if ($sign === '(' || $sign === '{') {
            $value = self::sum($t, $at, $letters);

            return ($t[$at++] ?? '') === ($sign === '(' ? ')' : '}') ? $value : null;
        }
        if ($sign === '\frac') {
            $above = ($t[$at] ?? '') === '{' ? self::one($t, $at, $letters) : null;
            $below = $above !== null && ($t[$at] ?? '') === '{' ? self::one($t, $at, $letters) : null;

            return $below === null || $below == 0.0 ? null : $above / $below;
        }
        if ($sign === '\sqrt') {
            $value = ($t[$at] ?? '') === '{' ? self::one($t, $at, $letters) : null;

            return $value === null || $value < 0 ? null : sqrt($value);
        }

        return $letters[$sign] ?? null;
    }
}
