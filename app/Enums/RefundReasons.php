<?php

namespace App\Enums;

enum RefundReasons: string
{
    use EnumToArray;

    case OTHER = 'other';
    case HOST_DECLINED = 'host_declined';
    case GUEST_CANCELLED = 'guest_cancelled';
}