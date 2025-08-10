<?php

namespace App\Models;

enum DiscountConditionEnum: string {
    case NONE = 'NONE';
    case MINIMUM_NIGHTS = 'MINIMUM_NIGHTS';
    case MINIMUM_BOOKING_AMOUNT = 'MINIMUM_BOOKING_AMOUNT';
    case NTH_BOOKING = 'NTH_BOOKING';
    case FIRST_BOOKINGS = 'FIRST_BOOKINGS';
    case FIRST_N_BOOKINGS = 'FIRST_N_BOOKINGS';
    case EVERY_N_BOOKINGS = 'EVERY_N_BOOKINGS';
    case COUPON_CODE = 'COUPON_CODE';
}