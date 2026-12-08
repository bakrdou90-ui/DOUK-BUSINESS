<?php

namespace App\Support;

/**
 * Formatage des nombres à la française : 1 234 567,89
 */
class Format
{
    public static function number(float|int|string|null $value, int $decimals = 0): string
    {
        return number_format((float) $value, $decimals, ',', ' ');
    }

    public static function quantity(float|int|string|null $value): string
    {
        $formatted = number_format((float) $value, 3, ',', ' ');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    public static function money(float|int|string|null $value, ?string $currency = null): string
    {
        $currency ??= app(CurrentCompany::class)->get()?->currency ?? config('douk.default_currency');
        $decimals = in_array($currency, ['XOF', 'XAF', 'GNF'], true) ? 0 : 2;

        return self::number($value, $decimals).' '.$currency;
    }
}
