<?php

namespace App\Enums;

enum ServiceType: string
{
    case Admission = 'admission';
    case Lab = 'lab';
    case Imaging = 'imaging';
    case Medication = 'medication';
    case Care = 'care';

    public function label(): string
    {
        return match ($this) {
            self::Admission => 'پذیرش',
            self::Lab => 'آزمایش',
            self::Imaging => 'تصویربرداری',
            self::Medication => 'دارو',
            self::Care => 'مراقبت',
        };
    }
}
