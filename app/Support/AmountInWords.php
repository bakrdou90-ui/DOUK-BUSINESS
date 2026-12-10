<?php

namespace App\Support;

/**
 * Montant en toutes lettres (« Arrêté le présent document à la somme de … »).
 * Règles françaises : vingt / cent au pluriel, « et un », traits d'union (orthographe 1990).
 */
class AmountInWords
{
    private const UNITS = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix',
        'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];

    private const TENS = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    private const CURRENCIES = [
        'XOF' => ['franc CFA', 'francs CFA', null, null],
        'XAF' => ['franc CFA', 'francs CFA', null, null],
        'GNF' => ['franc guinéen', 'francs guinéens', null, null],
        'EUR' => ['euro', 'euros', 'centime', 'centimes'],
        'USD' => ['dollar', 'dollars', 'cent', 'cents'],
        'MAD' => ['dirham', 'dirhams', 'centime', 'centimes'],
    ];

    public static function money(float|int|string $amount, string $currency): string
    {
        $amount = round((float) $amount, 2);
        [$one, $many, $subOne, $subMany] = self::CURRENCIES[$currency] ?? [$currency, $currency, 'centime', 'centimes'];

        $whole = (int) floor($amount);
        $cents = $subOne === null ? 0 : (int) round(($amount - $whole) * 100);
        if ($subOne === null) {
            $whole = (int) round($amount);
        }

        $text = self::number($whole).' '.($whole > 1 ? $many : $one);
        if ($whole >= 1000000 && $whole % 1000000 === 0) {
            $text = self::number($whole).' de '.$many;
        }
        if ($cents > 0) {
            $text .= ' et '.self::number($cents).' '.($cents > 1 ? $subMany : $subOne);
        }

        return $text;
    }

    public static function number(int $n): string
    {
        if ($n < 0) {
            return 'moins '.self::number(-$n);
        }
        if ($n < 1000) {
            return self::belowThousand($n, true);
        }

        $parts = [];
        foreach ([1000000000 => ['milliard', 'milliards'], 1000000 => ['million', 'millions']] as $size => [$singular, $plural]) {
            if ($n >= $size) {
                $count = intdiv($n, $size);
                $parts[] = self::number($count).' '.($count > 1 ? $plural : $singular);
                $n %= $size;
            }
        }
        if ($n >= 1000) {
            $count = intdiv($n, 1000);
            $parts[] = $count === 1 ? 'mille' : self::belowThousand($count, false).' mille';
            $n %= 1000;
        }
        if ($n > 0) {
            $parts[] = self::belowThousand($n, true);
        }

        return implode(' ', $parts);
    }

    /** $final : le nombre termine l'expression (« quatre-vingts », « deux cents » prennent alors le pluriel). */
    private static function belowThousand(int $n, bool $final): string
    {
        $hundreds = intdiv($n, 100);
        $rest = $n % 100;
        $words = [];

        if ($hundreds > 0) {
            $words[] = $hundreds === 1 ? 'cent' : self::UNITS[$hundreds].' cent'.($rest === 0 && $final ? 's' : '');
        }
        if ($rest > 0 || $hundreds === 0) {
            $words[] = self::belowHundred($rest, $final);
        }

        return implode(' ', $words);
    }

    private static function belowHundred(int $n, bool $final): string
    {
        if ($n < 20) {
            return self::UNITS[$n];
        }

        $tens = intdiv($n, 10);
        $unit = $n % 10;

        if ($tens === 7 || $tens === 9) {
            $base = $tens === 7 ? 'soixante' : 'quatre-vingt';
            $sep = ($tens === 7 && $unit === 1) ? ' et ' : '-';

            return $base.$sep.self::UNITS[10 + $unit];
        }
        if ($tens === 8) {
            return $unit === 0 ? 'quatre-vingt'.($final ? 's' : '') : 'quatre-vingt-'.self::UNITS[$unit];
        }

        $base = self::TENS[$tens];

        return match (true) {
            $unit === 0 => $base,
            $unit === 1 => $base.' et un',
            default => $base.'-'.self::UNITS[$unit],
        };
    }
}
