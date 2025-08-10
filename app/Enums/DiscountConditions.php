<?php

namespace App\Enums;

enum DiscountConditions: string {

    use EnumToArray;

    case NONE = 'NONE';
    case MINIMUM_NIGHTS = 'MINIMUM_NIGHTS';
    case MINIMUM_BOOKING_AMOUNT = 'MINIMUM_BOOKING_AMOUNT';
    case NTH_BOOKING = 'NTH_BOOKING';
    case FIRST_BOOKING = 'FIRST_BOOKING';
    case FIRST_N_BOOKINGS = 'FIRST_N_BOOKINGS';
    case EVERY_N_BOOKINGS = 'EVERY_N_BOOKINGS';
    case COUPON_CODE = 'COUPON_CODE';
}