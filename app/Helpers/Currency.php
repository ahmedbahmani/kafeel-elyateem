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
     * Example: 1500000 -> "15 000,00 د.ج"
     */
    public static function format(int|null $centimes, bool $withSymbol = true): string
    {
        $dzd = self::toDzd($centimes);
        $formatted = number_format($dzd, 2, ',', ' ');

        return $withSymbol ? "{$formatted} د.ج" : $formatted;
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
