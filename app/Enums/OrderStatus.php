<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Open = 'open';
    case Draft = 'draft';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'در انتظار اقدام',
            self::Draft => 'پیش‌نویس',
            self::Completed => 'تکمیل‌شده',
            self::Cancelled => 'لغوشده',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Open => 'blue',
            self::Draft => 'amber',
            self::Completed => 'green',
            self::Cancelled => 'neutral',
        };
    }
}
