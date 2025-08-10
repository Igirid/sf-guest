<?php

namespace App\Enums;

enum DiscountTypes: string {
    
    use EnumToArray;

    case PERCENTAGE = 'PERCENTAGE';
    case AMOUNT = 'AMOUNT';
}