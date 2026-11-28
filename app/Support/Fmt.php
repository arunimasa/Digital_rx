<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Small formatting helpers for Bangla / English output.
 */
class Fmt
{
    private const EN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    private const BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    public static function bnDigits(?string $value): string
    {
        return str_replace(self::EN, self::BN, (string) $value);
    }

    /** Numbers in the given language (Bangla digits for 'bn'). */
    public static function num(mixed $value, string $lang): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $value = is_float($value) ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : (string) $value;

        return $lang === 'bn' ? self::bnDigits($value) : $value;
    }

    public static function date(?CarbonInterface $date, string $lang): string
    {
        return $date ? self::num($date->format('d/m/Y'), $lang) : '';
    }
}
