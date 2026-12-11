<?php

namespace App\Support;

use Illuminate\Support\Carbon;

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

    /** Fuseau d'affichage : celui de l'entreprise active, sinon celui par défaut. */
    public static function timezone(): string
    {
        return app(CurrentCompany::class)->get()?->timezone ?: config('douk.default_timezone');
    }

    /** Date et heure locales de l'entreprise : 08/12/2026 18:42 */
    public static function datetime(?\DateTimeInterface $value, string $format = 'd/m/Y H:i'): string
    {
        return $value ? Carbon::instance($value)->setTimezone(self::timezone())->format($format) : '—';
    }

    public static function date(?\DateTimeInterface $value): string
    {
        return self::datetime($value, 'd/m/Y');
    }

    /** Montant sans le code devise (tableaux comptables denses) : 1 250 000 */
    public static function amount(float|int|string|null $value, ?string $currency = null): string
    {
        $currency ??= app(CurrentCompany::class)->get()?->currency ?? config('douk.default_currency');

        return self::number($value, in_array($currency, ['XOF', 'XAF', 'GNF'], true) ? 0 : 2);
    }

    public static function money(float|int|string|null $value, ?string $currency = null): string
    {
        $currency ??= app(CurrentCompany::class)->get()?->currency ?? config('douk.default_currency');
        $decimals = in_array($currency, ['XOF', 'XAF', 'GNF'], true) ? 0 : 2;

        return self::number($value, $decimals).' '.$currency;
    }
}
