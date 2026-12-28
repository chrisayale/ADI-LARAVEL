<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Makes a name as large as its place on the membership card allows, without cutting it. */
class CardText
{
    /** Widths of the capital letters of Montserrat ExtraBold, in em; .8 for the others. */
    private const WIDTHS = ['I' => .38, 'J' => .62, 'L' => .66, 'M' => 1.0, 'W' => 1.24, 'O' => .9, 'Q' => .9, 'G' => .84, 'N' => .87, 'H' => .87, 'D' => .86,
        'E' => .72, 'F' => .69, 'S' => .73, 'T' => .7, ' ' => .3, '-' => .43, "'" => .27, '’' => .27, '.' => .27, '1' => .45];

    /** @return array{size: float, lines: array<int, string>} the size in the unit of the given width and height */
    public static function fit(string $text, float $width, float $height, float $largest, int $maxLines = 4): array
    {
        $words = explode(' ', mb_strtoupper(Str::squish($text)));
        $best = ['size' => 0.0, 'lines' => []];

        for ($count = 1; $count <= min($maxLines, count($words)); $count++) {
            $lines = self::split($words, $count);
            $size = min($largest, $width / max(.1, max(array_map(self::width(...), $lines))), $height / ($count * 1.04));
            if ($size > $best['size'] + .01) {
                $best = ['size' => round($size, 2), 'lines' => $lines];
            }
        }

        return $best;
    }

    /** One or two letters for the round emblem: "Kaz Finance" gives KF. */
    public static function initials(string $name): string
    {
        $words = array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtoupper($name)), fn ($word) => $word !== '' && ! in_array($word, ['DE', 'DU', 'DES', 'LA', 'LE', 'LES', 'ET', 'D', 'L', 'OF', 'THE', 'AND'], true));

        return implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice($words, 0, 2)));
    }

    private static function width(string $line): float
    {
        return array_sum(array_map(fn ($letter) => self::WIDTHS[$letter] ?? .8, mb_str_split(Str::ascii($line))));
    }

    /** The words on this number of lines, the longest line being as short as possible. */
    private static function split(array $words, int $count): array
    {
        if ($count === 1) {
            return [implode(' ', $words)];
        }

        $best = [];
        $shortest = INF;
        for ($first = 1; $first <= count($words) - $count + 1; $first++) {
            $lines = [implode(' ', array_slice($words, 0, $first)), ...self::split(array_slice($words, $first), $count - 1)];
            $longest = max(array_map(self::width(...), $lines));
            if ($longest < $shortest) {
                [$best, $shortest] = [$lines, $longest];
            }
        }

        return $best;
    }
}
