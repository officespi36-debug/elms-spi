<?php

namespace App\Support;

/** Formulas (LaTeX) in an answer of the AI: found, kept out of Markdown's way, and handed to the page to be drawn. */
class AiMath
{
    private const CODE = '/(```[\s\S]*?(?:```|\z)|`[^`\n]*`)/';

    // \[...\]  \(...\)  $$...$$  $...$ ; a sign followed by a digit ends no formula: "$5 or $10" is money. A \ce{...} is chemistry also where the AI forgot the signs.
    private const FORMULA = '/\\\\\[([\s\S]{1,2000}?)\\\\\]|\\\\\(([\s\S]{1,800}?)\\\\\)|\$\$([\s\S]{1,2000}?)\$\$|\$(?=\S)([^$\n\x00]{1,500}?)(?<=\S)\$(?!\d)|(\\\\ce\{(?:[^{}\n]|\{[^{}\n]*\})*\})/u';

    /** @param callable(string $tex, bool $display): string $to what stands in the place of each formula outside code */
    public static function replace(string $text, callable $to): string
    {
        $parts = preg_split(self::CODE, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $parts[$i] = preg_replace_callback(self::FORMULA, function (array $m) use ($to) {
                    if (($m[5] ?? '') !== '') {
                        return $to($m[5], false);
                    }
                    $tex = trim($m[4] ?? '');
                    if ($tex !== '') {
                        return self::isFormula($tex) ? $to($tex, false) : $m[0];
                    }
                    $display = ($m[2] ?? '') === '';

                    return $to(trim($m[1] ?: ($m[2] ?? '') ?: ($m[3] ?? '')), $display);
                }, $part) ?? $part;
            }
        }

        return implode('', $parts);
    }

    /** Names of geometry and lists of letters: [AD] // [BM], (AB) ⊥ (CD), ∠ABC, a, b, c. */
    private const NAMES = '/^[-\s\[\](){}|\/∥⊥∠△∆Δ,;:.]*(?:(?:[A-Z][\'′]?){1,4}|[a-z][\'′]?)(?:_?\d)?(?:[-\s\[\](){}|\/∥⊥∠△∆Δ,;:.]+(?:(?:[A-Z][\'′]?){1,4}|[a-z][\'′]?)(?:_?\d)?)*[-\s\[\](){}|\/∥⊥∠△∆Δ,;:.]*$/u';

    /** Between two dollar signs: a formula, a number or a short name such as x or NaCl, not a stretch of a sentence. */
    private static function isFormula(string $tex): bool
    {
        return preg_match(self::NAMES, $tex) === 1 || preg_match('/[=+^_\\\\<>×÷]|\d\s*[a-z]\b|^[-−]?\d+(?:[.,]\d+)*%?$|^[-−(\d][\d\s().,\/*−-]*$|^[-−]?[A-Za-z0-9()\/]{1,12}\'?$/u', $tex) === 1;
    }
}
