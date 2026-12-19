<?php

namespace App\Enums;

enum EncounterType: string
{
    case Outpatient = 'outpatient';
    case Emergency = 'emergency';
    case Inpatient = 'inpatient';

    public function label(): string
    {
        return match ($this) {
            self::Outpatient => 'سرپایی',
            self::Emergency => 'اورژانس',
            self::Inpatient => 'بستری',
        };
    }
}
