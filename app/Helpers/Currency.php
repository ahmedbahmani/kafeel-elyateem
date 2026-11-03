<?php

namespace App\Helpers;

use App\Services\TafqeetService;

class Currency
{
    /**
     * Convert DZD amount (e.g. 5000.50) to integer centimes (500050).
     */
    public static function toCentimes(float|int|string|null $dzd): int
    {
        if ($dzd === null || $dzd === '') {
            return 0;
        }

        return (int) round(((float) $dzd) * 100);
    }

    /**
     * Convert integer centimes (500050) to DZD amount (5000.50).
     */
    public static function toDzd(int|null $centimes): float
    {
        if ($centimes === null) {
            return 0.0;
        }

        return round($centimes / 100, 2);
    }

    /**
     * Format centimes as Algerian Dinars with thousands separators.
     * Strict Left-to-Right (LTR) display order: "دج 6 000,00"
     * Exactly two digits after the comma.
     */
    public static function format(int|null $centimes, bool $withSymbol = true): string
    {
        $dzd = self::toDzd($centimes);
        $isNegative = $dzd < 0;
        $abs = abs($dzd);
        $formatted = number_format($abs, 2, ',', ' ');

        if (! $withSymbol) {
            return ($isNegative ? '-' : '') . $formatted;
        }

        $symbol = 'دج';
        $sign = $isNegative ? '- ' : '';

        // Unicode Left-to-Right Embedding (\u{202A}) and Pop Directional Formatting (\u{202C})
        // enforces strict LTR rendering in all RTL contexts, cards, and tables.
        return "\u{202A}{$sign}{$symbol} {$formatted}\u{202C}";
    }

    public static function dzdToCentimes(float|int|string|null $dzd): int
    {
        return self::toCentimes($dzd);
    }

    public static function centimesToDzd(int|null $centimes): float
    {
        return self::toDzd($centimes);
    }

    public static function formatCentimes(int|null $centimes, bool $withSymbol = true): string
    {
        return self::format($centimes, $withSymbol);
    }

    /**
     * Convert monetary amount in centimes to Arabic words (Tafqeet).
     */
    public static function tafqeet(int|null $centimes): string
    {
        $dinars = (int) floor(self::toDzd($centimes));

        return TafqeetService::inWords($dinars);
    }
}
