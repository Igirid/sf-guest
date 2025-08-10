<?php

namespace App\Models;

enum DiscountTypeEnum: string {
    case PERCENTAGE = 'PERCENTAGE';
    case AMOUNT = 'AMOUNT';
}