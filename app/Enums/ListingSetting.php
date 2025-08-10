<?php

namespace App\Enums;


enum ListingSetting: string {

    use EnumToArray;

    case CANCELLATION_POLICY = 'cancellationPolicy';
    case MAX_ADULTS = 'maxAdults';
    case MAX_CHILDREN = 'maxCHildren';
    case MAX_INFANTS = 'maxInfants';
    case BOOKING_SETTINGS = 'bookingSettings';
}
