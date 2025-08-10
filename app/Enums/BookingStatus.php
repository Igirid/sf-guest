<?php

namespace App\Enums;

enum BookingStatus: string
{
    use EnumToArray;

    case PENDING = 'PENDING';
    case AWAITING_CONFIRMATION = 'AWAITING_CONFIRMATION';
    case CONFIRMED = 'CONFIRMED';
    case ABANDONED = 'ABANDONED';
    case CHECKED_IN = 'CHECKED_IN';
    case CANCELLED = 'CANCELLED';
    case COMPLETED = 'COMPLETED';
}