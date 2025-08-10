<?php

namespace App\Enums;

enum HotelBookingStatus: string
{
    use EnumToArray;

    case PENDING = 'PENDING';
    case PREBOOKED = 'PREBOOKED';
    case CONFIRMED = 'CREATED';
    case STARTED = 'STARTED';
    case CHECKED_IN = 'CHECKED_IN';
    case CANCELLED = 'CANCELLED';
    case COMPLETED = 'COMPLETED';
    case FAILED = 'FAILED';
}
