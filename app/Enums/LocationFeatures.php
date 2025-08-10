<?php

namespace App\Enums;


enum LocationFeatures: string {

    use EnumToArray;

    case BEACH_ACCESS = 'beachAccess';
    case LAKE_ACCESS = 'lakeAccess';
    case PRIVATE_ENTRANCE = 'privateEntrance';
    case RESORT_ACCESS = 'resortAccess';
    case SKI_IN_SKI_OUT = 'skiInSkiOut';
    case WATERFRONT = 'waterfront';
}
