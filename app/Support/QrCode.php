<?php

namespace App\Support;

/**
 * A small QR code for short addresses, drawn on the server so that nobody else can choose what a
 * certificate points to. Always version 4, level L, mask 0: one block of up to 78 bytes.
 */
class QrCode
{
    private const SIZE = 33;

    private const DATA = 80;

    private const CHECK = 20;

    /** @return list<list<bool>>|null dark cells by row; null when the text is too long */
    public static function cells(string $text): ?array
    {
        if (strlen($text) > 78) {
            return null;
        }
        $bits = '0100'.str_pad(decbin(strlen($text)), 8, '0', STR_PAD_LEFT);
        foreach (str_split($text) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $bits .= str_repeat('0', min(4, self::DATA * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $bytes = array_map('bindec', str_split($bits, 8));
        for ($i = 0; count($bytes) < self::DATA; $i++) {
            $bytes[] = $i % 2 ? 0x11 : 0xEC;
        }
        $bytes = [...$bytes, ...self::check($bytes)];

        $n = self::SIZE;
        $cell = array_fill(0, $n, array_fill(0, $n, null));
        // The three corner squares with their white edge, and the small square.
        foreach ([[0, 0], [0, $n - 7], [$n - 7, 0]] as [$top, $left]) {
            for ($y = -1; $y <= 7; $y++) {
                for ($x = -1; $x <= 7; $x++) {
                    if (isset($cell[$top + $y]) && array_key_exists($left + $x, $cell[$top + $y])) {
                        $ring = max(abs($y - 3), abs($x - 3));
                        $cell[$top + $y][$left + $x] = $ring !== 2 && $ring !== 4;
                    }
                }
            }
        }
        for ($y = -2; $y <= 2; $y++) {
            for ($x = -2; $x <= 2; $x++) {
                $cell[26 + $y][26 + $x] = max(abs($y), abs($x)) !== 1;
            }
        }
        for ($i = 8; $i < $n - 8; $i++) {
            $cell[6][$i] = $cell[$i][6] = $i % 2 === 0;
        }
        // Level L with mask 0, written twice.
        $format = '111011111000100';
        $first = [[8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8], [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8]];
        for ($i = 0; $i < 15; $i++) {
            $dark = $format[$i] === '1';
            $cell[$first[$i][0]][$first[$i][1]] = $dark;
            $i < 7 ? $cell[$n - 1 - $i][8] = $dark : $cell[8][$n - 15 + $i] = $dark;
        }
        $cell[$n - 8][8] = true;

        // The bytes run up and down in pairs of columns, from the right.
        $stream = implode('', array_map(fn ($byte) => str_pad(decbin($byte), 8, '0', STR_PAD_LEFT), $bytes));
        $at = 0;
        $up = true;
        for ($right = $n - 1; $right > 0; $right -= 2) {
            if ($right === 6) {
                $right--;
            }
            for ($step = 0; $step < $n; $step++) {
                $y = $up ? $n - 1 - $step : $step;
                foreach ([$right, $right - 1] as $x) {
                    if ($cell[$y][$x] === null) {
                        $cell[$y][$x] = (($stream[$at++] ?? '0') === '1') !== (($y + $x) % 2 === 0);
                    }
                }
            }
            $up = ! $up;
        }

        return $cell;
    }

    /** The dark cells as one SVG path in a 33 by 33 square; null when the text is too long. */
    public static function path(string $text): ?string
    {
        $cells = self::cells($text);
        if ($cells === null) {
            return null;
        }
        $path = '';
        foreach ($cells as $y => $row) {
            preg_match_all('/1+/', implode('', array_map('intval', $row)), $runs, PREG_OFFSET_CAPTURE);
            foreach ($runs[0] as [$run, $x]) {
                $path .= "M{$x} {$y}h".strlen($run).'v1h-'.strlen($run).'z';
            }
        }

        return $path;
    }

    /** Reed-Solomon check bytes. @param list<int> $data @return list<int> */
    private static function check(array $data): array
    {
        $times = function (int $a, int $b): int {
            $out = 0;
            for (; $b; $b >>= 1) {
                $out ^= $b & 1 ? $a : 0;
                $a = $a << 1 ^ ($a & 0x80 ? 0x11D : 0);
            }

            return $out;
        };
        $factors = [1];
        for ($i = 0, $root = 1; $i < self::CHECK; $i++, $root = $times($root, 2)) {
            $next = array_fill(0, count($factors) + 1, 0);
            foreach ($factors as $k => $value) {
                $next[$k] ^= $value;
                $next[$k + 1] ^= $times($value, $root);
            }
            $factors = $next;
        }
        $rest = [...$data, ...array_fill(0, self::CHECK, 0)];
        foreach (array_keys($data) as $i) {
            $lead = $rest[$i];
            foreach ($factors as $k => $factor) {
                $rest[$i + $k] ^= $times($factor, $lead);
            }
        }

        return array_slice($rest, -self::CHECK);
    }
}
