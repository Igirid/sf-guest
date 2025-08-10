<?php

namespace App\Enums;


enum ListingPrices: string
{

    use EnumToArray;

    case BASE_PRICE = 'basePrice';
    case NIGHTLY_PRICE = 'nightlyPrice';
    case WEEKEND_PRICE = 'weekendPrice';
    case WEEKLY_PRICE = 'weeklyPrice';
    case MONTHLY_PRICE = 'monthlyPrice';
    case CAUTION_DEPOSIT = 'cautionDeposit';
}
