<?php

namespace App\Models;

enum BookingStatusEnum: string
{
    case PENDING = 'PENDING';
    case AWAITING_CONFIRMATION = 'AWAITING_CONFIRMATION';
    case CONFIRMED = 'CONFIRMED';
    case ABANDONED = 'ABANDONED';
    case CHECKED_IN = 'CHECKED_IN';
    case CANCELLED = 'CANCELLED';
    case COMPLETED = 'COMPLETED';
}