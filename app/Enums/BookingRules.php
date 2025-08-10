<?php

namespace App\Enums;


enum BookingRules: string {

    use EnumToArray;

    case MIN_NIGHTS = 'minNights';
    case MAX_NIGHTS = 'maxNights';
    case ADVANCE_NOTICE = 'advanceNotice';
    case ALLOW_SAME_DAY_REQUESTS = 'allowSameDayRequests';
    case SAME_DAY_BOOKING_DEADLINE = 'sameDayBookingDeadline';
    case MAX_GUESTS = 'maxGuests';
}
