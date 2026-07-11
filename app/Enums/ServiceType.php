<?php

namespace App\Enums;

enum ServiceType: string
{
    case Outbound = 'outbound';
    case Return = 'return';
    case RoundTrip = 'round_trip';
}
