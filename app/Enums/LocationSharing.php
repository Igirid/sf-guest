<?php

namespace App\Enums;

enum LocationSharing: string {

    use EnumToArray;

    case SHARE_LOCATION = 'shareLocation';
    case ADDRESS_PRIVACY = 'addressPrivacy';
}
