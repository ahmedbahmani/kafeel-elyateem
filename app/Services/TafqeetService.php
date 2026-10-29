<?php

namespace App\Services;

class TafqeetService
{
    private static array $ones = [
        0 => '',
        1 => 'واحد',
        2 => 'اثنان',
        3 => 'ثلاثة',
        4 => 'أربعة',
        5 => 'خمسة',
        6 => 'ستة',
        7 => 'سبعة',
        8 => 'ثمانية',
        9 => 'تسعة',
        10 => 'عشرة',
        11 => 'أحد عشر',
        12 => 'اثنا عشر',
        13 => 'ثلاثة عشر',
        14 => 'أربعة عشر',
        15 => 'خمسة عشر',
        16 => 'ستة عشر',
        17 => 'سبعة عشر',
        18 => 'ثمانية عشر',
        19 => 'تسعة عشر',
    ];

    private static array $tens = [
        2 => 'عشرون',
        3 => 'ثلاثون',
        4 => 'أربعون',
        5 => 'خمسون',
        6 => 'ستون',
        7 => 'سبعون',
        8 => 'ثمانون',
        9 => 'تسعون',
    ];

    private static array $hundreds = [
        0 => '',
        1 => 'مائة',
        2 => 'مائتان',
        3 => 'ثلاثمائة',
        4 => 'أربعمائة',
        5 => 'خمسمائة',
        6 => 'ستمائة',
        7 => 'سبعمائة',
        8 => 'ثمانمائة',
        9 => 'تسعمائة',
    ];

    public static function inWords(int $dinars): string
    {
        if ($dinars === 0) {
            return 'صفر دينار جزائري';
        }

        if ($dinars < 0) {
            return 'سالب ' . self::inWords(abs($dinars));
        }

        $parts = [];

        // Millions
        $millions = intdiv($dinars, 1000000);
        $dinars %= 1000000;
        if ($millions > 0) {
            if ($millions === 1) {
                $parts[] = 'مليون';
            } elseif ($millions === 2) {
                $parts[] = 'مليونان';
            } elseif ($millions >= 3 && $millions <= 10) {
                $parts[] = self::convertThreeDigits($millions) . ' ملايين';
            } else {
                $parts[] = self::convertThreeDigits($millions) . ' مليون';
            }
        }

        // Thousands
        $thousands = intdiv($dinars, 1000);
        $dinars %= 1000;
        if ($thousands > 0) {
            if ($thousands === 1) {
                $parts[] = 'ألف';
            } elseif ($thousands === 2) {
                $parts[] = 'ألفان';
            } elseif ($thousands >= 3 && $thousands <= 10) {
                $parts[] = self::convertThreeDigits($thousands) . ' آلاف';
            } else {
                $parts[] = self::convertThreeDigits($thousands) . ' ألف';
            }
        }

        // Remaining hundreds, tens, ones
        if ($dinars > 0) {
            $parts[] = self::convertThreeDigits($dinars);
        }

        return implode(' و', $parts) . ' دينار جزائري لا غير';
    }

    private static function convertThreeDigits(int $num): string
    {
        if ($num === 0) {
            return '';
        }

        $res = [];
        $h = intdiv($num, 100);
        $remainder = $num % 100;

        if ($h > 0) {
            $res[] = self::$hundreds[$h];
        }

        if ($remainder > 0) {
            if ($remainder < 20) {
                $res[] = self::$ones[$remainder];
            } else {
                $t = intdiv($remainder, 10);
                $o = $remainder % 10;
                if ($o > 0) {
                    $res[] = self::$ones[$o] . ' و' . self::$tens[$t];
                } else {
                    $res[] = self::$tens[$t];
                }
            }
        }

        return implode(' و', $res);
    }
}
