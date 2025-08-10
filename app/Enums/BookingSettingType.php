<?php

namespace App\Enums;


enum BookingSettingType: string {

    use EnumToArray;

    case APPROVE_FIRST_5_BOOKINGS = 'approveFirst5Bookings';
    case INSTANT_BOOKING = 'instantBooking';
    case REQUIRE_GOOD_TRACK_RECORD = 'requireGoodTrackRecord';
    case CUSTOM_MESSAGE = 'customMessage';
    case APPROVAL_REQUIRED = 'approvalRequired';
}
