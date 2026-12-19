<?php

namespace App\Enums;

enum Role: string
{
    case Reception = 'reception';
    case Doctor = 'doctor';
    case Nurse = 'nurse';
    case Lab = 'lab';
    case Imaging = 'imaging';
    case Pharmacy = 'pharmacy';
    case Finance = 'finance';
    case Manager = 'manager';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Reception => 'پذیرش',
            self::Doctor => 'پزشک',
            self::Nurse => 'پرستار',
            self::Lab => 'آزمایشگاه',
            self::Imaging => 'تصویربرداری',
            self::Pharmacy => 'داروخانه',
            self::Finance => 'امور مالی',
            self::Manager => 'مدیر بیمارستان',
            self::Admin => 'مدیر سامانه',
        };
    }

    public function queue(): ?ServiceType
    {
        return match ($this) {
            self::Lab => ServiceType::Lab,
            self::Imaging => ServiceType::Imaging,
            self::Pharmacy => ServiceType::Medication,
            default => null,
        };
    }
}
