<?php

namespace App\Enums;


enum CancellationPolicy: string {

    use EnumToArray;

    case FLEXIBLE = 'flexible';
    case MODERATE = 'moderate';
    // case FIRM = 'firm';
    case STRICT = 'strict';
    case NON_REFUNDABLE = 'nonRefundable';
}
