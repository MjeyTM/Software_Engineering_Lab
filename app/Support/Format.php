<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Format
{
    public const TIMEZONE = 'Asia/Tehran';

    private const FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const AR = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    public static function digits(string $text): string
    {
        return str_replace(self::AR, range(0, 9), str_replace(self::FA, range(0, 9), $text));
    }

    public static function number(int|float|string $number): string
    {
        return str_replace(range(0, 9), self::FA, (string) $number);
    }

    public static function money(int $amount): string
    {
        return self::number(number_format($amount, 0, '.', '٬')).' ریال';
    }

    public static function date(mixed $value, string $pattern = 'Y/m/d · H:i'): string
    {
        return $value ? self::number(Carbon::parse($value)->tz(self::TIMEZONE)->format($pattern)) : '—';
    }

    public static function nameKey(string $name): string
    {
        $name = strtr($name, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', '‌' => ' ']);

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }
}
