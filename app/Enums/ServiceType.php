<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ServiceType: string implements HasLabel
{
    case Outbound = 'outbound';
    case Return = 'return';
    case RoundTrip = 'round_trip';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Outbound => 'ذهاب فقط',
            self::Return => 'عودة فقط',
            self::RoundTrip => 'ذهاب وعودة',
        };
    }
}
