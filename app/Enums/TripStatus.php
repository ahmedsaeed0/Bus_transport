<?php

namespace App\Enums;

enum TripStatus: string
{
    case Pending = 'pending';
    case PickedUp = 'picked_up';
    case ArrivedAtUniversity = 'arrived_at_university';
    case PickedUpFromUniversity = 'picked_up_from_university';
    case DroppedOffHome = 'dropped_off_home';
    case Absent = 'absent';
    case NotFound = 'not_found';
}
